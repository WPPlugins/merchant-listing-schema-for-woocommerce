<?php
/**
 * All in One SEO.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Adds merchant listing fields to AIOSEO's schema graph: its Organization, and its
 * Product when AIOSEO outputs one. WooCommerce's own Product markup is handled separately.
 */
final class AIOSEO {

	/**
	 * Whether All in One SEO is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' );
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'aioseo_schema_output', array( $this, 'filter_graph' ), 20 );
	}

	/**
	 * Update AIOSEO's graph.
	 *
	 * @param array<int, mixed> $graph Schema graph nodes.
	 * @return array<int, mixed>
	 */
	public function filter_graph( $graph ) {
		return is_array( $graph ) ? Graph::walk( $graph ) : $graph;
	}
}
