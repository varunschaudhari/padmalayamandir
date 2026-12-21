<?php
/**
 * Demo mode (on by default): while the site is a proposal to the temple trust,
 * show a clear banner on every page and ask search engines not to index it,
 * so nobody mistakes it for the official temple website.
 * Turn it off under Padmalaya → Darshan Timings once the trust approves.
 */

defined( 'ABSPATH' ) || exit;

function pdm_demo_mode_enabled(): bool {
	return (bool) get_option( 'pdm_demo_mode', 1 );
}

add_action(
	'wp_body_open',
	static function () {
		if ( ! pdm_demo_mode_enabled() ) {
			return;
		}
		printf(
			'<div class="pdm-demo-banner" role="note">%s</div>',
			esc_html__( 'Demo website prepared for the Shri Kshetra Padmalaya temple trust. It is not yet the official temple website, and payments are in test mode only.', 'padmalaya-core' )
		);
	}
);

add_action(
	'wp_head',
	static function () {
		if ( pdm_demo_mode_enabled() ) {
			echo '<style id="pdm-demo-banner">.pdm-demo-banner{background:#1d1d1d;color:#fff;font:500 13px/1.4 system-ui,sans-serif;padding:6px 16px;text-align:center}</style>' . "\n";
		}
	}
);

add_filter(
	'wp_robots',
	static function ( array $robots ) {
		if ( pdm_demo_mode_enabled() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);
