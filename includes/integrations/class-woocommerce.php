<?php
/**
 * WooCommerce's own product structured data.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Adds merchant listing fields to the Product markup WooCommerce outputs.
 * Used with no SEO plugin and with SEO plugins that keep WooCommerce's markup (Yoast SEO free).
 */
final class WooCommerce {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_structured_data_product', array( $this, 'filter_product' ), 20, 2 );
	}

	/**
	 * Add the return policy and shipping details to each offer.
	 *
	 * @param array<string, mixed> $markup  Product markup.
	 * @param \WC_Product|mixed    $product Product.
	 * @return array<string, mixed>
	 */
	public function filter_product( $markup, $product ) {
		if ( ! is_array( $markup ) ) {
			return $markup;
		}
		return Graph::product_node( $markup, $product );
	}
}
