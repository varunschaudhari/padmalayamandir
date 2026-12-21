<?php
/**
 * Front-end seva forms: [padmalaya_donate_form] and [padmalaya_pooja_list]
 * (also available as blocks). They post to WooCommerce's add-to-cart handler
 * and land on checkout; on a validation error the page re-renders with the
 * devotee's input kept and the errors shown above the form.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script( 'pdm-seva', PDM_CORE_URL . 'assets/seva.js', array(), PDM_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		add_shortcode( 'padmalaya_donate_form', 'pdm_render_donate_form' );
		add_shortcode( 'padmalaya_pooja_list', 'pdm_render_pooja_list' );
	}
);

/** Value previously posted for this form, for re-filling after an error. */
function pdm_old( string $key, int $product_id, string $default = '' ): string {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( (int) ( $_POST['add-to-cart'] ?? 0 ) !== $product_id || ! isset( $_POST[ $key ] ) ) {
		return $default;
	}
	return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	// phpcs:enable
}

function pdm_seva_notices(): string {
	if ( ! function_exists( 'wc_print_notices' ) || ! WC()->session ) {
		return '';
	}
	$html = wc_print_notices( true );
	return $html ? '<div class="pdm-notices" role="alert">' . $html . '</div>' : '';
}

function pdm_demo_note(): string {
	if ( ! pdm_demo_mode_enabled() ) {
		return '';
	}
	return '<p class="pdm-demo-note">' . esc_html__( 'Demo: payments are in test mode, and the offerings and prices shown are examples until the temple trust confirms them.', 'padmalaya-core' ) . '</p>';
}

function pdm_seva_unavailable(): string {
	return '<p class="pdm-empty">' . esc_html__( 'Online seva is not available right now. Please contact the temple office.', 'padmalaya-core' ) . '</p>';
}

/* ---------- Donation form ---------- */

function pdm_render_donate_form(): string {
	if ( ! function_exists( 'WC' ) || ! ( $product = pdm_donation_product() ) ) {
		return pdm_seva_unavailable();
	}
	wp_enqueue_script( 'pdm-seva' );

	$s       = pdm_seva_settings();
	$id      = $product->get_id();
	$chosen  = (int) pdm_old( 'pdm_amount_choice', $id, (string) ( $s['amounts'][2] ?? $s['amounts'][0] ) );
	$other   = pdm_old( 'pdm_amount_other', $id );
	$purpose = pdm_old( 'pdm_purpose', $id, $s['purposes'][0] );

	$chips = '';
	foreach ( $s['amounts'] as $amount ) {
		$chips .= sprintf(
			'<label class="pdm-chip"><input type="radio" name="pdm_amount_choice" value="%1$d"%2$s><span>%3$s</span></label>',
			$amount,
			checked( $amount, $chosen && ! $other ? $chosen : 0, false ),
			esc_html( pdm_inr( $amount ) )
		);
	}

	$options = '';
	foreach ( $s['purposes'] as $p ) {
		$options .= sprintf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $p ), selected( $p, $purpose, false ) );
	}

	ob_start();
	?>
	<div class="pdm-seva">
		<?php echo pdm_seva_notices() . pdm_demo_note(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<form class="pdm-form pdm-donate" method="post" action="#donate" id="donate" data-pdm-donate>
			<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $id ); ?>">

			<fieldset class="pdm-field">
				<legend class="pdm-label"><?php esc_html_e( 'Choose an amount', 'padmalaya-core' ); ?></legend>
				<div class="pdm-chips"><?php echo $chips; // phpcs:ignore WordPress.Security.EscapeOutput -- built above ?></div>
				<label class="pdm-label pdm-label--sub" for="pdm_amount_other"><?php esc_html_e( 'Or enter another amount (₹)', 'padmalaya-core' ); ?></label>
				<input class="pdm-input pdm-input--amount" type="number" id="pdm_amount_other" name="pdm_amount_other" inputmode="numeric" min="<?php echo esc_attr( $s['min'] ); ?>" max="<?php echo esc_attr( PDM_DONATION_MAX ); ?>" step="1" value="<?php echo esc_attr( $other ); ?>" placeholder="<?php esc_attr_e( 'e.g. 1100', 'padmalaya-core' ); ?>">
			</fieldset>

			<div class="pdm-field">
				<label class="pdm-label" for="pdm_purpose"><?php esc_html_e( 'Purpose', 'padmalaya-core' ); ?></label>
				<select class="pdm-input" id="pdm_purpose" name="pdm_purpose"><?php echo $options; // phpcs:ignore WordPress.Security.EscapeOutput -- built above ?></select>
			</div>

			<div class="pdm-field">
				<label class="pdm-label" for="pdm_on_behalf"><?php esc_html_e( 'In the name of (optional)', 'padmalaya-core' ); ?></label>
				<input class="pdm-input" type="text" id="pdm_on_behalf" name="pdm_on_behalf" maxlength="120" value="<?php echo esc_attr( pdm_old( 'pdm_on_behalf', $id ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. In memory of a family member', 'padmalaya-core' ); ?>">
				<p class="pdm-help"><?php esc_html_e( 'Leave empty to donate in your own name. You will enter your contact details on the next step.', 'padmalaya-core' ); ?></p>
			</div>

			<button type="submit" class="pdm-submit wp-element-button" data-pdm-donate-button><?php esc_html_e( 'Continue to payment', 'padmalaya-core' ); ?></button>
			<p class="pdm-secure"><?php esc_html_e( 'Secure payment by UPI, debit or credit card, or netbanking via Razorpay. You receive a receipt immediately.', 'padmalaya-core' ); ?></p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ---------- Pooja list with booking forms ---------- */

function pdm_render_pooja_list(): string {
	if ( ! function_exists( 'WC' ) ) {
		return pdm_seva_unavailable();
	}
	$poojas = pdm_pooja_products();
	if ( ! $poojas ) {
		return '<p class="pdm-empty">' . esc_html__( 'Pooja bookings will open soon.', 'padmalaya-core' ) . '</p>';
	}

	$posted     = (int) ( $_POST['add-to-cart'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$sankashtis = pdm_bookable_sankashti_dates();

	ob_start();
	echo '<div class="pdm-seva pdm-poojas">' . pdm_seva_notices() . pdm_demo_note(); // phpcs:ignore WordPress.Security.EscapeOutput

	foreach ( $poojas as $p ) {
		$id     = $p->get_id();
		$cfg    = pdm_pooja_config( $p );
		$anchor = 'pooja-' . $p->get_slug();
		$price  = pdm_inr( $p->get_price() );
		$f      = static fn( string $name ) => esc_attr( $name . '-' . $id );
		?>
		<article class="pdm-pooja" id="<?php echo esc_attr( $anchor ); ?>">
			<div class="pdm-pooja__head">
				<div>
					<?php if ( $cfg['mr'] ) : ?>
						<p class="pdm-pooja__mr" lang="mr" data-no-translation><?php echo esc_html( $cfg['mr'] ); ?></p>
					<?php endif; ?>
					<h3 class="pdm-pooja__title"<?php echo pdm_is_marathi() && $cfg['mr'] ? ' lang="mr" data-no-translation' : ''; ?>><?php echo esc_html( pdm_pooja_name( $p ) ); ?></h3>
				</div>
				<p class="pdm-pooja__price"><?php echo esc_html( $price ); ?></p>
			</div>
			<?php if ( $p->get_short_description() ) : ?>
				<p class="pdm-pooja__desc"><?php echo esc_html( wp_strip_all_tags( $p->get_short_description() ) ); ?></p>
			<?php endif; ?>
			<p class="pdm-pooja__meta">
				<?php echo esc_html( 'sankashti' === $cfg['days'] ? __( 'On Sankashti Chaturthi only', 'padmalaya-core' ) : __( 'Any day', 'padmalaya-core' ) ); ?>
			</p>

			<details class="pdm-pooja__book"<?php echo $posted === $id ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Book this pooja', 'padmalaya-core' ); ?></summary>
				<form class="pdm-form" method="post" action="#<?php echo esc_attr( $anchor ); ?>">
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $id ); ?>">

					<div class="pdm-field">
						<label class="pdm-label" for="<?php echo $f( 'pdm_date' ); // phpcs:ignore ?>"><?php esc_html_e( 'Date', 'padmalaya-core' ); ?></label>
						<?php if ( 'sankashti' === $cfg['days'] ) : ?>
							<?php if ( $sankashtis ) : ?>
								<select class="pdm-input" id="<?php echo $f( 'pdm_date' ); // phpcs:ignore ?>" name="pdm_date" required>
									<?php foreach ( $sankashtis as $ymd => $label ) : ?>
										<option value="<?php echo esc_attr( $ymd ); ?>"<?php selected( $ymd, pdm_old( 'pdm_date', $id ) ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<p class="pdm-help"><?php esc_html_e( 'The next Sankashti dates will be published soon.', 'padmalaya-core' ); ?></p>
							<?php endif; ?>
						<?php else : ?>
							<input class="pdm-input" type="date" id="<?php echo $f( 'pdm_date' ); // phpcs:ignore ?>" name="pdm_date" required min="<?php echo esc_attr( pdm_tomorrow() ); ?>" max="<?php echo esc_attr( pdm_last_booking_day() ); ?>" value="<?php echo esc_attr( pdm_old( 'pdm_date', $id ) ); ?>">
						<?php endif; ?>
					</div>

					<div class="pdm-field">
						<label class="pdm-label" for="<?php echo $f( 'pdm_names' ); // phpcs:ignore ?>"><?php esc_html_e( 'Name(s) for the sankalp', 'padmalaya-core' ); ?></label>
						<input class="pdm-input" type="text" id="<?php echo $f( 'pdm_names' ); // phpcs:ignore ?>" name="pdm_names" required maxlength="200" value="<?php echo esc_attr( pdm_old( 'pdm_names', $id ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Ramesh and Sunita Patil', 'padmalaya-core' ); ?>">
					</div>

					<div class="pdm-field-row">
						<div class="pdm-field">
							<label class="pdm-label" for="<?php echo $f( 'pdm_gotra' ); // phpcs:ignore ?>"><?php esc_html_e( 'Gotra (optional)', 'padmalaya-core' ); ?></label>
							<input class="pdm-input" type="text" id="<?php echo $f( 'pdm_gotra' ); // phpcs:ignore ?>" name="pdm_gotra" maxlength="60" value="<?php echo esc_attr( pdm_old( 'pdm_gotra', $id ) ); ?>">
						</div>
						<div class="pdm-field">
							<label class="pdm-label" for="<?php echo $f( 'pdm_sankalp' ); // phpcs:ignore ?>"><?php esc_html_e( 'Occasion or prayer (optional)', 'padmalaya-core' ); ?></label>
							<input class="pdm-input" type="text" id="<?php echo $f( 'pdm_sankalp' ); // phpcs:ignore ?>" name="pdm_sankalp" maxlength="200" value="<?php echo esc_attr( pdm_old( 'pdm_sankalp', $id ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Birthday, good health', 'padmalaya-core' ); ?>">
						</div>
					</div>

					<fieldset class="pdm-field">
						<legend class="pdm-label"><?php esc_html_e( 'Will you attend?', 'padmalaya-core' ); ?></legend>
						<div class="pdm-radios">
							<?php $mode = pdm_old( 'pdm_mode', $id, 'attend' ); ?>
							<label><input type="radio" name="pdm_mode" value="attend"<?php checked( 'absentia' !== $mode ); ?>> <?php echo esc_html( pdm_mode_label( 'attend' ) ); ?></label>
							<label><input type="radio" name="pdm_mode" value="absentia"<?php checked( 'absentia' === $mode ); ?>> <?php echo esc_html( pdm_mode_label( 'absentia' ) ); ?></label>
						</div>
					</fieldset>

					<button type="submit" class="pdm-submit wp-element-button">
						<?php
						/* translators: %s: price */
						echo esc_html( sprintf( __( 'Continue to payment · %s', 'padmalaya-core' ), $price ) );
						?>
					</button>
				</form>
			</details>
		</article>
		<?php
	}

	echo '</div>';
	return (string) ob_get_clean();
}
