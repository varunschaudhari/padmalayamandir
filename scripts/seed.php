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

$pages = array(
	'home'         => array( 'Home', '' ),
	'news'         => array( 'News', '' ),
	'darshan'      => array(
		'Darshan & Aarti',
		$p( 'Darshan and aarti timings at Shri Kshetra Padmalaya. Timings may be extended on Sankashti Chaturthi and festival days.' )
			. "\n\n<!-- wp:padmalaya/timings /-->",
	),
	'history'      => array( 'History', $p( 'The full history of the kshetra will be published here after review by the temple trust.' ) ),
	'festivals'    => array(
		'Festival Calendar',
		$p( 'Upcoming Sankashti Chaturthi dates and festivals at Padmalaya. Angarki Chaturthi (a Sankashti on a Tuesday) is highlighted.' )
			. "\n\n<!-- wp:padmalaya/festivals {\"count\":30} /-->",
	),
	'seva'         => array(
		'Seva',
		$p( 'There are many ways to take part in the seva at Shri Kshetra Padmalaya, whether you are at the temple or far away.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Donate</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Support the daily pooja, festival seva and the care of the temple. <a href="/donate/">Make a donation</a>.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Book a pooja</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Abhishek, naivedya and special poojas, performed in your name on the date you choose. <a href="/book-pooja/">See the poojas</a>.' )
			. "\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Coming soon</h2>\n<!-- /wp:heading -->\n\n"
			. $p( 'Prasad by post, volunteering during festivals, and reminders for Sankashti and festivals.' ),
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
	'live-darshan' => array( 'Live Darshan', $p( 'Live darshan of the aarti will be streamed here on Sankashti and festival days.' ) ),
	'gallery'      => array( 'Gallery', $p( 'Photographs of the temple, the lotus pond and festivals will appear here.' ) ),
	'visit'        => array( 'Plan Your Visit', $p( 'How to reach Padmalaya, darshan timings, and what to know before you visit.' ) ),
);

$ids = array();
foreach ( $pages as $slug => [ $title, $content ] ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		$ids[ $slug ] = $existing->ID;
		// Upgrade placeholder content, but only on pages nobody has edited since seeding.
		if ( $content && $existing->post_content !== $content && $existing->post_modified_gmt === $existing->post_date_gmt ) {
			wp_update_post( array( 'ID' => $existing->ID, 'post_content' => $content ) );
			$wpdb->update( $wpdb->posts, array( 'post_modified_gmt' => $existing->post_date_gmt, 'post_modified' => $existing->post_date ), array( 'ID' => $existing->ID ) );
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
