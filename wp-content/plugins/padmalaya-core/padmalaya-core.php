<?php
/**
 * Plugin Name:       Padmalaya Core
 * Description:       Temple data for Shri Kshetra Padmalaya: darshan and aarti timings, the festival and Sankashti calendar, seva (donations, poojas, prasad), volunteers, and the shortcodes the Padmalaya theme uses to show them.
 * Version:           0.2.3
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Padmalaya website team
 * License:           GPL-2.0-or-later
 * Text Domain:       padmalaya-core
 */

defined( 'ABSPATH' ) || exit;

define( 'PDM_CORE_VERSION', '0.2.3' );
define( 'PDM_CORE_FILE', __FILE__ );
define( 'PDM_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PDM_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once PDM_CORE_DIR . 'includes/i18n.php';
require_once PDM_CORE_DIR . 'includes/timings.php';
require_once PDM_CORE_DIR . 'includes/festivals.php';
require_once PDM_CORE_DIR . 'includes/shortcodes.php';
require_once PDM_CORE_DIR . 'includes/live.php';
require_once PDM_CORE_DIR . 'includes/calendar.php';
require_once PDM_CORE_DIR . 'includes/blocks.php';
require_once PDM_CORE_DIR . 'includes/demo-mode.php';
require_once PDM_CORE_DIR . 'includes/admin.php';
require_once PDM_CORE_DIR . 'includes/roles.php';
require_once PDM_CORE_DIR . 'includes/volunteers.php';
require_once PDM_CORE_DIR . 'includes/admin-ui.php';
require_once PDM_CORE_DIR . 'includes/login-guard.php';
require_once PDM_CORE_DIR . 'includes/api.php';

// Donations, pooja bookings and prasad orders need WooCommerce (which is loaded by now: it boots when included).
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( array( 'common', 'cart', 'forms', 'prasad', 'gateway-test', 'product-admin', 'admin-reports' ) as $file ) {
			require_once PDM_CORE_DIR . "includes/seva/{$file}.php";
		}
	},
	5
);

register_activation_hook(
	__FILE__,
	static function () {
		pdm_register_festival_post_type();
		flush_rewrite_rules();
	}
);
