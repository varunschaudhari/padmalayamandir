<?php
/**
 * The look of the temple office (wp-admin):
 *   - a "Padmalaya" admin colour scheme (maroon, saffron, gold), the default for every account
 *   - the sign-in page with the temple's logo
 *   - a "Today at Padmalaya" card on the dashboard
 *   - assets/admin.css and small helpers (page header, tiles, labels) for the Padmalaya screens
 */

defined( 'ABSPATH' ) || exit;

/** Screens that get the Padmalaya admin styles. */
function pdm_is_padmalaya_screen(): bool {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen ) {
		return false;
	}
	return 'dashboard' === $screen->id
		|| 'pdm_festival' === $screen->post_type
		|| str_contains( $screen->id, 'padmalaya' )
		|| str_contains( $screen->id, '_page_pdm-' );
}

/* ---------- Colour scheme ---------- */

const PDM_ADMIN_SCHEME = 'padmalaya';

add_action(
	'admin_init',
	static function () {
		wp_admin_css_color(
			PDM_ADMIN_SCHEME,
			'Padmalaya',
			add_query_arg( 'v', PDM_CORE_VERSION, PDM_CORE_URL . 'assets/admin-colors.css' ),
			array( '#4a1e14', '#26130d', '#c4501a', '#e9c77b' ),
			array(
				'base'    => '#ead9cf',
				'focus'   => '#fff',
				'current' => '#fff',
			)
		);

		// Once: give every account still on WordPress's default scheme ("modern" in 7.x, "fresh" before)
		// the temple's scheme. Each person can still pick another under Profile.
		if ( (int) get_option( 'pdm_admin_scheme_version' ) < 2 ) {
			foreach ( get_users( array( 'fields' => 'ID' ) ) as $user_id ) {
				$current = (string) get_user_option( 'admin_color', (int) $user_id );
				if ( in_array( $current, array( '', 'fresh', 'modern' ), true ) ) {
					update_user_meta( (int) $user_id, 'admin_color', PDM_ADMIN_SCHEME );
				}
			}
			update_option( 'pdm_admin_scheme_version', 2 );
		}
	}
);

// New staff accounts start with it too.
add_action( 'user_register', static fn( $user_id ) => update_user_meta( (int) $user_id, 'admin_color', PDM_ADMIN_SCHEME ) );

/* ---------- Styles for the Padmalaya screens ---------- */

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( ! pdm_is_padmalaya_screen() ) {
			return;
		}
		wp_enqueue_style( 'pdm-admin', PDM_CORE_URL . 'assets/admin.css', array(), PDM_CORE_VERSION );
		$fonts = pdm_admin_font_faces();
		if ( $fonts ) {
			wp_add_inline_style( 'pdm-admin', $fonts );
		}
	}
);

add_filter( 'admin_body_class', static fn( $classes ) => pdm_is_padmalaya_screen() ? $classes . ' pdm-screen' : $classes );

/** The website's fonts (Mukta, Tiro Devanagari Marathi), when the Padmalaya theme is installed. */
function pdm_admin_font_faces(): string {
	$dir = get_theme_root() . '/padmalaya/assets/fonts/';
	$url = get_theme_root_uri() . '/padmalaya/assets/fonts/';
	if ( ! is_dir( $dir ) ) {
		return '';
	}
	$css   = '';
	$faces = array(
		array( 'Mukta', 400, 'mukta-400' ),
		array( 'Mukta', 500, 'mukta-500' ),
		array( 'Mukta', 700, 'mukta-700' ),
		array( 'Tiro Devanagari Marathi', 400, 'tiro-devanagari-marathi-400' ),
	);
	foreach ( $faces as [ $family, $weight, $file ] ) {
		foreach ( array( 'devanagari' => 'U+0900-097F, U+1CD0-1CF9, U+200C-200D, U+20A8, U+20B9, U+25CC, U+A830-A839, U+A8E0-A8FF', 'latin' => 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+2000-206F, U+2074, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ) as $subset => $range ) {
			if ( is_readable( "{$dir}{$file}-{$subset}.woff2" ) ) {
				$css .= sprintf(
					"@font-face{font-family:'%s';font-style:normal;font-weight:%d;font-display:swap;src:url('%s') format('woff2');unicode-range:%s}\n",
					$family,
					$weight,
					esc_url( "{$url}{$file}-{$subset}.woff2" ),
					$range
				);
			}
		}
	}
	return $css;
}

/* ---------- Helpers for the Padmalaya screens ---------- */

/**
 * The header band at the top of a Padmalaya screen.
 *
 * @param string $title   English title (the page's h1).
 * @param string $mr      The same in Marathi, shown above it.
 * @param string $lede    One line about the screen.
 * @param string $actions Buttons (already escaped HTML).
 */
function pdm_admin_header( string $title, string $mr, string $lede = '', string $actions = '' ): void {
	?>
	<header class="pdm-hero">
		<img class="pdm-hero__mark" src="<?php echo esc_url( PDM_CORE_URL . 'assets/admin-logo.svg' ); ?>" alt="" width="64" height="64">
		<div class="pdm-hero__text">
			<p class="pdm-hero__mr" lang="mr"><?php echo esc_html( $mr ); ?></p>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $lede ) : ?>
				<p class="pdm-hero__lede"><?php echo esc_html( $lede ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $actions ) : ?>
			<div class="pdm-hero__actions pdm-no-print"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput -- built by the caller ?></div>
		<?php endif; ?>
	</header>
	<hr class="wp-header-end">
	<?php
}

/**
 * A summary tile: an icon, a big value and a label (a link when $url is given).
 *
 * @param string $tone saffron (default), green, gold, maroon, blue or grey.
 */
function pdm_admin_stat( string $value, string $label, string $icon = 'chart-bar', string $tone = 'saffron', string $url = '', bool $current = false ): string {
	$inner = sprintf(
		'<span class="pdm-stat__icon dashicons dashicons-%1$s" aria-hidden="true"></span><span class="pdm-stat__body"><span class="pdm-stat__value">%2$s</span><span class="pdm-stat__label">%3$s</span></span>',
		esc_attr( $icon ),
		esc_html( $value ),
		esc_html( $label )
	);
	$class = 'pdm-stat pdm-stat--' . sanitize_html_class( $tone ) . ( $current ? ' is-current' : '' ) . ( mb_strlen( $value ) > 11 ? ' pdm-stat--long' : '' );
	return $url
		? sprintf( '<a class="%1$s" href="%2$s"%3$s>%4$s</a>', esc_attr( $class ), esc_url( $url ), $current ? ' aria-current="true"' : '', $inner )
		: sprintf( '<div class="%1$s">%2$s</div>', esc_attr( $class ), $inner );
}

/** A small coloured label: saffron, green, gold, maroon, blue or grey. */
function pdm_admin_pill( string $text, string $tone = 'grey', string $icon = '' ): string {
	return sprintf(
		'<span class="pdm-pill pdm-pill--%1$s">%2$s%3$s</span>',
		sanitize_html_class( $tone ),
		$icon ? '<span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' : '',
		esc_html( $text )
	);
}

/** A friendly empty state for a list with nothing in it. */
function pdm_admin_empty( string $text, string $icon = 'smiley' ): string {
	return '<div class="pdm-empty-state"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><p>' . esc_html( $text ) . '</p></div>';
}

/** Day buttons for the next 7 days: [ 'Y-m-d' => count ], linking to $base&date=…. */
function pdm_admin_days( array $counts, string $current, string $base ): string {
	$html = '<nav class="pdm-days pdm-no-print" aria-label="' . esc_attr__( 'Days', 'padmalaya-core' ) . '">';
	$i    = 0;
	foreach ( $counts as $ymd => $count ) {
		$day   = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
		$html .= sprintf(
			'<a class="pdm-day%1$s%2$s" href="%3$s"%4$s><span class="pdm-day__name">%5$s</span><span class="pdm-day__date">%6$s</span><span class="pdm-day__count">%7$d</span></a>',
			$ymd === $current ? ' is-current' : '',
			$count ? '' : ' is-empty',
			esc_url( add_query_arg( 'date', $ymd, $base ) ),
			$ymd === $current ? ' aria-current="date"' : '',
			esc_html( 0 === $i ? __( 'Today', 'padmalaya-core' ) : wp_date( 'D', $day->getTimestamp() ) ),
			esc_html( wp_date( 'j M', $day->getTimestamp() ) ),
			(int) $count
		);
		++$i;
	}
	return $html . '</nav>';
}

/** Initials for a person's avatar circle. */
function pdm_admin_initials( string $name ): string {
	$parts = preg_split( '/\s+/u', trim( $name ) ) ?: array();
	$out   = '';
	foreach ( array_slice( array_filter( $parts ), 0, 2 ) as $part ) {
		$out .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
	}
	return $out ?: '?';
}

/* ---------- Sign-in page ---------- */

add_action(
	'login_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'pdm-login', PDM_CORE_URL . 'assets/admin.css', array(), PDM_CORE_VERSION );
		$logo = esc_url( PDM_CORE_URL . 'assets/admin-logo.svg' );
		wp_add_inline_style( 'pdm-login', pdm_admin_font_faces() . "body.login #login h1 a{background-image:url('{$logo}')}" );
	}
);
add_filter( 'login_headerurl', static fn() => home_url( '/' ) );
add_filter( 'login_headertext', static fn() => get_bloginfo( 'name' ) );
add_filter(
	'login_message',
	static fn( $message ) => '<p class="pdm-login-title"><span lang="mr">श्री क्षेत्र पद्मालय</span>' . esc_html__( 'Temple office', 'padmalaya-core' ) . '</p>' . $message
);

/* ---------- Footer ---------- */

add_filter(
	'admin_footer_text',
	static fn() => '<span class="pdm-footer-text"><span lang="mr">॥ श्री गणेशाय नमः ॥</span> ' . esc_html__( 'Shri Kshetra Padmalaya · temple office', 'padmalaya-core' ) . '</span>'
);

/* ---------- Dashboard: "Today at Padmalaya" ---------- */

add_action(
	'wp_dashboard_setup',
	static function () {
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' ); // WordPress events and news.
		// A temple has no shop sales or product reviews to watch; "Today at Padmalaya" covers the seva.
		remove_meta_box( 'woocommerce_dashboard_status', 'dashboard', 'normal' );
		remove_meta_box( 'woocommerce_dashboard_recent_reviews', 'dashboard', 'normal' );
		if ( ! current_user_can( 'pdm_view_bookings' ) && ! current_user_can( 'pdm_manage_prasad' ) && ! current_user_can( 'pdm_view_donations' ) && ! current_user_can( PDM_ADMIN_CAP ) ) {
			return;
		}
		wp_add_dashboard_widget( 'pdm_today', __( 'Today at Padmalaya', 'padmalaya-core' ), 'pdm_render_dashboard_widget' );

		// First in the left column.
		global $wp_meta_boxes;
		$core = $wp_meta_boxes['dashboard']['normal']['core'] ?? array();
		if ( isset( $core['pdm_today'] ) ) {
			$wp_meta_boxes['dashboard']['normal']['core'] = array( 'pdm_today' => $core['pdm_today'] ) + $core; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	},
	99 // After WooCommerce adds its boxes.
);

function pdm_render_dashboard_widget(): void {
	$today = wp_date( 'Y-m-d' );
	$t     = pdm_get_timings();
	$state = pdm_darshan_state( $t );
	$next  = pdm_upcoming_festivals( 1, 'sankashti' )[0] ?? null;
	$tiles = array();
	$seva  = function_exists( 'pdm_booking_items' );

	if ( $seva && current_user_can( 'pdm_view_bookings' ) ) {
		$items   = pdm_booking_items( $today );
		$done    = count( array_filter( $items, static fn( $b ) => (bool) $b['item']->get_meta( '_pdm_done' ) ) );
		$tiles[] = pdm_admin_stat( (string) count( $items ), sprintf( /* translators: %d: poojas done */ __( 'Poojas today · %d done', 'padmalaya-core' ), $done ), 'buddicons-community', 'saffron', admin_url( 'admin.php?page=pdm-bookings' ) );
	}
	if ( $seva && function_exists( 'pdm_prasad_pickups' ) && current_user_can( 'pdm_manage_prasad' ) ) {
		$waiting = count( array_filter( pdm_prasad_pickups( $today ), static fn( $o ) => 'completed' !== $o->get_status() ) );
		$parcels = count( pdm_prasad_orders( array( '_pdm_fulfil' => 'post' ), array( 'processing' ) ) );
		$tiles[] = pdm_admin_stat( (string) $waiting, __( 'Prasad to hand over today', 'padmalaya-core' ), 'carrot', 'gold', admin_url( 'admin.php?page=pdm-prasad' ) );
		$tiles[] = pdm_admin_stat( (string) $parcels, __( 'Prasad parcels to post', 'padmalaya-core' ), 'email-alt', 'maroon', admin_url( 'admin.php?page=pdm-prasad&view=post' ) );
	}
	if ( $seva && current_user_can( 'pdm_view_donations' ) ) {
		$rows    = pdm_donation_rows( current_datetime()->format( 'Y-m-01' ), $today );
		$tiles[] = pdm_admin_stat( pdm_inr( array_sum( array_column( $rows, 'amount' ) ) ), sprintf( /* translators: %d: number of donations */ __( 'Donations this month · %d', 'padmalaya-core' ), count( $rows ) ), 'heart', 'green', admin_url( 'admin.php?page=pdm-donations' ) );
	}
	if ( current_user_can( PDM_VOLUNTEER_CAP ) ) {
		$tiles[] = pdm_admin_stat( (string) pdm_volunteer_counts()['new'], __( 'New volunteers to call', 'padmalaya-core' ), 'groups', 'blue', admin_url( 'admin.php?page=pdm-volunteers&status=new' ) );
	}
	?>
	<div class="pdm-dash">
		<div class="pdm-dash__band">
			<img src="<?php echo esc_url( PDM_CORE_URL . 'assets/admin-logo.svg' ); ?>" alt="" width="44" height="44">
			<div>
				<p class="pdm-dash__mr" lang="mr">॥ श्री गणेशाय नमः ॥</p>
				<p class="pdm-dash__date"><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></p>
			</div>
			<p class="pdm-dash__status">
				<?php
				echo 'open' === $state
					? pdm_admin_pill( __( 'Darshan open', 'padmalaya-core' ), 'green', 'yes' ) // phpcs:ignore WordPress.Security.EscapeOutput
					: pdm_admin_pill( __( 'Darshan closed', 'padmalaya-core' ), 'grey', 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput
				?>
				<span><?php echo esc_html( pdm_format_time( $t['open'] ) . ' – ' . pdm_format_time( $t['close'] ) ); ?></span>
			</p>
		</div>
		<?php if ( $tiles ) : ?>
			<div class="pdm-stats pdm-stats--dash"><?php echo implode( '', $tiles ); // phpcs:ignore WordPress.Security.EscapeOutput -- built by pdm_admin_stat ?></div>
		<?php endif; ?>
		<?php if ( $next ) : ?>
			<p class="pdm-dash__next">
				<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<?php
				$label = $next['is_angarki'] ? __( 'Next Angarki Sankashti', 'padmalaya-core' ) : __( 'Next Sankashti', 'padmalaya-core' );
				echo esc_html( $label . ': ' . wp_date( 'l, j F', $next['timestamp'] ) . ( $next['moonrise'] ? ' · ' . sprintf( /* translators: %s: time */ __( 'moonrise %s', 'padmalaya-core' ), pdm_format_time( $next['moonrise'] ) ) : '' ) );
				?>
				<?php if ( current_user_can( PDM_ADMIN_CAP ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pdm_festival' ) ); ?>"><?php esc_html_e( 'Festival calendar', 'padmalaya-core' ); ?> →</a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}
