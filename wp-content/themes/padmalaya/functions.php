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

/**
 * Photos used by the theme and their licences (see assets/images/photos/CREDITS.md).
 * CC BY-SA requires crediting the photographer wherever the photo appears.
 */
function padmalaya_photos(): array {
	return array(
		'shikhara' => array(
			'author'      => 'Wind Hashira',
			'source'      => 'https://commons.wikimedia.org/wiki/File:Temple002.jpg',
			'license'     => 'CC BY-SA 4.0',
			'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
		),
	);
}

/** "Photo: Wind Hashira, CC BY-SA 4.0" with both parts linked. */
function padmalaya_photo_credit( string $key ): string {
	$p = padmalaya_photos()[ $key ] ?? null;
	if ( ! $p ) {
		return '';
	}
	return sprintf(
		/* translators: 1: photographer's name (linked to the photo's source page), 2: licence name (linked) */
		esc_html__( 'Photo: %1$s, %2$s', 'padmalaya' ),
		'<a href="' . esc_url( $p['source'] ) . '" rel="noopener" target="_blank" data-no-translation>' . esc_html( $p['author'] ) . '</a>',
		'<a href="' . esc_url( $p['license_url'] ) . '" rel="license noopener" target="_blank" data-no-translation>' . esc_html( $p['license'] ) . '</a>'
	);
}

/** Theme image URL helper for patterns. */
function padmalaya_image( string $file ): string {
	return esc_url( get_theme_file_uri( 'assets/images/' . $file ) );
}
