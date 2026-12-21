<?php
/**
 * Title: Plan your visit
 * Slug: padmalaya/visit
 * Categories: padmalaya
 * Inserter: no
 */

$loc = padmalaya_location();
?>
<!-- wp:group {"align":"full","className":"pdm-section pdm-section--sand pdm-visit","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-section pdm-section--sand pdm-visit">
<!-- wp:columns {"className":"pdm-split pdm-split--center"} -->
<div class="wp-block-columns pdm-split pdm-split--center">
<!-- wp:column {"width":"45%"} -->
<div class="wp-block-column" style="flex-basis:45%">
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><?php echo padmalaya_eyebrow( 'भेट', 'Plan your visit' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Getting to Padmalaya', 'padmalaya' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:pattern {"slug":"padmalaya/reach"} /-->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $loc['directions'] ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Get directions', 'padmalaya' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"pdm-btn-outline"} -->
<div class="wp-block-button pdm-btn-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/visit/' ) ); ?>"><?php esc_html_e( 'Visitor guide', 'padmalaya' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->

<!-- wp:column {"width":"55%"} -->
<div class="wp-block-column" style="flex-basis:55%">
<!-- wp:pattern {"slug":"padmalaya/map"} /-->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
