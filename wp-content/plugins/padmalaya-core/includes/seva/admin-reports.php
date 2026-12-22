<?php
/**
 * Staff screens under the Padmalaya menu:
 *   - Pooja Bookings: the day's list for the priests (mark done, CSV, print)
 *   - Donations: by date range, totals by purpose, CSV for the accountant
 *   - Seva Settings: donation amounts, purposes, minimum
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'padmalaya', __( 'Pooja Bookings', 'padmalaya-core' ), __( 'Pooja Bookings', 'padmalaya-core' ), 'pdm_view_bookings', 'pdm-bookings', 'pdm_render_bookings_page' );
		add_submenu_page( 'padmalaya', __( 'Donations', 'padmalaya-core' ), __( 'Donations', 'padmalaya-core' ), 'pdm_view_donations', 'pdm-donations', 'pdm_render_donations_page' );
		add_submenu_page( 'padmalaya', __( 'Seva Settings', 'padmalaya-core' ), __( 'Seva Settings', 'padmalaya-core' ), PDM_ADMIN_CAP, 'pdm-seva-settings', 'pdm_render_seva_settings_page' );
	},
	20
);

function pdm_admin_styles(): void {
	?>
	<style>
		.pdm-admin .pdm-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 12px 0 16px; }
		.pdm-admin .pdm-cards { display: flex; flex-wrap: wrap; gap: 12px; margin: 16px 0; }
		.pdm-admin .pdm-cards > div { background: #fff; border: 1px solid #dcdcde; border-radius: 6px; padding: 12px 16px; min-width: 150px; }
		.pdm-admin .pdm-cards strong { display: block; font-size: 22px; line-height: 1.3; }
		.pdm-admin .pdm-days a { display: inline-block; padding: 6px 10px; border: 1px solid #dcdcde; border-radius: 4px; background: #fff; text-decoration: none; margin: 0 6px 6px 0; }
		.pdm-admin .pdm-days a.is-current { background: #2271b1; border-color: #2271b1; color: #fff; }
		.pdm-admin tr.is-done td { color: #646970; text-decoration: line-through; }
		.pdm-admin tr.is-done td.pdm-keep { text-decoration: none; }
		@media print {
			#adminmenumain, #wpadminbar, #wpfooter, .pdm-no-print, .notice, .update-nag { display: none !important; }
			#wpcontent { margin: 0 !important; padding: 0 !important; }
			.pdm-admin table { font-size: 12px; }
		}
	</style>
	<?php
}

/* ---------- Pooja bookings ---------- */

function pdm_booking_rows( string $date ): array {
	$rows = array();
	foreach ( pdm_booking_items( $date ) as $b ) {
		/** @var WC_Order $order */
		$order = $b['order'];
		/** @var WC_Order_Item_Product $item */
		$item   = $b['item'];
		$rows[] = array(
			'item_id' => $item->get_id(),
			'pooja'   => $item->get_name(),
			'names'   => (string) $item->get_meta( '_pdm_names' ),
			'gotra'   => (string) $item->get_meta( '_pdm_gotra' ),
			'sankalp' => (string) $item->get_meta( '_pdm_sankalp' ),
			'mode'    => pdm_mode_label( (string) $item->get_meta( '_pdm_mode' ) ),
			'devotee' => $order->get_formatted_billing_full_name(),
			'phone'   => $order->get_billing_phone(),
			'receipt' => $order->get_order_number(),
			'edit'    => current_user_can( 'edit_others_shop_orders' ) ? $order->get_edit_order_url() : '',
			'done'    => (int) $item->get_meta( '_pdm_done' ),
		);
	}
	usort( $rows, static fn( $a, $b ) => strcmp( $a['pooja'], $b['pooja'] ) );
	return $rows;
}

function pdm_render_bookings_page(): void {
	if ( ! current_user_can( 'pdm_view_bookings' ) ) {
		return;
	}
	$date = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) ) ) ?: wp_date( 'Y-m-d' ); // phpcs:ignore WordPress.Security.NonceVerification
	$rows = pdm_booking_rows( $date );
	$base = admin_url( 'admin.php?page=pdm-bookings' );
	$day  = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );

	$per_pooja = array();
	foreach ( $rows as $r ) {
		$per_pooja[ $r['pooja'] ] = ( $per_pooja[ $r['pooja'] ] ?? 0 ) + 1;
	}

	pdm_admin_styles();
	?>
	<div class="wrap pdm-admin">
		<h1><?php esc_html_e( 'Pooja Bookings', 'padmalaya-core' ); ?> · <?php echo esc_html( pdm_format_ymd( $date ) ); ?></h1>

		<div class="pdm-days pdm-no-print">
			<?php
			$today = current_datetime()->setTime( 0, 0 );
			for ( $i = 0; $i < 7; $i++ ) {
				$d     = $today->modify( "+{$i} days" );
				$ymd   = $d->format( 'Y-m-d' );
				$count = count( pdm_booking_items( $ymd ) );
				printf(
					'<a href="%1$s" class="%2$s">%3$s · <strong>%4$d</strong></a>',
					esc_url( add_query_arg( 'date', $ymd, $base ) ),
					$ymd === $date ? 'is-current' : '',
					esc_html( 0 === $i ? __( 'Today', 'padmalaya-core' ) : wp_date( 'D j M', $d->getTimestamp() ) ),
					(int) $count
				);
			}
			?>
		</div>

		<form class="pdm-toolbar pdm-no-print" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="pdm-bookings">
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '-1 day' )->format( 'Y-m-d' ), $base ) ); ?>">&larr; <?php esc_html_e( 'Previous day', 'padmalaya-core' ); ?></a>
			<input type="date" name="date" value="<?php echo esc_attr( $date ); ?>">
			<button class="button"><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '+1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><?php esc_html_e( 'Next day', 'padmalaya-core' ); ?> &rarr;</a>
			<span style="flex:1"></span>
			<button type="button" class="button" onclick="window.print()"><?php esc_html_e( 'Print list', 'padmalaya-core' ); ?></button>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pdm_bookings_csv&date=' . $date ), 'pdm_bookings_csv' ) ); ?>"><?php esc_html_e( 'Download CSV', 'padmalaya-core' ); ?></a>
		</form>

		<?php if ( $per_pooja ) : ?>
			<div class="pdm-cards">
				<?php foreach ( $per_pooja as $name => $n ) : ?>
					<div><strong><?php echo (int) $n; ?></strong><?php echo esc_html( $name ); ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'Pooja', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Name(s)', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Gotra', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Occasion', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Attendance', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Booked by', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
				<th class="pdm-no-print"><?php esc_html_e( 'Done', 'padmalaya-core' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No poojas are booked for this day.', 'padmalaya-core' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr class="<?php echo $r['done'] ? 'is-done' : ''; ?>">
					<td><strong><?php echo esc_html( $r['pooja'] ); ?></strong></td>
					<td><?php echo esc_html( $r['names'] ); ?></td>
					<td><?php echo esc_html( $r['gotra'] ); ?></td>
					<td><?php echo esc_html( $r['sankalp'] ); ?></td>
					<td><?php echo esc_html( $r['mode'] ); ?></td>
					<td><?php echo esc_html( $r['devotee'] ); ?><br><?php echo esc_html( $r['phone'] ); ?></td>
					<td class="pdm-keep"><?php echo $r['edit'] ? '<a href="' . esc_url( $r['edit'] ) . '">#' . esc_html( $r['receipt'] ) . '</a>' : '#' . esc_html( $r['receipt'] ); ?></td>
					<td class="pdm-keep pdm-no-print">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'pdm_toggle_done_' . $r['item_id'] ); ?>
							<input type="hidden" name="action" value="pdm_toggle_done">
							<input type="hidden" name="item_id" value="<?php echo (int) $r['item_id']; ?>">
							<input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>">
							<button class="button button-small"><?php echo $r['done'] ? esc_html__( 'Undo', 'padmalaya-core' ) : esc_html__( 'Mark done', 'padmalaya-core' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action(
	'admin_post_pdm_toggle_done',
	static function () {
		$item_id = absint( $_POST['item_id'] ?? 0 );
		if ( ! current_user_can( 'pdm_view_bookings' ) || ! check_admin_referer( 'pdm_toggle_done_' . $item_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		if ( wc_get_order_item_meta( $item_id, '_pdm_done', true ) ) {
			wc_delete_order_item_meta( $item_id, '_pdm_done' );
		} else {
			wc_update_order_item_meta( $item_id, '_pdm_done', time() );
		}
		$date = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ) );
		wp_safe_redirect( admin_url( 'admin.php?page=pdm-bookings' . ( $date ? '&date=' . $date : '' ) ) );
		exit;
	}
);

add_action(
	'admin_post_pdm_bookings_csv',
	static function () {
		if ( ! current_user_can( 'pdm_view_bookings' ) || ! check_admin_referer( 'pdm_bookings_csv' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		$date = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) ) ) ?: wp_date( 'Y-m-d' );
		$rows = array_map(
			static fn( $r ) => array( $date, $r['pooja'], $r['names'], $r['gotra'], $r['sankalp'], $r['mode'], $r['devotee'], $r['phone'], $r['receipt'], $r['done'] ? 'Yes' : 'No' ),
			pdm_booking_rows( $date )
		);
		pdm_send_csv( "pooja-bookings-{$date}.csv", array( 'Date', 'Pooja', 'Name(s)', 'Gotra', 'Occasion', 'Attendance', 'Booked by', 'Phone', 'Receipt', 'Done' ), $rows );
	}
);

/* ---------- Donations ---------- */

function pdm_donation_rows( string $from, string $to ): array {
	$orders = wc_get_orders(
		array(
			'status'       => PDM_PAID_STATUSES,
			'limit'        => -1,
			'date_created' => $from . '...' . $to,
			'orderby'      => 'date',
			'order'        => 'DESC',
		)
	);
	$rows = array();
	foreach ( $orders as $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( 'donation' !== $item->get_meta( '_pdm_type' ) ) {
				continue;
			}
			$rows[] = array(
				'date'      => $order->get_date_created() ? wp_date( 'j M Y, g:i A', $order->get_date_created()->getTimestamp() ) : '',
				'receipt'   => $order->get_order_number(),
				'edit'      => current_user_can( 'edit_others_shop_orders' ) ? $order->get_edit_order_url() : '',
				'donor'     => $order->get_formatted_billing_full_name(),
				'on_behalf' => (string) $item->get_meta( '_pdm_on_behalf' ),
				'phone'     => $order->get_billing_phone(),
				'email'     => $order->get_billing_email(),
				'purpose'   => (string) $item->get_meta( '_pdm_purpose' ),
				'amount'    => (float) $item->get_total(),
				'method'    => $order->get_payment_method_title(),
				'txn'       => $order->get_transaction_id(),
			);
		}
	}
	return $rows;
}

function pdm_report_range(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$from = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_GET['from'] ?? '' ) ) ) ?: current_datetime()->format( 'Y-m-01' );
	$to   = pdm_sanitize_date( sanitize_text_field( wp_unslash( $_GET['to'] ?? '' ) ) ) ?: wp_date( 'Y-m-d' );
	// phpcs:enable
	return $from <= $to ? array( $from, $to ) : array( $to, $from );
}

function pdm_render_donations_page(): void {
	if ( ! current_user_can( 'pdm_view_donations' ) ) {
		return;
	}
	[ $from, $to ] = pdm_report_range();
	$rows          = pdm_donation_rows( $from, $to );
	$total         = array_sum( array_column( $rows, 'amount' ) );
	$by_purpose    = array();
	foreach ( $rows as $r ) {
		$by_purpose[ $r['purpose'] ] = ( $by_purpose[ $r['purpose'] ] ?? 0 ) + $r['amount'];
	}
	arsort( $by_purpose );
	$csv = wp_nonce_url( admin_url( "admin-post.php?action=pdm_donations_csv&from={$from}&to={$to}" ), 'pdm_donations_csv' );

	pdm_admin_styles();
	?>
	<div class="wrap pdm-admin">
		<h1><?php esc_html_e( 'Donations', 'padmalaya-core' ); ?></h1>
		<form class="pdm-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="pdm-donations">
			<label><?php esc_html_e( 'From', 'padmalaya-core' ); ?> <input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"></label>
			<label><?php esc_html_e( 'To', 'padmalaya-core' ); ?> <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></label>
			<button class="button"><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
			<span style="flex:1"></span>
			<a class="button button-primary" href="<?php echo esc_url( $csv ); ?>"><?php esc_html_e( 'Download CSV', 'padmalaya-core' ); ?></a>
		</form>

		<div class="pdm-cards">
			<div><strong><?php echo esc_html( pdm_inr( $total ) ); ?></strong><?php esc_html_e( 'Total received', 'padmalaya-core' ); ?></div>
			<div><strong><?php echo (int) count( $rows ); ?></strong><?php esc_html_e( 'Donations', 'padmalaya-core' ); ?></div>
			<?php foreach ( $by_purpose as $purpose => $sum ) : ?>
				<div><strong><?php echo esc_html( pdm_inr( $sum ) ); ?></strong><?php echo esc_html( $purpose ); ?></div>
			<?php endforeach; ?>
		</div>

		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'Date', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Donor', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Contact', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Purpose', 'padmalaya-core' ); ?></th>
				<th style="text-align:right"><?php esc_html_e( 'Amount', 'padmalaya-core' ); ?></th>
				<th><?php esc_html_e( 'Paid by', 'padmalaya-core' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No donations in this period.', 'padmalaya-core' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['date'] ); ?></td>
					<td><?php echo $r['edit'] ? '<a href="' . esc_url( $r['edit'] ) . '">#' . esc_html( $r['receipt'] ) . '</a>' : '#' . esc_html( $r['receipt'] ); ?></td>
					<td><?php echo esc_html( $r['donor'] ); ?><?php echo $r['on_behalf'] ? '<br><em>' . esc_html( $r['on_behalf'] ) . '</em>' : ''; ?></td>
					<td><?php echo esc_html( $r['phone'] ); ?><br><?php echo esc_html( $r['email'] ); ?></td>
					<td><?php echo esc_html( $r['purpose'] ); ?></td>
					<td style="text-align:right"><strong><?php echo esc_html( pdm_inr( $r['amount'] ) ); ?></strong></td>
					<td><?php echo esc_html( $r['method'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action(
	'admin_post_pdm_donations_csv',
	static function () {
		if ( ! current_user_can( 'pdm_view_donations' ) || ! check_admin_referer( 'pdm_donations_csv' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		[ $from, $to ] = pdm_report_range();
		$rows          = array_map(
			static fn( $r ) => array( $r['date'], $r['receipt'], $r['donor'], $r['on_behalf'], $r['phone'], $r['email'], $r['purpose'], $r['amount'], $r['method'], $r['txn'] ),
			pdm_donation_rows( $from, $to )
		);
		pdm_send_csv( "donations-{$from}-to-{$to}.csv", array( 'Date', 'Receipt', 'Donor', 'In the name of', 'Phone', 'Email', 'Purpose', 'Amount (INR)', 'Paid by', 'Transaction ID' ), $rows );
	}
);

/* ---------- Seva settings ---------- */

add_action(
	'admin_init',
	static function () {
		register_setting(
			'pdm_seva_settings',
			'pdm_seva',
			array(
				'sanitize_callback' => static function ( $input ) {
					$input = is_array( $input ) ? $input : array();
					return array(
						'amounts'  => array_values( array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) ( $input['amounts'] ?? '' ) ) ) ) ),
						'purposes' => array_values( array_filter( array_map( 'sanitize_text_field', preg_split( '/\R/', (string) ( $input['purposes'] ?? '' ) ) ) ) ),
						'min'      => max( 1, absint( $input['min'] ?? 1 ) ),
					);
				},
			)
		);
	}
);
add_filter( 'option_page_capability_pdm_seva_settings', static fn() => PDM_ADMIN_CAP );

function pdm_render_seva_settings_page(): void {
	if ( ! current_user_can( PDM_ADMIN_CAP ) ) {
		return;
	}
	$s = pdm_seva_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Seva Settings', 'padmalaya-core' ); ?></h1>
		<p>
			<?php
			printf(
				/* translators: %s: link to WooCommerce products */
				esc_html__( 'Poojas, their prices and daily limits are managed under %s (look for the "Padmalaya seva" box on each product).', 'padmalaya-core' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Products', 'padmalaya-core' ) . '</a>'
			);
			?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'pdm_seva_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdm_amounts"><?php esc_html_e( 'Suggested donation amounts (₹)', 'padmalaya-core' ); ?></label></th>
					<td><input type="text" class="regular-text" id="pdm_amounts" name="pdm_seva[amounts]" value="<?php echo esc_attr( implode( ', ', $s['amounts'] ) ); ?>">
					<p class="description"><?php esc_html_e( 'Separate with commas, e.g. 101, 251, 501, 1001', 'padmalaya-core' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_purposes"><?php esc_html_e( 'Donation purposes', 'padmalaya-core' ); ?></label></th>
					<td><textarea class="large-text" rows="6" id="pdm_purposes" name="pdm_seva[purposes]"><?php echo esc_textarea( implode( "\n", $s['purposes'] ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One per line. The first is selected by default.', 'padmalaya-core' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_min"><?php esc_html_e( 'Minimum donation (₹)', 'padmalaya-core' ); ?></label></th>
					<td><input type="number" min="1" id="pdm_min" name="pdm_seva[min]" value="<?php echo esc_attr( $s['min'] ); ?>"></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php pdm_render_prasad_settings(); ?>
	</div>
	<?php
}
