<?php
/**
 * Marathi / English.
 *
 * TranslatePress serves the Marathi site under /mr/ and switches the
 * WordPress locale to `mr`. On top of that:
 *   - this plugin's strings come from languages/padmalaya-core-mr.(mo|l10n.php)
 *   - WooCommerce has no Marathi language pack, so the checkout strings
 *     devotees actually see are translated from languages/woocommerce-mr.php
 *   - the header shows a simple "English | मराठी" switch
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'padmalaya-core', false, dirname( plugin_basename( PDM_CORE_FILE ) ) . '/languages' );
	},
	1
);

function pdm_is_marathi(): bool {
	return str_starts_with( (string) get_locale(), 'mr' );
}

/** "मराठी" + " · English" style label; the English half is hidden on Marathi pages. */
function pdm_eyebrow( string $mr, string $en ): string {
	return '<span lang="mr" data-no-translation>' . esc_html( $mr ) . '</span><span class="pdm-en" data-no-translation> · ' . esc_html( $en ) . '</span>';
}

/* ---------- WooCommerce: Marathi, and temple wording in English ---------- */

/** Override for a WooCommerce string on the public site, or null. */
function pdm_wc_override( string $key ): ?string {
	static $maps = array();
	if ( is_admin() && ! wp_doing_ajax() ) {
		return null; // Staff screens keep WooCommerce's own wording.
	}
	$lang = pdm_is_marathi() ? 'mr' : 'en';
	$maps[ $lang ] ??= (array) include PDM_CORE_DIR . "languages/woocommerce-{$lang}.php";
	return $maps[ $lang ][ $key ] ?? null;
}

// Priority 5: before TranslatePress (100) records the string, so it keeps our text as the translation.
add_filter(
	'gettext',
	static fn( $translation, $text, $domain ) => 'woocommerce' === $domain ? ( pdm_wc_override( $text ) ?? $translation ) : $translation,
	5,
	3
);
add_filter(
	'gettext_with_context',
	static fn( $translation, $text, $context, $domain ) => 'woocommerce' === $domain ? ( pdm_wc_override( "{$context}|{$text}" ) ?? $translation ) : $translation,
	5,
	4
);

/* ---------- Image alt text in Marathi ---------- */

/**
 * TranslatePress (free) translates page text but not image alt text, so on
 * Marathi pages look each content image's alt up in its dictionary. The
 * Marathi is entered like any other string (seeded from translations-mr.json).
 */
function pdm_dictionary_mr( string $english ): string {
	static $cache = array();
	if ( isset( $cache[ $english ] ) || ! class_exists( 'TRP_Translate_Press' ) ) {
		return $cache[ $english ] ?? $english;
	}
	$found = TRP_Translate_Press::get_trp_instance()->get_component( 'query' )->get_existing_translations( array( $english ), 'mr' );
	$mr    = $found[ $english ]->translated ?? '';
	return $cache[ $english ] = ( '' !== $mr ? $mr : $english );
}

add_filter(
	'wp_content_img_tag',
	static function ( $tag ) {
		if ( ! pdm_is_marathi() ) {
			return $tag;
		}
		return preg_replace_callback(
			'/\balt="([^"]+)"/',
			static fn( $m ) => 'alt="' . esc_attr( pdm_dictionary_mr( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) ) . '"',
			$tag,
			1
		);
	}
);

/* ---------- Language switch ---------- */

function pdm_render_language_switch(): string {
	if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
		return '';
	}
	global $TRP_LANGUAGE;

	$labels = array(
		'en_US' => array( 'English', 'en' ),
		'mr'    => array( 'मराठी', 'mr' ),
	);
	$links  = array();
	foreach ( trp_custom_language_switcher() as $code => $lang ) {
		[ $label, $short ] = $labels[ $code ] ?? array( $lang['language_name'], $lang['short_language_name'] );
		$current           = $code === $TRP_LANGUAGE;
		$links[]           = sprintf(
			'<a href="%1$s" hreflang="%2$s" lang="%2$s"%3$s>%4$s</a>',
			esc_url( $lang['current_page_url'] ),
			esc_attr( $short ),
			$current ? ' class="is-current" aria-current="true"' : '',
			esc_html( $label )
		);
	}
	if ( count( $links ) < 2 ) {
		return '';
	}
	return '<nav class="pdm-lang" aria-label="Language / भाषा" data-no-translation>' . implode( '<span aria-hidden="true">|</span>', $links ) . '</nav>';
}

add_action(
	'init',
	static function () {
		add_shortcode( 'padmalaya_language_switch', 'pdm_render_language_switch' );
	}
);
