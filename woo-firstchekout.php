<?php
/*
 * Plugin Name: FirstChekout WooCommerce Payment Gateway
 * Plugin URI: https://firstchekout.com
 * Description: WooCommerce payment gateway for Firstchekout
 * Author: First Bank Group
 * Author URI: https://www.firstbanknigeria.com
 * Version: 1.0.0
 * License: 1.0.0
 * License URL: http://www.gnu.org/licenses/gpl-2.0.txt
 * text-domain: wc-firstchekout-payment-gateway
 */ 

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if (!in_array("woocommerce/woocommerce.php", apply_filters("active_plugins", get_option("active_plugins")))) return;

define( 'WC_FIRSTCHEKOUT_MAIN_FILE', __FILE__ );
define( 'WC_FIRSTCHEKOUT_URL', untrailingslashit( plugins_url( '/', __FILE__ ) ) );
define( 'WC_FIRSTCHEKOUT_VERSION', '1.0.0' );

//Admin URL
function firstchekout_method_init()
{
  if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		add_action( 'admin_notices', 'fbn_wp_firstchekout_wc_missing_notice' );
		return;
	}

  add_action( 'admin_notices', 'fbn_wp_firstchekout_testmode_notice' );

  
  add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'fbn_woo_chekout_plugin_action_links' );
  
  //Init  class
  require_once dirname( __FILE__ ) . '/includes/class-wc-gateway-firstchekout.php';
  
  add_filter( 'woocommerce_payment_gateways', 'firstchekout_add_gateway_class' );
}

add_action("plugins_loaded", "firstchekout_method_init", 999);

function firstchekout_add_gateway_class($gateways) {
	$gateways[] = 'WC_FirstChekout_Gateway';
	return $gateways;
}

/**
 * Display a notice if WooCommerce is not installed
 */
  function fbn_wp_firstchekout_wc_missing_notice() {
    /* translators: %s: admin url */
    echo '<div class="error"><p><strong>' . sprintf( esc_html( __( 'FirstChekout requires WooCommerce to be installed and active. Click %s to install WooCommerce.', 'wc-firstchekout-payment-gateway' )), '<a href="' . esc_url( admin_url( 'plugin-install.php?tab=plugin-information&plugin=woocommerce&TB_iframe=true&width=772&height=539' )) . '" class="thickbox open-plugin-details-modal">here</a>' ) . '</strong></p></div>';
  }

/**
 * Display the test mode notice.
 **/
  function fbn_wp_firstchekout_testmode_noticed() {

    $firstchekout_settings = get_option( 'woocommerce_firstchekout_settings' );
    $test_mode         = isset( $firstchekout_settings['testmode'] ) ? $firstchekout_settings['testmode'] : '';

    if ( 'yes' === $test_mode ) {
      /* translators: 1. firstchekout settings page URL link. */
      echo '<div class="update-nag">' . sprintf( esc_html( __( 'Firstchekout test mode is still enabled, Click <strong><a href="%s">here</a></strong> to disable it when you want to start accepting live payment on your site.', 'wc-firstchekout-payment-gateway' )), esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=firstchekout' ) ) ) . '</div>';
    }
  }

  function fbn_wp_firstchekout_testmode_notice() {

      $firstchekout_settings = get_option( 'woocommerce_firstchekout_settings' );
      $test_mode = isset( $firstchekout_settings['testmode'] ) ? $firstchekout_settings['testmode'] : '';

      if ('yes' === $test_mode) {
          echo '<div class="error">
          <p>' . sprintf(__('FirstChekout Payment test mode is still enabled, Click <strong><a
                      href="%s">here</a></strong> to
              disable it when you want to start accepting live payment on your site.', 'wc-firstchekout-payment-gateway'), esc_url(
              admin_url('admin.php?page=wc-settings&tab=checkout&section=firstchekout')
          )) . '</p>
      </div>';
      }
  }

/**
  * Add Settings link to the plugin entry in the plugins menu.
  *
  * @param array $links Plugin action links.
  *
  * @return array
  **/
  function fbn_woo_chekout_plugin_action_links( $links ) {
    $settings_link = array(
    'settings' => '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=checkout&section=firstchekout' ) . '"
        title="' . __( 'View FirstChekout WooCommerce Settings', 'firstchekout-woo-payment-gateway' ) . '">' . __( 'Settings',
        'firstchekout-woo-payment-gateway' ) . '</a>',
    );

    return array_merge( $settings_link, $links );
  }

  add_action(
    'before_woocommerce_init',
    function () {
        if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }
);

  /**
	 * Registers WooCommerce Blocks integration.
	 *
	 */
  function firstchekout_gateway_block_support() {
		if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {

			include_once __DIR__ . '/includes/class-wc-blocks-firstchekout.php';

			add_action(
				'woocommerce_blocks_payment_method_type_registration',
				function( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
					$payment_method_registry->register( new WC_FirstChekout_Gateway_Blocks_Support() );
				}
			);
		}
	} 

  add_action('woocommerce_blocks_loaded', 'firstchekout_gateway_block_support');
  
