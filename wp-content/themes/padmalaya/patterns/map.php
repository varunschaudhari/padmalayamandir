<?php
/**
 * Title: Temple map (loads on tap)
 * Slug: padmalaya/map
 * Categories: padmalaya
 * Inserter: no
 *
 * A light stand-in that loads Google Maps only when the visitor asks for it
 * (assets/js/theme.js). Used on the home page and the visitor guide.
 */

$loc = padmalaya_location();
?>
<!-- wp:html -->
<div class="pdm-visit__map" data-pdm-map data-src="<?php echo esc_url( $loc['embed'] ); ?>" data-title="<?php esc_attr_e( 'Map showing Padmalaya Ganesh Temple near Erandol', 'padmalaya' ); ?>">
	<div class="pdm-map-facade">
		<span class="pdm-map-facade__pin"><?php echo padmalaya_icon( 'pin', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?></span>
		<p class="pdm-map-facade__title"><?php esc_html_e( 'Shri Kshetra Padmalaya', 'padmalaya' ); ?></p>
		<p class="pdm-map-facade__text"><?php esc_html_e( 'Mukhpat, Taluka Erandol, District Jalgaon', 'padmalaya' ); ?><br><span data-no-translation>20.8696° N, 75.3956° E</span></p>
		<p class="pdm-map-facade__actions">
			<button type="button" class="pdm-map-facade__btn"><?php esc_html_e( 'Show map', 'padmalaya' ); ?></button>
			<a href="<?php echo esc_url( $loc['directions'] ); ?>" target="_blank" rel="noreferrer noopener"><?php esc_html_e( 'Open in Google Maps', 'padmalaya' ); ?></a>
		</p>
	</div>
</div>
<!-- /wp:html -->
