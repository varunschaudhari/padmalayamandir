<?php
/**
 * Title: How to reach Padmalaya (list)
 * Slug: padmalaya/reach
 * Categories: padmalaya
 * Inserter: no
 *
 * Used on the home page and the visitor guide.
 * Distances are road estimates from the temple; have the trust confirm them.
 */

$reach = array(
	array( 'pin', __( 'Padmalaya (Mukhpat), Taluka Erandol', 'padmalaya' ), __( 'District Jalgaon, Maharashtra 425109. The temple stands on a hilltop.', 'padmalaya' ) ),
	array( 'car', __( 'By road', 'padmalaya' ), __( '11 km from Erandol on NH-53, about 32 km from Jalgaon. Buses run from Jalgaon, Erandol and Parola.', 'padmalaya' ) ),
	array( 'rail', __( 'By rail', 'padmalaya' ), __( 'Jalgaon Junction is 33 km away. Mhasavad station is closer (about 7 km), but fewer trains stop there.', 'padmalaya' ) ),
	array( 'air', __( 'By air', 'padmalaya' ), __( 'Jalgaon airport is about 38 km away.', 'padmalaya' ) ),
);
?>
<!-- wp:html -->
<ul class="pdm-reach">
<?php foreach ( $reach as [ $icon, $title, $text ] ) : ?>
	<li><span class="pdm-icon"><?php echo padmalaya_icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?></span><div><strong><?php echo esc_html( $title ); ?></strong><span><?php echo esc_html( $text ); ?></span></div></li>
<?php endforeach; ?>
</ul>
<!-- /wp:html -->
