<?php
/**
 * Shortcodes the theme places in its templates:
 *
 *   [padmalaya_status]                 Inline "Open now · closes at 7:30 PM"
 *   [padmalaya_today]                  Darshan today / next aarti / next Sankashti cards
 *   [padmalaya_timings]                Full darshan hours and aarti table
 *   [padmalaya_festivals count="4"]    Upcoming festivals (kind="sankashti" or "festival" to filter)
 *
 * Every time-dependent piece is rendered for "now" on the server AND re-checked
 * in the browser by live.js, so the page stays correct behind a page cache.
 * All states are rendered as text (hidden when inactive) so a translation
 * plugin can translate them; live.js only shows/hides and updates numbers.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script( 'pdm-live', PDM_CORE_URL . 'assets/live.js', array(), PDM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		add_shortcode( 'padmalaya_status', 'pdm_shortcode_status' );
		add_shortcode( 'padmalaya_today', 'pdm_shortcode_today' );
		add_shortcode( 'padmalaya_timings', 'pdm_shortcode_timings' );
		add_shortcode( 'padmalaya_festivals', 'pdm_shortcode_festivals' );
	}
);

/** Render alternative states; only $active is visible. */
function pdm_states( string $attr, array $states, string $active ): string {
	$html = '';
	foreach ( $states as $key => $label ) {
		$html .= sprintf(
			'<span %1$s="%2$s"%3$s>%4$s</span>',
			$attr,
			esc_attr( $key ),
			$key === $active ? '' : ' hidden',
			$label // Already escaped by caller.
		);
	}
	return $html;
}

/* ---------- Darshan status ---------- */

function pdm_render_status( array $t ): string {
	wp_enqueue_script( 'pdm-live' );
	$state  = pdm_darshan_state( $t );
	$open   = pdm_format_time( $t['open'] );
	$close  = pdm_format_time( $t['close'] );
	$states = array(
		/* translators: %s: closing time, e.g. 7:30 PM */
		'open'   => esc_html( sprintf( __( 'Open now · closes at %s', 'padmalaya-core' ), $close ) ),
		/* translators: %s: opening time, e.g. 5:00 AM */
		'before' => esc_html( sprintf( __( 'Closed now · opens at %s', 'padmalaya-core' ), $open ) ),
		/* translators: %s: opening time, e.g. 5:00 AM */
		'after'  => esc_html( sprintf( __( 'Closed now · opens tomorrow at %s', 'padmalaya-core' ), $open ) ),
	);

	return sprintf(
		'<span class="pdm-status" data-pdm-hours data-open="%1$s" data-close="%2$s" data-state="%3$s"><span class="pdm-status__dot" aria-hidden="true"></span>%4$s</span>',
		esc_attr( $t['open'] ),
		esc_attr( $t['close'] ),
		esc_attr( $state ),
		pdm_states( 'data-pdm-state', $states, $state )
	);
}

function pdm_shortcode_status(): string {
	return pdm_render_status( pdm_get_timings() );
}

/* ---------- Countdown to a date ---------- */

function pdm_days_until( int $timestamp ): int {
	$today = current_datetime()->setTime( 0, 0 )->getTimestamp();
	return (int) round( ( $timestamp - $today ) / DAY_IN_SECONDS );
}

function pdm_render_countdown( array $festival ): string {
	wp_enqueue_script( 'pdm-live' );
	$days   = pdm_days_until( $festival['timestamp'] );
	$active = $days <= 0 ? 'today' : ( 1 === $days ? 'tomorrow' : 'days' );
	$states = array(
		'today'    => esc_html__( 'Today', 'padmalaya-core' ),
		'tomorrow' => esc_html__( 'Tomorrow', 'padmalaya-core' ),
		/* translators: %d: number of days (always 2 or more) */
		'days'     => esc_html( sprintf( __( 'In %d days', 'padmalaya-core' ), max( 2, $days ) ) ),
	);
	return sprintf(
		'<span class="pdm-countdown" data-pdm-countdown data-date="%1$s" data-no-translation>%2$s</span>',
		esc_attr( $festival['date'] ),
		pdm_states( 'data-pdm-when', $states, $active )
	);
}

/* ---------- [padmalaya_today] ---------- */

function pdm_shortcode_today(): string {
	wp_enqueue_script( 'pdm-live' );
	$t        = pdm_get_timings();
	$darshan  = home_url( '/darshan/' );
	$calendar = home_url( '/festivals/' );

	// Card 1: darshan today.
	$card_status = sprintf(
		'<a class="pdm-today__card" href="%1$s"><span class="pdm-eyebrow">%2$s</span><span class="pdm-today__big">%3$s</span><span class="pdm-today__meta">%4$s</span></a>',
		esc_url( $darshan ),
		pdm_eyebrow( 'आजचे दर्शन', 'Darshan today' ),
		pdm_render_status( $t ),
		esc_html( pdm_format_time( $t['open'] ) . ' – ' . pdm_format_time( $t['close'] ) )
	);

	// Card 2: next aarti (all aartis rendered; live.js reveals the next one).
	$next  = pdm_next_aarti_index( $t['aartis'] );
	$items = '';
	foreach ( $t['aartis'] as $i => $a ) {
		$visible = ( null === $next ? 0 : $next ) === $i;
		$items  .= sprintf(
			'<span class="pdm-aarti" data-time="%1$s"%2$s><span class="pdm-today__big">%3$s</span><span class="pdm-today__meta">%4$s</span></span>',
			esc_attr( $a['time'] ),
			$visible ? '' : ' hidden',
			esc_html( $a['name'] ),
			esc_html( pdm_format_time( $a['time'] ) )
		);
	}
	$card_aarti = $t['aartis'] ? sprintf(
		'<a class="pdm-today__card" href="%1$s"><span class="pdm-eyebrow">%2$s</span><span class="pdm-aartis" data-pdm-aartis>%3$s<span class="pdm-today__note" data-pdm-aarti-tomorrow%4$s>%5$s</span></span></a>',
		esc_url( $darshan ),
		pdm_eyebrow( 'पुढील आरती', 'Next aarti' ),
		$items,
		null === $next ? '' : ' hidden',
		esc_html__( 'Tomorrow morning', 'padmalaya-core' )
	) : '';

	// Card 3: next Sankashti, flagged if Angarki, plus the next Angarki if it's a different one.
	$sankashtis  = pdm_upcoming_festivals( 15, 'sankashti' );
	$card_moon   = '';
	if ( $sankashtis ) {
		$s       = $sankashtis[0];
		$angarki = current( array_filter( $sankashtis, static fn( $f ) => $f['is_angarki'] ) );
		$meta    = pdm_render_countdown( $s );
		if ( $s['moonrise'] ) {
			/* translators: %s: moonrise time */
			$meta .= ' · ' . esc_html( sprintf( __( 'Moonrise %s', 'padmalaya-core' ), pdm_format_time( $s['moonrise'] ) ) );
		}
		$extra = '';
		if ( $s['is_angarki'] ) {
			$extra = '<span class="pdm-badge">' . esc_html__( 'Angarki', 'padmalaya-core' ) . '</span>';
		} elseif ( $angarki ) {
			/* translators: %s: date of the next Angarki Chaturthi */
			$extra = '<span class="pdm-today__note">' . esc_html( sprintf( __( 'Next Angarki: %s', 'padmalaya-core' ), wp_date( 'j M Y', $angarki['timestamp'] ) ) ) . '</span>';
		}
		$card_moon = sprintf(
			'<a class="pdm-today__card" href="%1$s"><span class="pdm-eyebrow">%2$s</span><span class="pdm-today__big"><time datetime="%3$s" data-no-translation>%4$s</time></span><span class="pdm-today__meta">%5$s</span>%6$s</a>',
			esc_url( $calendar ),
			pdm_eyebrow( 'पुढील संकष्टी', 'Next Sankashti' ),
			esc_attr( $s['date'] ),
			esc_html( wp_date( 'l, j F', $s['timestamp'] ) ),
			$meta,
			$extra
		);
	}

	return '<div class="pdm-today">' . $card_status . $card_aarti . $card_moon . '</div>';
}

/* ---------- [padmalaya_timings hours="no"] ---------- */

/**
 * Darshan hours card + daily aarti table. hours="no" (or the block's
 * "hours": false) leaves out the hours card, for pages that already show
 * today's status.
 */
function pdm_shortcode_timings( $atts = array() ): string {
	$atts  = shortcode_atts( array( 'hours' => true ), (array) $atts, 'padmalaya_timings' );
	$hours = is_string( $atts['hours'] ) ? ! in_array( strtolower( $atts['hours'] ), array( 'no', '0', 'false' ), true ) : (bool) $atts['hours'];

	$t    = pdm_get_timings();
	$rows = '';
	foreach ( $t['aartis'] as $a ) {
		$rows .= sprintf( '<tr><th scope="row">%1$s</th><td>%2$s</td></tr>', esc_html( $a['name'] ), esc_html( pdm_format_time( $a['time'] ) ) );
	}
	$table = $rows ? sprintf(
		'<table class="pdm-timings__table"><caption>%1$s</caption><thead><tr><th scope="col">%2$s</th><th scope="col">%3$s</th></tr></thead><tbody>%4$s</tbody></table>',
		esc_html__( 'Daily aarti schedule', 'padmalaya-core' ),
		esc_html__( 'Aarti', 'padmalaya-core' ),
		esc_html__( 'Time', 'padmalaya-core' ),
		$rows
	) : '';

	$head = $hours ? sprintf(
		'<div class="pdm-timings__hours"><span class="pdm-eyebrow">%1$s</span><span class="pdm-timings__range">%2$s</span>%3$s</div>',
		esc_html__( 'Darshan hours', 'padmalaya-core' ),
		esc_html( pdm_format_time( $t['open'] ) . ' – ' . pdm_format_time( $t['close'] ) ),
		pdm_render_status( $t )
	) : '';

	return '<div class="pdm-timings' . ( $hours ? '' : ' pdm-timings--table' ) . '">' . $head . $table
		. ( $t['note'] ? '<p class="pdm-timings__note">' . esc_html( $t['note'] ) . '</p>' : '' ) . '</div>';
}

/* ---------- [padmalaya_festivals count="4" kind="" layout="list|calendar"] ---------- */

function pdm_shortcode_festivals( $atts ): string {
	$atts = shortcode_atts( array( 'count' => 4, 'kind' => '', 'layout' => 'list' ), $atts, 'padmalaya_festivals' );
	$kind = in_array( $atts['kind'], PDM_FESTIVAL_KINDS, true ) ? $atts['kind'] : '';
	$list = pdm_upcoming_festivals( min( 100, absint( $atts['count'] ) ), $kind );

	if ( ! $list ) {
		return '<p class="pdm-empty">' . esc_html__( 'The festival calendar will be updated soon.', 'padmalaya-core' ) . '</p>';
	}
	if ( 'calendar' === $atts['layout'] ) {
		return pdm_render_festival_calendar( $list );
	}
	return '<ul class="pdm-fest-list">' . implode( '', array_map( 'pdm_render_festival_item', $list ) ) . '</ul>';
}

/** One festival as a list item. $actions adds an "Add to calendar" link. */
function pdm_render_festival_item( array $f, bool $actions = false ): string {
	if ( $f['is_angarki'] ) {
		$badge = '<span class="pdm-badge">' . esc_html__( 'Angarki Chaturthi', 'padmalaya-core' ) . '</span>';
	} elseif ( 'sankashti' === $f['kind'] ) {
		$badge = '<span class="pdm-badge pdm-badge--soft">' . esc_html__( 'Sankashti', 'padmalaya-core' ) . '</span>';
	} else {
		$badge = '<span class="pdm-badge pdm-badge--gold">' . esc_html__( 'Utsav', 'padmalaya-core' ) . '</span>';
	}

	$meta = pdm_render_countdown( $f );
	if ( $f['moonrise'] ) {
		/* translators: %s: moonrise time */
		$meta .= ' · ' . esc_html( sprintf( __( 'Moonrise %s', 'padmalaya-core' ), pdm_format_time( $f['moonrise'] ) ) );
	}

	$add = $actions && function_exists( 'pdm_ics_url' )
		? sprintf( '<a class="pdm-fest__add" href="%1$s" rel="nofollow">%2$s</a>', esc_url( pdm_ics_url( array( 'event' => $f['id'] ) ) ), esc_html__( 'Add to calendar', 'padmalaya-core' ) )
		: '';

	return sprintf(
		'<li class="pdm-fest%1$s" data-kind="%11$s"><time class="pdm-fest__date" datetime="%2$s" data-no-translation><span class="pdm-fest__day">%3$s</span><span class="pdm-fest__month">%4$s</span><span class="pdm-fest__weekday">%5$s</span></time><div class="pdm-fest__body">%6$s<h3 class="pdm-fest__title"><a href="%7$s">%8$s</a></h3><p class="pdm-fest__meta">%9$s</p>%10$s%12$s</div></li>',
		$f['is_angarki'] ? ' is-angarki' : '',
		esc_attr( $f['date'] ),
		esc_html( wp_date( 'j', $f['timestamp'] ) ),
		esc_html( wp_date( 'M Y', $f['timestamp'] ) ),
		esc_html( wp_date( 'l', $f['timestamp'] ) ),
		$badge,
		esc_url( $f['url'] ),
		esc_html( $f['title'] ),
		$meta,
		$f['excerpt'] ? '<p class="pdm-fest__excerpt">' . esc_html( $f['excerpt'] ) . '</p>' : '',
		esc_attr( $f['kind'] ),
		$add
	);
}
