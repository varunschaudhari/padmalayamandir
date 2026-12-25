<?php
/**
 * Sign-in guard: after too many failed sign-ins from one address, sign-in is
 * paused for a while. It stands in for the hosting server's LiteSpeed
 * "Bot Verification" captcha, which the site turns off in .htaccess
 * (WordPressProtect off) so staff are not asked to solve a captcha.
 *
 * Covers wp-login.php and the app's /auth/login, which both use wp_authenticate().
 *
 * @package padmalaya-core
 */

defined( 'ABSPATH' ) || exit;

const PDM_LOGIN_MAX_FAILURES = 8;
const PDM_LOGIN_PAUSE        = 15 * MINUTE_IN_SECONDS;

/** Transient key for the current visitor's failed sign-ins. */
function pdm_login_guard_key(): string {
	return 'pdm_login_fail_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
}

function pdm_login_guard_locked(): bool {
	return (int) get_transient( pdm_login_guard_key() ) >= PDM_LOGIN_MAX_FAILURES;
}

/** Runs after WordPress has checked the password, so a paused address is refused even with the right one. */
add_filter(
	'authenticate',
	static function ( $user ) {
		if ( pdm_login_guard_locked() ) {
			return new WP_Error(
				'pdm_too_many_logins',
				__( 'Too many failed sign-ins. Please wait 15 minutes and try again.', 'padmalaya-core' )
			);
		}
		return $user;
	},
	99
);

add_action(
	'wp_login_failed',
	static function ( $username, $error = null ) {
		if ( $error instanceof WP_Error && 'pdm_too_many_logins' === $error->get_error_code() ) {
			return; // Already paused: don't extend the pause on every try.
		}
		$key = pdm_login_guard_key();
		set_transient( $key, (int) get_transient( $key ) + 1, PDM_LOGIN_PAUSE );
	},
	10,
	2
);

add_action(
	'wp_login',
	static function () {
		delete_transient( pdm_login_guard_key() );
	}
);
