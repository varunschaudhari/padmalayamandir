<?php
/**
 * Title: Seva (devotee services)
 * Slug: padmalaya/seva
 * Categories: padmalaya
 * Inserter: no
 */

$icons = array(
	'donate' => '<path d="M12 20.5s-7.5-4.6-7.5-10.3A4.2 4.2 0 0 1 12 7.6a4.2 4.2 0 0 1 7.5 2.6c0 5.7-7.5 10.3-7.5 10.3Z"/>',
	'pooja'  => '<path d="M3 13.5h18c-.9 3.9-4.7 6-9 6s-8.1-2.1-9-6Z"/><path d="M12 3.5c2.2 2.6 2.2 4.8 0 6.6-2.2-1.8-2.2-4-0-6.6Z"/><path d="M12 10.1v3.4"/>',
	'live'   => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="m10 9 5 3-5 3V9Z"/>',
	'prasad' => '<path d="M3.5 10.5 12 4l8.5 6.5"/><path d="M5.5 9v10.5h13V9"/><path d="M10 19.5v-5h4v5"/>',
);

$cards = array(
	array(
		'icon'  => 'donate',
		'mr'    => 'देणगी',
		'title' => __( 'Donate', 'padmalaya' ),
		'text'  => __( 'Support the daily pooja, festival seva and the upkeep of the temple. Pay securely by UPI, card or netbanking and get an instant receipt.', 'padmalaya' ),
		'cta'   => __( 'Donate now', 'padmalaya' ),
		'url'   => '/donate/',
	),
	array(
		'icon'  => 'pooja',
		'mr'    => 'पूजा व अभिषेक',
		'title' => __( 'Pooja & abhishek', 'padmalaya' ),
		'text'  => __( 'Book an abhishek or pooja for a date of your choice, performed in your family\'s name.', 'padmalaya' ),
		'cta'   => __( 'Book a pooja', 'padmalaya' ),
		'url'   => '/book-pooja/',
	),
	array(
		'icon'  => 'live',
		'mr'    => 'थेट दर्शन',
		'title' => __( 'Live darshan', 'padmalaya' ),
		'text'  => __( 'Join the aarti from wherever you are, streamed live on Sankashti and festival days.', 'padmalaya' ),
		'cta'   => __( 'Watch live', 'padmalaya' ),
		'url'   => '/live-darshan/',
	),
	array(
		'icon'  => 'prasad',
		'mr'    => 'प्रसाद व निवास',
		'title' => __( 'Prasad & stay', 'padmalaya' ),
		'text'  => __( 'Order prasad by post, or find a place to stay for your visit to the kshetra.', 'padmalaya' ),
		'cta'   => __( 'Coming soon', 'padmalaya' ),
		'url'   => '/seva/',
	),
);
?>
<!-- wp:group {"align":"full","className":"pdm-section pdm-section--sand","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull pdm-section pdm-section--sand">
<!-- wp:group {"className":"pdm-section__head","layout":{"type":"default"}} -->
<div class="wp-block-group pdm-section__head">
<!-- wp:paragraph {"className":"pdm-eyebrow"} -->
<p class="pdm-eyebrow"><?php echo padmalaya_eyebrow( 'सेवा', 'Seva' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Offer your seva', 'padmalaya' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"pdm-section__lede"} -->
<p class="pdm-section__lede"><?php esc_html_e( 'Whether you are at the temple or far away, there are many ways to take part in the daily worship of Shri Ganesh at Padmalaya.', 'padmalaya' ); ?></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"pdm-grid pdm-grid--4","layout":{"type":"default"}} -->
<div class="wp-block-group pdm-grid pdm-grid--4">
<?php foreach ( $cards as $c ) : ?>
<!-- wp:group {"className":"pdm-card pdm-card--seva","layout":{"type":"default"}} -->
<div class="wp-block-group pdm-card pdm-card--seva">
<!-- wp:html -->
<span class="pdm-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?php echo $icons[ $c['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?></svg></span>
<!-- /wp:html -->
<!-- wp:paragraph {"className":"pdm-card__mr"} -->
<p class="pdm-card__mr"><span lang="mr" data-no-translation><?php echo esc_html( $c['mr'] ); ?></span></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3,"className":"pdm-card__title"} -->
<h3 class="wp-block-heading pdm-card__title"><?php echo esc_html( $c['title'] ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo esc_html( $c['text'] ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"pdm-card__link"} -->
<p class="pdm-card__link"><a href="<?php echo esc_url( home_url( $c['url'] ) ); ?>"><?php echo esc_html( $c['cta'] ); ?></a></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
