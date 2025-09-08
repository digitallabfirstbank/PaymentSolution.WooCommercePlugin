<?php

if (!defined('ABSPATH')) {
  exit;
}

if (class_exists("WC_Payment_Gateway")) {
  class WC_FirstChekout_Gateway extends WC_Payment_Gateway_CC
  {
    /**
     * Is test mode active?
     *
     * @var bool
     */
    public $testmode;

    /**
     * FirstChekout test public key.
     *
     * @var string
     */
    public $test_public_key;

    /**
     * FirstChekout test secret key.
     *
     * @var string
     */
    public $test_secret_key;

    /**
     * FirstChekout live public key.
     *
     * @var string
     */
    public $live_public_key;

    /**
     * FirstChekout live secret key.
     *
     * @var string
     */
    public $live_secret_key;

    public $autocomplete_order;

    /**
     * API public key
     *
     * @var string
     */
    public $public_key;

    /**
     * API secret key
     *
     * @var string
     */
    public $secret_key;
    
    /**
     * remove_cancel_order_button
     * 
     */
    public $remove_cancel_order_button;

    public $gateway_base_address;
    public $base_frame_url;
    public $initiate_payment_url;

    public $verify_payment_url;

    public $client_id;
    public $client_secret;

    public $test_client_id;
    public $test_client_secret;
    public $merchant_id;

    public $live_client_id;
    public $live_client_secret;

    /**
     * Constructor
     */

    /**
     * saved_cards
     * 
     */
    public $saved_cards;

    public function __construct()
    {
      $this->id = "firstchekout";
      $this->has_fields = true;
      $this->method_title       = __( 'FirstChekout', 'wc-firstchekout-payment-gateway' );
		  $this->method_description = sprintf( __( 'FirstChekout provide merchants with the tools and services needed to accept online payments from local and international customers using Mastercard, Visa, Verve Cards and Bank Accounts. <a href="%1$s" target="_blank">Sign up</a> for a FirstChekout Merchant account, and <a href="%2$s" target="_blank">get your API keys</a>.', 'wc-firstchekout-payment-gateway' ), 'https://firstchekout.com', 'https://firstchekout.com' );

      $this->supports = array(
        'products'
      );
      // Load the form fields
      $this->init_form_fields();
      // Load the settings
      $this->init_settings();
      
      //Load 
      $this->testmode    = $this->get_option( 'testmode' ) === 'yes' ? true : false;

      // Get setting values
      $this->title       = $this->get_option( 'title' );
      $this->merchant_id   = $this->get_option( 'merchant_id' );
      $this->description = $this->get_option( 'description' );
      $this->enabled     = $this->get_option( 'enabled' );
      $this->saved_cards = false;
      $this->remove_cancel_order_button = false; //not applicable for now

      $this->autocomplete_order = $this->get_option('autocomplete_order') === 'yes' ? true : false;
      
      $this->test_public_key = $this->get_option( 'test_public_key' );
      $this->test_secret_key = $this->get_option( 'test_secret_key' );

      $this->live_public_key = $this->get_option( 'live_public_key' );
      $this->live_secret_key = $this->get_option( 'live_secret_key' );

      $this->test_client_id = $this->get_option( 'test_client_id' );
      $this->test_client_secret = $this->get_option( 'test_client_secret' );

      $this->live_client_id = $this->get_option( 'live_client_id' );
      $this->live_client_secret = $this->get_option( 'live_client_secret' );

      $this->gateway_base_address = $this->get_option( 'testmode' ) === 'yes' ?
        'https://payment-solution-gateway.azurewebsites.net' : 'https://payment-solution-gateway.azurewebsites.net';

      $this->base_frame_url = $this->get_option( 'testmode' ) === 'yes' ?
        'https://paymentcheckoutui.azurewebsites.net' : 'https://paymentcheckoutui.azurewebsites.net';

      $this->initiate_payment_url = $this->get_option( 'testmode' ) === 'yes' ?
        'https://payment-checkout-dev.azurewebsites.net/api/v1/transactions/initiate' : 
        'https://payment-checkout-dev.azurewebsites.net/api/v1/transactions/initiate';

      $this->verify_payment_url = $this->get_option( 'testmode' ) === 'yes' ?
        'https://payment-checkout-dev.azurewebsites.net/api/v1' : 
        'https://payment-checkout-dev.azurewebsites.net/api/v1';

      $this->public_key = $this->testmode ? $this->test_public_key : $this->live_public_key;
		  $this->secret_key = $this->testmode ? $this->test_secret_key : $this->live_secret_key;

      $this->client_id = $this->testmode ? $this->test_client_id : $this->live_client_id;
		  $this->client_secret = $this->testmode ? $this->test_client_secret : $this->live_client_secret;

      // Hooks
      add_action('wp_enqueue_scripts', array($this, 'payment_scripts'));
      add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));
      add_action('woocommerce_available_payment_gateways', array($this, 'add_gateway_to_checkout'));
      add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
      add_action(
        'woocommerce_update_options_payment_gateways_' . $this->id,
        array(
          $this,
          'process_admin_options',
        )
      );

      add_action('woocommerce_api_wc_firstchekout_gateway', array($this, 'firstchekout_verify_payment'));
      add_action('woocommerce_api_dil_wc_firstchekout_webhook', array( $this, 'process_webhooks' ) );

      // Check if the gateway can be used.
      if (!$this->is_valid_for_use()) {
        $this->enabled = false;
      }
    }

    /**
     * Initialise Gateway Settings Form Fields.
     */
    public function init_form_fields() {

      $form_fields = apply_filters(
        "woo_firstchekout_fields",
        array(
        'enabled'                          => array(
          'title'       => __( 'Enable/Disable', 'wc-firstchekout-payment-gateway' ),
          'label'       => __( 'Enable FirstChekout', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'checkbox',
          'description' => __( 'Enable FirstChekout as a payment option on the checkout page.', 'wc-firstchekout-payment-gateway' ),
          'default'     => 'no',
          'desc_tip'    => true,
        ),
        'title'                            => array(
          'title'       => __( 'Title', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'This controls the payment method title which the user sees during checkout.', 'wc-firstchekout-payment-gateway' ),
          'default'     => __( 'FirstChekout Payment', 'wc-firstchekout-payment-gateway' ),
          'desc_tip'    => true,
        ),
        'description'                      => array(
          'title'       => __( 'Description', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'textarea',
          'description' => __( 'This controls the payment method description which the user sees during checkout.', 'wc-firstchekout-payment-gateway' ),
          'default'     => __( 'Accept payments seamlessly via card, account transfers, etc. using FirstChekout payment gateway.', 'wc-firstchekout-payment-gateway' ),
          'desc_tip'    => true,
        ),
        'testmode'                         => array(
          'title'       => __( 'Test mode', 'wc-firstchekout-payment-gateway' ),
          'label'       => __( 'Enable Test Mode', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'checkbox',
          'description' => __( 'Test mode enables you to test payments before going live. <br />Once the LIVE MODE is enabled on your FirstChekout account uncheck this.', 'wc-firstchekout-payment-gateway' ),
          'default'     => 'yes',
          'desc_tip'    => true,
        ),
        'merchant_id'                  => array(
          'title'       => __( 'Merchant ID', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'Enter your Merchant ID', 'wc-firstchekout-payment-gateway' ),
          'default'     => '',
        ),
        'test_secret_key'                  => array(
          'title'       => __( 'Test Secret Key', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'Enter your Test Secret Key here', 'wc-firstchekout-payment-gateway' ),
          'default'     => '',
        ),
        'test_public_key'                  => array(
          'title'       => __( 'Test Public Key', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'Enter your Test Public Key here.', 'wc-firstchekout-payment-gateway' ),
          'default'     => '',
        ),
        'live_secret_key'                  => array(
          'title'       => __( 'Live Secret Key', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'Enter your Live Secret Key here.', 'wc-firstchekout-payment-gateway' ),
          'default'     => '',
        ),
        'live_public_key'                  => array(
          'title'       => __( 'Live Public Key', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'text',
          'description' => __( 'Enter your Live Public Key here.', 'wc-firstchekout-payment-gateway' ),
          'default'     => '',
        ),
        'autocomplete_order'                  => array(
          'title'       => __( 'Autocomplete order after payment', 'wc-firstchekout-payment-gateway' ),
          'label'       => __( 'Autocomplete order', 'wc-firstchekout-payment-gateway' ),
          'type'        => 'checkbox',
          'class'       => 'wc-firstchekout-autocomplete-order',
          'description' => __( 'If enabled, the order will be marked as completed after successful payment', 'wc-firstchekout-payment-gateway' ),
          'default'     => 'no',
          'desc_tip'    => true,
        ),
      ));

      $this->form_fields = $form_fields;
    }

    /**
     * Payment form on checkout page
     */
    public function payment_fields() {

      if ($this->description) {
        echo wpautop(wptexturize($this->description));
      }

      if (!is_ssl()) {
          return;
      }

      if ($this->supports('tokenization') && is_checkout() && $this->saved_cards && is_user_logged_in()) {
          $this->tokenization_script();
          $this->saved_payment_methods();
          $this->save_payment_method_checkbox();
      }
    }


  	/**
     * Display FirstChekout payment icon.
     */
    public function get_icon() {
      $icon = '<img src="' . WC_HTTPS::force_https_url( plugins_url( 'assets/images/firstchekout.png', WC_FIRSTCHEKOUT_MAIN_FILE ) ) . '" alt="cards" />';
      return apply_filters( 'woocommerce_gateway_icon', $icon, $this->id );
    }

    public function customURL()
    {
      if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        $url = "https://";
      else
        $url = "http://";
      // Append the host(domain name, ip) to the URL.   
      $url .= $_SERVER['HTTP_HOST'];

      // Append the requested resource location to the URL   
      $url .= $_SERVER['REQUEST_URI'];

      return $url;
    }

    public function receipt_page($order_id)
    {

        $order = wc_get_order($order_id);

        echo '<p>' . esc_html(__( 'Thank you for your order, please click the button below to pay with FirstChekout.', 'wc-firstchekout-payment-gateway' )) . '</p>';

			  echo '<div id="firstchekout_form"><form id="order_review" method="post" action="' . esc_url( WC()->api_request_url( 'WC_FirstChekout_Gateway' )) . '"></form><button class="button alt" id="wc-firstchekout-payment-gateway-button">' . esc_html( __( 'Pay Now', 'wc-firstchekout-payment-gateway' ) ) . '</button> <a class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . esc_html( __( 'Cancel order &amp; restore cart', 'wc-firstchekout-payment-gateway' )) . '</a></div>';
    }

    /**
     * Outputs scripts used for firstchekout payment.
     */
    public function payment_scripts()
    {

        if (!is_checkout_pay_page()) {
            return;
        }

        if ($this->enabled === 'no') {
            return;
        }

        $order_key = urldecode( sanitize_text_field( isset($_GET['key'] ) ? $_GET['key']:''));
        $order_id  = absint(get_query_var('order-pay'));

        $order_id  = absint(get_query_var('order-pay')); 
        $order = wc_get_order($order_id);

        $payment_method = method_exists($order, 'get_payment_method') ? $order->get_payment_method() : $order->payment_method;

        if ($this->id !== $payment_method) {
            return;
        }

        wp_enqueue_script('jquery');

        wp_enqueue_script('firstchekout', plugins_url('assets/js/firstchekoutsdk.js', WC_FIRSTCHEKOUT_MAIN_FILE), array('jquery'), WC_FIRSTCHEKOUT_VERSION, false);

        wp_enqueue_script('wc_firstchekout', plugins_url('assets/js/firstchekout.js', WC_FIRSTCHEKOUT_MAIN_FILE), array('jquery', 'firstchekout'), WC_FIRSTCHEKOUT_VERSION, false);

        $firstchekout_params = array(
          'key' => $this->public_key,
          'testmode' => $this->testmode,
          'order_id' => $order_id,
          'base_frame_url' => $this->base_frame_url,
          'initiate_payment_url' => $this->initiate_payment_url
        );

        if (is_checkout_pay_page() && get_query_var('order-pay')) {
            $email         = method_exists($order, 'get_billing_email') ? $order->get_billing_email() : $order->billing_email;
            $amount        = $order->get_total(); 
            $txnref        = $order_id . '_' . time();
            $the_order_id  = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
            $the_order_key = method_exists($order, 'get_order_key') ? $order->get_order_key() : $order->order_key;

            if ($the_order_id == $order_id && $the_order_key == $order_key) {

                $firstchekout_params['email']        = $email;
                $firstchekout_params['amount']       = $amount;
                $firstchekout_params['txnref']       = $txnref;
                $firstchekout_params['currency']     = get_woocommerce_currency();
                $firstchekout_params['first_name'] = $order->get_billing_first_name();
                $firstchekout_params['last_name'] = $order->get_billing_last_name();
                $firstchekout_params['phone'] = $order->get_billing_phone();
            }
            update_post_meta($order_id, '_firstchekout_txn_ref', $txnref);
        }

        wp_localize_script('wc_firstchekout', 'wc_firstchekout_params', $firstchekout_params);
    }


    /**
     * Verify FirstChekout payment.
     */
    public function firstchekout_verify_payment()
    {
      @ob_clean();
      
      if(isset( $_REQUEST['firstchekout_txnref'] ) && isset( $_REQUEST['firstchekout_id'] )){
          $order_id = sanitize_text_field( $_REQUEST['firstchekout_id'] );
          $transaction_reference = sanitize_text_field( $_REQUEST['firstchekout_txnref'] );

          if (!$order_id) {
            $order_id = sanitize_text_field(urldecode($_GET['firstchekout_id']));
          }

          //Get Order
          $order = wc_get_order($order_id);

          $verification_data = $this->verify_transaction($transaction_reference);
      
          if ($verification_data && $verification_data->status === 'SUCCESS') {
            if ( in_array( $order->get_status(), array( 'processing', 'completed', 'on-hold' ) ) ) {
              wp_redirect( $this->get_return_url( $order ) );
  
              exit;
            }

            $order_total = $order->get_total();
            $amount_paid = $verification_data->amount;
            $order_currency   = method_exists( $order, 'get_currency' ) ? $order->get_currency() : $order->get_order_currency();
            $currency_symbol  = get_woocommerce_currency_symbol( $order_currency );

            // check if the amount paid is equal to the order amount.
            if ( $amount_paid < $order_total ) {

              $order->update_status( 'on-hold', '' );

              add_post_meta( $order_id, '_transaction_id', $transaction_reference, true );
              $notice      = sprintf( __( 'Thank you for shopping with us.%1$sYour payment transaction was successful, but the amount paid is not the same as the total order amount.%2$sYour order is currently on hold.%3$sKindly contact us for more information regarding your order and payment status.', 'wc-firstchekout-payment-gateway' ), '<br />', '<br />', '<br />' );
              $notice_type = 'notice';

              // Add Customer Order Note
              $order->add_order_note( $notice, 1 );

              // Add Admin Order Note
              $admin_order_note = sprintf( __( '<strong>Look into this order</strong>%1$sThis order is currently on hold.%2$sReason: Amount paid is less than the total order amount.%3$sAmount Paid was <strong>%4$s (%5$s)</strong> while the total order amount is <strong>%6$s (%7$s)</strong>%8$s<strong>FirstChekout Transaction Reference:</strong> %9$s', 'wc-firstchekout-payment-gateway' ), '<br />', '<br />', '<br />', $currency_symbol, $amount_paid, $currency_symbol, $order_total, '<br />', $transaction_reference );
              $order->add_order_note( $admin_order_note );

              wc_add_notice( $notice, $notice_type );

            } else {
              $order->payment_complete($transaction_reference);

              $order->add_order_note('Payment was successful on FirstChekout');
              $order->add_order_note( sprintf( 'Payment via FirstChekout successful (Transaction Reference: %s)', $transaction_reference ) );

              // Update order status based on the setting
              
              if($this->autocomplete_order) {
                  $order->update_status('completed', __('Payment received, your order is now complete.', 'wc-firstchekout-payment-gateway'));
              } else {
                  $order->update_status('processing', __('Payment received, your order is currently being processed.', 'wc-firstchekout-payment-gateway'));
              }

              //Customer Note
              $customer_note  = 'Thank you for your order.<br>';
              $customer_note .= 'Your payment was successful, we are now <strong>processing</strong> your order.';

              $order->add_order_note($customer_note, 1);

              wc_add_notice($customer_note, 'notice');
              //CLear Cart
              WC()->cart->empty_cart();

            }
          } else {
            //If error
            update_post_meta($order_id, '_transaction_id', $transaction_reference);

            $notice  = sprintf(__('Thank you for shopping with us.%1$sYour payment is currently having issues with verification and .%1$sYour order is currently on-hold.%2$sKindly contact us for more information regarding your order and payment status.', 'wc-firstchekout-payment-gateway'), '<br />', '<br />');
            $notice_type = 'notice';

            // Add Customer Order Note
            $order->add_order_note($notice, 1);

            // Add Admin Order Note
            $admin_order_note = sprintf(__('<strong>Look into this order</strong>%1$sThis order is currently on hold.%2$sReason: Payment can not be verified.%3$swhile the <strong>FirstChekout Transaction Reference:</strong> %4$s', 'wc-firstchekout-payment-gateway'), '<br />', '<br />', '<br />', $transaction_reference);
            $order->add_order_note($admin_order_note);
            $order->update_status( 'failed', $notice );

            function_exists('wc_reduce_stock_levels') ? wc_reduce_stock_levels($order_id) : $order->reduce_order_stock();

            wc_add_notice($notice, $notice_type);

            wp_redirect($this->get_return_url($order));
            exit;
          }
      } else {
        wc_add_notice( __( 'Payment Failed.', 'wc-firstchekout-payment-gateway' ), 'error' );
        wp_redirect(wc_get_page_permalink('cart'));
        exit;
      }

      wp_redirect(wc_get_page_permalink('cart'));
      exit;
    }

    /**
     * Process Webhook.
     */
    public function process_webhooks() {
      $logger = wc_get_logger();

      // Validate the webhook payload
      $data = $this->prepare_and_validate_webhook_payload();
      
      // If validation failed, exit
      if ($data === false) {
          exit;
      }

      // Convert to object for consistent handling
      $event = (object)$data;
    
      http_response_code(200);
      $logger->info(message: 'Webhook Processing Started ' . json_encode($event), 
          context: array('source' => 'wc-firstchekout-payment-gateway'));

      $transaction_reference = sanitize_text_field( $event->TransactionReference );
      $tx_ref = sanitize_text_field( $event->PaymentReference );
      $transaction_status = sanitize_text_field( $event->Status );

      if ($transaction_status == "SUCCESS") {     
        
        sleep( seconds: 10 );

        $order_details = explode( '_', $tx_ref );
			  $order_id = (int) $order_details[0];

        $order = wc_get_order($order_id );

        $firstchekout_txn_ref = get_post_meta( $order_id, '_firstchekout_txn_ref', true );
        $logger->info(message: 'order_details: ' . json_encode(value: $firstchekout_txn_ref), context: array('source' => 'wc-firstchekout-payment-gateway'));

        if ( $tx_ref != $firstchekout_txn_ref ) {
          exit;
        }

        $verification_data = $this->verify_transaction(txnref: $transaction_reference);

        if ($verification_data && $verification_data->status == "SUCCESS") {
          $order = wc_get_order( $order_id );

          if ( in_array( $order->get_status(), haystack: array( 'processing', 'completed', 'on-hold' ) ) ) {
            exit;
          }

          $order_total = $order->get_total();
          $amount_paid = $verification_data->amount;
          $order_currency   = method_exists( $order, 'get_currency' ) ? $order->get_currency() : $order->get_order_currency();
          $currency_symbol  = get_woocommerce_currency_symbol( $order_currency );

          // check if the amount paid is equal to the order amount.
          if ( $amount_paid < $order_total ) {

            $order->update_status( 'on-hold', '' );

            add_post_meta( $order_id, '_transaction_id', $transaction_reference, true );
            $notice      = sprintf( __( 'Thank you for shopping with us.%1$sYour payment transaction was successful, but the amount paid is not the same as the total order amount.%2$sYour order is currently on hold.%3$sKindly contact us for more information regarding your order and payment status.', 'wc-firstchekout-payment-gateway' ), '<br />', '<br />', '<br />' );
            $notice_type = 'notice';

            // Add Customer Order Note
            $order->add_order_note( $notice, 1 );

            // Add Admin Order Note
            $admin_order_note = sprintf( __( '<strong>Look into this order</strong>%1$sThis order is currently on hold.%2$sReason: Amount paid is less than the total order amount.%3$sAmount Paid was <strong>%4$s (%5$s)</strong> while the total order amount is <strong>%6$s (%7$s)</strong>%8$s<strong>FirstChekout Transaction Reference:</strong> %9$s', 'wc-firstchekout-payment-gateway' ), '<br />', '<br />', '<br />', $currency_symbol, $amount_paid, $currency_symbol, $order_total, '<br />', $transaction_reference );
            $order->add_order_note( $admin_order_note );

            wc_add_notice( $notice, $notice_type );

          } else {
            $order->payment_complete($transaction_reference);

            $order->add_order_note('Payment was successful on FirstChekout');
            $order->add_order_note( sprintf( 'Payment via FirstChekout successful (Transaction Reference: %s)', $transaction_reference ) );

            // Update order status based on the setting
            
            if($this->autocomplete_order) {
              $order->update_status('completed', __('Payment received, your order is now complete.', 'wc-firstchekout-payment-gateway'));
            } else {
              $order->update_status('processing', __('Payment received, your order is currently being processed.', 'wc-firstchekout-payment-gateway'));
            }

            //Customer Note
            $customer_note  = 'Thank you for your order.<br>';
            $customer_note .= 'Your payment was successful, we are now <strong>processing</strong> your order.';

            $order->add_order_note($customer_note, 1);

            wc_add_notice($customer_note, 'notice');
          }
        } 
        exit;
      }
      exit;
    } 

    private function prepare_and_validate_webhook_payload() {
        $logger = wc_get_logger();
    
        // Verify request method and headers
        if ((strtoupper(sanitize_text_field(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '')) != 'POST') || 
            !array_key_exists('HTTP_X_FIRSTCHEKOUT_SIGNATURE', $_SERVER)) {
            return false;
        }
    
        // Get the raw input
        $raw_json = file_get_contents('php://input');
        $logger->info(message: 'Raw JSON: ' . $raw_json, context: array('source' => 'wc-firstchekout-payment-gateway'));
    
        // Parse the JSON
        $data = json_decode($raw_json, true);
        if (!$data) {
            $logger->error(message: 'Invalid JSON payload', context: array('source' => 'wc-firstchekout-payment-gateway'));
            return false;
        }
    
        // Extract the raw value of Surcharge directly from the JSON string to preserve its exact format
        preg_match('/"Surcharge":([^,}]+)/', $raw_json, $surchargeMatches);
        $rawSurcharge = isset($surchargeMatches[1]) ? $surchargeMatches[1] : null;
    
        // Create a new array with all properties from the original data
        $formatted_data = $data;
    
        // Format Amount with exactly 2 decimal places as specified in the C# code
        if (isset($data['Amount'])) {
            // This matches the C# code where it uses decimal.ToString("F2")
            $formatted_data['Amount'] = number_format((float)$data['Amount'], 2, '.', '');
        }
    
        // Build the JSON manually
        $json_parts = [];
        foreach ($formatted_data as $key => $value) {
            if ($key === 'Amount') {
                // Numeric values without quotes
                $json_parts[] = '"' . $key . '":' . $value;
            } elseif ($key === 'Surcharge' && $rawSurcharge !== null) {
                // Use the raw surcharge value exactly as it appeared in the original JSON
                $json_parts[] = '"' . $key . '":' . trim($rawSurcharge);
            } elseif ($key === 'ItemQuantity') {
                // ItemQuantity as a number without quotes
                $json_parts[] = '"' . $key . '":' . $value;
            } else {
                // String values with quotes
                $json_parts[] = '"' . $key . '":"' . str_replace('"', '\"', $value) . '"';
            }
        }
    
        // Combine into final JSON
        $formatted_json = '{' . implode(',', $json_parts) . '}';
  
    
        // Calculate HMAC signature
        $calculated_signature = hash_hmac('sha512', $formatted_json, $this->secret_key);
        $received_signature = $_SERVER['HTTP_X_FIRSTCHEKOUT_SIGNATURE'];
  
        // Check if signatures match
        if ($calculated_signature === $received_signature) {
            $logger->info(message: 'Signature verification successful', 
                context: array('source' => 'wc-firstchekout-payment-gateway'));
            return $data; // Return the original data for processing
        } else {
            $logger->error(message: 'HMAC verification failed', 
                context: array('source' => 'wc-firstchekout-payment-gateway'));
            return false;
        }
    }

    function verify_transaction($txnref) {
      $logger = wc_get_logger();
 
      $verification_url = $this->verify_payment_url . '/transactions/referenceId/' . $txnref;
      $logger->info('Verification URL: ' . $verification_url, array('source' => 'wc-firstchekout-payment-gateway'));
  
      $response = wp_remote_get($verification_url, array(
          'headers' => array(
              'Secret-Key' => $this->secret_key,
              'Merchant-Id' => $this->merchant_id,
              'Content-Type' => 'application/json',
          ),
          'timeout' => 120
      ));
  
      if (is_wp_error($response)) {
        return false;
      }
  
      $body = wp_remote_retrieve_body($response);
      $data = json_decode($body);
      $logger->info('Transaction response: ' . json_encode($data), array('source' => 'wc-firstchekout-payment-gateway'));

      if (isset($data->status) && $data->status === 'OK') {
        return $data->data;
      }
  
      return false;
    }

    /**
     * Process the payment.
     *
     * @param int $order_id
     *
     * @return array|void
     */
    public function process_payment($order_id)
    {
      $order = wc_get_order($order_id);

      return array(
        'result' => 'success',
        'redirect' => $order->get_checkout_payment_url(true),
      );
    }

    /**
     * Check if this gateway is enabled and available in the user's country.
     */
    public function is_valid_for_use() {
      if (!in_array(get_woocommerce_currency(), apply_filters('woocommerce_firstchekout_supported_currencies', array('NGN')))) {

        $msg = sprintf(__('FirstChekout does not support your store currency. Kindly set it to either NGN (&#8358), <a href="%s">here</a>', 'wc-firstchekout-payment-gateway'), admin_url('admin.php?page=wc-settings&tab=general'));

        WC_Admin_Settings::add_error($msg);

        return false;
      }

      return true;
    }     

    /**
     * Load admin scripts.
     */
    public function admin_scripts()
    {

      if ('woocommerce_page_wc-settings' !== get_current_screen()->id) {
        return;
      }

      $suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '';

      $wc_firstchekout_admin_params = array(
        'plugin_url' => WC_FIRSTCHEKOUT_URL,
        'testmode' => $this->testmode
      );
  
      wp_enqueue_script( 'wc_firstchekout_admin', plugins_url( 'assets/js/firstchekoutadmin' . $suffix . '.js', WC_FIRSTCHEKOUT_MAIN_FILE ), array(), WC_FIRSTCHEKOUT_VERSION, true );
  
      wp_localize_script( 'wc_firstchekout_admin', 'wc_firstchekout_admin_params', $wc_firstchekout_admin_params );
    }


    public function get_logo_url()
    {
        $url = WC_HTTPS::force_https_url(WC_FIRSTCHEKOUT_URL . '/assets/images/firstchekout.png');
        return apply_filters('woocommerce_firstchekout_icon', $url, $this->id);
    }

    /**
     * Check if FirstChekout merchant details is filled.
     */
    public function admin_notices()
    {

      if ($this->enabled == 'no') {
        return;
      }

      // Check required fields.
      if (!($this->public_key && $this->secret_key)) {
        echo '<div class="error"><p>' . sprintf(__('Please enter your FirstChekout merchant details <a href="%s">here</a> to be able to use the FirstChekout WooCommerce plugin.', 'wc-firstchekout-payment-gateway'), admin_url('admin.php?page=wc-settings&tab=checkout&section=firstchekout')) . '</p></div>';
        return;
      }
    }

    /**
     * Check if FirstChekout gateway is enabled.
     *
     * @return bool
     */
    public function is_available()
    {

      if ('yes' == $this->enabled) {

        if (!($this->public_key && $this->secret_key)) {

          return false;
        }

        return true;
      }

      return false;
    }

    /**
	 * Admin Panel Options.
	 */
  public function admin_options() {

    ?>

    <h2>
    <?php  
    esc_html(__('FirstChekout', 'wc-firstchekout-payment-gateway' )); 
    ?>
    <?php
    if ( function_exists( 'wc_back_link' ) ) {
      wc_back_link( __( 'Return to payments', 'wc-firstchekout-payment-gateway' ), admin_url( 'admin.php?page=wc-settings&tab=checkout' ) );
    }
    ?>
    </h2>

    <h4>
  <strong>
    <?php 
    echo esc_html__('Optional: To avoid situations where bad network makes it impossible to verify transactions, set your webhook URL', 'wc-firstchekout-payment-gateway'); 
    ?>
    <a href="<?php echo esc_url('https://www.firstchekout.com/auth/login'); ?>" target="_blank" rel="noopener noreferrer">
      <?php echo esc_html__('here', 'wc-firstchekout-payment-gateway'); ?>
    </a>
    <?php
    echo esc_html__('to the URL below', 'wc-firstchekout-payment-gateway');
    ?>
    <span style="color: red">
      <pre><code><?php echo esc_html( WC()->api_request_url( 'Dil_Wc_Firstchekout_Webhook' )); ?></code></pre>
    </span>
    <?php echo esc_html__('.', 'wc-firstchekout-payment-gateway'); ?>
  </strong>
</h4>

    <?php

    if ( $this->is_valid_for_use() ) {

      echo '<table class="form-table">';
      $this->generate_settings_html();
      echo '</table>';

    } else {
      ?>
      <div class="inline error"><p><strong><?php esc_html(__( 'FirstChekout Payment Gateway Disabled', 'wc-firstchekout-payment-gateway' )); ?></strong>: <?php echo  esc_html( $this->msg); ?></p></div>

      <?php
    }

  }

    /**
     * Add Gateway to checkout page.
     *
     * @param $available_gateways
     *
     * @return mixed
     */
    public function add_gateway_to_checkout($available_gateways)
    {

      if ('no' == $this->enabled) {
        unset($available_gateways[$this->id]);
      }

      return $available_gateways;
    }
  }
}
