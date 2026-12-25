<?php
/**
 * REST API for the Padmalaya app: /wp-json/padmalaya/v1/…
 *
 * Devotees (no sign-in):
 *   GET  /app                    timings, today's darshan, next aarti and Sankashti, live darshan,
 *                                donation settings and the pages the app shows
 *   GET  /festivals              upcoming Sankashti and festivals
 *   GET  /poojas                 poojas that can be booked
 *   GET  /poojas/{id}/dates      which dates are open for one pooja
 *   GET  /prasad                 prasad items, collection days and postage
 *   POST /seva/order             place a donation, pooja booking or prasad order (returns the Razorpay order)
 *   POST /seva/confirm           confirm the Razorpay payment (signature checked here)
 *   GET  /seva/receipt           a receipt, with the order key as proof
 *   GET  /volunteer              the volunteer form's choices; POST /volunteer signs up
 *
 * Temple office (signs in with the website account; the app receives an
 * application password and sends it as HTTP Basic auth from then on):
 *   POST /auth/login, GET /auth/me, POST /auth/logout
 *   GET  /staff/bookings, POST /staff/bookings/{item}     pooja list, mark done
 *   GET  /staff/donations                                  donations report
 *   GET  /staff/prasad, POST /staff/prasad/{order}         collection list and parcels, handed over / posted
 *   GET  /staff/volunteers, POST /staff/volunteers/{id}    volunteers, status and office note
 *   GET|POST /staff/timings                                darshan and aarti timings
 *   GET|POST /staff/festivals, POST|DELETE /staff/festivals/{id}
 *
 * Every staff route checks the same capability as its wp-admin screen.
 * Text comes back in the language asked for (?lang=mr or en); dates and
 * times are ISO (Y-m-d, H:i, India time) for the app to format.
 */

defined( 'ABSPATH' ) || exit;

const PDM_API_NS = 'padmalaya/v1';

add_action( 'rest_api_init', 'pdm_api_routes' );

function pdm_api_routes(): void {
	$public  = '__return_true';
	$lang    = array(
		'lang' => array(
			'type'    => 'string',
			'enum'    => array( 'en', 'mr' ),
			'default' => 'en',
		),
	);
	$staff   = static fn( string $cap ) => static fn() => current_user_can( $cap );
	$item_id = array(
		'id' => array(
			'type'     => 'integer',
			'required' => true,
		),
	);

	$routes = array(
		'/app'                          => array( 'GET', 'pdm_api_app', $public, $lang ),
		'/festivals'                    => array(
			'GET',
			'pdm_api_festivals',
			$public,
			$lang + array(
				'kind'  => array(
					'type'    => 'string',
					'enum'    => array( '', 'sankashti', 'festival' ),
					'default' => '',
				),
				'limit' => array(
					'type'    => 'integer',
					'default' => 60,
					'minimum' => 1,
					'maximum' => 200,
				),
			),
		),
		'/poojas'                       => array( 'GET', 'pdm_api_poojas', $public, $lang ),
		'/poojas/(?P<id>\d+)/dates'     => array( 'GET', 'pdm_api_pooja_dates', $public, $lang + $item_id ),
		'/prasad'                       => array( 'GET', 'pdm_api_prasad', $public, $lang ),
		'/volunteer'                    => array( 'GET,POST', 'pdm_api_volunteer', $public, $lang ),
		'/seva/order'                   => array( 'POST', 'pdm_api_order', $public, $lang ),
		'/seva/confirm'                 => array( 'POST', 'pdm_api_confirm', $public, $lang ),
		'/seva/receipt'                 => array( 'GET', 'pdm_api_receipt', $public, $lang ),
		'/auth/login'                   => array( 'POST', 'pdm_api_login', $public, array() ),
		'/auth/me'                      => array( 'GET', 'pdm_api_me', 'is_user_logged_in', array() ),
		'/auth/logout'                  => array( 'POST', 'pdm_api_logout', 'is_user_logged_in', array() ),
		'/staff/bookings'               => array( 'GET', 'pdm_api_staff_bookings', $staff( 'pdm_view_bookings' ), $lang ),
		'/staff/bookings/(?P<id>\d+)'   => array( 'POST', 'pdm_api_staff_booking_done', $staff( 'pdm_view_bookings' ), $item_id ),
		'/staff/donations'              => array( 'GET', 'pdm_api_staff_donations', $staff( 'pdm_view_donations' ), $lang ),
		'/staff/prasad'                 => array( 'GET', 'pdm_api_staff_prasad', $staff( 'pdm_manage_prasad' ), $lang ),
		'/staff/prasad/(?P<id>\d+)'     => array( 'POST', 'pdm_api_staff_prasad_done', $staff( 'pdm_manage_prasad' ), $lang + $item_id ),
		'/staff/volunteers'             => array( 'GET', 'pdm_api_staff_volunteers', $staff( PDM_VOLUNTEER_CAP ), $lang ),
		'/staff/volunteers/(?P<id>\d+)' => array( 'POST', 'pdm_api_staff_volunteer', $staff( PDM_VOLUNTEER_CAP ), $lang + $item_id ),
		'/staff/timings'                => array( 'GET,POST', 'pdm_api_staff_timings', $staff( PDM_ADMIN_CAP ), array() ),
		'/staff/festivals'              => array( 'GET,POST', 'pdm_api_staff_festivals', $staff( PDM_ADMIN_CAP ), $lang ),
		'/staff/festivals/(?P<id>\d+)'  => array( 'POST,DELETE', 'pdm_api_staff_festival', $staff( PDM_ADMIN_CAP ), $lang + $item_id ),
	);

	foreach ( $routes as $route => [ $methods, $callback, $permission, $args ] ) {
		register_rest_route(
			PDM_API_NS,
			$route,
			array(
				'methods'             => $methods,
				'callback'            => $callback,
				'permission_callback' => $permission,
				'args'                => $args,
			)
		);
	}
}

/* ---------- Helpers ---------- */

function pdm_api_lang( WP_REST_Request $r ): string {
	$lang = 'mr' === $r->get_param( 'lang' ) ? 'mr' : 'en';
	pdm_force_lang( $lang ); // Seva and prasad names, purposes and WooCommerce wording follow the app's language.
	if ( 'mr' === $lang ) {
		// Plugin messages (validation errors) in Marathi, whatever the site locale.
		unload_textdomain( 'padmalaya-core' );
		load_textdomain( 'padmalaya-core', PDM_CORE_DIR . 'languages/padmalaya-core-mr.mo', 'mr' );
	}
	return $lang;
}

/** Stored English text in the requested language (the Marathi comes from the TranslatePress dictionary). */
function pdm_api_t( string $english, string $lang ): string {
	if ( 'mr' !== $lang || '' === $english ) {
		return $english;
	}
	// The dictionary holds text as the site printed it: HTML-escaped, with curly quotes.
	foreach ( array_unique( array( $english, esc_html( $english ), wptexturize( $english ), wptexturize( esc_html( $english ) ) ) ) as $form ) {
		$mr = pdm_dictionary_mr( $form );
		if ( $mr !== $form ) {
			return html_entity_decode( $mr, ENT_QUOTES, 'UTF-8' );
		}
	}
	return $english;
}

function pdm_api_error( string $code, string $message, int $status, array $extra = array() ): WP_Error {
	return new WP_Error( $code, $message, array( 'status' => $status ) + $extra );
}

/** At most $max calls per $window seconds from one IP address. */
function pdm_api_throttle( string $bucket, int $max, int $window ): bool {
	$key = 'pdm_rl_' . $bucket . '_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $key, $n + 1, $window );
	return true;
}

function pdm_api_festival( array $f, string $lang ): array {
	return array(
		'id'         => $f['id'],
		'title'      => pdm_api_t( html_entity_decode( $f['title'], ENT_QUOTES, 'UTF-8' ), $lang ),
		'title_en'   => html_entity_decode( $f['title'], ENT_QUOTES, 'UTF-8' ),
		'excerpt'    => pdm_api_t( $f['excerpt'], $lang ),
		'excerpt_en' => $f['excerpt'],
		'date'       => $f['date'],
		'kind'       => $f['kind'],
		'is_angarki' => (bool) $f['is_angarki'],
		'moonrise'   => $f['moonrise'],
		'url'        => $f['url'],
	);
}

/** A page of the website for the app's built-in browser, without the site's header and footer. */
function pdm_api_page_url( string $path, string $lang ): string {
	$path = trim( $path, '/' );
	$path = 'mr' === $lang ? 'mr/' . $path : $path;
	return add_query_arg( 'pdm_app', '1', trailingslashit( home_url( '/' . $path ) ) );
}

/** 'razorpay' when keys are set, 'test' on a local copy without keys, otherwise 'none'. */
function pdm_api_payment_mode(): string {
	$rzp = (array) get_option( 'woocommerce_razorpay_settings', array() );
	if ( 'yes' === ( $rzp['enabled'] ?? 'no' ) && ! empty( $rzp['key_id'] ) && ! empty( $rzp['key_secret'] ) ) {
		return 'razorpay';
	}
	return in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ? 'test' : 'none';
}

function pdm_api_seva_ready(): bool {
	return class_exists( 'WooCommerce' ) && function_exists( 'pdm_parse_seva_request' );
}

/* ---------- Devotees ---------- */

function pdm_api_app( WP_REST_Request $r ): WP_REST_Response {
	$lang    = pdm_api_lang( $r );
	$t       = pdm_get_timings();
	$state   = pdm_darshan_state( $t );
	$next_i  = pdm_next_aarti_index( $t['aartis'] );
	$aartis  = array_map(
		static fn( $a ) => array(
			'name' => pdm_api_t( $a['name'], $lang ),
			'time' => $a['time'],
		),
		$t['aartis']
	);
	$fest    = static fn( array $list ) => $list ? pdm_api_festival( $list[0], $lang ) : null;
	$angarki = null;
	foreach ( pdm_upcoming_festivals( 30, 'sankashti' ) as $f ) {
		if ( $f['is_angarki'] ) {
			$angarki = pdm_api_festival( $f, $lang );
			break;
		}
	}
	$live  = pdm_get_live();
	$embed = '';
	if ( $live['video'] ) {
		$embed = 'https://www.youtube-nocookie.com/embed/' . $live['video'];
	} elseif ( $live['channel'] ) {
		$embed = 'https://www.youtube.com/embed/live_stream?channel=' . $live['channel'];
	}
	$seva = function_exists( 'pdm_seva_settings' ) ? pdm_seva_settings() : null;

	return rest_ensure_response(
		array(
			'site'           => array(
				'name'     => pdm_api_t( get_bloginfo( 'name' ), $lang ),
				'url'      => home_url( '/' ),
				'demo'     => pdm_demo_mode_enabled(),
				'payments' => pdm_api_seva_ready() ? pdm_api_payment_mode() : 'none',
			),
			'now'            => current_datetime()->format( DATE_ATOM ),
			'timings'        => array(
				'open'   => $t['open'],
				'close'  => $t['close'],
				'note'   => pdm_api_t( (string) $t['note'], $lang ),
				'aartis' => $aartis,
			),
			'today'          => array(
				'date'       => wp_date( 'Y-m-d' ),
				'state'      => $state,
				'next_aarti' => null === $next_i ? null : $aartis[ $next_i ],
			),
			'next_sankashti' => $fest( pdm_upcoming_festivals( 1, 'sankashti' ) ),
			'next_angarki'   => $angarki,
			'upcoming'       => array_map( static fn( $f ) => pdm_api_festival( $f, $lang ), pdm_upcoming_festivals( 4 ) ),
			'live'           => array(
				'embed_url' => $embed,
				'watch_url' => $live['video'] ? 'https://www.youtube.com/watch?v=' . $live['video'] : ( $live['channel'] ? 'https://www.youtube.com/channel/' . $live['channel'] . '/live' : '' ),
			),
			'seva'           => $seva ? array(
				'amounts'  => $seva['amounts'],
				'min'      => $seva['min'],
				'max'      => PDM_DONATION_MAX,
				'purposes' => array_map(
					static fn( $p ) => array(
						'value' => $p,
						'label' => pdm_api_t( $p, $lang ),
					),
					$seva['purposes']
				),
			) : null,
			'pages'          => array(
				'history' => pdm_api_page_url( 'history', $lang ),
				'visit'   => pdm_api_page_url( 'visit', $lang ),
				'darshan' => pdm_api_page_url( 'darshan', $lang ),
				'gallery' => pdm_api_page_url( 'gallery', $lang ),
				'news'    => pdm_api_page_url( 'news', $lang ),
				'privacy' => pdm_api_page_url( 'privacy-policy', $lang ),
			),
			'calendar_feed'  => add_query_arg(
				array(
					'padmalaya_ics' => 1,
					'lang'          => $lang,
				),
				home_url( '/' )
			),
			'mantra'         => array(
				'url'   => get_theme_file_uri( 'assets/audio/mantra.mp3' ),
				'title' => 'ॐ गं गणपतये नमः',
			),
		)
	);
}

function pdm_api_festivals( WP_REST_Request $r ): WP_REST_Response {
	$lang = pdm_api_lang( $r );
	$list = pdm_upcoming_festivals( (int) $r['limit'], (string) $r['kind'] );
	return rest_ensure_response( array_map( static fn( $f ) => pdm_api_festival( $f, $lang ), $list ) );
}

function pdm_api_poojas( WP_REST_Request $r ) {
	if ( ! pdm_api_seva_ready() ) {
		return rest_ensure_response( array() );
	}
	$lang = pdm_api_lang( $r );
	$out  = array();
	foreach ( pdm_pooja_products() as $p ) {
		$config = pdm_pooja_config( $p );
		$image  = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' ) : '';
		$out[]  = array(
			'id'          => $p->get_id(),
			'name'        => 'mr' === $lang && $config['mr'] ? $config['mr'] : $p->get_name(),
			'name_en'     => $p->get_name(),
			'name_mr'     => $config['mr'],
			'price'       => (float) $p->get_price(),
			'description' => pdm_api_t( wp_strip_all_tags( $p->get_short_description() ?: $p->get_description() ), $lang ),
			'days'        => $config['days'],
			'daily_limit' => $config['limit'],
			'image'       => $image ?: '',
		);
	}
	return rest_ensure_response( $out );
}

/** Paid bookings of one pooja per date, from tomorrow: [ 'Y-m-d' => count ]. */
function pdm_api_booked_counts( int $product_id ): array {
	global $wpdb;
	$rows   = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT oi.order_item_id, oi.order_id, d.meta_value AS pdm_date
			FROM {$wpdb->prefix}woocommerce_order_items oi
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta d ON d.order_item_id = oi.order_item_id AND d.meta_key = '_pdm_date' AND d.meta_value >= %s
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta p ON p.order_item_id = oi.order_item_id AND p.meta_key = '_product_id' AND p.meta_value = %s",
			pdm_tomorrow(),
			(string) $product_id
		)
	);
	$counts = array();
	foreach ( $rows as $row ) {
		$order = wc_get_order( (int) $row->order_id );
		if ( $order && in_array( $order->get_status(), PDM_PAID_STATUSES, true ) ) {
			$counts[ $row->pdm_date ] = ( $counts[ $row->pdm_date ] ?? 0 ) + 1;
		}
	}
	return $counts;
}

function pdm_api_pooja_dates( WP_REST_Request $r ) {
	$lang    = pdm_api_lang( $r );
	$product = pdm_api_seva_ready() ? wc_get_product( (int) $r['id'] ) : null;
	if ( ! $product || 'pooja' !== pdm_product_kind( $product ) ) {
		return pdm_api_error( 'not_found', __( 'This pooja is not available.', 'padmalaya-core' ), 404 );
	}
	$config = pdm_pooja_config( $product );
	$counts = pdm_api_booked_counts( $product->get_id() );
	$left   = static fn( string $ymd ) => $config['limit'] > 0 ? max( 0, $config['limit'] - ( $counts[ $ymd ] ?? 0 ) ) : null;

	if ( 'sankashti' === $config['days'] ) {
		$dates = array();
		foreach ( pdm_upcoming_festivals( 30, 'sankashti' ) as $f ) {
			if ( $f['date'] >= pdm_tomorrow() && $f['date'] <= pdm_last_booking_day() ) {
				$dates[] = array(
					'date'       => $f['date'],
					'left'       => $left( $f['date'] ),
					'is_angarki' => (bool) $f['is_angarki'],
					'moonrise'   => $f['moonrise'],
					'title'      => pdm_api_t( html_entity_decode( $f['title'], ENT_QUOTES, 'UTF-8' ), $lang ),
				);
			}
		}
		return rest_ensure_response(
			array(
				'days'  => 'sankashti',
				'dates' => $dates,
			)
		);
	}

	$full = array();
	if ( $config['limit'] > 0 ) {
		foreach ( $counts as $ymd => $n ) {
			if ( $n >= $config['limit'] ) {
				$full[] = $ymd;
			}
		}
		sort( $full );
	}
	return rest_ensure_response(
		array(
			'days'        => 'any',
			'from'        => pdm_tomorrow(),
			'to'          => pdm_last_booking_day(),
			'daily_limit' => $config['limit'],
			'full'        => $full,
		)
	);
}

function pdm_api_prasad( WP_REST_Request $r ) {
	$lang = pdm_api_lang( $r );
	if ( ! pdm_api_seva_ready() || ! function_exists( 'pdm_prasad_products' ) ) {
		return rest_ensure_response( array( 'items' => array() ) );
	}
	$s     = pdm_prasad_settings();
	$items = array();
	foreach ( pdm_prasad_products() as $p ) {
		$mr      = (string) $p->get_meta( '_pdm_mr_name' );
		$image   = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' ) : '';
		$items[] = array(
			'id'          => $p->get_id(),
			'name'        => 'mr' === $lang && $mr ? $mr : $p->get_name(),
			'name_en'     => $p->get_name(),
			'name_mr'     => $mr,
			'price'       => (float) $p->get_price(),
			'description' => pdm_api_t( wp_strip_all_tags( $p->get_short_description() ?: $p->get_description() ), $lang ),
			'postable'    => pdm_prasad_postable( $p ),
			'available'   => $p->is_in_stock(),
			'image'       => $image ?: '',
		);
	}
	$states = array();
	foreach ( (array) WC()->countries->get_states( 'IN' ) as $code => $name ) {
		$states[] = array(
			'code' => $code,
			'name' => html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ),
		);
	}
	return rest_ensure_response(
		array(
			'items'   => $items,
			'max_qty' => PDM_PRASAD_MAX_QTY,
			'pickup'  => array(
				'from' => pdm_tomorrow(),
				'to'   => pdm_prasad_last_day(),
				'note' => __( 'Show your receipt number at the prasad counter in the temple.', 'padmalaya-core' ),
			),
			'post'    => array(
				'enabled'       => $s['post'],
				'fee'           => $s['fee'],
				'dispatch_days' => $s['dispatch_days'],
				'states'        => $states,
			),
		)
	);
}

/** GET: the choices for the volunteer form. POST: sign up. */
function pdm_api_volunteer( WP_REST_Request $r ) {
	$lang    = pdm_api_lang( $r );
	$options = static function ( array $all ) {
		$out = array();
		foreach ( $all as $key => $label ) {
			$out[] = array(
				'key'   => $key,
				'label' => $label,
			);
		}
		return $out;
	};
	if ( 'POST' !== $r->get_method() ) {
		return rest_ensure_response(
			array(
				'interests'    => $options( pdm_volunteer_interests() ),
				'availability' => $options( pdm_volunteer_availability() ),
			)
		);
	}
	$parsed = pdm_volunteer_parse( (array) ( $r->get_json_params() ?: $r->get_body_params() ) );
	if ( $parsed['errors'] ) {
		return pdm_api_error( 'invalid', implode( ' ', $parsed['errors'] ), 400, array( 'errors' => $parsed['errors'] ) );
	}
	if ( ! pdm_api_throttle( 'volunteer', 5, HOUR_IN_SECONDS ) ) {
		return pdm_api_error( 'too_many', __( 'Too many attempts. Please wait a few minutes and try again.', 'padmalaya-core' ), 429 );
	}
	pdm_volunteer_save( $parsed['data'], 'app', $lang );
	return rest_ensure_response(
		array(
			'ok'      => true,
			'title'   => __( 'Thank you for offering your seva!', 'padmalaya-core' ),
			'message' => __( 'The temple office will call you before the next festival to plan your seva. Ganpati Bappa Morya!', 'padmalaya-core' ),
		)
	);
}

/** POST /seva/order: validate exactly like the website's forms, then create a pending order. */
function pdm_api_order( WP_REST_Request $r ) {
	$lang = pdm_api_lang( $r );
	if ( ! pdm_api_seva_ready() ) {
		return pdm_api_error( 'unavailable', __( 'Online seva is not available right now.', 'padmalaya-core' ), 503 );
	}
	$mode = pdm_api_payment_mode();
	if ( 'none' === $mode ) {
		return pdm_api_error( 'payments_off', __( 'Online payments are not set up yet. Please give your offering at the temple office.', 'padmalaya-core' ), 503 );
	}
	if ( ! pdm_api_throttle( 'order', 15, 10 * MINUTE_IN_SECONDS ) ) {
		return pdm_api_error( 'too_many', __( 'Too many attempts. Please wait a few minutes and try again.', 'padmalaya-core' ), 429 );
	}

	$type = in_array( $r['type'], array( 'pooja', 'prasad' ), true ) ? (string) $r['type'] : 'donation';

	// Devotee details (the website's checkout asks for the same).
	$devotee = array(
		'first_name' => sanitize_text_field( (string) $r['first_name'] ),
		'last_name'  => sanitize_text_field( (string) $r['last_name'] ),
		'phone'      => preg_replace( '/[^0-9+ ]/', '', (string) $r['phone'] ),
		'email'      => sanitize_email( (string) $r['email'] ),
		'city'       => sanitize_text_field( (string) $r['city'] ),
		'country'    => 'IN',
	);
	$errors  = array();
	if ( '' === $devotee['first_name'] ) {
		$errors[] = __( 'Please enter your name.', 'padmalaya-core' );
	}
	if ( strlen( preg_replace( '/\D/', '', $devotee['phone'] ) ) < 10 ) {
		$errors[] = __( 'Please enter a 10-digit mobile number.', 'padmalaya-core' );
	}
	if ( '' !== (string) $r['email'] && ! is_email( $devotee['email'] ) ) {
		$errors[] = __( 'Please check your email address.', 'padmalaya-core' );
	}

	// What is being offered: [ product, quantity, line total, seva details ] per order line.
	$lines = array();
	$fee   = 0.0;
	if ( 'prasad' === $type ) {
		$qty = array();
		foreach ( (array) $r['items'] as $line ) {
			if ( is_array( $line ) ) {
				$qty[ absint( $line['id'] ?? 0 ) ] = absint( $line['qty'] ?? 0 );
			}
		}
		$parsed = pdm_prasad_parse( $qty, (string) $r['fulfil'], (string) $r['date'] );
		$errors = array_merge( $errors, $parsed['errors'] );
		foreach ( $parsed['lines'] as $line ) {
			$lines[] = array( $line['product'], $line['qty'], (float) $line['product']->get_price() * $line['qty'], $parsed['data'] );
		}
		$fee = $parsed['fee'];
		if ( 'post' === $parsed['data']['fulfil'] ) {
			$errors = array_merge( $errors, pdm_api_delivery_address( $r, $devotee ) );
		}
	} else {
		$product = 'pooja' === $type ? wc_get_product( absint( $r['product_id'] ) ) : pdm_donation_product();
		if ( ! $product || pdm_product_kind( $product ) !== $type ) {
			return pdm_api_error( 'not_found', __( 'This seva is not available.', 'padmalaya-core' ), 404 );
		}
		// Reuse the website's validation by handing it the same form fields.
		$fields     = 'pooja' === $type
			? array(
				'pdm_date'    => (string) $r['date'],
				'pdm_names'   => (string) $r['names'],
				'pdm_gotra'   => (string) $r['gotra'],
				'pdm_sankalp' => (string) $r['sankalp'],
				'pdm_mode'    => 'absentia' === $r['mode'] ? 'absentia' : 'attend',
			)
			: array(
				'pdm_amount_other' => (string) absint( $r['amount'] ),
				'pdm_purpose'      => (string) $r['purpose'],
				'pdm_on_behalf'    => (string) $r['on_behalf'],
			);
		$saved_post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$_POST      = wp_slash( $fields );
		$parsed     = pdm_parse_seva_request( $type, $product->get_id() );
		$_POST      = $saved_post;
		$errors     = array_merge( $errors, $parsed['errors'] );
		$pdm        = $parsed['data'];
		$lines[]    = array( $product, 1, 'donation' === $type ? (float) ( $pdm['amount'] ?? 0 ) : (float) $product->get_price(), $pdm );
	}
	if ( $errors ) {
		return pdm_api_error( 'invalid', implode( ' ', $errors ), 400, array( 'errors' => $errors ) );
	}

	$order = wc_create_order(
		array(
			'customer_id' => 0,
			'created_via' => 'padmalaya-app',
		)
	);
	foreach ( $lines as [ $product, $qty, $line_total, $pdm ] ) {
		$item = new WC_Order_Item_Product();
		$item->set_product( $product );
		$item->set_quantity( $qty );
		$item->set_subtotal( $line_total );
		$item->set_total( $line_total );
		foreach ( pdm_seva_display_rows( $pdm ) as $label => $value ) {
			$item->add_meta_data( $label, $value, true );
		}
		pdm_add_seva_item_meta( $item, $pdm );
		$order->add_item( $item );
	}
	if ( $fee > 0 ) {
		$postage = new WC_Order_Item_Fee();
		$postage->set_name( __( 'Delivery by post', 'padmalaya-core' ) );
		$postage->set_amount( (string) $fee );
		$postage->set_total( (string) $fee );
		$postage->set_tax_status( 'none' );
		$order->add_item( $postage );
	}
	$order->set_address( $devotee, 'billing' );
	$order->set_customer_ip_address( WC_Geolocation::get_ip_address() );
	$order->set_customer_user_agent( 'Padmalaya app' );
	$order->update_meta_data( '_pdm_app_lang', $lang );
	if ( 'razorpay' === $mode ) {
		$order->set_payment_method( 'razorpay' );
		$order->set_payment_method_title( 'Razorpay (app)' );
	} else {
		$order->set_payment_method( 'pdm_app_test' );
		$order->set_payment_method_title( 'Test payment (local only)' );
	}
	$order->calculate_totals( false );
	$order->save();
	$amount = (float) $order->get_total();

	$out = array(
		'order_id'  => $order->get_id(),
		'order_key' => $order->get_order_key(),
		'number'    => $order->get_order_number(),
		'amount'    => $amount,
		'payment'   => $mode,
	);

	if ( 'razorpay' === $mode ) {
		$rzp      = (array) get_option( 'woocommerce_razorpay_settings', array() );
		$response = wp_remote_post(
			'https://api.razorpay.com/v1/orders',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $rzp['key_id'] . ':' . $rzp['key_secret'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'amount'          => (int) round( $amount * 100 ),
						'currency'        => 'INR',
						'receipt'         => (string) $order->get_order_number(),
						'payment_capture' => 1,
						'notes'           => array(
							'woocommerce_order_id' => (string) $order->get_id(),
							'source'               => 'padmalaya-app',
						),
					)
				),
			)
		);
		$body     = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( is_wp_error( $response ) || empty( $body['id'] ) ) {
			$order->update_status( 'failed', 'Razorpay order could not be created.' );
			return pdm_api_error( 'gateway', __( 'The payment service did not respond. Please try again.', 'padmalaya-core' ), 502 );
		}
		$order->update_meta_data( '_pdm_rzp_order_id', $body['id'] );
		$order->save();
		$out['razorpay'] = array(
			'key_id'      => $rzp['key_id'],
			'order_id'    => $body['id'],
			'amount'      => (int) round( $amount * 100 ),
			'currency'    => 'INR',
			'name'        => pdm_api_t( get_bloginfo( 'name' ), $lang ),
			'description' => pdm_api_order_description( $type, $lines, $lang ),
			'prefill'     => array(
				'name'    => trim( $devotee['first_name'] . ' ' . $devotee['last_name'] ),
				'contact' => $devotee['phone'],
				'email'   => $devotee['email'],
			),
		);
	}

	return rest_ensure_response( $out );
}

/** Checks the delivery address of a prasad order and adds it to $devotee; returns errors. */
function pdm_api_delivery_address( WP_REST_Request $r, array &$devotee ): array {
	$states  = (array) WC()->countries->get_states( 'IN' );
	$address = array(
		'address_1' => mb_substr( sanitize_text_field( (string) $r['address'] ), 0, 200 ),
		'state'     => strtoupper( sanitize_text_field( (string) $r['state'] ) ),
		'postcode'  => preg_replace( '/\D/', '', (string) $r['pincode'] ),
	);
	$errors  = array();
	if ( '' === $address['address_1'] ) {
		$errors[] = __( 'Please enter the delivery address.', 'padmalaya-core' );
	}
	if ( '' === $devotee['city'] ) {
		$errors[] = __( 'Please enter the town or city.', 'padmalaya-core' );
	}
	if ( ! isset( $states[ $address['state'] ] ) ) {
		$errors[] = __( 'Please choose the state.', 'padmalaya-core' );
	}
	if ( 6 !== strlen( $address['postcode'] ) ) {
		$errors[] = __( 'Please enter the 6-digit PIN code.', 'padmalaya-core' );
	}
	$devotee += $address;
	return $errors;
}

/** What the devotee sees in Razorpay's checkout. */
function pdm_api_order_description( string $type, array $lines, string $lang ): string {
	if ( 'prasad' === $type ) {
		return __( 'Prasad', 'padmalaya-core' );
	}
	$product = $lines[0][0];
	if ( 'pooja' === $type ) {
		$mr = pdm_pooja_config( $product )['mr'];
		return 'mr' === $lang && $mr ? $mr : $product->get_name();
	}
	return pdm_api_t( $product->get_name(), $lang );
}

function pdm_api_find_order( WP_REST_Request $r ): ?WC_Order {
	$order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $r['order_id'] ) ) : null;
	if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), (string) $r['order_key'] ) ) {
		return null;
	}
	return $order;
}

/** POST /seva/confirm: check Razorpay's signature, then mark the order paid. */
function pdm_api_confirm( WP_REST_Request $r ) {
	$lang  = pdm_api_lang( $r );
	$order = pdm_api_find_order( $r );
	if ( ! $order ) {
		return pdm_api_error( 'not_found', __( 'Receipt not found.', 'padmalaya-core' ), 404 );
	}
	if ( $order->is_paid() ) {
		return rest_ensure_response( pdm_api_receipt_data( $order, $lang ) );
	}

	if ( 'pdm_app_test' === $order->get_payment_method() ) {
		if ( 'test' !== pdm_api_payment_mode() ) {
			return pdm_api_error( 'payments_off', __( 'Test payments only work on a local copy of the site.', 'padmalaya-core' ), 403 );
		}
		$order->payment_complete( 'TEST-' . time() );
		$order->add_order_note( 'Test payment from the Padmalaya app (local site, no money taken).' );
		return rest_ensure_response( pdm_api_receipt_data( $order, $lang ) );
	}

	$rzp        = (array) get_option( 'woocommerce_razorpay_settings', array() );
	$rzp_order  = (string) $order->get_meta( '_pdm_rzp_order_id' );
	$payment_id = sanitize_text_field( (string) $r['razorpay_payment_id'] );
	$signature  = (string) $r['razorpay_signature'];
	$expected   = hash_hmac( 'sha256', $rzp_order . '|' . $payment_id, (string) ( $rzp['key_secret'] ?? '' ) );
	if ( '' === $rzp_order || '' === $payment_id || ! hash_equals( $expected, $signature ) || (string) $r['razorpay_order_id'] !== $rzp_order ) {
		$order->add_order_note( 'App payment confirmation failed: the Razorpay signature did not match.' );
		return pdm_api_error( 'signature', __( 'We could not confirm this payment. If money was taken, it will be refunded automatically; please contact the temple office.', 'padmalaya-core' ), 400 );
	}
	$order->payment_complete( $payment_id );
	$order->add_order_note( sprintf( 'Paid in the Padmalaya app. Razorpay payment %s.', $payment_id ) );
	return rest_ensure_response( pdm_api_receipt_data( $order, $lang ) );
}

function pdm_api_receipt( WP_REST_Request $r ) {
	$lang  = pdm_api_lang( $r );
	$order = pdm_api_find_order( $r );
	return $order ? rest_ensure_response( pdm_api_receipt_data( $order, $lang ) ) : pdm_api_error( 'not_found', __( 'Receipt not found.', 'padmalaya-core' ), 404 );
}

function pdm_api_receipt_data( WC_Order $order, string $lang ): array {
	$items = array();
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$product = $item->get_product();
		$type    = (string) $item->get_meta( '_pdm_type' );
		$name    = $item->get_name();
		if ( $product && in_array( $type, array( 'pooja', 'prasad' ), true ) && 'mr' === $lang && pdm_pooja_config( $product )['mr'] ) {
			$name = pdm_pooja_config( $product )['mr'];
		} elseif ( ! in_array( $type, array( 'pooja', 'prasad' ), true ) ) {
			$name = pdm_api_t( $name, $lang );
		}
		$items[] = array(
			'type'      => $type,
			'name'      => $name,
			'qty'       => (int) $item->get_quantity(),
			'amount'    => (float) $item->get_total(),
			'date'      => (string) $item->get_meta( '_pdm_date' ),
			'names'     => (string) $item->get_meta( '_pdm_names' ),
			'gotra'     => (string) $item->get_meta( '_pdm_gotra' ),
			'sankalp'   => (string) $item->get_meta( '_pdm_sankalp' ),
			'mode'      => (string) $item->get_meta( '_pdm_mode' ),
			'purpose'   => pdm_api_t( (string) $item->get_meta( '_pdm_purpose' ), $lang ),
			'on_behalf' => (string) $item->get_meta( '_pdm_on_behalf' ),
		);
	}
	foreach ( $order->get_fees() as $fee ) {
		$items[] = array(
			'type'   => 'fee',
			'name'   => $fee->get_name(),
			'qty'    => 1,
			'amount' => (float) $fee->get_total(),
		);
	}
	$prasad = function_exists( 'pdm_prasad_order_info' ) ? pdm_prasad_order_info( $order, $lang ) : null;
	if ( $prasad ) {
		$row    = pdm_prasad_row( $order, $lang );
		$prasad = array(
			'fulfil'   => $prasad['fulfil'],
			'pickup'   => $prasad['pickup'],
			'address'  => $row['address'],
			'done'     => $prasad['done'] && $order->is_paid(),
			'tracking' => $prasad['tracking'],
		);
	}
	$created = $order->get_date_created();
	return array(
		'order_id'       => $order->get_id(),
		'order_key'      => $order->get_order_key(),
		'number'         => $order->get_order_number(),
		'status'         => $order->get_status(),
		'paid'           => $order->is_paid(),
		'created'        => $created ? $created->date( DATE_ATOM ) : '',
		'total'          => (float) $order->get_total(),
		'payment_method' => $order->get_payment_method_title(),
		'transaction_id' => $order->get_transaction_id(),
		'devotee'        => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
		'items'          => $items,
		'prasad'         => $prasad,
	);
}

// Unpaid app orders are cancelled after WooCommerce's hold time, like checkout orders.
add_filter( 'woocommerce_cancel_unpaid_order', static fn( $cancel, $order ) => $cancel || 'padmalaya-app' === $order->get_created_via(), 10, 2 );

/* ---------- Temple office: sign in ---------- */

function pdm_api_profile( WP_User $user ): array {
	return array(
		'username' => $user->user_login,
		'name'     => $user->display_name,
		'can'      => array(
			'bookings'   => user_can( $user, 'pdm_view_bookings' ),
			'donations'  => user_can( $user, 'pdm_view_donations' ),
			'prasad'     => user_can( $user, 'pdm_manage_prasad' ),
			'volunteers' => user_can( $user, PDM_VOLUNTEER_CAP ),
			'edit'       => user_can( $user, PDM_ADMIN_CAP ),
		),
	);
}

function pdm_api_login( WP_REST_Request $r ) {
	if ( ! pdm_api_throttle( 'login', 10, 15 * MINUTE_IN_SECONDS ) ) {
		return pdm_api_error( 'too_many', 'Too many sign-in attempts. Please wait 15 minutes.', 429 );
	}
	$user = wp_authenticate( sanitize_user( (string) $r['username'] ), (string) $r['password'] );
	if ( is_wp_error( $user ) ) {
		if ( 'pdm_too_many_logins' === $user->get_error_code() ) {
			return pdm_api_error( 'too_many', 'Too many failed sign-ins. Please wait 15 minutes and try again.', 429 );
		}
		sleep( 1 );
		return pdm_api_error( 'login', 'Wrong username or password.', 401 );
	}
	$profile = pdm_api_profile( $user );
	if ( ! in_array( true, $profile['can'], true ) ) {
		return pdm_api_error( 'no_access', 'This account has no temple office access.', 403 );
	}
	if ( ! wp_is_application_passwords_available_for_user( $user ) ) {
		return pdm_api_error( 'unavailable', 'App sign-in needs the site to run on HTTPS.', 503 );
	}
	$device  = sanitize_text_field( mb_substr( (string) $r['device'], 0, 40 ) );
	$created = WP_Application_Passwords::create_new_application_password(
		$user->ID,
		array( 'name' => trim( 'Padmalaya app ' . $device ) . ' · ' . wp_date( 'j M Y' ) )
	);
	if ( is_wp_error( $created ) ) {
		return pdm_api_error( 'unavailable', $created->get_error_message(), 500 );
	}
	return rest_ensure_response(
		array(
			'app_password' => $created[0],
			'profile'      => $profile,
		)
	);
}

function pdm_api_me(): WP_REST_Response {
	return rest_ensure_response( pdm_api_profile( wp_get_current_user() ) );
}

/** Signing out of the app deletes its application password, so the saved one stops working. */
function pdm_api_logout(): WP_REST_Response {
	$uuid = rest_get_authenticated_app_password();
	if ( $uuid ) {
		WP_Application_Passwords::delete_application_password( get_current_user_id(), $uuid );
	}
	return rest_ensure_response( array( 'signed_out' => true ) );
}

/* ---------- Temple office: bookings and donations ---------- */

function pdm_api_staff_bookings( WP_REST_Request $r ) {
	if ( ! pdm_api_seva_ready() ) {
		return pdm_api_error( 'unavailable', 'WooCommerce is not active.', 503 );
	}
	$lang = pdm_api_lang( $r );
	$date = pdm_sanitize_date( (string) $r['date'] ) ?: wp_date( 'Y-m-d' );
	$rows = array();
	foreach ( pdm_booking_items( $date ) as $b ) {
		$order   = $b['order'];
		$item    = $b['item'];
		$product = $item->get_product();
		$mr      = $product ? pdm_pooja_config( $product )['mr'] : '';
		$rows[]  = array(
			'item_id' => $item->get_id(),
			'pooja'   => 'mr' === $lang && $mr ? $mr : $item->get_name(),
			'names'   => (string) $item->get_meta( '_pdm_names' ),
			'gotra'   => (string) $item->get_meta( '_pdm_gotra' ),
			'sankalp' => (string) $item->get_meta( '_pdm_sankalp' ),
			'mode'    => (string) $item->get_meta( '_pdm_mode' ),
			'devotee' => $order->get_formatted_billing_full_name(),
			'phone'   => $order->get_billing_phone(),
			'receipt' => $order->get_order_number(),
			'done'    => (bool) $item->get_meta( '_pdm_done' ),
		);
	}
	usort( $rows, static fn( $a, $b ) => strcmp( $a['pooja'], $b['pooja'] ) ?: $a['item_id'] <=> $b['item_id'] );

	$days  = array();
	$today = current_datetime()->setTime( 0, 0 );
	for ( $i = 0; $i < 7; $i++ ) {
		$ymd    = $today->modify( "+{$i} days" )->format( 'Y-m-d' );
		$days[] = array(
			'date'  => $ymd,
			'count' => count( pdm_booking_items( $ymd ) ),
		);
	}
	return rest_ensure_response(
		array(
			'date'     => $date,
			'days'     => $days,
			'bookings' => $rows,
		)
	);
}

function pdm_api_staff_booking_done( WP_REST_Request $r ) {
	$item_id = absint( $r['id'] );
	if ( ! function_exists( 'wc_get_order_item_meta' ) || '' === (string) wc_get_order_item_meta( $item_id, '_pdm_date', true ) ) {
		return pdm_api_error( 'not_found', 'Booking not found.', 404 );
	}
	if ( rest_sanitize_boolean( $r['done'] ) ) {
		wc_update_order_item_meta( $item_id, '_pdm_done', time() );
	} else {
		wc_delete_order_item_meta( $item_id, '_pdm_done' );
	}
	return rest_ensure_response(
		array(
			'item_id' => $item_id,
			'done'    => (bool) wc_get_order_item_meta( $item_id, '_pdm_done', true ),
		)
	);
}

function pdm_api_staff_donations( WP_REST_Request $r ) {
	if ( ! pdm_api_seva_ready() ) {
		return pdm_api_error( 'unavailable', 'WooCommerce is not active.', 503 );
	}
	$lang = pdm_api_lang( $r );
	$from = pdm_sanitize_date( (string) $r['from'] ) ?: current_datetime()->format( 'Y-m-01' );
	$to   = pdm_sanitize_date( (string) $r['to'] ) ?: wp_date( 'Y-m-d' );
	if ( $from > $to ) {
		[ $from, $to ] = array( $to, $from );
	}
	$rows       = pdm_donation_rows( $from, $to );
	$by_purpose = array();
	foreach ( $rows as &$row ) {
		$row['purpose']                  = pdm_api_t( $row['purpose'], $lang );
		$by_purpose[ $row['purpose'] ] = ( $by_purpose[ $row['purpose'] ] ?? 0 ) + $row['amount'];
		unset( $row['edit'] );
	}
	unset( $row );
	arsort( $by_purpose );
	return rest_ensure_response(
		array(
			'from'       => $from,
			'to'         => $to,
			'total'      => array_sum( array_column( $rows, 'amount' ) ),
			'count'      => count( $rows ),
			'by_purpose' => array_map(
				static fn( $purpose, $amount ) => array(
					'purpose' => $purpose,
					'amount'  => $amount,
				),
				array_keys( $by_purpose ),
				array_values( $by_purpose )
			),
			'donations'  => $rows,
		)
	);
}

/* ---------- Temple office: prasad and volunteers ---------- */

function pdm_api_staff_prasad( WP_REST_Request $r ) {
	if ( ! pdm_api_seva_ready() || ! function_exists( 'pdm_prasad_orders' ) ) {
		return pdm_api_error( 'unavailable', 'WooCommerce is not active.', 503 );
	}
	$lang   = pdm_api_lang( $r );
	$date   = pdm_sanitize_date( (string) $r['date'] ) ?: wp_date( 'Y-m-d' );
	$row    = static fn( WC_Order $o ) => pdm_prasad_row( $o, $lang );
	$totals = static function ( array $rows ) {
		$out = array();
		foreach ( pdm_prasad_totals( $rows ) as $name => $qty ) {
			$out[] = array(
				'name' => (string) $name,
				'qty'  => $qty,
			);
		}
		return $out;
	};
	$pickups = array_map( $row, pdm_prasad_pickups( $date ) );
	$pending = array_map( $row, pdm_prasad_orders( array( '_pdm_fulfil' => 'post' ), array( 'processing' ) ) );
	$sent    = array_map( $row, pdm_prasad_orders( array( '_pdm_fulfil' => 'post' ), array( 'completed' ), true, 20 ) );

	$days  = array();
	$today = current_datetime()->setTime( 0, 0 );
	for ( $i = 0; $i < 7; $i++ ) {
		$ymd    = $today->modify( "+{$i} days" )->format( 'Y-m-d' );
		$days[] = array(
			'date'  => $ymd,
			'count' => count( pdm_prasad_pickups( $ymd ) ),
		);
	}
	return rest_ensure_response(
		array(
			'date'    => $date,
			'days'    => $days,
			'pickups' => $pickups,
			'totals'  => $totals( $pickups ),
			'post'    => array(
				'pending' => $pending,
				'totals'  => $totals( $pending ),
				'sent'    => $sent,
			),
		)
	);
}

function pdm_api_staff_prasad_done( WP_REST_Request $r ) {
	$lang  = pdm_api_lang( $r );
	$order = function_exists( 'pdm_prasad_order_info' ) ? wc_get_order( absint( $r['id'] ) ) : null;
	if ( ! $order || ! pdm_prasad_order_info( $order ) || ! in_array( $order->get_status(), PDM_PAID_STATUSES, true ) ) {
		return pdm_api_error( 'not_found', 'Prasad order not found.', 404 );
	}
	pdm_prasad_set_done( $order, rest_sanitize_boolean( $r['done'] ), sanitize_text_field( (string) $r['tracking'] ) );
	return rest_ensure_response( pdm_prasad_row( wc_get_order( $order->get_id() ), $lang ) );
}

function pdm_api_staff_volunteers( WP_REST_Request $r ): WP_REST_Response {
	pdm_api_lang( $r );
	$statuses = array();
	foreach ( pdm_volunteer_statuses() as $key => $label ) {
		$statuses[] = array(
			'key'   => $key,
			'label' => $label,
		);
	}
	return rest_ensure_response(
		array(
			'counts'     => pdm_volunteer_counts(),
			'statuses'   => $statuses,
			'volunteers' => array_map( 'pdm_volunteer_data', pdm_volunteer_ids( sanitize_key( (string) $r['status'] ), sanitize_key( (string) $r['interest'] ) ) ),
		)
	);
}

function pdm_api_staff_volunteer( WP_REST_Request $r ) {
	pdm_api_lang( $r );
	$id = absint( $r['id'] );
	if ( 'pdm_volunteer' !== get_post_type( $id ) ) {
		return pdm_api_error( 'not_found', 'Volunteer not found.', 404 );
	}
	pdm_volunteer_update(
		$id,
		$r->has_param( 'status' ) ? sanitize_key( (string) $r['status'] ) : null,
		$r->has_param( 'note' ) ? (string) $r['note'] : null
	);
	return rest_ensure_response( pdm_volunteer_data( $id ) );
}

/* ---------- Temple office: timings and festivals ---------- */

function pdm_api_staff_timings( WP_REST_Request $r ): WP_REST_Response {
	if ( 'POST' === $r->get_method() ) {
		update_option( 'pdm_timings', pdm_sanitize_timings( (array) $r->get_json_params() ) );
	}
	$t = pdm_get_timings();
	return rest_ensure_response(
		array(
			'open'   => $t['open'],
			'close'  => $t['close'],
			'note'   => (string) $t['note'],
			'aartis' => $t['aartis'],
		)
	);
}

/** Saves title, date, type, moonrise and note from the request onto a festival post. */
function pdm_api_save_festival( WP_REST_Request $r, int $id = 0 ) {
	$date = pdm_sanitize_date( (string) $r['date'] );
	if ( ! $date ) {
		return pdm_api_error( 'invalid', 'Please choose a date.', 400 );
	}
	$title = sanitize_text_field( (string) $r['title'] );
	if ( '' === $title ) {
		return pdm_api_error( 'invalid', 'Please enter a name.', 400 );
	}
	$post = array(
		'post_type'    => 'pdm_festival',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_excerpt' => sanitize_textarea_field( (string) $r['excerpt'] ),
	);
	if ( $id ) {
		$post['ID'] = $id;
		$id         = wp_update_post( wp_slash( $post ), true );
	} else {
		$id = wp_insert_post( wp_slash( $post ), true );
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( $id, '_pdm_date', $date );
	update_post_meta( $id, '_pdm_kind', pdm_sanitize_kind( (string) $r['kind'] ) );
	update_post_meta( $id, '_pdm_moonrise', pdm_sanitize_time_or_empty( (string) $r['moonrise'] ) );
	clean_post_cache( $id );
	return pdm_api_festival( pdm_festival_data( get_post( $id ) ), pdm_api_lang( $r ) );
}

function pdm_api_staff_festivals( WP_REST_Request $r ) {
	if ( 'POST' === $r->get_method() ) {
		$saved = pdm_api_save_festival( $r );
		return is_wp_error( $saved ) ? $saved : rest_ensure_response( $saved );
	}
	$lang  = pdm_api_lang( $r );
	$from  = pdm_sanitize_date( (string) $r['from'] ) ?: current_datetime()->modify( '-30 days' )->format( 'Y-m-d' );
	$query = new WP_Query(
		array(
			'post_type'      => 'pdm_festival',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'pdm_date' => array(
					'key'     => '_pdm_date',
					'value'   => $from,
					'compare' => '>=',
					'type'    => 'DATE',
				),
			),
			'orderby'        => array( 'pdm_date' => 'ASC' ),
			'no_found_rows'  => true,
		)
	);
	return rest_ensure_response( array_map( static fn( $p ) => pdm_api_festival( pdm_festival_data( $p ), $lang ), $query->posts ) );
}

function pdm_api_staff_festival( WP_REST_Request $r ) {
	$post = get_post( absint( $r['id'] ) );
	if ( ! $post || 'pdm_festival' !== $post->post_type || 'trash' === $post->post_status ) {
		return pdm_api_error( 'not_found', 'Festival not found.', 404 );
	}
	if ( 'DELETE' === $r->get_method() ) {
		wp_trash_post( $post->ID );
		return rest_ensure_response( array( 'deleted' => $post->ID ) );
	}
	$saved = pdm_api_save_festival( $r, $post->ID );
	return is_wp_error( $saved ) ? $saved : rest_ensure_response( $saved );
}
