<?php
/**
 * Helpers for editing offers inside product markup.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Adds properties to Offer objects whether a plugin outputs one offer or a list.
 */
final class Offers {

	/**
	 * Set a property on every offer that does not already have it.
	 *
	 * @param array<mixed> $offers   A single Offer (associative) or a list of Offers.
	 * @param string       $property Property name, e.g. hasMerchantReturnPolicy.
	 * @param mixed        $value    Value to set.
	 * @return array<mixed>
	 */
	public static function add( array $offers, $property, $value ) {
		if ( isset( $offers['@type'] ) ) {
			return self::add_to_one( $offers, $property, $value );
		}

		foreach ( $offers as $i => $offer ) {
			if ( is_array( $offer ) ) {
				$offers[ $i ] = self::add_to_one( $offer, $property, $value );
			}
		}
		return $offers;
	}

	/**
	 * Set the property on one offer, keeping any value another plugin already set.
	 *
	 * @param array<string, mixed> $offer    Offer.
	 * @param string               $property Property name.
	 * @param mixed                $value    Value.
	 * @return array<string, mixed>
	 */
	private static function add_to_one( array $offer, $property, $value ) {
		if ( ! isset( $offer[ $property ] ) ) {
			$offer[ $property ] = $value;
		}
		return $offer;
	}

	/**
	 * Whether a schema node has one of the given types (@type may be a string or a list).
	 *
	 * @param array<string, mixed> $node  Schema node.
	 * @param string[]             $types Types to look for.
	 * @return bool
	 */
	public static function has_type( array $node, array $types ) {
		if ( empty( $node['@type'] ) ) {
			return false;
		}
		return (bool) array_intersect( (array) $node['@type'], $types );
	}
}
