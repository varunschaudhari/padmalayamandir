<?php
/**
 * Padmalaya theme setup.
 */

defined( 'ABSPATH' ) || exit;

const PADMALAYA_VERSION = '0.1.0';

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'padmalaya', get_template_directory() . '/languages' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/theme.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'padmalaya', get_theme_file_uri( 'assets/css/theme.css' ), array(), PADMALAYA_VERSION );
		wp_enqueue_script( 'padmalaya', get_theme_file_uri( 'assets/js/theme.js' ), array(), PADMALAYA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'padmalaya', array( 'label' => __( 'Padmalaya', 'padmalaya' ) ) );
	}
);

/** Preload the two fonts used above the fold so the hero text doesn't reflow. */
add_action(
	'wp_head',
	static function () {
		foreach ( array( 'tiro-devanagari-marathi-400-devanagari', 'mukta-400-latin' ) as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( "assets/fonts/{$font}.woff2" ) )
			);
		}
	},
	1
);

/**
 * Bilingual section label: "सेवा · Seva". The Marathi half is shown in both
 * languages; the English half is hidden on Marathi pages (see theme.css).
 * Both halves are excluded from TranslatePress, which would otherwise
 * offer to "translate" them.
 */
function padmalaya_eyebrow( string $mr, string $en ): string {
	return '<span lang="mr" data-no-translation>' . esc_html( $mr ) . '</span><span class="pdm-en" data-no-translation> · ' . esc_html( $en ) . '</span>';
}

/** Theme image URL helper for patterns. */
function padmalaya_image( string $file ): string {
	return esc_url( get_theme_file_uri( 'assets/images/' . $file ) );
}
