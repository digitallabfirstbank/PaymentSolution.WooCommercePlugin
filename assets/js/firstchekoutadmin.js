jQuery( function( $ ) {
	'use strict';

	/**
	 * Object to handle Firstchekout admin functions.
	 */
	var wc_firstchekout_admin = {
		/**
		 * Initialize.
		 */
		init: function() {

      const testmode = wc_firstchekout_admin_params.testmode;
      const toggle = (testMode) => {
        var test_secret_key = $( '#woocommerce_firstchekout_test_secret_key' ).parents( 'tr' ).eq( 0 ),
					test_public_key = $( '#woocommerce_firstchekout_test_public_key' ).parents( 'tr' ).eq( 0 ),
					live_secret_key = $( '#woocommerce_firstchekout_live_secret_key' ).parents( 'tr' ).eq( 0 ),
					live_public_key = $( '#woocommerce_firstchekout_live_public_key' ).parents( 'tr' ).eq( 0 ),
					test_client_id = $( '#woocommerce_firstchekout_test_client_id' ).parents( 'tr' ).eq( 0 ),
					test_client_secret = $( '#woocommerce_firstchekout_test_client_secret' ).parents( 'tr' ).eq( 0 ),
					live_client_id = $( '#woocommerce_firstchekout_live_client_id' ).parents( 'tr' ).eq( 0 ),
					live_client_secret = $( '#woocommerce_firstchekout_live_client_secret' ).parents( 'tr' ).eq( 0 );

        if (testMode) {
					test_secret_key.show();
					test_public_key.show();
					live_secret_key.hide();
					live_public_key.hide();
          test_client_id.show();
					test_client_secret.show();
					live_client_id.hide();
					live_client_secret.hide();
				} else {
					test_secret_key.hide();
					test_public_key.hide();
					live_secret_key.show();
					live_public_key.show();
          test_client_id.hide();
					test_client_secret.hide();
					live_client_id.show();
					live_client_secret.show();
				}
      }

      $(document).ready(function(){
          toggle(testmode);
      });

      // Toggle api key settings.
			$( document.body ).on( 'change', '#woocommerce_firstchekout_testmode', function() {
          toggle($( this ).is( ':checked' ))
			});

			$( '#woocommerce_firstchekout_testmode' ).change();
		}
	};

	wc_firstchekout_admin.init();

} );
