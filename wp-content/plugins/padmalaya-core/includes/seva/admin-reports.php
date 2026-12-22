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
	$csv  = wp_nonce_url( admin_url( 'admin-post.php?action=pdm_bookings_csv&date=' . $date ), 'pdm_bookings_csv' );

	$per_pooja = array();
	foreach ( $rows as $r ) {
		$per_pooja[ $r['pooja'] ] = ( $per_pooja[ $r['pooja'] ] ?? 0 ) + 1;
	}
	arsort( $per_pooja );
	$done   = count( array_filter( array_column( $rows, 'done' ) ) );
	$counts = array();
	$today  = current_datetime()->setTime( 0, 0 );
	for ( $i = 0; $i < 7; $i++ ) {
		$ymd            = $today->modify( "+{$i} days" )->format( 'Y-m-d' );
		$counts[ $ymd ] = count( pdm_booking_items( $ymd ) );
	}
	$absentia = pdm_mode_label( 'absentia' );
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Pooja Bookings', 'padmalaya-core' ),
			'पूजा नोंदणी',
			/* translators: %s: date */
			sprintf( __( 'The priests\' list for %s. Tick each pooja when it has been performed.', 'padmalaya-core' ), pdm_format_ymd( $date ) ),
			'<button type="button" class="button" onclick="window.print()"><span class="dashicons dashicons-printer" aria-hidden="true"></span>' . esc_html__( 'Print list', 'padmalaya-core' ) . '</button>'
			. '<a class="button button-primary" href="' . esc_url( $csv ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download CSV', 'padmalaya-core' ) . '</a>'
		);
		echo pdm_admin_days( $counts, $date, $base ); // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<div class="pdm-panel pdm-filters pdm-no-print">
			<form class="pdm-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="pdm-bookings">
				<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '-1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span><?php esc_html_e( 'Previous day', 'padmalaya-core' ); ?></a>
				<input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" aria-label="<?php esc_attr_e( 'Date', 'padmalaya-core' ); ?>">
				<button class="button"><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $day->modify( '+1 day' )->format( 'Y-m-d' ), $base ) ); ?>"><?php esc_html_e( 'Next day', 'padmalaya-core' ); ?><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>
			</form>
		</div>

		<?php if ( $rows ) : ?>
			<div class="pdm-stats">
				<?php
				echo pdm_admin_stat( (string) count( $rows ), __( 'Poojas booked', 'padmalaya-core' ), 'buddicons-community', 'saffron' ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo pdm_admin_stat( $done . ' / ' . count( $rows ), __( 'Performed', 'padmalaya-core' ), 'yes-alt', $done === count( $rows ) ? 'green' : 'grey' ); // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $per_pooja as $name => $n ) {
					echo pdm_admin_stat( (string) $n, (string) $name, 'star-filled', 'gold' ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</div>
		<?php endif; ?>

		<section class="pdm-panel pdm-panel--flush">
			<div class="pdm-panel__head">
				<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
				<h2><?php echo esc_html( pdm_format_ymd( $date ) ); ?></h2>
			</div>
			<?php if ( ! $rows ) : ?>
				<?php echo pdm_admin_empty( __( 'No poojas are booked for this day.', 'padmalaya-core' ), 'buddicons-community' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<div class="pdm-table-wrap">
					<table class="pdm-table">
						<thead><tr>
							<th><?php esc_html_e( 'Pooja', 'padmalaya-core' ); ?></th>
							<th><?php esc_html_e( 'Name(s)', 'padmalaya-core' ); ?></th>
							<th><?php esc_html_e( 'Occasion', 'padmalaya-core' ); ?></th>
							<th><?php esc_html_e( 'Booked by', 'padmalaya-core' ); ?></th>
							<th><?php esc_html_e( 'Receipt', 'padmalaya-core' ); ?></th>
							<th class="pdm-actions pdm-no-print"><?php esc_html_e( 'Done', 'padmalaya-core' ); ?></th>
						</tr></thead>
						<tbody>
						<?php foreach ( $rows as $r ) : ?>
							<tr class="<?php echo $r['done'] ? 'is-done' : ''; ?>">
								<td>
									<span class="pdm-strong"><?php echo esc_html( $r['pooja'] ); ?></span><br>
									<?php echo $r['mode'] === $absentia ? pdm_admin_pill( $r['mode'], 'gold', 'admin-home' ) : pdm_admin_pill( $r['mode'], 'green', 'admin-users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</td>
								<td>
									<span class="pdm-strike pdm-strong"><?php echo esc_html( $r['names'] ); ?></span>
									<?php if ( $r['gotra'] ) : ?>
										<span class="pdm-sub"><?php echo esc_html( __( 'Gotra', 'padmalaya-core' ) . ': ' . $r['gotra'] ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $r['sankalp'] ); ?></td>
								<td>
									<?php echo esc_html( $r['devotee'] ); ?>
									<?php if ( $r['phone'] ) : ?>
										<span class="pdm-sub"><a class="pdm-tel" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $r['phone'] ) ); ?>"><span class="dashicons dashicons-phone" aria-hidden="true"></span><?php echo esc_html( $r['phone'] ); ?></a></span>
									<?php endif; ?>
								</td>
								<td><?php echo $r['edit'] ? '<a class="pdm-receipt" href="' . esc_url( $r['edit'] ) . '">#' . esc_html( $r['receipt'] ) . '</a>' : '<span class="pdm-receipt">#' . esc_html( $r['receipt'] ) . '</span>'; ?></td>
								<td class="pdm-actions pdm-no-print">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pdm-inline-form">
										<?php wp_nonce_field( 'pdm_toggle_done_' . $r['item_id'] ); ?>
										<input type="hidden" name="action" value="pdm_toggle_done">
										<input type="hidden" name="item_id" value="<?php echo (int) $r['item_id']; ?>">
										<input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>">
										<?php if ( $r['done'] ) : ?>
											<?php echo pdm_admin_pill( __( 'Done', 'padmalaya-core' ), 'green', 'yes' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
											<button class="button button-small"><?php esc_html_e( 'Undo', 'padmalaya-core' ); ?></button>
										<?php else : ?>
											<button class="button button-small button-primary"><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php esc_html_e( 'Mark done', 'padmalaya-core' ); ?></button>
										<?php endif; ?>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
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
	$csv  = wp_nonce_url( admin_url( "admin-post.php?action=pdm_donations_csv&from={$from}&to={$to}" ), 'pdm_donations_csv' );
	$base = admin_url( 'admin.php?page=pdm-donations' );
	$now  = current_datetime();
	$fy   = (int) $now->format( 'n' ) >= 4 ? (int) $now->format( 'Y' ) : (int) $now->format( 'Y' ) - 1; // Indian financial year starts 1 April.
	$quick = array(
		__( 'This month', 'padmalaya-core' )            => array( $now->format( 'Y-m-01' ), $now->format( 'Y-m-d' ) ),
		__( 'Last month', 'padmalaya-core' )            => array( $now->modify( 'first day of last month' )->format( 'Y-m-d' ), $now->modify( 'last day of last month' )->format( 'Y-m-d' ) ),
		__( 'This financial year', 'padmalaya-core' )   => array( $fy . '-04-01', $now->format( 'Y-m-d' ) ),
	);
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Donations', 'padmalaya-core' ),
			'देणगी',
			/* translators: 1: from date, 2: to date */
			sprintf( __( 'Online donations received from %1$s to %2$s.', 'padmalaya-core' ), pdm_format_ymd( $from, 'j M Y' ), pdm_format_ymd( $to, 'j M Y' ) ),
			'<a class="button button-primary" href="' . esc_url( $csv ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download CSV', 'padmalaya-core' ) . '</a>'
		);
		?>
		<div class="pdm-panel pdm-filters">
			<form class="pdm-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="pdm-donations">
				<?php foreach ( $quick as $label => [ $qf, $qt ] ) : ?>
					<a class="button<?php echo $qf === $from && $qt === $to ? ' button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'from' => $qf, 'to' => $qt ), $base ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
				<span class="pdm-spacer"></span>
				<label><?php esc_html_e( 'From', 'padmalaya-core' ); ?> <input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"></label>
				<label><?php esc_html_e( 'To', 'padmalaya-core' ); ?> <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></label>
				<button class="button"><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
			</form>
		</div>

		<div class="pdm-stats">
			<?php
			echo pdm_admin_stat( pdm_inr( $total ), __( 'Total received', 'padmalaya-core' ), 'heart', 'green' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( (string) count( $rows ), __( 'Donations', 'padmalaya-core' ), 'groups', 'saffron' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( $rows ? pdm_inr( $total / count( $rows ) ) : '–', __( 'Average donation', 'padmalaya-core' ), 'chart-bar', 'gold' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( $rows ? pdm_inr( max( array_column( $rows, 'amount' ) ) ) : '–', __( 'Largest donation', 'padmalaya-core' ), 'awards', 'maroon' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>

		<div class="pdm-grid-2">
			<section class="pdm-panel pdm-panel--flush">
				<div class="pdm-panel__head"><span class="dashicons dashicons-list-view" aria-hidden="true"></span><h2><?php esc_html_e( 'All donations', 'padmalaya-core' ); ?></h2></div>
				<?php if ( ! $rows ) : ?>
					<?php echo pdm_admin_empty( __( 'No donations in this period.', 'padmalaya-core' ), 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php else : ?>
					<div class="pdm-table-wrap">
						<table class="pdm-table">
							<thead><tr>
								<th><?php esc_html_e( 'Date', 'padmalaya-core' ); ?></th>
								<th><?php esc_html_e( 'Donor', 'padmalaya-core' ); ?></th>
								<th><?php esc_html_e( 'Purpose', 'padmalaya-core' ); ?></th>
								<th class="num"><?php esc_html_e( 'Amount', 'padmalaya-core' ); ?></th>
							</tr></thead>
							<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td>
										<?php echo $r['edit'] ? '<a class="pdm-receipt" href="' . esc_url( $r['edit'] ) . '">#' . esc_html( $r['receipt'] ) . '</a>' : '<span class="pdm-receipt">#' . esc_html( $r['receipt'] ) . '</span>'; ?>
										<span class="pdm-sub"><?php echo esc_html( $r['date'] ); ?></span>
									</td>
									<td>
										<span class="pdm-strong"><?php echo esc_html( $r['donor'] ); ?></span>
										<?php if ( $r['on_behalf'] ) : ?>
											<span class="pdm-sub"><em><?php echo esc_html( $r['on_behalf'] ); ?></em></span>
										<?php endif; ?>
										<span class="pdm-sub"><?php echo esc_html( implode( ' · ', array_filter( array( $r['phone'], $r['email'] ) ) ) ); ?></span>
									</td>
									<td><span class="pdm-tag"><?php echo esc_html( $r['purpose'] ); ?></span><span class="pdm-sub"><?php echo esc_html( $r['method'] ); ?></span></td>
									<td class="num"><span class="pdm-amount"><?php echo esc_html( pdm_inr( $r['amount'] ) ); ?></span></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</section>

			<section class="pdm-panel">
				<div class="pdm-panel__head"><span class="dashicons dashicons-chart-pie" aria-hidden="true"></span><h2><?php esc_html_e( 'By purpose', 'padmalaya-core' ); ?></h2></div>
				<?php if ( ! $by_purpose ) : ?>
					<p class="description"><?php esc_html_e( 'Totals by purpose appear here.', 'padmalaya-core' ); ?></p>
				<?php else : ?>
					<ul class="pdm-bars">
						<?php foreach ( $by_purpose as $purpose => $sum ) : ?>
							<li>
								<span class="pdm-bars__label"><?php echo esc_html( $purpose ); ?></span>
								<span class="pdm-bars__value"><?php echo esc_html( pdm_inr( $sum ) ); ?></span>
								<span class="pdm-bar"><span style="width:<?php echo esc_attr( (string) max( 2, round( 100 * $sum / max( 1, $total ) ) ) ); ?>%"></span></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		</div>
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
	$s       = pdm_seva_settings();
	$poojas  = count( pdm_pooja_products() );
	$prasad  = function_exists( 'pdm_prasad_products' ) ? count( pdm_prasad_products() ) : 0;
	$products = admin_url( 'edit.php?post_type=product' );
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Seva Settings', 'padmalaya-core' ),
			'सेवा सेटिंग्ज',
			__( 'Donation amounts and purposes, and how prasad reaches devotees. Poojas and prasad items, with their prices, are managed as products.', 'padmalaya-core' ),
			'<a class="button" href="' . esc_url( $products ) . '"><span class="dashicons dashicons-products" aria-hidden="true"></span>' . esc_html__( 'Poojas and prasad items', 'padmalaya-core' ) . '</a>'
		);
		?>
		<div class="pdm-stats">
			<?php
			echo pdm_admin_stat( (string) $poojas, __( 'Poojas offered', 'padmalaya-core' ), 'buddicons-community', 'saffron', $products ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( (string) $prasad, __( 'Prasad items', 'padmalaya-core' ), 'carrot', 'gold', $products ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( (string) count( $s['purposes'] ), __( 'Donation purposes', 'padmalaya-core' ), 'heart', 'green' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
		<div class="pdm-settings">
			<section class="pdm-panel">
				<div class="pdm-panel__head"><span class="dashicons dashicons-heart" aria-hidden="true"></span><h2><?php esc_html_e( 'Donations', 'padmalaya-core' ); ?></h2></div>
				<form method="post" action="options.php">
					<?php settings_fields( 'pdm_seva_settings' ); ?>
					<div class="pdm-field">
						<label for="pdm_amounts"><?php esc_html_e( 'Suggested donation amounts (₹)', 'padmalaya-core' ); ?></label>
						<input type="text" id="pdm_amounts" name="pdm_seva[amounts]" value="<?php echo esc_attr( implode( ', ', $s['amounts'] ) ); ?>">
						<p class="description"><?php esc_html_e( 'Separate with commas, e.g. 101, 251, 501, 1001', 'padmalaya-core' ); ?></p>
					</div>
					<div class="pdm-field">
						<label for="pdm_purposes"><?php esc_html_e( 'Donation purposes', 'padmalaya-core' ); ?></label>
						<textarea rows="5" id="pdm_purposes" name="pdm_seva[purposes]"><?php echo esc_textarea( implode( "\n", $s['purposes'] ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. The first is selected by default.', 'padmalaya-core' ); ?></p>
					</div>
					<div class="pdm-field">
						<label for="pdm_min"><?php esc_html_e( 'Minimum donation (₹)', 'padmalaya-core' ); ?></label>
						<input type="number" min="1" id="pdm_min" name="pdm_seva[min]" value="<?php echo esc_attr( $s['min'] ); ?>" style="max-width:160px">
					</div>
					<?php submit_button( __( 'Save donation settings', 'padmalaya-core' ), 'primary', 'submit', false ); ?>
				</form>
			</section>
			<?php
			if ( function_exists( 'pdm_render_prasad_settings' ) ) {
				pdm_render_prasad_settings();
			}
			?>
		</div>
	</div>
	<?php
}
