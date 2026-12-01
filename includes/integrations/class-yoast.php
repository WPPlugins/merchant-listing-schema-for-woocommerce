<?php
/**
 * Yoast SEO.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the store-wide return policy to Yoast's Organization piece.
 * Yoast SEO (free) leaves WooCommerce's Product markup in place, so offers are handled by the WooCommerce integration.
 */
final class Yoast {

	/**
	 * Whether Yoast SEO is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * Whether Yoast outputs an Organization on the current page. Yoast only does so when the
	 * site represents a company with both a name and a logo, so ask Yoast itself when possible.
	 * Call this during page rendering (e.g. on wp_head), not earlier.
	 *
	 * @return bool
	 */
	public static function outputs_organization() {
		if ( function_exists( 'YoastSEO' ) ) {
			$meta = YoastSEO()->meta->for_current_page();
			return $meta && isset( $meta->context ) && in_array( $meta->context->site_represents, array( 'company', 'organization' ), true );
		}
		return false;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'wpseo_schema_organization', array( $this, 'filter_organization' ), 20 );
	}

	/**
	 * Add hasMerchantReturnPolicy to the Organization.
	 *
	 * @param array<string, mixed> $data Organization piece.
	 * @return array<string, mixed>
	 */
	public function filter_organization( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		return Graph::organization_node( $data );
	}
}
