<?php

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Automattic\WooCommerce\StoreApi\Payments\PaymentContext;
use Automattic\WooCommerce\StoreApi\Payments\PaymentResult;

final class WC_FirstChekout_Gateway_Blocks_Support extends AbstractPaymentMethodType {
	/**
	 * Payment method name/id/slug.
	 *
	 * @var string
	 */
	protected $name = 'firstchekout';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_firstchekout_settings', [] );
		add_action('woocommerce_rest_checkout_process_payment_with_context', array($this, 'failed_payment_notice'), 8, 2);
	}

	public function failed_payment_notice(PaymentContext $context, PaymentResult &$result) {
		if('firstchekout' === $context->payment_method) {
			add_action(
				'wc_gateway_monnify_process_payment_error',
				function ($failed_notice) use (&$result) {
					$payment_details                 = $result->payment_details;
					$payment_details['errorMessage'] = wp_strip_all_tags($failed_notice);
					$result->set_payment_details($payment_details);
				}
			);
		}
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() 
	{
		$payment_gateways_class = WC()->payment_gateways();
		$payment_gateways       = $payment_gateways_class->payment_gateways();
		return $payment_gateways['firstchekout']->is_available();
	}

	/**
	 * Returns an array of scripts/handles to be registered for this payment method.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles()
	{
		$asset_path   = plugin_dir_path(WC_FIRSTCHEKOUT_MAIN_FILE) . 'assets/js/block.asset.php';
		$version      = null;
		$dependencies = array();
		if (file_exists($asset_path)) {
			$asset        = require $asset_path;
			$version      = isset($asset['version']) ? $asset['version'] : $version;
			$dependencies = isset($asset['dependencies']) ? $asset['dependencies'] : $dependencies;
		}

		wp_register_script(
			'wc-firstchekout-blocks-integration',
			plugin_dir_url(WC_FIRSTCHEKOUT_MAIN_FILE) . 'assets/js/block.js',
			$dependencies,
			$version,
			true
		);

		//localize script
		wp_localize_script('wc-firstchekout-blocks-integration', 'wcFirstchekoutBlockData', array(
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('wc-firstchekout-blocks-integration'),
			'logo_url' => WC_FIRSTCHEKOUT_URL . '/assets/images/firstchekout.png',
		));

		return array('wc-firstchekout-blocks-integration');
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 *
	 * @return array
	 */
	public function get_payment_method_data()
	{
		$payment_gateways_class = WC()->payment_gateways();
		$payment_gateways       = $payment_gateways_class->payment_gateways();
		$gateway                = $payment_gateways['firstchekout'];

		return array(
			'title'             => $this->get_setting('title'),
			'description'       => $this->get_setting('description'),
			'supports'          => array_filter($gateway->supports, array($gateway, 'supports')),
			'allow_saved_cards' => $gateway->saved_cards,
			'logo_urls'         => array($payment_gateways['firstchekout']->get_logo_url()),
		);
	}
}