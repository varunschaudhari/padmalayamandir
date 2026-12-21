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
	array( __( 'Two swayambhu idols', 'padmalaya' ), __( 'Aamod and Pramod: one trunk turned right, one turned left, on a single pedestal', 'padmalaya' ) ),
	array( __( 'The lotus pond', 'padmalaya' ), __( 'The kund beside the temple that gives Padmalaya its name', 'padmalaya' ) ),
	array( __( 'The great bell', 'padmalaya' ), __( 'A panchadhatu bell of about 440 kg, cast in Kashi', 'padmalaya' ) ),
	array( __( 'Bhimkund', 'padmalaya' ), __( 'Where, in legend, Bhima struck the earth after defeating Bakasura', 'padmalaya' ) ),
);

/* translators: %1$s and %2$s wrap a Sanskrit word in <em>…</em>. */
$meaning = sprintf( esc_html__( '%1$sPadma%2$s means lotus and %1$salaya%2$s means abode. The kshetra takes its name from the lotus pond beside the temple. Tradition holds that Shri Ganesh blessed two great devotees here: King Sahasrarjuna, and Shesha, who was given the strength to bear the earth.', 'padmalaya' ), '<em>', '</em>' );
?>
<!-- wp:group {"align":"full","className":"pdm-section pdm-about","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-section pdm-about">
<!-- wp:columns {"className":"pdm-split pdm-split--center"} -->
<div class="wp-block-columns pdm-split pdm-split--center">
<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%">
<!-- wp:html -->
<figure class="pdm-about__media">
	<img src="<?php echo padmalaya_image( 'photos/padmalaya-shikhara-detail.jpg' ); ?>" alt="<?php esc_attr_e( 'Carved figures and the cornice below the brick spire of the Padmalaya temple', 'padmalaya' ); ?>" width="900" height="1125" loading="lazy">
	<figcaption class="pdm-photo-credit"><?php echo padmalaya_photo_credit( 'shikhara' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helper ?></figcaption>
</figure>
<!-- /wp:html -->
</div>
<!-- /wp:column -->

<!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%">
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><?php echo padmalaya_eyebrow( 'इतिहास', 'History' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'The abode of the lotus', 'padmalaya' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo wp_kses( $meaning, array( 'em' => array() ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'The present black-stone temple was restored in the early twentieth century by Sadguru Govind Maharaj, whose padukas stand in front of the shrine. Today devotees from across Khandesh gather here every Sankashti, and in their thousands on Angarki Chaturthi.', 'padmalaya' ); ?></p>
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
<div class="wp-block-button pdm-btn-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/history/' ) ); ?>"><?php esc_html_e( 'Read the full history', 'padmalaya' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
