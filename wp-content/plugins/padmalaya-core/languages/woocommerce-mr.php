<?php
/**
 * Marathi for the WooCommerce strings devotees see (checkout, cart, receipt).
 * WooCommerce has no Marathi language pack. Keys are the exact English source
 * strings; "context|text" keys are for strings WooCommerce marks with a context.
 * Applied on the public site only (see includes/i18n.php).
 */

defined( 'ABSPATH' ) || exit;

return array(
	// Checkout.
	'Billing details'                                  => 'आपली माहिती',
	'optional'                                         => 'ऐच्छिक',
	'Additional information'                           => 'अधिक माहिती',
	'Your order'                                       => 'आपले अर्पण',
	'Product'                                          => 'सेवा',
	'Subtotal'                                         => 'उप-एकूण',
	'Total'                                            => 'एकूण',
	'Place order'                                      => 'पेमेंट करा',
	'Payment methods'                                  => 'पेमेंटचे पर्याय',
	'checkout-validation|Billing %s'                   => '%s',
	'%s is a required field.'                          => '%s भरणे आवश्यक आहे.',
	'%s is not a valid email address.'                 => '%s हा वैध ईमेल पत्ता नाही.',
	'%s is not a valid phone number.'                  => '%s हा वैध फोन क्रमांक नाही.',

	// Cart (rarely seen: the seva forms go straight to checkout).
	'Your cart is currently empty.'                    => 'आपल्या यादीत सध्या काहीही नाही.',
	'Checkout is not available whilst your cart is empty.' => 'यादी रिकामी असताना पेमेंट करता येत नाही.',
	'Remove this item'                                 => 'हे काढा',
	'Proceed to checkout'                              => 'पेमेंटसाठी पुढे जा',
	'Cart totals'                                      => 'एकूण रक्कम',
	'Update cart'                                      => 'यादी अद्ययावत करा',
	'Quantity'                                         => 'संख्या',
	'Price'                                            => 'रक्कम',

	// Receipt (order received page and emails).
	'Order completed'                                  => 'अर्पण प्राप्त झाले',
	'Order received'                                   => 'अर्पण प्राप्त झाले',
	'Order #:'                                         => 'पावती क्रमांक:',
	'Date:'                                            => 'दिनांक:',
	'Total:'                                           => 'एकूण:',
	'Email:'                                           => 'ईमेल:',
	'Payment:'                                         => 'पेमेंट:',
	'Payment method:'                                  => 'पेमेंट पद्धत:',
	'Subtotal:'                                        => 'उप-एकूण:',
	'Order details'                                    => 'पावतीचा तपशील',
	'Note:'                                            => 'टीप:',
	'Customer note'                                    => 'आपला संदेश',
	// Prasad by post: checkout address fields and the error summary.
	'The following problems were found:'               => 'कृपया खालील गोष्टी तपासा:',
	'Country / Region'                                 => 'देश',
	'Apartment, suite, unit, etc.'                     => 'इमारत, सदनिका इ.',
	'House number and street name'                     => 'घर क्रमांक व रस्ता',
	'State'                                            => 'राज्य',
	'Select an option&hellip;'                         => 'निवडा…',
	'%s is not a valid postcode / ZIP.'                => '%s हा योग्य पिन कोड नाही.',
	'PIN Code'                                         => 'पिन कोड',
	'Town / City'                                      => 'गाव / शहर',
	'State / County'                                   => 'राज्य',
);
