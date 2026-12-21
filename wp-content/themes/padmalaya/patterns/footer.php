<?php
/**
 * Title: Site footer
 * Slug: padmalaya/footer
 * Categories: padmalaya
 * Inserter: no
 */

$explore = array(
	array( 'Darshan & aarti', '/darshan/' ),
	array( 'History', '/history/' ),
	array( 'Festival calendar', '/festivals/' ),
	array( 'Gallery', '/gallery/' ),
	array( 'News', '/news/' ),
);
$seva    = array(
	array( 'Donate', '/donate/' ),
	array( 'Book a pooja', '/book-pooja/' ),
	array( 'Live darshan', '/live-darshan/' ),
	array( 'Volunteer', '/seva/' ),
	array( 'Plan your visit', '/visit/' ),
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
		<a class="pdm-brand pdm-brand--light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img class="pdm-brand__mark" src="<?php echo padmalaya_image( 'logo-mark.svg' ); ?>" alt="" width="48" height="48">
			<span class="pdm-brand__text">
				<span class="pdm-brand__mr" lang="mr">श्री क्षेत्र पद्मालय</span>
				<span class="pdm-brand__en">Shri Kshetra Padmalaya</span>
			</span>
		</a>
		<p class="pdm-footer__mantra" lang="mr">॥ गणपती बाप्पा मोरया ॥</p>
	</div>
	<div>
		<h2 class="pdm-footer__heading">Visit</h2>
		<address class="pdm-footer__address">
			Padmalaya (Mukhpat), Taluka Erandol<br>
			District Jalgaon, Maharashtra 425109<br>
			Plus Code: V99W+R6V
		</address>
		<p><a href="https://www.google.com/maps/dir/?api=1&amp;destination=20.86961%2C75.39555" rel="noopener" target="_blank">Get directions</a></p>
	</div>
	<nav aria-label="Explore">
		<h2 class="pdm-footer__heading">Explore</h2>
		<ul class="pdm-footer__links"><?php echo $list( $explore ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $list ?></ul>
	</nav>
	<nav aria-label="Seva">
		<h2 class="pdm-footer__heading">Seva</h2>
		<ul class="pdm-footer__links"><?php echo $list( $seva ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in $list ?></ul>
	</nav>
</div>
<div class="pdm-footer__base">
	<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Shri Kshetra Padmalaya</p>
	<p>Darshan hours are India Standard Time. Timings may change on festival days.</p>
</div>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
