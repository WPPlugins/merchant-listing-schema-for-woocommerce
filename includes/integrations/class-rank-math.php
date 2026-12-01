<?php
/**
 * Rank Math SEO.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Rank Math replaces WooCommerce's product markup with its own graph, so the
 * merchant listing fields are added to Rank Math's Product and Organization entities.
 */
final class Rank_Math {

	/**
	 * Whether Rank Math is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return class_exists( 'RankMath' );
	}

	/**
	 * Whether Rank Math outputs an Organization (Knowledge Graph type is a company).
	 *
	 * @return bool
	 */
	public static function outputs_organization() {
		if ( class_exists( '\\RankMath\\Helper' ) && method_exists( '\\RankMath\\Helper', 'get_settings' ) ) {
			return 'company' === \RankMath\Helper::get_settings( 'titles.knowledgegraph_type' );
		}
		$titles = get_option( 'rank-math-options-titles', array() );
		return is_array( $titles ) && isset( $titles['knowledgegraph_type'] ) && 'company' === $titles['knowledgegraph_type'];
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'rank_math/json_ld', array( $this, 'filter_graph' ), 99 );
	}

	/**
	 * Walk Rank Math's entities.
	 *
	 * @param array<string, mixed> $data Entities keyed by Rank Math's ids.
	 * @return array<string, mixed>
	 */
	public function filter_graph( $data ) {
		return is_array( $data ) ? Graph::walk( $data ) : $data;
	}
}
