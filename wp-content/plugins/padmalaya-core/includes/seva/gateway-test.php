<?php
/**
 * "Test payment" gateway for LOCAL DEVELOPMENT ONLY: marks the order paid
 * without taking money, so the whole donate / book → receipt → admin report
 * flow can be exercised before Razorpay test keys are available.
 *
 * It is registered only when WP_ENVIRONMENT_TYPE is 'local' or 'development',
 * so it can never appear on the staging or live site.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WC_Payment_Gateway' ) || ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
			return;
		}

		class PDM_Test_Gateway extends WC_Payment_Gateway {
			public function __construct() {
				$this->id                 = 'pdm_test';
				$this->method_title       = 'Test payment (local development only)';
				$this->method_description = 'Simulates a successful payment. Only registered when WP_ENVIRONMENT_TYPE is local or development.';
				$this->has_fields         = false;
				$this->init_form_fields();
				$this->init_settings();
				$this->title       = 'Test payment (local only, no money is taken)';
				$this->description = 'Simulates a successful payment so the seva flow can be tested without Razorpay.';
				$this->enabled     = $this->get_option( 'enabled', 'yes' );
				add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			}

			public function init_form_fields() {
				$this->form_fields = array(
					'enabled' => array(
						'title'   => 'Enable',
						'type'    => 'checkbox',
						'label'   => 'Enable test payments on this local site',
						'default' => 'yes',
					),
				);
			}

			public function process_payment( $order_id ) {
				$order = wc_get_order( $order_id );
				$order->payment_complete( 'TEST-' . $order_id );
				$order->add_order_note( 'Paid with the local test gateway. No money was taken.' );
				WC()->cart->empty_cart();
				return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
			}
		}

		add_filter( 'woocommerce_payment_gateways', static fn( $gateways ) => array_merge( $gateways, array( 'PDM_Test_Gateway' ) ) );
	},
	11
);
