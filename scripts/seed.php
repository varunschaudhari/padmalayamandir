<?php
/**
 * Seed pages and festival dates. Run by provision.sh via `wp eval-file`.
 * Idempotent: pages are matched by slug and festivals by date + title, so
 * running it again updates rather than duplicates. Existing page content is
 * never overwritten (staff edits are safe).
 */

defined( 'ABSPATH' ) || exit;

$p = static fn( string $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->";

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
	'seva'         => array( 'Seva', $p( 'Ways to take part in the seva at Padmalaya: donations, pooja bookings, prasad, volunteering during festivals and more.' ) ),
	'donate'       => array( 'Donate', $p( 'Online donations are being set up. Payments will be accepted by UPI, card and netbanking through Razorpay.' ) ),
	'book-pooja'   => array( 'Book a Pooja', $p( 'Online pooja and abhishek booking is being set up.' ) ),
	'live-darshan' => array( 'Live Darshan', $p( 'Live darshan of the aarti will be streamed here on Sankashti and festival days.' ) ),
	'gallery'      => array( 'Gallery', $p( 'Photographs of the temple, the lotus pond and festivals will appear here.' ) ),
	'visit'        => array( 'Plan Your Visit', $p( 'How to reach Padmalaya, darshan timings, and what to know before you visit.' ) ),
);

$ids = array();
foreach ( $pages as $slug => [ $title, $content ] ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing ) {
		$ids[ $slug ] = $existing->ID;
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
