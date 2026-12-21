<?php
/**
 * Title: Plan your visit
 * Slug: padmalaya/visit
 * Categories: padmalaya
 * Inserter: no
 */

$pin  = '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.3"/>';
$car  = '<path d="M5 16.5V12l1.8-4.6A2 2 0 0 1 8.7 6h6.6a2 2 0 0 1 1.9 1.4L19 12v4.5"/><path d="M3.5 12h17v4.5h-17z"/><circle cx="7.5" cy="16.5" r="1.6"/><circle cx="16.5" cy="16.5" r="1.6"/>';
$rail = '<rect x="6" y="3.5" width="12" height="13" rx="3"/><path d="M6 11h12"/><path d="m8 20 2-3.5M16 20l-2-3.5"/><circle cx="9" cy="14" r=".6"/><circle cx="15" cy="14" r=".6"/>';
$air  = '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2Z"/>';

$svg = static fn( string $paths ) => '<span class="pdm-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg></span>';

// Distances are road estimates from the temple (Plus Code 7JGQV99W+R6V); have the trust confirm.
$reach = array(
	array( $pin, __( 'Padmalaya (Mukhpat), Taluka Erandol', 'padmalaya' ), __( 'District Jalgaon, Maharashtra 425109. The temple stands on a hilltop.', 'padmalaya' ) ),
	array( $car, __( 'By road', 'padmalaya' ), __( '11 km from Erandol on NH-53, about 32 km from Jalgaon. Buses run from Jalgaon, Erandol and Parola.', 'padmalaya' ) ),
	array( $rail, __( 'By rail', 'padmalaya' ), __( 'Jalgaon Junction is 33 km away. Mhasavad station is closer (about 7 km), but fewer trains stop there.', 'padmalaya' ) ),
	array( $air, __( 'By air', 'padmalaya' ), __( 'Jalgaon airport is about 38 km away.', 'padmalaya' ) ),
);
$latlng     = '20.86961,75.39555';
$maps_embed = 'https://maps.google.com/maps?q=' . rawurlencode( $latlng ) . '&z=12&output=embed';
$maps_dir   = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $latlng );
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
<!-- wp:html -->
<ul class="pdm-reach">
<?php foreach ( $reach as [ $icon, $title, $text ] ) : ?>
	<li><?php echo $svg( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?><div><strong><?php echo esc_html( $title ); ?></strong><span><?php echo esc_html( $text ); ?></span></div></li>
<?php endforeach; ?>
</ul>
<!-- /wp:html -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $maps_dir ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Get directions', 'padmalaya' ); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"pdm-btn-outline"} -->
<div class="wp-block-button pdm-btn-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/visit/' ) ); ?>"><?php esc_html_e( 'Visitor guide', 'padmalaya' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->

<!-- wp:column {"width":"55%"} -->
<div class="wp-block-column" style="flex-basis:55%">
<!-- wp:html -->
<div class="pdm-visit__map" data-pdm-map data-src="<?php echo esc_url( $maps_embed ); ?>" data-title="<?php esc_attr_e( 'Map showing Padmalaya Ganesh Temple near Erandol', 'padmalaya' ); ?>">
	<div class="pdm-map-facade">
		<span class="pdm-map-facade__pin" aria-hidden="true"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?php echo $pin; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?></svg></span>
		<p class="pdm-map-facade__title"><?php esc_html_e( 'Shri Kshetra Padmalaya', 'padmalaya' ); ?></p>
		<p class="pdm-map-facade__text"><?php esc_html_e( 'Mukhpat, Taluka Erandol, District Jalgaon', 'padmalaya' ); ?><br><span data-no-translation>20.8696° N, 75.3956° E</span></p>
		<p class="pdm-map-facade__actions">
			<button type="button" class="pdm-map-facade__btn"><?php esc_html_e( 'Show map', 'padmalaya' ); ?></button>
			<a href="<?php echo esc_url( $maps_dir ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Open in Google Maps', 'padmalaya' ); ?></a>
		</p>
	</div>
</div>
<!-- /wp:html -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
