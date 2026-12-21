<?php
/**
 * Title: About the kshetra
 * Slug: padmalaya/about
 * Categories: padmalaya
 * Inserter: no
 *
 * Copy is drawn from the Jalgaon district administration's page on Padmalaya
 * (jalgaon.gov.in) and press features; the trust must review it before launch.
 */

$facts = array(
	array( 'Two swayambhu idols', 'Aamod and Pramod: one trunk turned right, one turned left, on a single pedestal' ),
	array( 'The lotus pond', 'The kund beside the temple that gives Padmalaya its name' ),
	array( 'The great bell', 'A panchadhatu bell of about 440 kg, cast in Kashi' ),
	array( 'Bhimkund', 'Where, in legend, Bhima struck the earth after defeating Bakasura' ),
);
?>
<!-- wp:group {"align":"full","className":"pdm-section pdm-about","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-section pdm-about">
<!-- wp:columns {"className":"pdm-split pdm-split--center"} -->
<div class="wp-block-columns pdm-split pdm-split--center">
<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%">
<!-- wp:html -->
<figure class="pdm-about__media">
	<img src="<?php echo padmalaya_image( 'pond-placeholder.svg' ); ?>" alt="The lotus pond at Padmalaya (illustration)" width="800" height="1000" loading="lazy">
</figure>
<!-- /wp:html -->
</div>
<!-- /wp:column -->

<!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%">
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><span lang="mr">इतिहास</span> · History</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">The abode of the lotus</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><em>Padma</em> means lotus and <em>alaya</em> means abode. The kshetra takes its name from the lotus pond beside the temple. Tradition holds that Shri Ganesh blessed two great devotees here: King Sahasrarjuna, and Shesha, who was given the strength to bear the earth.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>The present black-stone temple was restored in the early twentieth century by Sadguru Govind Maharaj, whose padukas stand in front of the shrine. Today devotees from across Khandesh gather here every Sankashti, and in their thousands on Angarki Chaturthi.</p>
<!-- /wp:paragraph -->
<!-- wp:html -->
<ul class="pdm-about__facts">
<?php foreach ( $facts as [ $title, $text ] ) : ?>
	<li><strong><?php echo esc_html( $title ); ?></strong><?php echo esc_html( $text ); ?></li>
<?php endforeach; ?>
</ul>
<!-- /wp:html -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"pdm-btn-outline"} -->
<div class="wp-block-button pdm-btn-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/history/' ) ); ?>">Read the full history</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
