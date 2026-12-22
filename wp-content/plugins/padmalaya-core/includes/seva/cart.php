<?php
/**
 * Seva → cart → order: validation of the donate / pooja forms, cart item
 * data, price for donations, what shows in cart/checkout/emails, the
 * simplified checkout, and redirects away from shop-style pages.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Reading and validating the posted form ---------- */

/**
 * Parse the seva form fields for a product from the current request.
 * Memoised, because WooCommerce asks twice (validation, then cart data).
 *
 * @return array{data: array, errors: string[]}
 */
function pdm_parse_seva_request( string $kind, int $product_id ): array {
	static $cache = array();
	if ( isset( $cache[ $product_id ] ) ) {
		return $cache[ $product_id ];
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart has no nonce (page caching).
	$text = static fn( string $key, int $max ) => mb_substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ), 0, $max );

	$errors = array();
	$data   = array( 'type' => $kind );

	if ( 'donation' === $kind ) {
		$settings = pdm_seva_settings();
		$other    = absint( wp_unslash( $_POST['pdm_amount_other'] ?? 0 ) );
		$amount   = $other ?: absint( wp_unslash( $_POST['pdm_amount_choice'] ?? 0 ) );
		$purpose  = $text( 'pdm_purpose', 120 );

		if ( $amount < $settings['min'] ) {
			/* translators: %s: minimum amount, e.g. ₹11 */
			$errors[] = sprintf( __( 'Please choose or enter an amount of at least %s.', 'padmalaya-core' ), pdm_inr( $settings['min'] ) );
		} elseif ( $amount > PDM_DONATION_MAX ) {
			/* translators: %s: maximum amount */
			$errors[] = sprintf( __( 'Online donations are limited to %s per payment. Please contact the temple office for larger offerings.', 'padmalaya-core' ), pdm_inr( PDM_DONATION_MAX ) );
		}
		if ( ! in_array( $purpose, $settings['purposes'], true ) ) {
			$purpose = $settings['purposes'][0];
		}

		$data += array(
			'amount'    => $amount,
			'purpose'   => $purpose,
			'on_behalf' => $text( 'pdm_on_behalf', 120 ),
		);
	} else {
		$product = wc_get_product( $product_id );
		$config  = pdm_pooja_config( $product );
		$date    = pdm_sanitize_date( wp_unslash( $_POST['pdm_date'] ?? '' ) );
		$names   = $text( 'pdm_names', 200 );
		$mode    = 'absentia' === ( $_POST['pdm_mode'] ?? '' ) ? 'absentia' : 'attend';

		if ( ! $date ) {
			$errors[] = __( 'Please choose a date for the pooja.', 'padmalaya-core' );
		} elseif ( 'sankashti' === $config['days'] ) {
			if ( ! isset( pdm_bookable_sankashti_dates()[ $date ] ) ) {
				$errors[] = __( 'This pooja can only be booked on an upcoming Sankashti Chaturthi. Please choose one of the dates listed.', 'padmalaya-core' );
			}
		} elseif ( $date < pdm_tomorrow() || $date > pdm_last_booking_day() ) {
			/* translators: %d: number of days */
			$errors[] = sprintf( __( 'Please choose a date between tomorrow and %d days from today.', 'padmalaya-core' ), PDM_BOOKING_DAYS );
		}

		if ( '' === $names ) {
			$errors[] = __( 'Please enter the name or names for the sankalp.', 'padmalaya-core' );
		}

		if ( $date && ! $errors && $config['limit'] > 0 ) {
			$in_cart = 0;
			foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $ci ) {
				if ( (int) $ci['product_id'] === $product_id && ( $ci['pdm']['date'] ?? '' ) === $date ) {
					++$in_cart;
				}
			}
			if ( count( pdm_booking_items( $date, $product_id ) ) + $in_cart >= $config['limit'] ) {
				$errors[] = sprintf(
					/* translators: 1: pooja name, 2: date */
					__( 'Sorry, %1$s is fully booked on %2$s. Please choose another date.', 'padmalaya-core' ),
					pdm_pooja_name( $product ),
					pdm_format_ymd( $date )
				);
			}
		}

		$data += array(
			'date'    => $date,
			'names'   => $names,
			'gotra'   => $text( 'pdm_gotra', 60 ),
			'sankalp' => $text( 'pdm_sankalp', 200 ),
			'mode'    => $mode,
		);
	}
	// phpcs:enable

	return $cache[ $product_id ] = array( 'data' => $data, 'errors' => $errors );
}

add_filter(
	'woocommerce_add_to_cart_validation',
	static function ( $passed, $product_id ) {
		$kind = pdm_product_kind( $product_id );
		if ( ! in_array( $kind, array( 'donation', 'pooja' ), true ) ) {
			return $passed; // Prasad is validated by its own form handler (prasad.php).
		}
		$parsed = pdm_parse_seva_request( $kind, (int) $product_id );
		foreach ( $parsed['errors'] as $error ) {
			wc_add_notice( $error, 'error' );
		}
		return $passed && ! $parsed['errors'];
	},
	10,
	2
);

add_filter(
	'woocommerce_add_cart_item_data',
	static function ( $cart_item_data, $product_id ) {
		$kind = pdm_product_kind( $product_id );
		if ( in_array( $kind, array( 'donation', 'pooja' ), true ) ) {
			$cart_item_data['pdm']         = pdm_parse_seva_request( $kind, (int) $product_id )['data'];
			$cart_item_data['pdm']['uid'] = wp_generate_uuid4(); // Never merge two offerings into one line.
		}
		return $cart_item_data;
	},
	10,
	2
);

/* ---------- Price and display ---------- */

add_action(
	'woocommerce_before_calculate_totals',
	static function ( WC_Cart $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( 'donation' === ( $item['pdm']['type'] ?? '' ) ) {
				$item['data']->set_price( (float) $item['pdm']['amount'] );
			}
		}
	}
);

/** Marathi for a stored English string (purpose, seva name) on Marathi pages; unchanged otherwise. */
function pdm_mr_text( string $text ): string {
	return ( '' !== $text && pdm_is_marathi() && ! is_admin() && function_exists( 'pdm_dictionary_mr' ) ) ? pdm_dictionary_mr( $text ) : $text;
}

/** Seva name in the page language: a pooja's own Marathi name, else the dictionary ("Donation" → "देणगी"). */
function pdm_seva_name( WC_Product $product ): string {
	return in_array( pdm_product_kind( $product ), array( 'pooja', 'prasad' ), true ) ? pdm_pooja_name( $product ) : pdm_mr_text( $product->get_name() );
}

/*
 * The checkout review table and the receipt are excluded from TranslatePress
 * (they hold devotees' details; see includes/i18n.php), so give seva names and
 * the payment method in Marathi here.
 */
add_filter(
	'woocommerce_cart_item_name',
	static function ( $name, $cart_item ) {
		if ( empty( $cart_item['pdm'] ) || ! pdm_is_marathi() || ! ( $cart_item['data'] ?? null ) instanceof WC_Product ) {
			return $name;
		}
		$product = $cart_item['data'];
		return str_replace( esc_html( $product->get_name() ), esc_html( pdm_seva_name( $product ) ), $name );
	},
	10,
	2
);

add_filter(
	'woocommerce_order_item_name',
	static function ( $name, $item ) {
		if ( is_admin() || ! pdm_is_marathi() || ! $item instanceof WC_Order_Item_Product || ! $item->get_meta( '_pdm_type' ) ) {
			return $name;
		}
		$product = $item->get_product();
		return $product ? str_replace( esc_html( $item->get_name() ), esc_html( pdm_seva_name( $product ) ), $name ) : $name;
	},
	10,
	2
);

add_filter( 'woocommerce_order_get_payment_method_title', static fn( $title ) => pdm_mr_text( (string) $title ) );

/** Readable label → value pairs for a seva line (cart, checkout, order, email). */
function pdm_seva_display_rows( array $pdm ): array {
	if ( 'prasad' === ( $pdm['type'] ?? '' ) ) {
		return pdm_prasad_display_rows( $pdm );
	}
	if ( 'donation' === ( $pdm['type'] ?? '' ) ) {
		return array_filter(
			array(
				__( 'Purpose', 'padmalaya-core' )        => pdm_mr_text( (string) ( $pdm['purpose'] ?? '' ) ),
				__( 'In the name of', 'padmalaya-core' ) => $pdm['on_behalf'] ?? '',
			)
		);
	}
	return array_filter(
		array(
			__( 'Pooja date', 'padmalaya-core' ) => empty( $pdm['date'] ) ? '' : pdm_format_ymd( $pdm['date'] ),
			__( 'Name(s)', 'padmalaya-core' )    => $pdm['names'] ?? '',
			__( 'Gotra', 'padmalaya-core' )      => $pdm['gotra'] ?? '',
			__( 'Sankalp', 'padmalaya-core' )    => $pdm['sankalp'] ?? '',
			__( 'Attendance', 'padmalaya-core' ) => pdm_mode_label( $pdm['mode'] ?? '' ),
		)
	);
}

add_filter(
	'woocommerce_get_item_data',
	static function ( $item_data, $cart_item ) {
		if ( ! empty( $cart_item['pdm'] ) ) {
			foreach ( pdm_seva_display_rows( $cart_item['pdm'] ) as $label => $value ) {
				$item_data[] = array( 'key' => $label, 'value' => $value );
			}
		}
		return $item_data;
	},
	10,
	2
);

/** Hidden, machine-readable copies of a seva line's details (reports, staff lists, the app). */
const PDM_ITEM_META_KEYS = array( 'type', 'date', 'amount', 'purpose', 'on_behalf', 'names', 'gotra', 'sankalp', 'mode', 'fulfil', 'pickup' );

function pdm_add_seva_item_meta( WC_Order_Item_Product $item, array $pdm ): void {
	foreach ( PDM_ITEM_META_KEYS as $key ) {
		if ( isset( $pdm[ $key ] ) && '' !== $pdm[ $key ] ) {
			$item->add_meta_data( '_pdm_' . $key, $pdm[ $key ], true );
		}
	}
}

add_action(
	'woocommerce_checkout_create_order_line_item',
	static function ( WC_Order_Item_Product $item, $cart_item_key, $values ) {
		if ( empty( $values['pdm'] ) ) {
			return;
		}
		$pdm = $values['pdm'];
		foreach ( pdm_seva_display_rows( $pdm ) as $label => $value ) {
			$item->add_meta_data( $label, $value, true );
		}
		// Machine-readable copies for reports and the bookings list.
		pdm_add_seva_item_meta( $item, $pdm );
	},
	10,
	3
);

/* ---------- Checkout: only what a temple needs ---------- */

function pdm_cart_is_seva_only(): bool {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( empty( $item['pdm'] ) ) {
			return false;
		}
	}
	return true;
}

add_filter(
	'woocommerce_checkout_fields',
	static function ( $fields ) {
		if ( ! pdm_cart_is_seva_only() ) {
			return $fields;
		}
		// Prasad by post needs the delivery address (the billing address, in India); nothing else does.
		$by_post = function_exists( 'pdm_cart_prasad_fulfil' ) && 'post' === pdm_cart_prasad_fulfil();
		$remove  = $by_post ? array( 'billing_company' ) : array( 'billing_company', 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_state', 'billing_postcode' );
		foreach ( $remove as $key ) {
			unset( $fields['billing'][ $key ] );
		}
		$fields['billing']['billing_first_name']['label'] = __( 'First name', 'padmalaya-core' );
		$fields['billing']['billing_last_name']['label']  = __( 'Surname', 'padmalaya-core' );
		$fields['billing']['billing_phone']               = array_merge(
			$fields['billing']['billing_phone'] ?? array(),
			array( 'label' => __( 'Mobile number', 'padmalaya-core' ), 'required' => true, 'priority' => 30, 'class' => array( 'form-row-first' ) )
		);
		$fields['billing']['billing_email']               = array_merge(
			$fields['billing']['billing_email'] ?? array(),
			array( 'label' => __( 'Email (for your receipt)', 'padmalaya-core' ), 'priority' => 40, 'class' => array( 'form-row-last' ) )
		);
		if ( isset( $fields['billing']['billing_city'] ) ) {
			$fields['billing']['billing_city'] = array_merge(
				$fields['billing']['billing_city'],
				array( 'label' => __( 'Town / village', 'padmalaya-core' ), 'required' => $by_post, 'priority' => $by_post ? 63 : 50, 'class' => array( 'form-row-wide' ) )
			);
		}
		if ( $by_post ) {
			$address = array(
				'billing_country'   => array( 'priority' => 60 ),
				'billing_address_1' => array( 'priority' => 61, 'label' => __( 'Delivery address', 'padmalaya-core' ), 'required' => true ),
				'billing_address_2' => array( 'priority' => 62 ),
				'billing_state'     => array( 'priority' => 64, 'required' => true, 'class' => array( 'form-row-first' ) ),
				'billing_postcode'  => array( 'priority' => 65, 'label' => __( 'PIN code', 'padmalaya-core' ), 'required' => true, 'class' => array( 'form-row-last' ) ),
			);
			foreach ( $address as $key => $changes ) {
				if ( isset( $fields['billing'][ $key ] ) ) {
					$fields['billing'][ $key ] = array_merge( $fields['billing'][ $key ], $changes );
				}
			}
		}
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = __( 'Message for the temple office (optional)', 'padmalaya-core' );
			$fields['order']['order_comments']['placeholder'] = '';
		}
		return $fields;
	}
);

/* ---------- After adding: straight to checkout ---------- */

add_filter(
	'woocommerce_add_to_cart_redirect',
	static fn( $url, $product = null ) => ( $product && pdm_product_kind( $product ) ) ? wc_get_checkout_url() : $url,
	10,
	2
);

add_filter(
	'wc_add_to_cart_message_html',
	static function ( $message, $products ) {
		foreach ( array_keys( (array) $products ) as $product_id ) {
			if ( pdm_product_kind( $product_id ) ) {
				return esc_html__( 'Almost done. Enter your details below and complete the payment.', 'padmalaya-core' );
			}
		}
		return $message;
	},
	10,
	2
);

add_filter( 'woocommerce_return_to_shop_redirect', static fn() => home_url( '/seva/' ) );
add_filter( 'woocommerce_return_to_shop_text', static fn() => __( 'Back to seva', 'padmalaya-core' ) );

/* ---------- After payment ---------- */

add_filter(
	'woocommerce_thankyou_order_received_text',
	static function ( $text, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $text;
		}
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_meta( '_pdm_type' ) ) {
				return sprintf(
					/* translators: %s: receipt (order) number */
					esc_html__( 'Thank you. Your offering has been received. Your receipt number is %s; please keep it for your records.', 'padmalaya-core' ),
					'<strong>' . esc_html( $order->get_order_number() ) . '</strong>'
				);
			}
		}
		return $text;
	},
	30, // After the Razorpay plugin (20), which replaces this text for every order.
	2
);

/** Donation-only orders need no further action: mark them completed once paid. */
add_filter(
	'woocommerce_payment_complete_order_status',
	static function ( $status, $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order || ! $order->get_items() ) {
			return $status;
		}
		foreach ( $order->get_items() as $item ) {
			if ( 'donation' !== $item->get_meta( '_pdm_type' ) ) {
				return $status;
			}
		}
		return 'completed';
	},
	10,
	3
);

/* ---------- No shop: send product and shop URLs to the seva pages ---------- */

add_action(
	'template_redirect',
	static function () {
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			wp_safe_redirect( home_url( '/seva/' ) );
			exit;
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			$kind = pdm_product_kind( get_queried_object_id() );
			if ( $kind ) {
				$pages = array( 'donation' => '/donate/', 'pooja' => '/book-pooja/', 'prasad' => '/prasad/' );
				wp_safe_redirect( home_url( $pages[ $kind ] ) );
				exit;
			}
		}
	}
);

/** Load WooCommerce's stylesheets only where WooCommerce pages are shown. */
add_filter(
	'woocommerce_enqueue_styles',
	static fn( $styles ) => ( is_cart() || is_checkout() || is_account_page() || is_woocommerce() ) ? $styles : array()
);
