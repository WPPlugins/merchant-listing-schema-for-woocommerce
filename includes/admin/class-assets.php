<?php
/**
 * Admin scripts and styles.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the small admin script and style, only on the screens that need them.
 */
final class Assets {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue for the Merchant listings settings tab and the product editor.
	 *
	 * @return void
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the current tab only, no data is processed.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'woocommerce_page_wc-settings' === $screen->id && Settings_Page::TAB === $tab ) {
			wp_enqueue_script(
				'mlsw-settings',
				MLSW_URL . 'assets/js/settings.js',
				array( 'jquery' ),
				MLSW_VERSION,
				true
			);
		}

		if ( 'product' === $screen->id ) {
			// Tag icon (dashicons-tag) for the Merchant listing tab in the Product data box.
			wp_register_style( 'mlsw-product', false, array(), MLSW_VERSION );
			wp_enqueue_style( 'mlsw-product' );
			wp_add_inline_style( 'mlsw-product', '#woocommerce-product-data ul.wc-tabs li.mlsw_options a::before{content:"\f323";}' );
		}
	}
}
