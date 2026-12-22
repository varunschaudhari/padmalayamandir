<?php
/**
 * Staff roles, so each person sees only what their job needs:
 *
 *   Temple Accountant  Donations report, Pooja Bookings, Prasad Orders, WooCommerce orders and refunds
 *   Pooja Desk         Pooja Bookings only (the priests' daily list)
 *   Prasad Counter     Prasad Orders only (collection list, parcels to post)
 *   Editor (core)      Pages, news, gallery, darshan timings, festivals, volunteers
 *   Administrator      Everything
 */

defined( 'ABSPATH' ) || exit;

const PDM_ROLES_VERSION = '2';

add_action(
	'init',
	static function () {
		// Re-sync when the definitions change or WooCommerce's shop_manager role appears.
		$version = PDM_ROLES_VERSION . ( get_role( 'shop_manager' ) ? '-wc' : '' );
		if ( get_option( 'pdm_roles_version' ) !== $version ) {
			pdm_sync_roles();
			update_option( 'pdm_roles_version', $version );
		}
	}
);

function pdm_sync_roles(): void {
	remove_role( 'pdm_accountant' );
	remove_role( 'pdm_pooja_desk' );
	remove_role( 'pdm_prasad_counter' );

	add_role(
		'pdm_accountant',
		'Temple Accountant',
		array(
			'read'                     => true,
			'view_admin_dashboard'     => true, // Lets WooCommerce allow wp-admin access.
			'pdm_view_donations'       => true,
			'pdm_view_bookings'        => true,
			'pdm_manage_prasad'        => true,
			'view_woocommerce_reports' => true,
			'edit_shop_orders'         => true,
			'edit_others_shop_orders'  => true,
			'read_shop_order'          => true,
			'read_private_shop_orders' => true,
		)
	);

	add_role(
		'pdm_pooja_desk',
		'Pooja Desk',
		array(
			'read'                 => true,
			'view_admin_dashboard' => true,
			'pdm_view_bookings'    => true,
		)
	);

	add_role(
		'pdm_prasad_counter',
		'Prasad Counter',
		array(
			'read'                 => true,
			'view_admin_dashboard' => true,
			'pdm_manage_prasad'    => true,
		)
	);

	foreach ( array( 'administrator', 'shop_manager' ) as $name ) {
		$role = get_role( $name );
		if ( $role ) {
			$role->add_cap( 'pdm_view_donations' );
			$role->add_cap( 'pdm_view_bookings' );
			$role->add_cap( 'pdm_manage_prasad' );
		}
	}
	foreach ( array( 'administrator', 'editor' ) as $name ) {
		$role = get_role( $name );
		if ( $role ) {
			$role->add_cap( 'pdm_manage_volunteers' );
		}
	}
}
