<?php
/**
 * "Padmalaya seva" box on the WooCommerce product screen, so staff can turn
 * a product into a pooja (Marathi name, which days, daily limit) without code.
 * Poojas are hidden from any shop listing; devotees book them on /book-pooja/.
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
		<label><input type="checkbox" name="pdm_is_pooja" value="1" <?php checked( 'pooja', $kind ); ?>> <?php esc_html_e( 'List on the Book a Pooja page', 'padmalaya-core' ); ?></label>
	</p>
	<p>
		<label for="pdm_mr_name"><strong><?php esc_html_e( 'Name in Marathi', 'padmalaya-core' ); ?></strong></label><br>
		<input type="text" id="pdm_mr_name" name="pdm_mr_name" value="<?php echo esc_attr( $cfg['mr'] ); ?>" style="width:100%" lang="mr">
	</p>
	<p>
		<label for="pdm_days"><strong><?php esc_html_e( 'Can be booked on', 'padmalaya-core' ); ?></strong></label><br>
		<select id="pdm_days" name="pdm_days" style="width:100%">
			<option value="any" <?php selected( $cfg['days'], 'any' ); ?>><?php esc_html_e( 'Any day', 'padmalaya-core' ); ?></option>
			<option value="sankashti" <?php selected( $cfg['days'], 'sankashti' ); ?>><?php esc_html_e( 'Sankashti Chaturthi only', 'padmalaya-core' ); ?></option>
		</select>
	</p>
	<p>
		<label for="pdm_daily_limit"><strong><?php esc_html_e( 'Bookings allowed per day', 'padmalaya-core' ); ?></strong></label><br>
		<input type="number" id="pdm_daily_limit" name="pdm_daily_limit" min="0" step="1" value="<?php echo esc_attr( $cfg['limit'] ); ?>" style="width:100%">
		<span class="description"><?php esc_html_e( '0 = no limit.', 'padmalaya-core' ); ?></span>
	</p>
	<p class="description"><?php esc_html_e( 'Price: set it under Product data → General. Description: use the short description.', 'padmalaya-core' ); ?></p>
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
		$is_pooja = ! empty( $_POST['pdm_is_pooja'] );
		$p->update_meta_data( '_pdm_kind', $is_pooja ? 'pooja' : '' );
		$p->update_meta_data( '_pdm_mr_name', sanitize_text_field( wp_unslash( $_POST['pdm_mr_name'] ?? '' ) ) );
		$p->update_meta_data( '_pdm_days', 'sankashti' === ( $_POST['pdm_days'] ?? '' ) ? 'sankashti' : 'any' );
		$p->update_meta_data( '_pdm_daily_limit', absint( $_POST['pdm_daily_limit'] ?? 0 ) );
		if ( $is_pooja ) {
			// A pooja is booked one at a time and never shown in a shop listing.
			$p->set_virtual( true );
			$p->set_sold_individually( true );
			$p->set_catalog_visibility( 'hidden' );
		}
		$p->save();
	},
	20
);
