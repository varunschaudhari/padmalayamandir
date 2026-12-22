<?php
/**
 * Seva (donations, pooja bookings, prasad) on top of WooCommerce: shared helpers.
 *
 * Model: one hidden WooCommerce product is the donation (amount chosen by the
 * devotee), and each pooja or prasad item is a hidden product with a fixed
 * price (see prasad.php for prasad orders). What the
 * devotee enters (purpose, date, names…) travels as cart item data and is
 * saved on the order line item, both as readable meta (shown in emails and
 * the order screen) and as hidden `_pdm_*` meta used for reports.
 */

defined( 'ABSPATH' ) || exit;

/** Order statuses that count as paid (and therefore as a confirmed booking). */
const PDM_PAID_STATUSES   = array( 'processing', 'completed' );
const PDM_DONATION_MAX    = 500000;
const PDM_BOOKING_DAYS    = 180;
const PDM_DONATION_SKU    = 'pdm-donation';

function pdm_seva_defaults(): array {
	return array(
		'amounts'  => array( 101, 251, 501, 1001, 2101, 5001 ),
		'purposes' => array(
			'Where it is needed most',
			'Daily pooja and naivedya',
			'Festival seva',
			'Temple upkeep and the lotus pond',
		),
		'min'      => 11,
	);
}

function pdm_seva_settings(): array {
	$saved = get_option( 'pdm_seva', array() );
	$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), pdm_seva_defaults() );

	$s['amounts']  = array_values( array_unique( array_filter( array_map( 'absint', (array) $s['amounts'] ) ) ) );
	$s['purposes'] = array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) $s['purposes'] ) ) ) );
	$s['min']      = max( 1, absint( $s['min'] ) );

	if ( ! $s['amounts'] ) {
		$s['amounts'] = pdm_seva_defaults()['amounts'];
	}
	if ( ! $s['purposes'] ) {
		$s['purposes'] = pdm_seva_defaults()['purposes'];
	}
	return $s;
}

/** ₹ amount with Indian digit grouping: 100000 → ₹1,00,000. */
function pdm_inr( $amount ): string {
	$n      = (int) round( (float) $amount );
	$digits = (string) abs( $n );
	if ( strlen( $digits ) > 3 ) {
		$head   = preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', substr( $digits, 0, -3 ) );
		$digits = $head . ',' . substr( $digits, -3 );
	}
	return ( $n < 0 ? '-' : '' ) . '₹' . $digits;
}

/** 'donation', 'pooja', 'prasad' or '' for any other product. */
function pdm_product_kind( $product ): string {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product ) {
		return '';
	}
	$kind = $product->get_meta( '_pdm_kind' );
	return in_array( $kind, array( 'donation', 'pooja', 'prasad' ), true ) ? $kind : '';
}

function pdm_donation_product(): ?WC_Product {
	$id = wc_get_product_id_by_sku( PDM_DONATION_SKU );
	$p  = $id ? wc_get_product( $id ) : null;
	return ( $p && 'publish' === $p->get_status() ) ? $p : null;
}

/** @return WC_Product[] Published pooja products in menu order. */
function pdm_pooja_products(): array {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_pdm_kind', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => 'pooja', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	return array_values( array_filter( array_map( 'wc_get_product', $ids ) ) );
}

/** Pooja or prasad name in the page language: the Marathi name from the product on Marathi pages. */
function pdm_pooja_name( WC_Product $p ): string {
	$mr = (string) $p->get_meta( '_pdm_mr_name' );
	return ( $mr && pdm_is_marathi() ) ? $mr : $p->get_name();
}

/** Pooja settings stored on the product. */
function pdm_pooja_config( WC_Product $p ): array {
	return array(
		'mr'    => (string) $p->get_meta( '_pdm_mr_name' ),
		'days'  => 'sankashti' === $p->get_meta( '_pdm_days' ) ? 'sankashti' : 'any',
		'limit' => absint( $p->get_meta( '_pdm_daily_limit' ) ),
	);
}

function pdm_tomorrow(): string {
	return current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
}

function pdm_last_booking_day(): string {
	return current_datetime()->modify( '+' . PDM_BOOKING_DAYS . ' days' )->format( 'Y-m-d' );
}

/** Upcoming Sankashti dates (from tomorrow) that can be booked: [ 'Y-m-d' => label ]. */
function pdm_bookable_sankashti_dates(): array {
	$out = array();
	foreach ( pdm_upcoming_festivals( 30, 'sankashti' ) as $f ) {
		if ( $f['date'] >= pdm_tomorrow() && $f['date'] <= pdm_last_booking_day() ) {
			$label = wp_date( 'l, j F Y', $f['timestamp'] );
			if ( $f['is_angarki'] ) {
				$label .= ' · ' . __( 'Angarki', 'padmalaya-core' );
			}
			$out[ $f['date'] ] = $label;
		}
	}
	return $out;
}

function pdm_format_ymd( string $ymd, string $format = 'l, j F Y' ): string {
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
	return $dt ? wp_date( $format, $dt->getTimestamp() ) : $ymd;
}

function pdm_mode_label( string $mode ): string {
	return 'absentia' === $mode
		? __( 'Perform in my absence', 'padmalaya-core' )
		: __( 'I will attend', 'padmalaya-core' );
}

/**
 * Paid pooja booking line items for a date (optionally one pooja).
 * Queries the order-item tables directly, so it works with both HPOS and
 * legacy order storage.
 *
 * @return array<int, array{order: WC_Order, item: WC_Order_Item_Product}>
 */
function pdm_booking_items( string $date, int $product_id = 0 ): array {
	global $wpdb;

	$sql    = "SELECT oi.order_item_id, oi.order_id
		FROM {$wpdb->prefix}woocommerce_order_items oi
		INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta d
			ON d.order_item_id = oi.order_item_id AND d.meta_key = '_pdm_date' AND d.meta_value = %s";
	$params = array( $date );
	if ( $product_id ) {
		$sql     .= " INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta p
			ON p.order_item_id = oi.order_item_id AND p.meta_key = '_product_id' AND p.meta_value = %s";
		$params[] = (string) $product_id;
	}
	$sql .= ' ORDER BY oi.order_item_id ASC';

	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery

	$out = array();
	foreach ( $rows as $row ) {
		$order = wc_get_order( (int) $row->order_id );
		if ( ! $order || ! in_array( $order->get_status(), PDM_PAID_STATUSES, true ) ) {
			continue;
		}
		$item = $order->get_item( (int) $row->order_item_id );
		if ( $item instanceof WC_Order_Item_Product ) {
			$out[] = array( 'order' => $order, 'item' => $item );
		}
	}
	return $out;
}

/** Stream a CSV download (UTF-8 with BOM so Excel shows Marathi correctly). */
function pdm_send_csv( string $filename, array $header, array $rows ): void {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, $header );
	foreach ( $rows as $row ) {
		// Neutralise spreadsheet formulas in devotee-entered text.
		$row = array_map( static fn( $v ) => is_string( $v ) && preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v, $row );
		fputcsv( $out, $row );
	}
	fclose( $out );
	exit;
}
