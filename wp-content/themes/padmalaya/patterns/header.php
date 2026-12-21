<?php
/**
 * Title: Site header
 * Slug: padmalaya/header
 * Categories: padmalaya
 * Inserter: no
 */

$links = array(
	array( 'Darshan', '/darshan/' ),
	array( 'History', '/history/' ),
	array( 'Festivals', '/festivals/' ),
	array( 'Seva', '/seva/' ),
	array( 'Gallery', '/gallery/' ),
	array( 'Visit', '/visit/' ),
);
?>
<!-- wp:group {"className":"pdm-topbar","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group pdm-topbar">
<!-- wp:group {"className":"pdm-topbar__inner","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group pdm-topbar__inner">
<!-- wp:paragraph {"className":"pdm-topbar__mantra"} -->
<p class="pdm-topbar__mantra"><span lang="mr">॥ श्री गणेशाय नमः ॥</span></p>
<!-- /wp:paragraph -->
<!-- wp:padmalaya/status /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"pdm-header","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group pdm-header">
<!-- wp:group {"className":"pdm-header__inner","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group pdm-header__inner">
<!-- wp:html -->
<a class="pdm-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
	<img class="pdm-brand__mark" src="<?php echo padmalaya_image( 'logo-mark.svg' ); ?>" alt="" width="48" height="48">
	<span class="pdm-brand__text">
		<span class="pdm-brand__mr" lang="mr">श्री क्षेत्र पद्मालय</span>
		<span class="pdm-brand__en">Shri Kshetra Padmalaya</span>
	</span>
</a>
<!-- /wp:html -->

<!-- wp:group {"className":"pdm-header__actions","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group pdm-header__actions">
<!-- wp:navigation {"overlayMenu":"mobile","className":"pdm-nav","layout":{"type":"flex","justifyContent":"right"}} -->
<?php foreach ( $links as [ $label, $path ] ) : ?>
<!-- wp:navigation-link {"label":"<?php echo esc_attr( $label ); ?>","url":"<?php echo esc_url( home_url( $path ) ); ?>","kind":"custom","isTopLevelLink":true} /-->
<?php endforeach; ?>
<!-- /wp:navigation -->

<!-- wp:buttons {"className":"pdm-header__cta"} -->
<div class="wp-block-buttons pdm-header__cta"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/donate/' ) ); ?>">Donate</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
