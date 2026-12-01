/**
 * Merchant listings settings tab: show only the fields that apply to the current choices.
 *
 * @package MerchantListingSchema
 */
( function () {
	'use strict';

	function field( key ) {
		return document.getElementById( 'mlsw_settings[' + key + ']' );
	}

	function row( key ) {
		var el = field( key );
		return el ? el.closest( 'tr' ) : null;
	}

	function show( key, visible ) {
		var tr = row( key );
		if ( tr ) {
			tr.style.display = visible ? '' : 'none';
		}
	}

	function value( key ) {
		var el = field( key );
		return el ? el.value : '';
	}

	function update() {
		var category = value( 'return_category' );
		var accepted = 'none' !== category;

		show( 'return_days', 'finite' === category );
		[ 'return_method', 'return_fees', 'restocking_fee', 'refund_type', 'item_condition', 'return_country' ].forEach( function ( key ) {
			show( key, accepted );
		} );
		show( 'return_shipping_fee', accepted && 'fixed' === value( 'return_fees' ) );
	}

	function init() {
		[ 'return_category', 'return_fees' ].forEach( function ( key ) {
			var el = field( key );
			if ( el ) {
				el.addEventListener( 'change', update );
				// WooCommerce's enhanced selects (selectWoo) trigger change through jQuery.
				if ( window.jQuery ) {
					window.jQuery( el ).on( 'change', update );
				}
			}
		} );
		update();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
