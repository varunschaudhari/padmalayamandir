<?php
/**
 * Darshan hours and aarti schedule, stored in the `pdm_timings` option
 * and edited under Padmalaya → Darshan Timings.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Starting values until the trust confirms the real schedule.
 * Closing time 7:30 PM matches the temple's Google listing; the rest are placeholders.
 */
function pdm_default_timings(): array {
	return array(
		'open'   => '05:00',
		'close'  => '19:30',
		'note'   => '',
		'aartis' => array(
			array( 'name' => 'Kakad Aarti', 'time' => '05:30' ),
			array( 'name' => 'Mahapuja & Abhishek', 'time' => '07:00' ),
			array( 'name' => 'Madhyan Aarti', 'time' => '12:00' ),
			array( 'name' => 'Sandhya Aarti', 'time' => '19:00' ),
		),
	);
}

function pdm_is_time( $value ): bool {
	return is_string( $value ) && (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value );
}

/** Minutes since midnight for an "HH:MM" string. */
function pdm_minutes( string $hm ): int {
	[ $h, $m ] = array_map( 'intval', explode( ':', $hm ) );
	return $h * 60 + $m;
}

/** "19:30" → "7:30 PM", using the site's time format. */
function pdm_format_time( string $hm ): string {
	$dt = DateTimeImmutable::createFromFormat( '!H:i', $hm, wp_timezone() );
	return $dt ? wp_date( get_option( 'time_format', 'g:i A' ), $dt->getTimestamp() ) : $hm;
}

/** Saved timings merged over defaults, aartis validated and sorted by time. */
function pdm_get_timings(): array {
	$saved = get_option( 'pdm_timings', array() );
	$t     = wp_parse_args( is_array( $saved ) ? $saved : array(), pdm_default_timings() );

	if ( ! pdm_is_time( $t['open'] ) ) {
		$t['open'] = pdm_default_timings()['open'];
	}
	if ( ! pdm_is_time( $t['close'] ) ) {
		$t['close'] = pdm_default_timings()['close'];
	}

	$aartis = array_filter(
		(array) $t['aartis'],
		static fn( $a ) => is_array( $a ) && '' !== trim( $a['name'] ?? '' ) && pdm_is_time( $a['time'] ?? '' )
	);
	usort( $aartis, static fn( $a, $b ) => strcmp( $a['time'], $b['time'] ) );
	$t['aartis'] = array_values( $aartis );

	return $t;
}

/** Current minutes since midnight in the site timezone (Asia/Kolkata). */
function pdm_now_minutes(): int {
	$now = current_datetime();
	return (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
}

/** 'before' (not yet open today), 'open', or 'after' (closed for the day). */
function pdm_darshan_state( array $t, ?int $now = null ): string {
	$now ??= pdm_now_minutes();
	if ( $now < pdm_minutes( $t['open'] ) ) {
		return 'before';
	}
	return $now < pdm_minutes( $t['close'] ) ? 'open' : 'after';
}

/** Index of the next aarti today, or null if all of today's aartis are over. */
function pdm_next_aarti_index( array $aartis, ?int $now = null ): ?int {
	$now ??= pdm_now_minutes();
	foreach ( $aartis as $i => $a ) {
		if ( pdm_minutes( $a['time'] ) >= $now ) {
			return $i;
		}
	}
	return null;
}

function pdm_sanitize_timings( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$out   = array(
		'open'   => pdm_is_time( $input['open'] ?? '' ) ? $input['open'] : pdm_default_timings()['open'],
		'close'  => pdm_is_time( $input['close'] ?? '' ) ? $input['close'] : pdm_default_timings()['close'],
		'note'   => sanitize_text_field( $input['note'] ?? '' ),
		'aartis' => array(),
	);
	foreach ( (array) ( $input['aartis'] ?? array() ) as $row ) {
		$name = sanitize_text_field( $row['name'] ?? '' );
		$time = $row['time'] ?? '';
		if ( '' !== $name && pdm_is_time( $time ) ) {
			$out['aartis'][] = array( 'name' => $name, 'time' => $time );
		}
	}
	return $out;
}
