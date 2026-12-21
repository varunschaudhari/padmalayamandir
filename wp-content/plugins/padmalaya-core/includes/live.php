<?php
/**
 * Live darshan: a YouTube player for the temple's live stream, configured
 * under Padmalaya → Darshan Timings (channel ID and/or a specific video).
 *
 *   <!-- wp:padmalaya/live-darshan /-->   or   [padmalaya_live_darshan]
 *
 * The player is only loaded when the visitor taps it (saves mobile data and
 * keeps YouTube off the page until then). With nothing configured, the block
 * shows a "coming soon" panel with the next Sankashti instead.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script( 'pdm-live-embed', PDM_CORE_URL . 'assets/live-embed.js', array(), PDM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		add_shortcode( 'padmalaya_live_darshan', 'pdm_render_live_darshan' );
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting( 'pdm_settings', 'pdm_live', array( 'sanitize_callback' => 'pdm_sanitize_live' ) );
	}
);

/** 11-character video ID from an ID or any common YouTube URL, else ''. */
function pdm_youtube_video_id( string $input ): string {
	$input = trim( $input );
	if ( preg_match( '/^[\w-]{11}$/', $input ) ) {
		return $input;
	}
	$pattern = '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|live/|shorts/))([\w-]{11})~';
	return preg_match( $pattern, $input, $m ) ? $m[1] : '';
}

/** Channel ID (UC + 22 characters) from an ID or a /channel/ URL, else ''. */
function pdm_youtube_channel_id( string $input ): string {
	return preg_match( '~\b(UC[\w-]{22})\b~', trim( $input ), $m ) ? $m[1] : '';
}

function pdm_sanitize_live( $input ): array {
	$input = is_array( $input ) ? $input : array();
	return array(
		'channel' => pdm_youtube_channel_id( (string) ( $input['channel'] ?? '' ) ),
		'video'   => pdm_youtube_video_id( (string) ( $input['video'] ?? '' ) ),
	);
}

function pdm_get_live(): array {
	return wp_parse_args( (array) get_option( 'pdm_live', array() ), array( 'channel' => '', 'video' => '' ) );
}

function pdm_render_live_darshan(): string {
	$live = pdm_get_live();

	if ( $live['video'] ) {
		$src    = 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $live['video'] ) . '?autoplay=1&rel=0';
		$poster = 'https://i.ytimg.com/vi/' . rawurlencode( $live['video'] ) . '/hqdefault.jpg';
	} elseif ( $live['channel'] ) {
		$src    = 'https://www.youtube.com/embed/live_stream?channel=' . rawurlencode( $live['channel'] ) . '&autoplay=1';
		$poster = '';
	} else {
		return pdm_render_live_coming_soon();
	}

	wp_enqueue_script( 'pdm-live-embed' );
	$more = $live['channel']
		? sprintf(
			'<p class="pdm-live__links"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
			esc_url( 'https://www.youtube.com/channel/' . $live['channel'] . '/videos' ),
			esc_html__( 'More videos on YouTube', 'padmalaya-core' )
		)
		: '';

	return sprintf(
		'<div class="pdm-live is-on"><div class="pdm-live__screen" data-pdm-video data-src="%1$s" data-title="%2$s"%3$s><button type="button" class="pdm-live__play" data-pdm-video-load><span class="pdm-live__play-icon" aria-hidden="true"></span><span>%4$s</span></button><p class="pdm-live__hint">%5$s</p></div>%6$s</div>',
		esc_url( $src ),
		esc_attr__( 'Live darshan from Shri Kshetra Padmalaya', 'padmalaya-core' ),
		$poster ? ' style="background-image:url(' . esc_url( $poster ) . ')"' : '',
		esc_html__( 'Watch live darshan', 'padmalaya-core' ),
		esc_html__( 'Opens the YouTube player. Streaming video uses mobile data.', 'padmalaya-core' ),
		$more
	);
}

function pdm_render_live_coming_soon(): string {
	$next = '';
	$s    = pdm_upcoming_festivals( 1, 'sankashti' )[0] ?? null;
	if ( $s ) {
		$when = wp_date( 'l, j F', $s['timestamp'] );
		if ( $s['moonrise'] ) {
			/* translators: 1: date, 2: moonrise time */
			$line = sprintf( __( 'Next Sankashti: %1$s, moonrise %2$s', 'padmalaya-core' ), $when, pdm_format_time( $s['moonrise'] ) );
		} else {
			/* translators: %s: date */
			$line = sprintf( __( 'Next Sankashti: %s', 'padmalaya-core' ), $when );
		}
		$next = '<p class="pdm-live__next" data-no-translation>' . esc_html( $line ) . '</p>';
	}

	return sprintf(
		'<div class="pdm-live is-off"><div class="pdm-live__screen"><span class="pdm-live__dot" aria-hidden="true"></span><p class="pdm-live__title">%1$s</p><p class="pdm-live__text">%2$s</p>%3$s</div></div>',
		esc_html__( 'Live darshan is coming soon', 'padmalaya-core' ),
		esc_html__( 'Once the temple\'s live stream is set up, you will be able to watch the aarti here on Sankashti and festival days.', 'padmalaya-core' ),
		$next
	);
}
