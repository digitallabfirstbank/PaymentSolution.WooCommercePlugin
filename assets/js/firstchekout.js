jQuery(function ($) {
  "use strict";

  /**
   * Object to handle firstchekout admin functions.
   */
  var wc_firstchekout_payment = {
    /**
     * Initialize.
     */
    init: function async () { 
      let run_firstchekout = async () => {
        let amount = Number(wc_firstchekout_params.amount),
          customerFirstName = wc_firstchekout_params.first_name,
          customerLastName = wc_firstchekout_params.last_name,
          customerEmail = wc_firstchekout_params.email;

          var publicKey = wc_firstchekout_params.key,
          testmode = wc_firstchekout_params.testmode,
          txnref = wc_firstchekout_params.txnref,
          orderId = wc_firstchekout_params.order_id,
          baseFrameUrl = wc_firstchekout_params.base_frame_url,
          initiatePaymentUrl = wc_firstchekout_params.initiate_payment_url,
          currency = wc_firstchekout_params.currency;

        await payWithFirstchekout(
          amount,
          customerFirstName,
          customerLastName,
          customerEmail,
          publicKey,
          testmode,
          txnref,
          currency,
          orderId,
          baseFrameUrl,
          initiatePaymentUrl
        );
      };

      $("#wc-firstchekout-payment-gateway-button").click(function (e) {
        e.preventDefault();
        run_firstchekout();
      });

      run_firstchekout();
    }
  };

  async function payWithFirstchekout(
    amount,
    customerFirstName,
    customerLastName,
    customerEmail,
    publicKey,
    testmode,
    txnref,
    currency,
    orderId,
    baseFrameUrl,
    initiatePaymentUrl
  ) {
    var firstchekout_callback = function(response) {
      $form.append( '<input type="hidden" class="firstchekout_txnref" name="firstchekout_txnref" value="' + response.data.transactionReference + '"/>' );
      $form.append( '<input type="hidden" class="firstchekout_id" name="firstchekout_id" value="' + orderId + '"/>' );
  
      $( '#firstchekout_form a' ).hide();
  
      $form.submit();
  
      $( 'body' ).block( {
        message: null,
        overlayCSS: {
          background: "#fff",
          opacity: 0.8
        },
        css: {
          cursor: "wait"
        }
      } );
  
    };

    const txn = {
      live: !testmode,
      ref: txnref,
      amount,
      customer: {
        firstname: customerFirstName,
        lastname: customerLastName,
        email: customerEmail,
        id: ""
      }, 
      fees: [],
      meta: {
        orderId: orderId,
        reference: txnref
      },
      publicKey,
      description: "Payment description",
      currency,
      callback: firstchekout_callback,
      options: ["QR", "CARD","WALLET","PAYATTITUE"],
      onClose: function (data) {
        console.log("onclose", data);
        // jQuery("#wc-firstchekout-payment-gateway-button").prop("disabled", true);
      }
    };
  
    var $form = $('form#order_review'),
        firstchekout_txnref = $form.find( 'input.firstchekout_txnref' );
  
    firstchekout_txnref.val( '' );

    const addressUrl = {
      BaseFrame: baseFrameUrl,
      InitiatePaymentURI: initiatePaymentUrl
    };
  
    await FBNCheckout.initiateTransactionAsync(txn, addressUrl);
  }

  wc_firstchekout_payment.init();
});
