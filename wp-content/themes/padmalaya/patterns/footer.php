<?php
/**
 * Title: Site footer
 * Slug: padmalaya/footer
 * Categories: padmalaya
 * Inserter: no
 */

$explore = array(
	array( __( 'Darshan & aarti', 'padmalaya' ), '/darshan/' ),
	array( __( 'History', 'padmalaya' ), '/history/' ),
	array( __( 'Festival calendar', 'padmalaya' ), '/festivals/' ),
	array( __( 'Gallery', 'padmalaya' ), '/gallery/' ),
	array( __( 'News', 'padmalaya' ), '/news/' ),
);
$seva    = array(
	array( __( 'Donate', 'padmalaya' ), '/donate/' ),
	array( __( 'Book a pooja', 'padmalaya' ), '/book-pooja/' ),
	array( __( 'Order prasad', 'padmalaya' ), '/prasad/' ),
	array( __( 'Live darshan', 'padmalaya' ), '/live-darshan/' ),
	array( __( 'Volunteer', 'padmalaya' ), '/volunteer/' ),
	array( __( 'Plan your visit', 'padmalaya' ), '/visit/' ),
);

$list = static function ( array $items ): string {
	$html = '';
	foreach ( $items as [ $label, $path ] ) {
		$html .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
	}
	return $html;
};
?>
<!-- wp:group {"align":"full","className":"pdm-footer","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-footer">
<!-- wp:html -->
<div class="pdm-footer__grid">
	<div class="pdm-footer__brand">
		<a class="pdm-brand pdm-brand--light" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-no-translation>
			<img class="pdm-brand__mark" src="<?php echo padmalaya_image( 'logo-ganesh.svg' ); ?>" alt="" width="48" height="48">
			<span class="pdm-brand__text">
				<span class="pdm-brand__mr" lang="mr">श्री क्षेत्र पद्मालय</span>
				<span class="pdm-brand__en" lang="en">Shri Kshetra Padmalaya</span>
			</span>
		</a>
		<p class="pdm-footer__mantra" lang="mr" data-no-translation>॥ गणपती बाप्पा मोरया ॥</p>
	</div>
	<div>
		<h2 class="pdm-footer__heading"><?php esc_html_e( 'Visit', 'padmalaya' ); ?></h2>
		<address class="pdm-footer__address">
			<?php esc_html_e( 'Padmalaya (Mukhpat), Taluka Erandol', 'padmalaya' ); ?><br>
			<?php esc_html_e( 'District Jalgaon, Maharashtra 425109', 'padmalaya' ); ?><br>
			<span data-no-translation>Plus Code: V99W+R6V</span>
		</address>
		<p><a href="https://www.google.com/maps/dir/?api=1&amp;destination=20.86961%2C75.39555" rel="noopener" target="_blank"><?php esc_html_e( 'Get directions', 'padmalaya' ); ?></a></p>
	</div>
	<nav aria-label="<?php esc_attr_e( 'Explore', 'padmalaya' ); ?>">
		<h2 class="pdm-footer__heading"><?php esc_html_e( 'Explore', 'padmalaya' ); ?></h2>
		<ul class="pdm-footer__links"><?php echo $list( $explore ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $list ?></ul>
	</nav>
	<nav aria-label="<?php esc_attr_e( 'Seva', 'padmalaya' ); ?>">
		<h2 class="pdm-footer__heading"><?php esc_html_e( 'Seva', 'padmalaya' ); ?></h2>
		<ul class="pdm-footer__links"><?php echo $list( $seva ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $list ?></ul>
	</nav>
</div>
<div class="pdm-footer__base">
	<p><?php /* translators: %s: year */ echo esc_html( sprintf( __( '© %s Shri Kshetra Padmalaya', 'padmalaya' ), wp_date( 'Y' ) ) ); ?></p>
	<p><?php esc_html_e( 'Darshan hours are India Standard Time. Timings may change on festival days.', 'padmalaya' ); ?></p>
	<p><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'padmalaya' ); ?></a></p>
</div>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
