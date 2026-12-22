<?php
/**
 * Prasad orders: devotees choose prasad items and how many of each, then
 * collect them at the temple on a day they pick, or have them sent by post
 * (in India, for a flat delivery charge). Items made fresh can only be
 * collected.
 *
 * Each prasad item is a hidden WooCommerce product with `_pdm_kind` = prasad
 * (staff manage them under Products, like poojas). On the order, every
 * prasad line carries `_pdm_type` = prasad, `_pdm_fulfil` = pickup|post and,
 * for collection, `_pdm_pickup` = Y-m-d; postage is a fee line. Staff mark an
 * order completed when it is handed over or dispatched.
 */

defined( 'ABSPATH' ) || exit;

const PDM_PRASAD_MAX_QTY = 20;
const PDM_PRASAD_DAYS    = 30;

/* ---------- Settings and catalogue ---------- */

function pdm_prasad_defaults(): array {
	return array(
		'post'          => 1,
		'fee'           => 100,
		'dispatch_days' => 3,
	);
}

function pdm_prasad_settings(): array {
	$saved = get_option( 'pdm_prasad', array() );
	$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), pdm_prasad_defaults() );
	return array(
		'post'          => (bool) $s['post'],
		'fee'           => absint( $s['fee'] ),
		'dispatch_days' => max( 1, absint( $s['dispatch_days'] ) ),
	);
}

/** @return WC_Product[] Published prasad items in menu order. */
function pdm_prasad_products(): array {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_pdm_kind', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => 'prasad', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	return array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
}

/** Can this item be sent by post? (Fresh items cannot.) */
function pdm_prasad_postable( WC_Product $p ): bool {
	return 'yes' === $p->get_meta( '_pdm_postable' );
}

function pdm_prasad_last_day(): string {
	return current_datetime()->modify( '+' . PDM_PRASAD_DAYS . ' days' )->format( 'Y-m-d' );
}

/* ---------- Validation (website form and app) ---------- */

/**
 * Check a prasad selection.
 *
 * @param array  $qty    [ product_id => quantity ]
 * @param string $fulfil 'pickup' (collect at the temple) or 'post'
 * @param string $date   Collection day, Y-m-d (pickup only)
 * @return array{lines: array<int, array{product: WC_Product, qty: int}>, data: array, fee: float, total: float, errors: string[]}
 */
function pdm_prasad_parse( array $qty, string $fulfil, string $date ): array {
	$settings = pdm_prasad_settings();
	$fulfil   = 'post' === $fulfil ? 'post' : 'pickup';
	$errors   = array();
	$lines    = array();

	foreach ( pdm_prasad_products() as $p ) {
		$n = absint( $qty[ $p->get_id() ] ?? 0 );
		if ( ! $n ) {
			continue;
		}
		if ( $n > PDM_PRASAD_MAX_QTY ) {
			/* translators: 1: maximum quantity, 2: prasad name */
			$errors[] = sprintf( __( 'You can order up to %1$d of %2$s at a time.', 'padmalaya-core' ), PDM_PRASAD_MAX_QTY, pdm_pooja_name( $p ) );
			continue;
		}
		if ( ! $p->is_in_stock() ) {
			/* translators: %s: prasad name */
			$errors[] = sprintf( __( 'Sorry, %s is not available right now.', 'padmalaya-core' ), pdm_pooja_name( $p ) );
			continue;
		}
		$lines[] = array(
			'product' => $p,
			'qty'     => $n,
		);
	}
	if ( ! $lines && ! $errors ) {
		$errors[] = __( 'Please choose at least one prasad item.', 'padmalaya-core' );
	}

	if ( 'post' === $fulfil ) {
		$date = '';
		if ( ! $settings['post'] ) {
			$errors[] = __( 'Prasad cannot be sent by post at the moment. Please choose to collect it at the temple.', 'padmalaya-core' );
		} else {
			foreach ( $lines as $line ) {
				if ( ! pdm_prasad_postable( $line['product'] ) ) {
					/* translators: %s: prasad name */
					$errors[] = sprintf( __( '%s is made fresh, so it can only be collected at the temple.', 'padmalaya-core' ), pdm_pooja_name( $line['product'] ) );
				}
			}
		}
	} else {
		$date = pdm_sanitize_date( $date );
		if ( ! $date ) {
			$errors[] = __( 'Please choose the day you will collect the prasad.', 'padmalaya-core' );
		} elseif ( $date < pdm_tomorrow() || $date > pdm_prasad_last_day() ) {
			/* translators: %d: number of days */
			$errors[] = sprintf( __( 'Please choose a collection day between tomorrow and %d days from today.', 'padmalaya-core' ), PDM_PRASAD_DAYS );
		}
	}

	$subtotal = 0.0;
	foreach ( $lines as $line ) {
		$subtotal += (float) $line['product']->get_price() * $line['qty'];
	}
	$fee = 'post' === $fulfil ? (float) $settings['fee'] : 0.0;

	return array(
		'lines'  => $lines,
		'data'   => array(
			'type'   => 'prasad',
			'fulfil' => $fulfil,
			'pickup' => $date,
		),
		'fee'    => $fee,
		'total'  => $subtotal + $fee,
		'errors' => $errors,
	);
}

/** Label → value for a prasad line (cart, checkout, order, email). */
function pdm_prasad_display_rows( array $pdm ): array {
	if ( 'post' === ( $pdm['fulfil'] ?? '' ) ) {
		return array( __( 'Delivery', 'padmalaya-core' ) => __( 'By post', 'padmalaya-core' ) );
	}
	return array_filter( array( __( 'Collect at the temple on', 'padmalaya-core' ) => empty( $pdm['pickup'] ) ? '' : pdm_format_ymd( $pdm['pickup'] ) ) );
}

/* ---------- Website: [padmalaya_prasad_form] → checkout ---------- */

add_action(
	'init',
	static function () {
		add_shortcode( 'padmalaya_prasad_form', 'pdm_render_prasad_form' );
	}
);

/** Same priority as WooCommerce's own form handlers (the cart is loaded by then). */
add_action( 'wp_loaded', 'pdm_prasad_handle_form', 20 );

function pdm_prasad_handle_form(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- like WooCommerce's add-to-cart (pages may be cached).
	if ( empty( $_POST['pdm_prasad_order'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$qty    = array_map( 'absint', (array) wp_unslash( $_POST['pdm_qty'] ?? array() ) );
	$parsed = pdm_prasad_parse(
		$qty,
		sanitize_key( wp_unslash( $_POST['pdm_fulfil'] ?? '' ) ),
		sanitize_text_field( wp_unslash( $_POST['pdm_pickup'] ?? '' ) )
	);
	// phpcs:enable
	if ( $parsed['errors'] ) {
		foreach ( $parsed['errors'] as $error ) {
			wc_add_notice( $error, 'error' );
		}
		return; // The page shows the form again, with the devotee's choices kept.
	}

	// One prasad order at a time: this selection replaces any prasad already in the cart.
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		if ( 'prasad' === ( $item['pdm']['type'] ?? '' ) ) {
			WC()->cart->remove_cart_item( $key );
		}
	}
	foreach ( $parsed['lines'] as $line ) {
		WC()->cart->add_to_cart( $line['product']->get_id(), $line['qty'], 0, array(), array( 'pdm' => $parsed['data'] ) );
	}
	wc_add_notice( __( 'Almost done. Enter your details below and complete the payment.', 'padmalaya-core' ) );
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}

function pdm_render_prasad_form(): string {
	if ( ! function_exists( 'WC' ) ) {
		return pdm_seva_unavailable();
	}
	$items = pdm_prasad_products();
	if ( ! $items ) {
		return '<p class="pdm-empty">' . esc_html__( 'Prasad orders will open soon.', 'padmalaya-core' ) . '</p>';
	}
	wp_enqueue_script( 'pdm-seva' );

	$s = pdm_prasad_settings();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- re-filling the form after an error
	$posted = ! empty( $_POST['pdm_prasad_order'] );
	$qty    = $posted ? array_map( 'absint', (array) wp_unslash( $_POST['pdm_qty'] ?? array() ) ) : array();
	$fulfil = $posted && 'post' === ( $_POST['pdm_fulfil'] ?? '' ) && $s['post'] ? 'post' : 'pickup';
	$pickup = $posted ? pdm_sanitize_date( sanitize_text_field( wp_unslash( $_POST['pdm_pickup'] ?? '' ) ) ) : '';
	// phpcs:enable

	ob_start();
	?>
	<div class="pdm-seva">
		<?php echo pdm_seva_notices() . pdm_demo_note(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<form class="pdm-form pdm-prasad" method="post" action="#prasad" id="prasad" data-pdm-prasad data-fee="<?php echo esc_attr( $s['fee'] ); ?>">
			<input type="hidden" name="pdm_prasad_order" value="1">

			<fieldset class="pdm-field">
				<legend class="pdm-label"><?php esc_html_e( 'Choose your prasad', 'padmalaya-core' ); ?></legend>
				<ul class="pdm-prasad__items">
					<?php
					foreach ( $items as $p ) :
						$id       = $p->get_id();
						$mr       = (string) $p->get_meta( '_pdm_mr_name' );
						$postable = pdm_prasad_postable( $p );
						$in_stock = $p->is_in_stock();
						?>
						<li class="pdm-prasad__item<?php echo $in_stock ? '' : ' is-unavailable'; ?>" data-price="<?php echo esc_attr( (float) $p->get_price() ); ?>" data-postable="<?php echo $postable ? '1' : '0'; ?>">
							<div class="pdm-prasad__info">
								<?php if ( $mr ) : ?>
									<p class="pdm-pooja__mr" lang="mr" data-no-translation><?php echo esc_html( $mr ); ?></p>
								<?php endif; ?>
								<p class="pdm-prasad__name"<?php echo pdm_is_marathi() && $mr ? ' lang="mr" data-no-translation' : ''; ?>><?php echo esc_html( pdm_pooja_name( $p ) ); ?></p>
								<?php if ( $p->get_short_description() ) : ?>
									<p class="pdm-prasad__desc"><?php echo esc_html( wp_strip_all_tags( $p->get_short_description() ) ); ?></p>
								<?php endif; ?>
								<p class="pdm-prasad__tags">
									<span class="pdm-prasad__price"><?php echo esc_html( pdm_inr( $p->get_price() ) ); ?></span>
									<span class="pdm-prasad__tag<?php echo $postable ? '' : ' is-fresh'; ?>"><?php echo esc_html( $postable ? __( 'Collect or by post', 'padmalaya-core' ) : __( 'Fresh: collect at the temple', 'padmalaya-core' ) ); ?></span>
									<?php if ( ! $in_stock ) : ?>
										<span class="pdm-prasad__tag is-fresh"><?php esc_html_e( 'Not available right now', 'padmalaya-core' ); ?></span>
									<?php endif; ?>
								</p>
							</div>
							<div class="pdm-qty">
								<label class="screen-reader-text" for="pdm_qty_<?php echo esc_attr( $id ); ?>">
									<?php
									/* translators: %s: prasad name */
									echo esc_html( sprintf( __( 'How many: %s', 'padmalaya-core' ), pdm_pooja_name( $p ) ) );
									?>
								</label>
								<button type="button" class="pdm-qty__btn" data-step="-1" aria-label="<?php esc_attr_e( 'One less', 'padmalaya-core' ); ?>" hidden>&minus;</button>
								<input class="pdm-input pdm-qty__input" type="number" inputmode="numeric" id="pdm_qty_<?php echo esc_attr( $id ); ?>" name="pdm_qty[<?php echo esc_attr( $id ); ?>]" min="0" max="<?php echo esc_attr( PDM_PRASAD_MAX_QTY ); ?>" step="1" value="<?php echo esc_attr( $qty[ $id ] ?? 0 ); ?>"<?php disabled( ! $in_stock ); ?>>
								<button type="button" class="pdm-qty__btn" data-step="1" aria-label="<?php esc_attr_e( 'One more', 'padmalaya-core' ); ?>" hidden>+</button>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</fieldset>

			<fieldset class="pdm-field">
				<legend class="pdm-label"><?php esc_html_e( 'How would you like to receive it?', 'padmalaya-core' ); ?></legend>
				<div class="pdm-radios">
					<label><input type="radio" name="pdm_fulfil" value="pickup"<?php checked( 'pickup', $fulfil ); ?>> <?php esc_html_e( 'Collect at the temple', 'padmalaya-core' ); ?></label>
					<?php if ( $s['post'] ) : ?>
						<label><input type="radio" name="pdm_fulfil" value="post"<?php checked( 'post', $fulfil ); ?>>
						<?php
						/* translators: %s: delivery charge, e.g. ₹100 */
						echo esc_html( sprintf( __( 'Send by post (%s, anywhere in India)', 'padmalaya-core' ), pdm_inr( $s['fee'] ) ) );
						?>
						</label>
					<?php endif; ?>
				</div>
			</fieldset>

			<div class="pdm-field" data-pdm-when="pickup">
				<label class="pdm-label" for="pdm_pickup"><?php esc_html_e( 'Collection day', 'padmalaya-core' ); ?></label>
				<input class="pdm-input pdm-input--amount" type="date" id="pdm_pickup" name="pdm_pickup" min="<?php echo esc_attr( pdm_tomorrow() ); ?>" max="<?php echo esc_attr( pdm_prasad_last_day() ); ?>" value="<?php echo esc_attr( $pickup ); ?>">
				<p class="pdm-help"><?php esc_html_e( 'Show your receipt number at the prasad counter in the temple.', 'padmalaya-core' ); ?></p>
			</div>
			<?php if ( $s['post'] ) : ?>
				<p class="pdm-help" data-pdm-when="post">
					<?php
					/* translators: %d: number of days */
					echo esc_html( sprintf( __( 'You will enter the delivery address on the next step. The prasad is posted within %d days.', 'padmalaya-core' ), $s['dispatch_days'] ) );
					?>
				</p>
				<p class="pdm-help pdm-prasad__fresh-note" data-pdm-fresh-note hidden><?php esc_html_e( 'Items made fresh cannot be posted; they have been set to 0.', 'padmalaya-core' ); ?></p>
			<?php endif; ?>

			<p class="pdm-prasad__total" data-pdm-total hidden></p>
			<button type="submit" class="pdm-submit wp-element-button"><?php esc_html_e( 'Continue to payment', 'padmalaya-core' ); ?></button>
			<p class="pdm-secure"><?php esc_html_e( 'Secure payment by UPI, debit or credit card, or netbanking via Razorpay. You receive a receipt immediately.', 'padmalaya-core' ); ?></p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ---------- Cart and checkout ---------- */

/** 'pickup' or 'post' when the cart holds prasad, otherwise ''. */
function pdm_cart_prasad_fulfil( ?WC_Cart $cart = null ): string {
	$cart = $cart ?: ( function_exists( 'WC' ) ? WC()->cart : null );
	if ( ! $cart ) {
		return '';
	}
	foreach ( $cart->get_cart() as $item ) {
		if ( 'prasad' === ( $item['pdm']['type'] ?? '' ) ) {
			return 'post' === ( $item['pdm']['fulfil'] ?? '' ) ? 'post' : 'pickup';
		}
	}
	return '';
}

add_action(
	'woocommerce_cart_calculate_fees',
	static function ( WC_Cart $cart ) {
		$fee = pdm_prasad_settings()['fee'];
		if ( $fee > 0 && 'post' === pdm_cart_prasad_fulfil( $cart ) ) {
			$cart->add_fee( __( 'Delivery by post', 'padmalaya-core' ), (float) $fee, false );
		}
	}
);

// Prasad goes by post within India only.
add_filter(
	'woocommerce_countries_allowed_countries',
	static function ( $countries ) {
		if ( is_admin() || 'post' !== pdm_cart_prasad_fulfil() ) {
			return $countries;
		}
		return array( 'IN' => $countries['IN'] ?? 'India' );
	}
);

/* ---------- After payment ---------- */

/**
 * How a paid order's prasad reaches the devotee, or null when it has none.
 *
 * @return array{fulfil: string, pickup: string, lines: array, done: bool, tracking: string}|null
 */
function pdm_prasad_order_info( WC_Order $order, string $lang = '' ): ?array {
	$lines  = array();
	$fulfil = 'pickup';
	$pickup = '';
	$mr     = '' === $lang ? pdm_is_marathi() : 'mr' === $lang;
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product || 'prasad' !== $item->get_meta( '_pdm_type' ) ) {
			continue;
		}
		$product = $item->get_product();
		$name_mr = $product ? (string) $product->get_meta( '_pdm_mr_name' ) : '';
		$lines[] = array(
			'name' => $mr && $name_mr ? $name_mr : $item->get_name(),
			'qty'  => (int) $item->get_quantity(),
		);
		$fulfil  = 'post' === $item->get_meta( '_pdm_fulfil' ) ? 'post' : 'pickup';
		$pickup  = (string) $item->get_meta( '_pdm_pickup' );
	}
	if ( ! $lines ) {
		return null;
	}
	return array(
		'fulfil'   => $fulfil,
		'pickup'   => $pickup,
		'lines'    => $lines,
		'done'     => 'completed' === $order->get_status(),
		'tracking' => (string) $order->get_meta( '_pdm_tracking' ),
	);
}

add_filter(
	'woocommerce_thankyou_order_received_text',
	static function ( $text, $order ) {
		$info = $order instanceof WC_Order ? pdm_prasad_order_info( $order ) : null;
		if ( ! $info ) {
			return $text;
		}
		$more = 'post' === $info['fulfil']
			/* translators: %d: number of days */
			? sprintf( __( 'Your prasad will be posted within %d days to the address you gave.', 'padmalaya-core' ), pdm_prasad_settings()['dispatch_days'] )
			/* translators: %s: date */
			: sprintf( __( 'Please collect your prasad at the temple on %s and show this receipt number at the prasad counter.', 'padmalaya-core' ), pdm_format_ymd( $info['pickup'] ) );
		return $text . ' ' . esc_html( $more );
	},
	31,
	2
);

/* ---------- Temple office ---------- */

/**
 * Paid prasad orders whose lines match $where (order-item meta), oldest first
 * (or newest first with $newest_first). Queries the order-item tables, so it
 * works with both HPOS and legacy order storage.
 *
 * @param array<string, string> $where    e.g. [ '_pdm_fulfil' => 'pickup', '_pdm_pickup' => '2027-01-06' ]
 * @param string[]              $statuses
 * @return WC_Order[]
 */
function pdm_prasad_orders( array $where, array $statuses = PDM_PAID_STATUSES, bool $newest_first = false, int $limit = 300 ): array {
	global $wpdb;
	$sql    = "SELECT DISTINCT oi.order_id FROM {$wpdb->prefix}woocommerce_order_items oi
		INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta t ON t.order_item_id = oi.order_item_id AND t.meta_key = '_pdm_type' AND t.meta_value = 'prasad'";
	$params = array();
	$n      = 0;
	foreach ( $where as $key => $value ) {
		$alias = 'm' . ( $n++ );
		$sql  .= " INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta {$alias} ON {$alias}.order_item_id = oi.order_item_id AND {$alias}.meta_key = %s AND {$alias}.meta_value = %s";
		array_push( $params, $key, $value );
	}
	$sql     .= ' ORDER BY oi.order_id ' . ( $newest_first ? 'DESC' : 'ASC' ) . ' LIMIT %d';
	$params[] = 1000;
	$ids      = $wpdb->get_col( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery

	$out = array();
	foreach ( $ids as $id ) {
		$order = wc_get_order( (int) $id );
		if ( $order && in_array( $order->get_status(), $statuses, true ) ) {
			$out[] = $order;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
	}
	return $out;
}

/** Collection orders for one day. */
function pdm_prasad_pickups( string $date ): array {
	return pdm_prasad_orders(
		array(
			'_pdm_fulfil' => 'pickup',
			'_pdm_pickup' => $date,
		)
	);
}

/** One order as the staff lists show it. */
function pdm_prasad_row( WC_Order $order, string $lang = '' ): array {
	$info    = pdm_prasad_order_info( $order, $lang ) ?? array( 'fulfil' => 'pickup', 'pickup' => '', 'lines' => array(), 'done' => false, 'tracking' => '' );
	$address = '';
	if ( 'post' === $info['fulfil'] ) {
		$states  = WC()->countries ? (array) WC()->countries->get_states( 'IN' ) : array();
		$state   = $order->get_billing_state();
		$address = implode(
			', ',
			array_filter(
				array(
					$order->get_billing_address_1(),
					$order->get_billing_address_2(),
					$order->get_billing_city(),
					$states[ $state ] ?? $state,
					$order->get_billing_postcode(),
				)
			)
		);
	}
	$completed = $order->get_date_completed();
	$created   = $order->get_date_created();
	return array(
		'order_id' => $order->get_id(),
		'receipt'  => $order->get_order_number(),
		'devotee'  => $order->get_formatted_billing_full_name(),
		'phone'    => $order->get_billing_phone(),
		'fulfil'   => $info['fulfil'],
		'pickup'   => $info['pickup'],
		'address'  => $address,
		'items'    => $info['lines'],
		'total'    => (float) $order->get_total(),
		'note'     => $order->get_customer_note(),
		'done'     => $info['done'],
		'done_at'  => $completed ? $completed->date( DATE_ATOM ) : '',
		'tracking' => $info['tracking'],
		'ordered'  => $created ? $created->date( DATE_ATOM ) : '',
	);
}

/** Quantity of each item across orders: [ name => qty ], largest first. */
function pdm_prasad_totals( array $rows ): array {
	$totals = array();
	foreach ( $rows as $row ) {
		foreach ( $row['items'] as $line ) {
			$totals[ $line['name'] ] = ( $totals[ $line['name'] ] ?? 0 ) + $line['qty'];
		}
	}
	arsort( $totals );
	return $totals;
}

/** Handed over / dispatched (order completed), or back to waiting (processing). */
function pdm_prasad_set_done( WC_Order $order, bool $done, string $tracking = '' ): void {
	$post = 'post' === ( pdm_prasad_order_info( $order )['fulfil'] ?? '' );
	if ( '' !== $tracking ) {
		$order->update_meta_data( '_pdm_tracking', $tracking );
	}
	if ( $done && 'completed' !== $order->get_status() ) {
		$note = $post ? 'Prasad dispatched by post.' . ( '' !== $tracking ? ' Tracking: ' . $tracking : '' ) : 'Prasad handed over at the temple.';
		$order->update_status( 'completed', $note );
	} elseif ( ! $done && 'completed' === $order->get_status() ) {
		$order->update_status( 'processing', $post ? 'Prasad marked as not yet dispatched.' : 'Prasad marked as not yet handed over.' );
	} else {
		$order->save();
	}
}

/* ---------- Temple office: wp-admin screen ---------- */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'padmalaya', __( 'Prasad Orders', 'padmalaya-core' ), __( 'Prasad Orders', 'padmalaya-core' ), 'pdm_manage_prasad', 'pdm-prasad', 'pdm_render_prasad_page' );
	},
	21
);

function pdm_render_prasad_page(): void {
	if ( ! current_user_can( 'pdm_manage_prasad' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$view = 'post' === ( $_GET['view'] ?? '' ) ? 'post' : 'pickup';
	$date = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) ) ) ?: wp_date( 'Y-m-d' );
	// phpcs:enable
	$base    = admin_url( 'admin.php?page=pdm-prasad' );
	$pending = array_map( 'pdm_prasad_row', pdm_prasad_orders( array( '_pdm_fulfil' => 'post' ), array( 'processing' ) ) );
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Prasad Orders', 'padmalaya-core' ),
			'प्रसाद',
			'post' === $view
				? __( 'Parcels to pack and post. Add the tracking number when you mark one posted; the devotee is emailed.', 'padmalaya-core' )
				/* translators: %s: date */
				: sprintf( __( 'Prasad to prepare and hand over on %s. Devotees show their receipt number at the counter.', 'padmalaya-core' ), pdm_format_ymd( $date ) ),
			'<button type="button" class="button" onclick="window.print()"><span class="dashicons dashicons-printer" aria-hidden="true"></span>' . esc_html__( 'Print list', 'padmalaya-core' ) . '</button>'
		);
		?>
		<nav class="pdm-tabs pdm-no-print" aria-label="<?php esc_attr_e( 'Prasad orders', 'padmalaya-core' ); ?>">
			<a class="<?php echo 'pickup' === $view ? 'is-current' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><span class="dashicons dashicons-store" aria-hidden="true"></span><?php esc_html_e( 'Collect at the temple', 'padmalaya-core' ); ?></a>
			<a class="<?php echo 'post' === $view ? 'is-current' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', 'post', $base ) ); ?>"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><?php esc_html_e( 'Send by post', 'padmalaya-core' ); ?> <span class="pdm-count"><?php echo (int) count( $pending ); ?></span></a>
		</nav>
		<?php
		if ( 'post' === $view ) {
			pdm_render_prasad_post_view( $pending );
		} else {
			pdm_render_prasad_pickup_view( $date, $base );
		}
		?>
	</div>
	<?php
}

/** "2 × Modak" chips for an order's items. */
function pdm_prasad_items_html( array $row ): string {
	return implode( '', array_map( static fn( $l ) => '<span class="pdm-qty"><b>' . (int) $l['qty'] . ' ×</b> ' . esc_html( $l['name'] ) . '</span>', $row['items'] ) );
}

/** "To prepare" / "To pack" totals. */
function pdm_prasad_kitchen_html( array $totals ): string {
	$html = '<div class="pdm-kitchen">';
	foreach ( $totals as $name => $qty ) {
		$html .= '<div class="pdm-kitchen__item"><span class="pdm-kitchen__qty">' . (int) $qty . '</span><span class="pdm-kitchen__name">' . esc_html( (string) $name ) . '</span></div>';
	}
	return $html . '</div>';
}

function pdm_prasad_devotee_html( array $row ): string {
	$html = '<span class="pdm-strong">' . esc_html( $row['devotee'] ) . '</span>';
	if ( $row['phone'] ) {
		$html .= '<span class="pdm-sub"><a class="pdm-tel" href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $row['phone'] ) ) . '"><span class="dashicons dashicons-phone" aria-hidden="true"></span>' . esc_html( $row['phone'] ) . '</a></span>';
	}
	return $html;
}

function pdm_prasad_done_form( array $row, string $redirect, bool $with_tracking = false ): string {
	ob_start();
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pdm-inline-form">
		<?php wp_nonce_field( 'pdm_prasad_done_' . $row['order_id'] ); ?>
		<input type="hidden" name="action" value="pdm_prasad_done">
		<input type="hidden" name="order_id" value="<?php echo (int) $row['order_id']; ?>">
		<input type="hidden" name="done" value="<?php echo $row['done'] ? '0' : '1'; ?>">
		<input type="hidden" name="redirect" value="<?php echo esc_attr( $redirect ); ?>">
		<?php if ( $with_tracking && ! $row['done'] ) : ?>
			<input type="text" name="tracking" placeholder="<?php esc_attr_e( 'Tracking number (optional)', 'padmalaya-core' ); ?>" style="width:13em">
		<?php endif; ?>
		<?php if ( $row['done'] ) : ?>
			<?php echo 'post' === $row['fulfil'] ? pdm_admin_pill( __( 'Posted', 'padmalaya-core' ), 'green', 'yes' ) : pdm_admin_pill( __( 'Handed over', 'padmalaya-core' ), 'green', 'yes' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<button class="button button-small"><?php esc_html_e( 'Undo', 'padmalaya-core' ); ?></button>
		<?php else : ?>
			<button class="button button-small button-primary"><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html( 'post' === $row['fulfil'] ? __( 'Mark posted', 'padmalaya-core' ) : __( 'Mark handed over', 'padmalaya-core' ) ); ?></button>
		<?php endif; ?>
	</form>
	<?php
	return (string) ob_get_clean();
}

function pdm_render_prasad_pickup_view( string $date, string $base ): void {
	$rows   = array_map( 'pdm_prasad_row', pdm_prasad_pickups( $date ) );
	$totals = pdm_prasad_totals( $rows );
	$day    = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	$self   = add_query_arg( 'date', $date, $base );
	$done   = count( array_filter( array_column( $rows, 'done' ) ) );
	$counts = array();
	$today  = current_datetime()->setTime( 0, 0 );
	for ( $i = 0; $i < 7; $i++ ) {
		$ymd            = $today->modify( "+{$i} days" )->format( 'Y-m-d' );
		$counts[ $ymd ] = count( pdm_prasad_pickups( $ymd ) );
	}
	echo pdm_admin_days( $counts, $date, $base ); // phpcs:ignore WordPress.Security.EscapeOutput
	?>
	<div class="pdm-panel pdm-filters pdm-no-print">
		<form class="pdm-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="pdm-prasad">
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '-1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Previous day', 'padmalaya-core' ); ?></a>
			<input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" aria-label="<?php esc_attr_e( 'Date', 'padmalaya-core' ); ?>">
			<button class="button"><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '+1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><?php esc_html_e( 'Next day', 'padmalaya-core' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>
		</form>
	</div>

	<?php if ( $rows ) : ?>
		<div class="pdm-stats">
			<?php
			echo pdm_admin_stat( (string) count( $rows ), __( 'Orders to collect', 'padmalaya-core' ), 'store', 'saffron' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( $done . ' / ' . count( $rows ), __( 'Handed over', 'padmalaya-core' ), 'yes-alt', $done === count( $rows ) ? 'green' : 'grey' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( (string) array_sum( $totals ), __( 'Items in all', 'padmalaya-core' ), 'carrot', 'gold' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
		<section class="pdm-panel">
			<div class="pdm-panel__head"><span class="dashicons dashicons-carrot" aria-hidden="true"></span><h2><?php esc_html_e( 'To prepare', 'padmalaya-core' ); ?></h2><p><?php esc_html_e( 'for the kitchen', 'padmalaya-core' ); ?></p></div>
			<?php echo pdm_prasad_kitchen_html( $totals ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</section>
	<?php endif; ?>

	<section class="pdm-panel pdm-panel--flush">
		<div class="pdm-panel__head"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><h2><?php echo esc_html( pdm_format_ymd( $date ) ); ?></h2></div>
		<?php if ( ! $rows ) : ?>
			<?php echo pdm_admin_empty( __( 'No prasad is due for collection on this day.', 'padmalaya-core' ), 'store' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php else : ?>
			<div class="pdm-table-wrap">
				<table class="pdm-table">
					<thead><tr>
						<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Devotee', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Prasad', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Message', 'padmalaya-core' ); ?></th>
						<th class="pdm-actions pdm-no-print"><?php esc_html_e( 'Handed over', 'padmalaya-core' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr class="<?php echo $r['done'] ? 'is-done' : ''; ?>">
							<td><span class="pdm-receipt">#<?php echo esc_html( $r['receipt'] ); ?></span></td>
							<td><?php echo pdm_prasad_devotee_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td class="pdm-strike"><?php echo pdm_prasad_items_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td><?php echo esc_html( $r['note'] ); ?></td>
							<td class="pdm-actions pdm-no-print"><?php echo pdm_prasad_done_form( $r, $self ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

function pdm_render_prasad_post_view( array $pending ): void {
	$sent = array_map( 'pdm_prasad_row', pdm_prasad_orders( array( '_pdm_fulfil' => 'post' ), array( 'completed' ), true, 30 ) );
	$self = admin_url( 'admin.php?page=pdm-prasad&view=post' );
	?>
	<?php if ( $pending ) : ?>
		<section class="pdm-panel">
			<div class="pdm-panel__head"><span class="dashicons dashicons-archive" aria-hidden="true"></span><h2><?php esc_html_e( 'To pack', 'padmalaya-core' ); ?></h2><p><?php esc_html_e( 'across all waiting parcels', 'padmalaya-core' ); ?></p></div>
			<?php echo pdm_prasad_kitchen_html( pdm_prasad_totals( $pending ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</section>
	<?php endif; ?>

	<section class="pdm-panel pdm-panel--flush">
		<div class="pdm-panel__head"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><h2><?php esc_html_e( 'Waiting to be posted', 'padmalaya-core' ); ?></h2><span class="pdm-count"><?php echo (int) count( $pending ); ?></span></div>
		<?php if ( ! $pending ) : ?>
			<?php echo pdm_admin_empty( __( 'Nothing is waiting to be posted.', 'padmalaya-core' ), 'yes-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php else : ?>
			<div class="pdm-table-wrap">
				<table class="pdm-table">
					<thead><tr>
						<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Devotee', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Address', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Prasad', 'padmalaya-core' ); ?></th>
						<th class="pdm-actions pdm-no-print"></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $pending as $r ) : ?>
						<tr>
							<td><span class="pdm-receipt">#<?php echo esc_html( $r['receipt'] ); ?></span><span class="pdm-sub"><?php echo esc_html( $r['ordered'] ? wp_date( 'j M Y', strtotime( $r['ordered'] ) ) : '' ); ?></span></td>
							<td><?php echo pdm_prasad_devotee_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td style="max-width:260px"><?php echo esc_html( $r['address'] ); ?></td>
							<td><?php echo pdm_prasad_items_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td class="pdm-actions pdm-no-print"><?php echo pdm_prasad_done_form( $r, $self, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="pdm-panel pdm-panel--flush pdm-no-print">
		<div class="pdm-panel__head"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><h2><?php esc_html_e( 'Recently posted', 'padmalaya-core' ); ?></h2></div>
		<?php if ( ! $sent ) : ?>
			<?php echo pdm_admin_empty( __( 'Nothing has been posted yet.', 'padmalaya-core' ), 'email-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php else : ?>
			<div class="pdm-table-wrap">
				<table class="pdm-table">
					<thead><tr>
						<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Devotee', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Prasad', 'padmalaya-core' ); ?></th>
						<th><?php esc_html_e( 'Tracking', 'padmalaya-core' ); ?></th>
						<th class="pdm-actions"></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $sent as $r ) : ?>
						<tr class="is-done">
							<td><span class="pdm-receipt">#<?php echo esc_html( $r['receipt'] ); ?></span><span class="pdm-sub"><?php echo esc_html( $r['done_at'] ? wp_date( 'j M Y', strtotime( $r['done_at'] ) ) : '' ); ?></span></td>
							<td><?php echo pdm_prasad_devotee_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="pdm-sub"><?php echo esc_html( $r['address'] ); ?></span></td>
							<td><?php echo pdm_prasad_items_html( $r ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
							<td><?php echo $r['tracking'] ? '<code>' . esc_html( $r['tracking'] ) . '</code>' : '–'; ?></td>
							<td class="pdm-actions"><?php echo pdm_prasad_done_form( $r, $self ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
	<?php
}

add_action(
	'admin_post_pdm_prasad_done',
	static function () {
		$order_id = absint( $_POST['order_id'] ?? 0 );
		if ( ! current_user_can( 'pdm_manage_prasad' ) || ! check_admin_referer( 'pdm_prasad_done_' . $order_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		$order = wc_get_order( $order_id );
		if ( $order && pdm_prasad_order_info( $order ) && in_array( $order->get_status(), PDM_PAID_STATUSES, true ) ) {
			pdm_prasad_set_done( $order, ! empty( $_POST['done'] ), sanitize_text_field( wp_unslash( $_POST['tracking'] ?? '' ) ) );
		}
		$redirect = esc_url_raw( wp_unslash( $_POST['redirect'] ?? '' ) );
		wp_safe_redirect( $redirect && str_starts_with( $redirect, admin_url() ) ? $redirect : admin_url( 'admin.php?page=pdm-prasad' ) );
		exit;
	}
);

/* ---------- Settings (shown on the Seva Settings screen) ---------- */

add_action(
	'admin_init',
	static function () {
		register_setting(
			'pdm_prasad_settings',
			'pdm_prasad',
			array(
				'sanitize_callback' => static function ( $input ) {
					$input = is_array( $input ) ? $input : array();
					return array(
						'post'          => empty( $input['post'] ) ? 0 : 1,
						'fee'           => absint( $input['fee'] ?? 0 ),
						'dispatch_days' => max( 1, absint( $input['dispatch_days'] ?? 3 ) ),
					);
				},
			)
		);
	}
);
add_filter( 'option_page_capability_pdm_prasad_settings', static fn() => PDM_ADMIN_CAP );

function pdm_render_prasad_settings(): void {
	$s = pdm_prasad_settings();
	?>
	<section class="pdm-panel">
		<div class="pdm-panel__head"><span class="dashicons dashicons-carrot" aria-hidden="true"></span><h2><?php esc_html_e( 'Prasad', 'padmalaya-core' ); ?></h2></div>
		<p class="pdm-panel__intro">
			<?php
			printf(
				/* translators: %s: link to WooCommerce products */
				esc_html__( 'Prasad items and their prices are managed under %s: choose "Prasad" in the "Padmalaya seva" box.', 'padmalaya-core' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Products', 'padmalaya-core' ) . '</a>'
			);
			?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'pdm_prasad_settings' ); ?>
			<div class="pdm-field">
				<label class="pdm-check">
					<input type="checkbox" name="pdm_prasad[post]" value="1" <?php checked( $s['post'] ); ?>>
					<span><strong><?php esc_html_e( 'Prasad by post', 'padmalaya-core' ); ?></strong><?php esc_html_e( 'Devotees can ask for prasad to be sent by post anywhere in India. Items made fresh can always only be collected.', 'padmalaya-core' ); ?></span>
				</label>
			</div>
			<div class="pdm-pair">
				<div class="pdm-field">
					<label for="pdm_prasad_fee"><?php esc_html_e( 'Delivery charge per order (₹)', 'padmalaya-core' ); ?></label>
					<input type="number" min="0" id="pdm_prasad_fee" name="pdm_prasad[fee]" value="<?php echo esc_attr( $s['fee'] ); ?>">
				</div>
				<div class="pdm-field">
					<label for="pdm_prasad_days"><?php esc_html_e( 'Posted within (days)', 'padmalaya-core' ); ?></label>
					<input type="number" min="1" id="pdm_prasad_days" name="pdm_prasad[dispatch_days]" value="<?php echo esc_attr( $s['dispatch_days'] ); ?>">
				</div>
			</div>
			<p class="description" style="margin:-6px 0 14px"><?php esc_html_e( 'Both are shown to devotees when they order.', 'padmalaya-core' ); ?></p>
			<?php submit_button( __( 'Save prasad settings', 'padmalaya-core' ), 'primary', 'submit', false ); ?>
		</form>
	</section>
	<?php
}
