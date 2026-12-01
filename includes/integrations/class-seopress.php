<?php
/**
 * SEOPress.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the store-wide return policy to SEOPress's Knowledge Graph Organization, and
 * merchant listing fields to any Product node in SEOPress's single @graph output.
 */
final class SEOPress {

	/**
	 * Whether SEOPress is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'seopress_schemas_organization_html', array( $this, 'filter_organization_json' ), 20 );
		add_filter( 'seopress_schemas_graph', array( $this, 'filter_graph' ), 20 );
	}

	/**
	 * The Organization arrives as a JSON string. Decode, update, encode.
	 *
	 * @param mixed $json Organization JSON.
	 * @return mixed
	 */
	public function filter_organization_json( $json ) {
		if ( ! is_string( $json ) || '' === trim( $json ) ) {
			return $json;
		}

		$node = json_decode( $json, true );
		if ( ! is_array( $node ) ) {
			return $json;
		}

		$updated = Graph::organization_node( $node );
		if ( $updated === $node ) {
			return $json;
		}

		$encoded = wp_json_encode( $updated, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return false === $encoded ? $json : $encoded;
	}

	/**
	 * Update nodes in SEOPress's single @graph.
	 *
	 * @param array<int, mixed> $nodes Nodes.
	 * @return array<int, mixed>
	 */
	public function filter_graph( $nodes ) {
		return is_array( $nodes ) ? Graph::walk( $nodes ) : $nodes;
	}
}
