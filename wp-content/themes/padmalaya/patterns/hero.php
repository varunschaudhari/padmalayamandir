<?php
/**
 * Title: Home hero
 * Slug: padmalaya/hero
 * Categories: padmalaya
 * Inserter: no
 *
 * Photo of the temple's shikhara (Wikimedia Commons, CC BY-SA 4.0; credited in
 * the corner). On wide screens it fills the right of the hero and fades into the
 * dark text panel; on phones it sits behind the text. Swap for the trust's own
 * photo later by changing the file below or editing the Cover block.
 */

$hero = padmalaya_image( 'photos/padmalaya-shikhara.jpg' );
?>
<!-- wp:cover {"url":"<?php echo $hero; ?>","dimRatio":0,"minHeight":680,"contentPosition":"bottom left","align":"full","className":"pdm-hero pdm-hero--photo","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-cover alignfull has-custom-content-position is-position-bottom-left pdm-hero pdm-hero--photo" style="min-height:680px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><img class="wp-block-cover__image-background" alt="<?php esc_attr_e( 'The stone shikhara of the Padmalaya temple', 'padmalaya' ); ?>" src="<?php echo $hero; ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container">
<!-- wp:group {"className":"pdm-hero__content","layout":{"type":"default"}} -->
<div class="wp-block-group pdm-hero__content">
<!-- wp:paragraph {"className":"pdm-hero__mantra"} -->
<p class="pdm-hero__mantra"><span lang="mr" data-no-translation>॥ गणपती बाप्पा मोरया ॥</span></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"pdm-hero__title"} -->
<h1 class="wp-block-heading pdm-hero__title"><span lang="mr" data-no-translation>श्री क्षेत्र पद्मालय</span></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"pdm-hero__lead"} -->
<p class="pdm-hero__lead"><?php esc_html_e( 'The abode of the lotus. A hilltop Ganesh kshetra near Erandol, Jalgaon, where two swayambhu idols of Shri Ganesh, one with the trunk turned right and one turned left, are worshipped side by side.', 'padmalaya' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"pdm-hero__actions"} -->
<div class="wp-block-buttons pdm-hero__actions"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/donate/' ) ); ?>"><?php esc_html_e( 'Donate', 'padmalaya' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"pdm-btn-ghost"} -->
<div class="wp-block-button pdm-btn-ghost"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/book-pooja/' ) ); ?>"><?php esc_html_e( 'Book a pooja', 'padmalaya' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"pdm-hero__live"} -->
<p class="pdm-hero__live"><a href="<?php echo esc_url( home_url( '/live-darshan/' ) ); ?>"><?php esc_html_e( 'Watch live darshan', 'padmalaya' ); ?></a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:paragraph {"className":"pdm-photo-credit pdm-hero__credit"} -->
<p class="pdm-photo-credit pdm-hero__credit"><?php echo padmalaya_photo_credit( 'shikhara' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helper ?></p>
<!-- /wp:paragraph -->
</div></div>
<!-- /wp:cover -->
