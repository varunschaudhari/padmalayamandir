<?php
/**
 * Title: Donation call to action
 * Slug: padmalaya/donate-cta
 * Categories: padmalaya
 * Inserter: no
 */
?>
<!-- wp:group {"align":"full","className":"pdm-cta","layout":{"type":"constrained","contentSize":"820px"}} -->
<div class="wp-block-group alignfull pdm-cta">
<!-- wp:html -->
<img class="pdm-cta__mark" src="<?php echo padmalaya_image( 'logo-mark.svg' ); ?>" alt="" width="64" height="64">
<!-- /wp:html -->
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><span lang="mr">देणगी</span> · Donate</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Your offering keeps the seva going</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Every offering, large or small, supports daily pooja, annadaan for devotees, and the care of the temple and its lotus pond.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"pdm-cta__actions"} -->
<div class="wp-block-buttons pdm-cta__actions"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/donate/' ) ); ?>">Donate now</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"pdm-btn-ghost"} -->
<div class="wp-block-button pdm-btn-ghost"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/book-pooja/' ) ); ?>">Book a pooja</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"className":"pdm-cta__note"} -->
<p class="pdm-cta__note">Secure payments by UPI, card and netbanking via Razorpay.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
