<?php
/**
 * Seed pages and festival dates. Run by provision.sh via `wp eval-file`.
 * Idempotent: pages are matched by slug and festivals by date + title, so
 * running it again updates rather than duplicates. Existing page content is
 * never overwritten (staff edits are safe).
 */

defined( 'ABSPATH' ) || exit;

global $wpdb;

$p =static fn( string $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";

/* ---------- Photos: Media Library (used by pages below and the Gallery) ---------- */

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

// Openly licensed photos shipped with the theme (see assets/images/photos/CREDITS.md).
$photo_credit = 'Photo: Wind Hashira, CC BY-SA 4.0 (Wikimedia Commons)';
$photos       = array(
	'shikhara'        => array( 'padmalaya-shikhara.jpg', 'The shikhara of Shri Kshetra Padmalaya', 'The stone shikhara of the Padmalaya temple against a cloudy sky' ),
	'shikhara-detail' => array( 'padmalaya-shikhara-detail.jpg', 'Carved figures below the spire', 'Carved figures and the cornice below the brick spire of the Padmalaya temple' ),
);
$photo_ids    = array();
foreach ( $photos as $key => [ $file, $title, $alt ] ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_pdm_photo', 'meta_value' => $key, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $found ) {
		$photo_ids[ $key ] = $found[0];
		continue;
	}
	$tmp = wp_tempnam( $file );
	copy( get_theme_file_path( 'assets/images/photos/' . $file ), $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $title, array( 'post_excerpt' => $photo_credit ) );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "Could not import {$file}: " . $id->get_error_message() );
		continue;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_pdm_photo', $key );
	$photo_ids[ $key ] = $id;
	WP_CLI::log( "Imported photo into the Media Library: {$file}" );
}


// Rich pages: block markup in scripts/data/pages/<slug>.html.
// {{photo:KEY:id|url|alt|caption}} tokens are filled from the photos imported above.
$page_file = static function ( string $slug ) use ( $photo_ids ): string {
	$html = (string) file_get_contents( __DIR__ . "/data/pages/{$slug}.html" );
	return preg_replace_callback(
		'/\{\{photo:([\w-]+):(id|url|alt|caption)\}\}/',
		static function ( $m ) use ( $photo_ids ) {
			$id = $photo_ids[ $m[1] ] ?? 0;
			return match ( $m[2] ) {
				'id'      => (string) $id,
				'url'     => esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ),
				'alt'     => esc_attr( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
				'caption' => esc_html( (string) wp_get_attachment_caption( $id ) ),
			};
		},
		$html
	);
};

$pages = array(
	'home'         => array( 'Home', '' ),
	'news'         => array( 'News', '' ),
	'darshan'      => array( 'Darshan & Aarti', $page_file( 'darshan' ) ),
	'history'      => array( 'History', $page_file( 'history' ) ),
	'festivals'    => array( 'Festival Calendar', $page_file( 'festivals' ) ),
	'seva'         => array(
		'Seva',
		$p( 'There are many ways to take part in the seva at Shri Kshetra Padmalaya, whether you are at the temple or far away.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Donate</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Support the daily pooja, festival seva and the care of the temple. <a href="/donate/">Make a donation</a>.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Book a pooja</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Abhishek, naivedya and special poojas, performed in your name on the date you choose. <a href="/book-pooja/">See the poojas</a>.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Prasad</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Modak, laddu and panchakhadya prasad, to collect at the temple or receive at home by post. <a href="/prasad/">Order prasad</a>.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Volunteer</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Lend a hand on Sankashti and festival days: darshan queues, annadan, upkeep and more. <a href="/volunteer/">Become a volunteer</a>.' ),
	),
	'donate'       => array(
		'Donate',
		$p( 'Your offering supports the daily pooja, festival seva and the care of the temple and its lotus pond. Pay by UPI, debit or credit card, or netbanking, and receive your receipt immediately.' )
			. "\n\n<!-- wp:padmalaya/donate-form /-->",
	),
	'book-pooja'   => array(
		'Book a Pooja',
		$p( 'Book a pooja at Shri Kshetra Padmalaya for a date of your choice. The priests perform it in the name(s) you give, whether or not you can attend.' )
			. "\n\n<!-- wp:padmalaya/pooja-list /-->",
	),
	'prasad'       => array(
		'Prasad',
		$p( 'Order prasad offered to Shri Ganesh at Padmalaya. Collect it at the temple on the day you choose, or have it sent to your home by post anywhere in India.' )
			. "\n\n<!-- wp:padmalaya/prasad-form /-->",
	),
	'volunteer'    => array(
		'Volunteer',
		$p( 'On Sankashti and festival days thousands of devotees come to Padmalaya. Volunteers help the darshan queues move gently, serve annadan, and keep the temple and its lotus pond clean.' )
			. "\n\n" . $p( 'Offer your seva below. The temple office will call you before the next festival to plan it.' )
			. "\n\n<!-- wp:padmalaya/volunteer-form /-->",
	),
	'live-darshan' => array( 'Live Darshan', $page_file( 'live-darshan' ) ),
	'gallery'      => array( 'Gallery', '' ), // Filled by the Gallery step below.
	'visit'        => array( 'Plan Your Visit', $page_file( 'visit' ) ),
	// Linked from the footer, the app's More screen and the Google Play listing.
	'privacy-policy' => array( 'Privacy Policy', $page_file( 'privacy-policy' ) ),
);

// WordPress creates a draft "Privacy Policy" page on install that holds only its own template;
// remove it so the loop below creates ours under the same address.
$wp_privacy = get_page_by_path( 'privacy-policy', OBJECT, 'page' );
if ( $wp_privacy && 'draft' === $wp_privacy->post_status ) {
	wp_delete_post( $wp_privacy->ID, true );
}

$ids = array();
foreach ( $pages as $slug => [ $title, $content ] ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		$ids[ $slug ] = $existing->ID;
		// Upgrade placeholder content, but only on pages nobody has edited since seeding.
		if ( $content && $existing->post_content !== $content && $existing->post_modified_gmt === $existing->post_date_gmt ) {
			wp_update_post( array( 'ID' => $existing->ID, 'post_content' => $content ) );
			$wpdb->update( $wpdb->posts, array( 'post_modified_gmt' => $existing->post_date_gmt, 'post_modified' => $existing->post_date ), array( 'ID' => $existing->ID ) );
			clean_post_cache( $existing->ID ); // Keep "never edited" detectable on the next run.
			WP_CLI::log( "Updated placeholder content on /{$slug}/" );
		}
		continue;
	}
	$ids[ $slug ] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $content,
		),
		true
	);
	WP_CLI::log( "Created page /{$slug}/" );
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'page_for_posts', $ids['news'] );
update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] ); // WooCommerce links to it at checkout.

// Remove WordPress's sample content.
foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
	$sample = get_page_by_path( $slug, OBJECT, $type );
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
}

// Festivals: scripts/data/festivals.json → [{ "date": "YYYY-MM-DD", "title": "...", "kind": "sankashti|festival", "moonrise": "HH:MM", "excerpt": "..." }]
$file = __DIR__ . '/data/festivals.json';
if ( is_readable( $file ) ) {
	$rows = json_decode( (string) file_get_contents( $file ), true );
	foreach ( (array) $rows as $row ) {
		$date = pdm_sanitize_date( $row['date'] ?? '' );
		if ( ! $date || empty( $row['title'] ) ) {
			continue;
		}
		$found = get_posts(
			array(
				'post_type'   => 'pdm_festival',
				'post_status' => 'any',
				'title'       => $row['title'],
				'meta_key'    => '_pdm_date', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $date, // phpcs:ignore WordPress.DB.SlowDBQuery
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		$id = $found ? $found[0] : wp_insert_post(
			array(
				'post_type'    => 'pdm_festival',
				'post_status'  => 'publish',
				'post_title'   => $row['title'],
				'post_excerpt' => $row['excerpt'] ?? '',
			)
		);
		update_post_meta( $id, '_pdm_date', $date );
		update_post_meta( $id, '_pdm_kind', pdm_sanitize_kind( $row['kind'] ?? '' ) );
		update_post_meta( $id, '_pdm_moonrise', pdm_sanitize_time_or_empty( $row['moonrise'] ?? '' ) );
	}
	WP_CLI::log( 'Festival calendar: ' . count( (array) $rows ) . ' entries.' );
}

/* ---------- Gallery page: the imported photos + credits ---------- */

$gallery = get_page_by_path( 'gallery', OBJECT, 'page' );
if ( $gallery && $photo_ids && ! str_contains( $gallery->post_content, 'wp:gallery' ) && $gallery->post_modified_gmt === $gallery->post_date_gmt ) {
	$images = '';
	foreach ( $photo_ids as $id ) {
		$images .= sprintf(
			"\n<!-- wp:image {\"id\":%1\$d,\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"%2\$s\" alt=\"%3\$s\" class=\"wp-image-%1\$d\"/><figcaption class=\"wp-element-caption\">%4\$s</figcaption></figure>\n<!-- /wp:image -->\n",
			$id,
			esc_url( wp_get_attachment_image_url( $id, 'large' ) ),
			esc_attr( get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
			esc_html( wp_get_attachment_caption( $id ) )
		);
	}
	$content = $p( 'Photographs of Shri Kshetra Padmalaya. More photographs of the temple, the lotus pond and festivals will be added soon.' )
		. "\n\n<!-- wp:gallery {\"columns\":2,\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-2 is-cropped\">{$images}</figure>\n<!-- /wp:gallery -->\n\n"
		. "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\" id=\"photo-credits\">Photo credits</h2>\n<!-- /wp:heading -->\n\n"
		. $p( 'Photographs of the shikhara: Wind Hashira, via Wikimedia Commons, licensed CC BY-SA 4.0. Cropped and resized for this website.' )
		. "\n\n<!-- wp:list -->\n<ul class=\"wp-block-list\"><!-- wp:list-item -->\n<li><a href=\"https://commons.wikimedia.org/wiki/File:Temple002.jpg\">Original photo</a></li>\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n<li><a href=\"https://creativecommons.org/licenses/by-sa/4.0/\">Licence</a></li>\n<!-- /wp:list-item --></ul>\n<!-- /wp:list -->\n\n"
		. $p( 'Do you have photographs of Padmalaya that you would be happy to share? Please contact the temple office.' );
	wp_update_post( array( 'ID' => $gallery->ID, 'post_content' => $content ) );
	$wpdb->update( $wpdb->posts, array( 'post_modified_gmt' => $gallery->post_date_gmt, 'post_modified' => $gallery->post_date ), array( 'ID' => $gallery->ID ) );
	clean_post_cache( $gallery->ID );
	WP_CLI::log( 'Gallery page: added the photos and credits.' );
}

/* ---------- Seva: WooCommerce pages, products, payment gateways ---------- */

if ( ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::warning( 'WooCommerce is not active: skipping seva setup.' );
	return;
}

// WooCommerce's own pages (cart, checkout, my account). Checkout uses the classic
// shortcode so the trimmed-down field list in padmalaya-core applies.
WC_Install::create_pages();
$classic = array(
	'checkout' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
	'cart'     => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
);
foreach ( $classic as $page => $content ) {
	$page_id = wc_get_page_id( $page );
	if ( $page_id > 0 && ! str_contains( (string) get_post_field( 'post_content', $page_id ), "[woocommerce_{$page}]" ) ) {
		wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ) );
		WP_CLI::log( "Switched the {$page} page to the classic shortcode." );
	}
}

$seva = json_decode( (string) file_get_contents( __DIR__ . '/data/seva.json' ), true );

$upsert = static function ( string $sku ): WC_Product_Simple {
	$id = wc_get_product_id_by_sku( $sku );
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p instanceof WC_Product_Simple ) {
		$p = new WC_Product_Simple();
		$p->set_sku( $sku );
	}
	$p->set_status( 'publish' );
	$p->set_virtual( true );
	$p->set_sold_individually( true );
	$p->set_catalog_visibility( 'hidden' );
	$p->set_tax_status( 'none' );
	return $p;
};

// The donation product: devotees choose the amount; this price is only a placeholder.
$donation = $upsert( $seva['donation']['sku'] );
if ( ! $donation->get_id() ) {
	$donation->set_name( $seva['donation']['name'] );
	$donation->set_regular_price( '1' );
}
$donation->update_meta_data( '_pdm_kind', 'donation' );
$donation->save();

// Example poojas. Existing products keep staff edits (name, price, limit…).
foreach ( $seva['poojas'] as $i => $row ) {
	$pooja = $upsert( $row['sku'] );
	if ( ! $pooja->get_id() ) {
		$pooja->set_name( $row['name'] );
		$pooja->set_regular_price( (string) $row['price'] );
		$pooja->set_short_description( $row['description'] );
		$pooja->set_menu_order( $i );
		$pooja->update_meta_data( '_pdm_mr_name', $row['mr'] );
		$pooja->update_meta_data( '_pdm_days', $row['days'] );
		$pooja->update_meta_data( '_pdm_daily_limit', (int) $row['limit'] );
		WP_CLI::log( "Created pooja: {$row['name']}" );
	}
	$pooja->update_meta_data( '_pdm_kind', 'pooja' );
	$pooja->save();
}

// Example prasad. Existing products keep staff edits; prasad is ordered in quantities.
foreach ( $seva['prasad'] ?? array() as $i => $row ) {
	$item = $upsert( $row['sku'] );
	$item->set_sold_individually( false );
	if ( ! $item->get_id() ) {
		$item->set_name( $row['name'] );
		$item->set_regular_price( (string) $row['price'] );
		$item->set_short_description( $row['description'] );
		$item->set_menu_order( $i );
		$item->update_meta_data( '_pdm_mr_name', $row['mr'] );
		$item->update_meta_data( '_pdm_postable', $row['postable'] ? 'yes' : 'no' );
		WP_CLI::log( "Created prasad: {$row['name']}" );
	}
	$item->update_meta_data( '_pdm_kind', 'prasad' );
	$item->save();
}

// Razorpay: enabled only when keys are provided in .env (test keys start with rzp_test_).
$key_id     = (string) getenv( 'RAZORPAY_KEY_ID' );
$key_secret = (string) getenv( 'RAZORPAY_KEY_SECRET' );
$rzp        = (array) get_option( 'woocommerce_razorpay_settings', array() );
if ( $key_id && $key_secret ) {
	$rzp = array_merge(
		$rzp,
		array(
			'enabled'               => 'yes',
			'title'                 => 'UPI, cards and netbanking (Razorpay)',
			'description'           => 'Pay securely by UPI, debit or credit card, or netbanking.',
			'key_id'                => $key_id,
			'key_secret'            => $key_secret,
			'payment_action'        => 'capture',
		)
	);
	WP_CLI::log( 'Razorpay enabled with key ' . substr( $key_id, 0, 9 ) . '…' . ( str_starts_with( $key_id, 'rzp_test_' ) ? ' (TEST mode)' : ' (LIVE keys!)' ) );
} else {
	$rzp['enabled'] = 'no';
	WP_CLI::log( 'Razorpay not enabled: set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env and run setup again.' );
}
// Razorpay's default success text talks about "shopping"; use temple wording either way.
$rzp['order_success_message'] = 'Thank you. Your offering has been received.';
update_option( 'woocommerce_razorpay_settings', $rzp );
update_option( 'woocommerce_gateway_order', array( 'razorpay' => 0, 'pdm_test' => 1 ) );

/* ---------- Marathi: TranslatePress (English at /, Marathi at /mr/) ---------- */

if ( ! class_exists( 'TRP_Translate_Press' ) ) {
	WP_CLI::warning( 'TranslatePress is not active: skipping Marathi setup.' );
	return;
}

update_option(
	'trp_settings',
	array_merge(
		(array) get_option( 'trp_settings', array() ),
		array(
			'default-language'                     => 'en_US',
			'translation-languages'                => array( 'en_US', 'mr' ),
			'publish-languages'                    => array( 'en_US', 'mr' ),
			'url-slugs'                            => array( 'en_US' => 'en', 'mr' => 'mr' ),
			'add-subdirectory-to-default-language' => 'no',
			'native_or_english_name'               => 'native_name',
			'trp-ls-floater'                       => 'no', // The theme header has its own English | मराठी switch.
		)
	)
);

// TranslatePress 3.x keeps its floating switcher in a separate option; the header has our own switch.
$switcher                       = (array) get_option( 'trp_language_switcher_settings', array() );
$switcher['floater']            = array_merge( (array) ( $switcher['floater'] ?? array() ), array( 'enabled' => false ) );
update_option( 'trp_language_switcher_settings', $switcher );

// Same table set-up TranslatePress runs when its settings page is saved.
$trp_query = TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
$trp_query->check_table( 'en_US', 'mr' );
$gettext_tables = $trp_query->get_query_component( 'gettext_table_creation' );
foreach ( array( 'en_US', 'mr' ) as $lang ) {
	$gettext_tables->check_gettext_table( $lang );
}
$trp_query->check_original_table();
$trp_query->check_original_meta_table();
$gettext_tables->check_gettext_original_table();
$gettext_tables->check_gettext_original_meta_table();

// Visit the Marathi pages once so TranslatePress registers their strings exactly as rendered.
$internal = rtrim( (string) ( getenv( 'PDM_INTERNAL_URL' ) ?: home_url() ), '/' );
foreach ( array( '/', '/darshan/', '/history/', '/festivals/', '/seva/', '/donate/', '/book-pooja/', '/prasad/', '/volunteer/', '/live-darshan/', '/gallery/', '/visit/', '/news/', '/cart/', '/no-such-page/' ) as $path ) {
	wp_remote_get( $internal . '/mr' . $path, array( 'timeout' => 60 ) );
}

// Apply translations, matching on the decoded text; register any string not seen yet.
$dictionary = $trp_query->get_table_name( 'mr' );
$map        = array_filter( (array) json_decode( (string) file_get_contents( __DIR__ . '/data/translations-mr.json' ), true ), static fn( $k ) => '_' !== $k[0], ARRAY_FILTER_USE_KEY );
// WordPress turns ' and " into curly quotes on output, so compare with straight quotes.
$decode     = static fn( string $s ) => trim( str_replace( array( '‘', '’', '“', '”' ), array( "'", "'", '"', '"' ), html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
$ids_for    = static function () use ( $wpdb, $dictionary, $decode ): array {
	$by = array();
	foreach ( $wpdb->get_results( "SELECT id, original FROM `{$dictionary}`" ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by[ $decode( $row->original ) ][] = (int) $row->id;
	}
	return $by;
};
$ids     = $ids_for();
$missing = array_diff_key( $map, $ids );
if ( $missing ) {
	$trp_query->insert_strings( array_map( 'esc_html', array_keys( $missing ) ), 'mr' );
	$ids = $ids_for();
}
$matched = 0;
foreach ( $map as $en => $mr ) {
	foreach ( $ids[ $en ] ?? array() as $id ) {
		$wpdb->update( $dictionary, array( 'translated' => $mr, 'status' => 2 ), array( 'id' => $id ) );
		++$matched;
	}
}
WP_CLI::log( sprintf( 'Marathi: %d of %d dictionary strings matched and translated.', count( array_intersect_key( $map, $ids ) ), count( $map ) ) );
