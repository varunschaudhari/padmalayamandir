<?php
/**
 * Festival calendar page: the month-by-month view (festivals block with
 * layout "calendar") and the calendar feed devotees can add to their phones.
 *
 *   /?padmalaya_ics=1&lang=en|mr            all upcoming dates (subscribe)
 *   /?padmalaya_ics=1&lang=en|mr&event=ID   one date (download and add)
 *
 * Dates are all-day events; Sankashti titles include the moonrise time.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script( 'pdm-calendar', PDM_CORE_URL . 'assets/calendar.js', array(), PDM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

/* ---------- Calendar view ---------- */

function pdm_ics_url( array $args = array() ): string {
	return add_query_arg( array( 'padmalaya_ics' => 1, 'lang' => pdm_is_marathi() ? 'mr' : 'en' ) + $args, home_url( '/' ) );
}

/** @param array[] $list Festivals as returned by pdm_upcoming_festivals(). */
function pdm_render_festival_calendar( array $list ): string {
	wp_enqueue_script( 'pdm-calendar' );

	$angarki = current( array_filter( $list, static fn( $f ) => $f['is_angarki'] ) );

	$feed      = pdm_ics_url();
	$webcal    = (string) preg_replace( '#^https?://#', 'webcal://', $feed );
	$subscribe = sprintf(
		'<div class="pdm-cal-subscribe"><div><p class="pdm-cal-subscribe__title">%1$s</p><p class="pdm-cal-subscribe__text">%2$s</p></div><p class="pdm-cal-subscribe__actions"><a class="pdm-cal-btn" href="%3$s" target="_blank" rel="noopener nofollow">%4$s</a><a class="pdm-cal-btn" href="%5$s" rel="nofollow">%6$s</a><a class="pdm-cal-link" href="%7$s" rel="nofollow" download>%8$s</a></p></div>',
		esc_html__( 'Add these dates to your phone', 'padmalaya-core' ),
		esc_html__( 'Every Sankashti and festival, with moonrise times. New dates appear automatically.', 'padmalaya-core' ),
		esc_url( 'https://calendar.google.com/calendar/render?cid=' . rawurlencode( $webcal ) ),
		esc_html__( 'Google Calendar', 'padmalaya-core' ),
		esc_url( $webcal, array( 'webcal', 'http', 'https' ) ),
		esc_html__( 'iPhone and other calendars', 'padmalaya-core' ),
		esc_url( $feed ),
		esc_html__( 'Download the file', 'padmalaya-core' )
	);

	$filters = sprintf(
		'<div class="pdm-cal-filter" role="group" aria-label="%1$s" data-pdm-cal-filter hidden><button type="button" data-filter="all" aria-pressed="true">%2$s</button><button type="button" data-filter="sankashti" aria-pressed="false">%3$s</button><button type="button" data-filter="festival" aria-pressed="false">%4$s</button></div>',
		esc_attr__( 'Show', 'padmalaya-core' ),
		esc_html__( 'All dates', 'padmalaya-core' ),
		esc_html__( 'Sankashti', 'padmalaya-core' ),
		esc_html__( 'Festivals', 'padmalaya-core' )
	);

	$months = array();
	foreach ( $list as $f ) {
		$months[ wp_date( 'Y-m', $f['timestamp'] ) ][] = $f;
	}
	$sections = '';
	foreach ( $months as $items ) {
		$sections .= sprintf(
			'<section class="pdm-cal-month" data-pdm-cal-month><h2 class="pdm-cal-month__title" data-no-translation>%1$s</h2><ul class="pdm-fest-list">%2$s</ul></section>',
			esc_html( wp_date( 'F Y', $items[0]['timestamp'] ) ),
			implode( '', array_map( static fn( $f ) => pdm_render_festival_item( $f, true ), $items ) )
		);
	}

	return '<div class="pdm-cal" data-pdm-cal>' . ( $angarki ? pdm_render_angarki_card( $angarki ) : '' ) . $subscribe . $filters . $sections . '</div>';
}

function pdm_render_angarki_card( array $f ): string {
	$meta = pdm_render_countdown( $f );
	if ( $f['moonrise'] ) {
		/* translators: %s: moonrise time */
		$meta .= ' · ' . esc_html( sprintf( __( 'Moonrise %s', 'padmalaya-core' ), pdm_format_time( $f['moonrise'] ) ) );
	}
	return sprintf(
		'<div class="pdm-angarki"><p class="pdm-eyebrow">%1$s</p><p class="pdm-angarki__date"><time datetime="%2$s" data-no-translation>%3$s</time></p><p class="pdm-angarki__meta">%4$s</p><p class="pdm-angarki__text">%5$s</p><p class="pdm-angarki__actions"><a href="%6$s" rel="nofollow">%7$s</a></p></div>',
		pdm_eyebrow( 'पुढील अंगारकी चतुर्थी', 'Next Angarki Chaturthi' ),
		esc_attr( $f['date'] ),
		esc_html( wp_date( 'l, j F Y', $f['timestamp'] ) ),
		$meta,
		esc_html__( 'When Sankashti falls on a Tuesday it is Angarki Chaturthi, the most auspicious of all. Very large crowds come for darshan, so please plan to arrive early.', 'padmalaya-core' ),
		esc_url( pdm_ics_url( array( 'event' => $f['id'] ) ) ),
		esc_html__( 'Add to calendar', 'padmalaya-core' )
	);
}

/* ---------- Calendar feed (.ics) ---------- */

add_action(
	'init',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only feed
		if ( empty( $_GET['padmalaya_ics'] ) ) {
			return;
		}
		// The feed URL has no /mr/ prefix, so TranslatePress reports English as the
		// page language: take the language from ?lang= instead.
		$marathi = 'mr' === ( $_GET['lang'] ?? '' );
		if ( $marathi ) {
			switch_to_locale( 'mr' );
		}
		pdm_send_ics( absint( $_GET['event'] ?? 0 ), $marathi );
		// phpcs:enable
	},
	30
);

/** Escape text for an iCalendar property value (RFC 5545 §3.3.11). */
function pdm_ics_text( string $s ): string {
	return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $s );
}

/** Fold a content line at 75 octets without splitting a UTF-8 character. */
function pdm_ics_fold( string $line ): string {
	if ( strlen( $line ) <= 75 ) {
		return $line;
	}
	$out   = '';
	$chunk = '';
	$limit = 75;
	foreach ( mb_str_split( $line ) as $char ) {
		if ( strlen( $chunk ) + strlen( $char ) > $limit ) {
			$out  .= $chunk . "\r\n ";
			$chunk = '';
			$limit = 74; // Continuation lines start with a space.
		}
		$chunk .= $char;
	}
	return $out . $chunk;
}

function pdm_send_ics( int $event_id = 0, bool $marathi = false ): void {
	if ( $event_id ) {
		$post = get_post( $event_id );
		$list = ( $post && 'pdm_festival' === $post->post_type && 'publish' === $post->post_status ) ? array( pdm_festival_data( $post ) ) : array();
		if ( ! $list ) {
			status_header( 404 );
			exit;
		}
	} else {
		$list = pdm_upcoming_festivals( 100 );
	}

	$tr      = static fn( string $s ) => ( $marathi && '' !== $s && function_exists( 'pdm_dictionary_mr' ) ) ? pdm_dictionary_mr( $s ) : $s;
	$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Shri Kshetra Padmalaya//Festival calendar//EN',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'X-WR-CALNAME:' . pdm_ics_text( __( 'Padmalaya: Sankashti and festivals', 'padmalaya-core' ) ),
		'X-WR-TIMEZONE:Asia/Kolkata',
		'REFRESH-INTERVAL;VALUE=DURATION:P1D',
		'X-PUBLISHED-TTL:P1D',
	);

	foreach ( $list as $f ) {
		if ( ! $f['timestamp'] ) {
			continue;
		}
		$day     = DateTimeImmutable::createFromFormat( '!Y-m-d', $f['date'], wp_timezone() );
		$summary = $tr( $f['title'] );
		$details = array();
		if ( $f['moonrise'] ) {
			$moonrise = pdm_format_time( $f['moonrise'] );
			/* translators: %s: moonrise time */
			$summary  .= ' · ' . sprintf( __( 'Moonrise %s', 'padmalaya-core' ), $moonrise );
			/* translators: %s: moonrise time */
			$details[] = sprintf( __( 'Moonrise at Jalgaon: %s', 'padmalaya-core' ), $moonrise );
		}
		if ( $f['excerpt'] ) {
			$details[] = $tr( $f['excerpt'] );
		}
		$url = $f['url'];
		if ( $marathi && class_exists( 'TRP_Translate_Press' ) ) {
			$url = TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' )->get_url_for_language( 'mr', $url, '' );
		}
		$modified = (int) get_post_modified_time( 'U', true, $f['id'] );

		array_push(
			$lines,
			'BEGIN:VEVENT',
			'UID:pdm-festival-' . $f['id'] . '@' . $host,
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z', $modified ?: time() ),
			'DTSTART;VALUE=DATE:' . $day->format( 'Ymd' ),
			'DTEND;VALUE=DATE:' . $day->modify( '+1 day' )->format( 'Ymd' ),
			'SUMMARY:' . pdm_ics_text( $summary ),
			'DESCRIPTION:' . pdm_ics_text( implode( "\n", $details ) ),
			'LOCATION:' . pdm_ics_text( __( 'Shri Kshetra Padmalaya, Erandol, Jalgaon', 'padmalaya-core' ) ),
			'URL:' . $url,
			'TRANSP:TRANSPARENT',
			'END:VEVENT'
		);
	}
	$lines[] = 'END:VCALENDAR';

	$file = $event_id ? sanitize_file_name( 'padmalaya-' . $f['date'] . '.ics' ) : 'padmalaya-festivals.ics';
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: ' . ( $event_id ? 'attachment' : 'inline' ) . '; filename="' . $file . '"' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\r\n", array_map( 'pdm_ics_fold', $lines ) ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- text/calendar, escaped above
	exit;
}
