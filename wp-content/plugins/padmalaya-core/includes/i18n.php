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

/**
 * Is the visitor reading Marathi? On the website that is the page language;
 * in the app's API it is the ?lang= the app asked for (see pdm_api_lang()).
 */
function pdm_is_marathi(): bool {
	$forced = pdm_force_lang();
	return '' !== $forced ? 'mr' === $forced : str_starts_with( (string) get_locale(), 'mr' );
}

/** Set (or read) the language for this request regardless of the site locale: 'mr', 'en' or '' (none). */
function pdm_force_lang( ?string $lang = null ): string {
	static $forced = '';
	if ( null !== $lang ) {
		$forced = in_array( $lang, array( 'mr', 'en' ), true ) ? $lang : '';
	}
	return $forced;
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

/* ---------- Keep devotees' details out of TranslatePress ---------- */

/*
 * The checkout review table and the receipt show devotees' names, gotra,
 * phone numbers and email addresses. TranslatePress records any text it sees
 * on Marathi pages as a "string to translate" and keeps it in its tables, so
 * it must skip these areas. Everything in them is already in the right
 * language: labels via gettext, seva names and purposes via padmalaya-core
 * (see includes/seva/cart.php).
 */
function pdm_private_selectors(): array {
	return array(
		'.woocommerce-checkout-review-order-table',
		'.woocommerce-billing-fields',
		'.woocommerce-additional-fields',
		'.wc-block-order-confirmation-summary',
		'.wc-block-order-confirmation-totals-wrapper',
		'.wc-block-order-confirmation-billing-wrapper',
		'.wc-block-order-confirmation-shipping-wrapper',
		'.wc-block-order-confirmation-additional-information',
		'.woocommerce-order-overview',
		'.woocommerce-order-details',
		'.woocommerce-customer-details',
		'.woocommerce-cart-form',
		// Order emails: TranslatePress runs them through the same translator as pages.
		'#addresses',
		'.address',
		'.email-order-item-meta',
		'.wc-item-meta',
		'.email-order-details tfoot',
		'.order-customer-note',
		'span.text',
	);
}

/**
 * Remove devotees' details that TranslatePress recorded earlier (before the
 * exclusions above, or from test orders). Matches exact values taken from the
 * orders themselves, plus strings that are nothing but an email address.
 * Used by scripts/package-db.sh; safe to run any time.
 *
 * @return int Rows removed.
 */
function pdm_purge_personal_strings(): int {
	global $wpdb;
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return 0;
	}
	$values = array();
	foreach ( wc_get_orders( array( 'limit' => -1, 'status' => 'any', 'type' => 'shop_order' ) ) as $order ) {
		array_push( $values, $order->get_billing_first_name(), $order->get_billing_last_name(), $order->get_formatted_billing_full_name(), $order->get_billing_email(), $order->get_billing_phone(), $order->get_customer_note() );
		array_push( $values, $order->get_billing_address_1(), $order->get_billing_address_2(), $order->get_billing_city(), $order->get_billing_postcode() ); // Prasad by post.
		foreach ( $order->get_items() as $item ) {
			foreach ( array( '_pdm_names', '_pdm_gotra', '_pdm_sankalp', '_pdm_on_behalf' ) as $key ) {
				$values[] = (string) $item->get_meta( $key );
			}
		}
	}
	$values = array_values( array_unique( array_filter( array_map( 'trim', $values ), static fn( $v ) => mb_strlen( $v ) >= 3 ) ) );
	$values = array_merge( $values, array_map( 'esc_html', $values ) ); // TranslatePress may store them HTML-escaped.

	$removed = 0;
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) ) as $table ) {
		if ( ! $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM `{$table}` LIKE %s", 'original' ) ) ) {
			continue;
		}
		$where = "original REGEXP '^[^[:space:]@]+@[^[:space:]@]+\\\\.[[:alpha:]]+$'";
		if ( $values ) {
			$where .= ' OR original IN (' . implode( ',', array_fill( 0, count( $values ), '%s' ) ) . ')';
			$where  = $wpdb->prepare( $where, $values ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		$removed += (int) $wpdb->query( "DELETE FROM `{$table}` WHERE {$where}" ); // phpcs:ignore WordPress.DB
	}
	return $removed;
}

// Server-side translation, and TranslatePress's in-browser script (which also reports new text back to the server).
add_filter( 'trp_no_translate_selectors', static fn( $selectors ) => array_merge( (array) $selectors, pdm_private_selectors() ) );
add_filter( 'trp_skip_selectors_from_dynamic_translation', static fn( $selectors ) => array_merge( (array) $selectors, pdm_private_selectors() ) );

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
