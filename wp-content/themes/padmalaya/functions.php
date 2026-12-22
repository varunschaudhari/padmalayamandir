<?php
/**
 * Padmalaya theme setup.
 */

defined( 'ABSPATH' ) || exit;

const PADMALAYA_VERSION = '0.1.3';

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

/** Favicon and home-screen icon (Ganesh), unless a Site Icon is set in the Customizer. */
add_action(
	'wp_head',
	static function () {
		if ( has_site_icon() ) {
			return;
		}
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) ) );
		printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( get_theme_file_uri( 'assets/images/favicon-32.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/images/apple-touch-icon.png' ) ) );
	},
	2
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

/** The temple's location (Plus Code 7JGQV99W+R6V) and the map links built from it. */
function padmalaya_location(): array {
	$latlng = '20.86961,75.39555';
	return array(
		'latlng'     => $latlng,
		'directions' => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $latlng ),
		'embed'      => 'https://maps.google.com/maps?q=' . rawurlencode( $latlng ) . '&z=12&output=embed',
	);
}

/** Line icons used in patterns (24×24, drawn with currentColor). */
function padmalaya_icon( string $name, int $size = 22 ): string {
	$paths = array(
		'pin'  => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.3"/>',
		'car'  => '<path d="M5 16.5V12l1.8-4.6A2 2 0 0 1 8.7 6h6.6a2 2 0 0 1 1.9 1.4L19 12v4.5"/><path d="M3.5 12h17v4.5h-17z"/><circle cx="7.5" cy="16.5" r="1.6"/><circle cx="16.5" cy="16.5" r="1.6"/>',
		'rail' => '<rect x="6" y="3.5" width="12" height="13" rx="3"/><path d="M6 11h12"/><path d="m8 20 2-3.5M16 20l-2-3.5"/><circle cx="9" cy="14" r=".6"/><circle cx="15" cy="14" r=".6"/>',
		'air'  => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2Z"/>',
	);
	return sprintf(
		'<svg viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
		$size,
		$paths[ $name ] ?? ''
	);
}

/** Theme image URL helper for patterns. */
function padmalaya_image( string $file ): string {
	return esc_url( get_theme_file_uri( 'assets/images/' . $file ) );
}

/**
 * Home page mantra: plays softly on a loop as soon as the home page opens.
 * Browsers often block sound until the visitor interacts with the page; then
 * it starts on their first tap, click or key press. The round ॐ button in the
 * bottom corner turns it off (remembered on that device) and on again.
 * To use a different recording, replace assets/audio/mantra.mp3.
 */
add_action(
	'wp_footer',
	static function () {
		$file = 'assets/audio/mantra.mp3';
		if ( ! is_front_page() || padmalaya_in_app() || ! file_exists( get_theme_file_path( $file ) ) ) {
			return;
		}
		$play  = __( 'Play the mantra', 'padmalaya' );
		$pause = __( 'Pause the mantra', 'padmalaya' );
		printf(
			'<div class="pdm-mantra" data-no-translation><button type="button" class="pdm-mantra__btn" aria-pressed="false" aria-label="%1$s" title="%1$s" data-play="%1$s" data-pause="%2$s"><span class="pdm-mantra__om" aria-hidden="true">ॐ</span><span class="pdm-mantra__bars" aria-hidden="true"><i></i><i></i><i></i></span></button><span class="pdm-mantra__label" lang="sa">%3$s</span><audio src="%4$s" preload="auto" loop></audio></div>' . "\n",
			esc_attr( $play ),
			esc_attr( $pause ),
			'ॐ गं गणपतये नमः', // The mantra itself, in Devanagari on both sites.
			esc_url( add_query_arg( 'ver', PADMALAYA_VERSION, get_theme_file_uri( $file ) ) )
		);
	}
);

/**
 * Page shown inside the Padmalaya app (?pdm_app=1): the app has its own
 * header, navigation and mantra player, so the site's are hidden.
 */
function padmalaya_in_app(): bool {
	return isset( $_GET['pdm_app'] ); // phpcs:ignore WordPress.Security.NonceVerification
}

add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( padmalaya_in_app() ) {
			$classes[] = 'pdm-in-app';
		}
		return $classes;
	}
);
