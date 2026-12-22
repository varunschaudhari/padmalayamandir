<?php
/**
 * Dynamic blocks wrapping the shortcode renderers, for use in theme templates
 * and the Site Editor (shown there with a live server-side preview).
 *
 *   <!-- wp:padmalaya/status /-->
 *   <!-- wp:padmalaya/today /-->
 *   <!-- wp:padmalaya/timings /-->
 *   <!-- wp:padmalaya/festivals {"count":4,"kind":"sankashti"} /-->
 *   <!-- wp:padmalaya/prasad-form /-->   <!-- wp:padmalaya/volunteer-form /-->
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'pdm-blocks-editor',
			PDM_CORE_URL . 'assets/blocks-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			PDM_CORE_VERSION,
			true
		);

		$common = array(
			'api_version'   => 3,
			'category'      => 'widgets',
			'icon'          => 'calendar-alt',
			'editor_script_handles' => array( 'pdm-blocks-editor' ),
			'supports'      => array( 'html' => false, 'reusable' => false ),
		);

		register_block_type(
			'padmalaya/status',
			$common + array(
				'title'           => __( 'Darshan status', 'padmalaya-core' ),
				'description'     => __( 'Open now / closed, with today\'s hours.', 'padmalaya-core' ),
				'render_callback' => static fn() => pdm_shortcode_status(),
			)
		);
		register_block_type(
			'padmalaya/today',
			$common + array(
				'title'           => __( 'Today at the temple', 'padmalaya-core' ),
				'description'     => __( 'Darshan today, next aarti and next Sankashti.', 'padmalaya-core' ),
				'render_callback' => static fn() => pdm_shortcode_today(),
			)
		);
		register_block_type(
			'padmalaya/timings',
			$common + array(
				'title'           => __( 'Darshan & aarti timings', 'padmalaya-core' ),
				'description'     => __( 'Full darshan hours and daily aarti table.', 'padmalaya-core' ),
				'attributes'      => array( 'hours' => array( 'type' => 'boolean', 'default' => true ) ),
				'render_callback' => static fn( $attrs ) => pdm_shortcode_timings( $attrs ),
			)
		);
		register_block_type(
			'padmalaya/live-darshan',
			array_merge(
				$common,
				array(
					'icon'            => 'video-alt3',
					'title'           => __( 'Live darshan player', 'padmalaya-core' ),
					'description'     => __( 'The temple\'s YouTube live stream (set it under Padmalaya → Darshan Timings).', 'padmalaya-core' ),
					'render_callback' => static fn() => pdm_render_live_darshan(),
				)
			)
		);
		register_block_type(
			'padmalaya/language-switch',
			array_merge(
				$common,
				array(
					'icon'            => 'translation',
					'title'           => __( 'Language switch', 'padmalaya-core' ),
					'description'     => __( 'English | मराठी links for the current page (needs TranslatePress).', 'padmalaya-core' ),
					'render_callback' => static fn() => pdm_render_language_switch(),
				)
			)
		);
		register_block_type(
			'padmalaya/donate-form',
			array_merge(
				$common,
				array(
					'icon'            => 'heart',
					'title'           => __( 'Donation form', 'padmalaya-core' ),
					'description'     => __( 'Amount, purpose and continue to payment (needs WooCommerce).', 'padmalaya-core' ),
					'render_callback' => static fn() => function_exists( 'pdm_render_donate_form' ) ? pdm_render_donate_form() : '',
				)
			)
		);
		register_block_type(
			'padmalaya/pooja-list',
			array_merge(
				$common,
				array(
					'icon'            => 'buddicons-community',
					'title'           => __( 'Pooja booking list', 'padmalaya-core' ),
					'description'     => __( 'All bookable poojas with their booking forms (needs WooCommerce).', 'padmalaya-core' ),
					'render_callback' => static fn() => function_exists( 'pdm_render_pooja_list' ) ? pdm_render_pooja_list() : '',
				)
			)
		);
		register_block_type(
			'padmalaya/prasad-form',
			array_merge(
				$common,
				array(
					'icon'            => 'carrot',
					'title'           => __( 'Prasad order form', 'padmalaya-core' ),
					'description'     => __( 'Prasad items with quantities, collection or post, and continue to payment (needs WooCommerce).', 'padmalaya-core' ),
					'render_callback' => static fn() => function_exists( 'pdm_render_prasad_form' ) ? pdm_render_prasad_form() : '',
				)
			)
		);
		register_block_type(
			'padmalaya/volunteer-form',
			array_merge(
				$common,
				array(
					'icon'            => 'groups',
					'title'           => __( 'Volunteer signup form', 'padmalaya-core' ),
					'description'     => __( 'Devotees offer their seva; signups appear under Padmalaya → Volunteers.', 'padmalaya-core' ),
					'render_callback' => static fn() => pdm_render_volunteer_form(),
				)
			)
		);
		register_block_type(
			'padmalaya/festivals',
			$common + array(
				'title'           => __( 'Upcoming festivals', 'padmalaya-core' ),
				'description'     => __( 'Upcoming festivals and Sankashti dates from the calendar.', 'padmalaya-core' ),
				'attributes'      => array(
					'count'  => array( 'type' => 'number', 'default' => 4 ),
					'kind'   => array( 'type' => 'string', 'default' => '' ),
					'layout' => array( 'type' => 'string', 'default' => 'list' ),
				),
				'render_callback' => static fn( $attrs ) => pdm_shortcode_festivals( $attrs ),
			)
		);
	}
);
