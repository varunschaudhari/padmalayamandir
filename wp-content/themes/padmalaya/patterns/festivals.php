<?php
/**
 * Title: Upcoming festivals
 * Slug: padmalaya/festivals
 * Categories: padmalaya
 * Inserter: no
 */
?>
<!-- wp:group {"align":"full","className":"pdm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-section">
<!-- wp:columns {"className":"pdm-split"} -->
<div class="wp-block-columns pdm-split">
<!-- wp:column {"width":"36%","className":"pdm-split__intro"} -->
<div class="wp-block-column pdm-split__intro" style="flex-basis:36%">
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><?php echo padmalaya_eyebrow( 'उत्सव', 'Festivals' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Sankashti & festival calendar', 'padmalaya' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Every Sankashti Chaturthi devotees fast through the day and break it after moonrise with darshan of Shri Ganesh. When it falls on a Tuesday, it is Angarki Chaturthi, the most auspicious of all.', 'padmalaya' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"pdm-btn-outline"} -->
<div class="wp-block-button pdm-btn-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/festivals/' ) ); ?>"><?php esc_html_e( 'Full calendar', 'padmalaya' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->

<!-- wp:column {"width":"64%"} -->
<div class="wp-block-column" style="flex-basis:64%">
<!-- wp:padmalaya/festivals {"count":4} /-->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
