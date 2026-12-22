<?php
/**
 * Title: Seva (devotee services)
 * Slug: padmalaya/seva
 * Categories: padmalaya
 * Inserter: no
 */

$icons = array(
	'donate'    => '<path d="M12 20.5s-7.5-4.6-7.5-10.3A4.2 4.2 0 0 1 12 7.6a4.2 4.2 0 0 1 7.5 2.6c0 5.7-7.5 10.3-7.5 10.3Z"/>',
	'pooja'     => '<path d="M3 13.5h18c-.9 3.9-4.7 6-9 6s-8.1-2.1-9-6Z"/><path d="M12 3.5c2.2 2.6 2.2 4.8 0 6.6-2.2-1.8-2.2-4-0-6.6Z"/><path d="M12 10.1v3.4"/>',
	'prasad'    => '<path d="M3.5 13h17c-.7 3.8-4.1 6.5-8.5 6.5S4.2 16.8 3.5 13Z"/><circle cx="8.5" cy="10" r="2.2"/><circle cx="15.5" cy="10" r="2.2"/><circle cx="12" cy="6.8" r="2.2"/>',
	'live'      => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="m10 9 5 3-5 3V9Z"/>',
	'volunteer' => '<circle cx="9" cy="7.5" r="2.6"/><path d="M3.8 19.5c0-3.2 2.3-5.7 5.2-5.7s5.2 2.5 5.2 5.7"/><circle cx="16.8" cy="9" r="2.1"/><path d="M15.3 14.1c.5-.2 1-.3 1.5-.3 2.3 0 3.9 2.1 3.9 5"/>',
	'calendar'  => '<rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/><circle cx="12" cy="15" r="1.6"/>',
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
		'icon'  => 'prasad',
		'mr'    => 'प्रसाद',
		'title' => __( 'Prasad', 'padmalaya' ),
		'text'  => __( 'Order modak, laddu and other prasad to collect at the temple, or have it sent to your home by post.', 'padmalaya' ),
		'cta'   => __( 'Order prasad', 'padmalaya' ),
		'url'   => '/prasad/',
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
		'icon'  => 'volunteer',
		'mr'    => 'स्वयंसेवक',
		'title' => __( 'Volunteer', 'padmalaya' ),
		'text'  => __( 'Lend a hand on Sankashti and festival days: darshan queues, annadan, upkeep and more.', 'padmalaya' ),
		'cta'   => __( 'Become a volunteer', 'padmalaya' ),
		'url'   => '/volunteer/',
	),
	array(
		'icon'  => 'calendar',
		'mr'    => 'उत्सव दिनदर्शिका',
		'title' => __( 'Festival calendar', 'padmalaya' ),
		'text'  => __( 'Every Sankashti with its moonrise time, and the festivals of the year, ready to add to your phone\'s calendar.', 'padmalaya' ),
		'cta'   => __( 'See the calendar', 'padmalaya' ),
		'url'   => '/festivals/',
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

<!-- wp:group {"className":"pdm-grid pdm-grid--3","layout":{"type":"default"}} -->
<div class="wp-block-group pdm-grid pdm-grid--3">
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
