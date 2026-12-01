<?php
/**
 * Plugin Name:          Merchant Listing Schema for WooCommerce
 * Description:          Adds return policy and shipping details to WooCommerce product structured data for Google merchant listings.
 * Version:              1.0.1
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Babar Ilyas
 * Author URI:           https://babarilyas.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          merchant-listing-schema-for-woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package MerchantListingSchema
 */

defined( 'ABSPATH' ) || exit;

define( 'MLSW_VERSION', '1.0.1' );
define( 'MLSW_FILE', __FILE__ );
define( 'MLSW_PATH', plugin_dir_path( __FILE__ ) );
define( 'MLSW_URL', plugin_dir_url( __FILE__ ) );

require_once MLSW_PATH . 'includes/class-autoloader.php';
\BabarIlyas\MerchantListingSchema\Autoloader::register();

/*
 * Declare compatibility with WooCommerce features. Must run before WooCommerce initialises.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MLSW_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MLSW_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \BabarIlyas\MerchantListingSchema\Plugin::class, 'instance' ) );
