<?php
/**
 * "Padmalaya seva" box on the WooCommerce product screen, so staff can turn
 * a product into a pooja (Marathi name, which days, daily limit) or a prasad
 * item (Marathi name, whether it can be posted) without code. Both are hidden
 * from any shop listing; devotees use /book-pooja/ and /prasad/.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes_product',
	static function () {
		add_meta_box( 'pdm_seva_product', __( 'Padmalaya seva', 'padmalaya-core' ), 'pdm_product_meta_box', 'product', 'side', 'high' );
	}
);

function pdm_product_meta_box( WP_Post $post ): void {
	$p = wc_get_product( $post->ID );
	if ( ! $p ) {
		return;
	}
	$kind = pdm_product_kind( $p );
	$cfg  = pdm_pooja_config( $p );
	wp_nonce_field( 'pdm_product_save', 'pdm_product_nonce' );

	if ( 'donation' === $kind ) {
		echo '<p>' . esc_html__( 'This is the donation product used by the Donate page. Devotees choose the amount; the price here is ignored.', 'padmalaya-core' ) . '</p>';
		return;
	}
	?>
	<p>
		<label for="pdm_kind"><strong><?php esc_html_e( 'Offer this as', 'padmalaya-core' ); ?></strong></label><br>
		<select id="pdm_kind" name="pdm_kind" style="width:100%">
			<option value="" <?php selected( $kind, '' ); ?>><?php esc_html_e( 'Not offered on the website', 'padmalaya-core' ); ?></option>
			<option value="pooja" <?php selected( $kind, 'pooja' ); ?>><?php esc_html_e( 'A pooja (Book a Pooja page)', 'padmalaya-core' ); ?></option>
			<option value="prasad" <?php selected( $kind, 'prasad' ); ?>><?php esc_html_e( 'Prasad (Prasad page)', 'padmalaya-core' ); ?></option>
		</select>
	</p>
	<p>
		<label for="pdm_mr_name"><strong><?php esc_html_e( 'Name in Marathi', 'padmalaya-core' ); ?></strong></label><br>
		<input type="text" id="pdm_mr_name" name="pdm_mr_name" value="<?php echo esc_attr( $cfg['mr'] ); ?>" style="width:100%" lang="mr">
	</p>
	<fieldset data-pdm-kind="pooja">
		<p><strong><?php esc_html_e( 'Pooja', 'padmalaya-core' ); ?></strong></p>
		<p>
			<label for="pdm_days"><?php esc_html_e( 'Can be booked on', 'padmalaya-core' ); ?></label><br>
			<select id="pdm_days" name="pdm_days" style="width:100%">
				<option value="any" <?php selected( $cfg['days'], 'any' ); ?>><?php esc_html_e( 'Any day', 'padmalaya-core' ); ?></option>
				<option value="sankashti" <?php selected( $cfg['days'], 'sankashti' ); ?>><?php esc_html_e( 'Sankashti Chaturthi only', 'padmalaya-core' ); ?></option>
			</select>
		</p>
		<p>
			<label for="pdm_daily_limit"><?php esc_html_e( 'Bookings allowed per day', 'padmalaya-core' ); ?></label><br>
			<input type="number" id="pdm_daily_limit" name="pdm_daily_limit" min="0" step="1" value="<?php echo esc_attr( $cfg['limit'] ); ?>" style="width:100%">
			<span class="description"><?php esc_html_e( '0 = no limit.', 'padmalaya-core' ); ?></span>
		</p>
	</fieldset>
	<fieldset data-pdm-kind="prasad">
		<p><strong><?php esc_html_e( 'Prasad', 'padmalaya-core' ); ?></strong></p>
		<p>
			<label><input type="checkbox" name="pdm_postable" value="1" <?php checked( pdm_prasad_postable( $p ) ); ?>> <?php esc_html_e( 'Can be sent by post', 'padmalaya-core' ); ?></label><br>
			<span class="description"><?php esc_html_e( 'Leave unticked for prasad made fresh, which devotees collect at the temple.', 'padmalaya-core' ); ?></span>
		</p>
		<p class="description"><?php esc_html_e( 'To pause an item, set it to "Out of stock" under Product data → Inventory.', 'padmalaya-core' ); ?></p>
	</fieldset>
	<p class="description"><?php esc_html_e( 'Price: set it under Product data → General. Description: use the short description.', 'padmalaya-core' ); ?></p>
	<script>
	( function () {
		var select = document.getElementById( 'pdm_kind' );
		function sync() {
			document.querySelectorAll( '[data-pdm-kind]' ).forEach( function ( el ) {
				el.hidden = el.getAttribute( 'data-pdm-kind' ) !== select.value;
			} );
		}
		select.addEventListener( 'change', sync );
		sync();
	} )();
	</script>
	<?php
}

add_action(
	'woocommerce_process_product_meta',
	static function ( int $post_id ) {
		if ( ! isset( $_POST['pdm_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pdm_product_nonce'] ), 'pdm_product_save' ) ) {
			return;
		}
		$p = wc_get_product( $post_id );
		if ( ! $p || 'donation' === pdm_product_kind( $p ) ) {
			return;
		}
		$kind = sanitize_key( wp_unslash( $_POST['pdm_kind'] ?? '' ) );
		$kind = in_array( $kind, array( 'pooja', 'prasad' ), true ) ? $kind : '';
		$p->update_meta_data( '_pdm_kind', $kind );
		$p->update_meta_data( '_pdm_mr_name', sanitize_text_field( wp_unslash( $_POST['pdm_mr_name'] ?? '' ) ) );
		$p->update_meta_data( '_pdm_days', 'sankashti' === ( $_POST['pdm_days'] ?? '' ) ? 'sankashti' : 'any' );
		$p->update_meta_data( '_pdm_daily_limit', absint( $_POST['pdm_daily_limit'] ?? 0 ) );
		$p->update_meta_data( '_pdm_postable', empty( $_POST['pdm_postable'] ) ? 'no' : 'yes' );
		if ( $kind ) {
			// Never shown in a shop listing; delivery (if any) is handled by the prasad order itself.
			$p->set_virtual( true );
			$p->set_catalog_visibility( 'hidden' );
			$p->set_sold_individually( 'pooja' === $kind ); // A pooja is booked one at a time; prasad comes in quantities.
		}
		$p->save();
	},
	20
);
