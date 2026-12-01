<?php
/**
 * Shared logic for adding merchant listing fields to schema nodes.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the return policy and shipping details to Product and Organization nodes,
 * whichever plugin produced them. Every SEO plugin integration goes through here.
 */
final class Graph {

	/**
	 * Node types that carry offers.
	 */
	const PRODUCT_TYPES = array( 'Product', 'ProductGroup' );

	/**
	 * Node types that can carry the store-wide return policy.
	 */
	const ORGANIZATION_TYPES = array( 'Organization', 'OnlineStore', 'OnlineBusiness', 'Store', 'LocalBusiness' );

	/**
	 * Whether the store-wide policy was attached to an SEO plugin's Organization on this request.
	 *
	 * @var bool
	 */
	private static $organization_attached = false;

	/**
	 * The product being viewed, if any.
	 *
	 * @return \WC_Product|null
	 */
	public static function current_product() {
		if ( ! function_exists( 'is_singular' ) || ! is_singular( 'product' ) ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		return $product ? $product : null;
	}

	/**
	 * Add the product's return policy and shipping details to a Product node's offers.
	 *
	 * @param array<string, mixed> $node    Product node.
	 * @param \WC_Product|mixed    $product Product the node describes.
	 * @return array<string, mixed>
	 */
	public static function product_node( array $node, $product ) {
		if ( ! $product instanceof \WC_Product || empty( $node['offers'] ) || ! is_array( $node['offers'] ) ) {
			return $node;
		}

		$policy = Return_Policy::for_product( $product );
		if ( $policy ) {
			$node['offers'] = Offers::add( $node['offers'], 'hasMerchantReturnPolicy', $policy );
		}

		$shipping = Shipping_Details::for_product( $product );
		if ( $shipping ) {
			$node['offers'] = Offers::add( $node['offers'], 'shippingDetails', $shipping );
		}

		return $node;
	}

	/**
	 * Add the store-wide return policy to an Organization node.
	 *
	 * @param array<string, mixed> $node Organization node.
	 * @return array<string, mixed>
	 */
	public static function organization_node( array $node ) {
		if ( ! Offers::has_type( $node, self::ORGANIZATION_TYPES ) || 'yes' !== Settings::get( 'organization_level' ) ) {
			return $node;
		}

		if ( isset( $node['hasMerchantReturnPolicy'] ) ) {
			self::$organization_attached = true;
			return $node;
		}

		$policy = Return_Policy::schema();
		if ( $policy ) {
			$node['hasMerchantReturnPolicy'] = $policy;
			self::$organization_attached     = true;
		}
		return $node;
	}

	/**
	 * Walk a list (or keyed map) of nodes, updating Product and Organization nodes.
	 *
	 * @param array<int|string, mixed> $nodes Nodes.
	 * @return array<int|string, mixed>
	 */
	public static function walk( array $nodes ) {
		$product = self::current_product();

		foreach ( $nodes as $key => $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( $product && Offers::has_type( $node, self::PRODUCT_TYPES ) ) {
				$nodes[ $key ] = self::product_node( $node, $product );
			} elseif ( Offers::has_type( $node, self::ORGANIZATION_TYPES ) ) {
				$nodes[ $key ] = self::organization_node( $node );
			}
		}

		return $nodes;
	}

	/**
	 * Whether an SEO plugin's Organization already carries the store-wide policy on this request.
	 *
	 * @return bool
	 */
	public static function organization_attached() {
		return self::$organization_attached;
	}
}
