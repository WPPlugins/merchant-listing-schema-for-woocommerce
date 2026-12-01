<?php
/**
 * Per-product overrides.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the overrides stored in the _mlsw_product_settings product meta.
 * Variations use their parent product's overrides.
 */
final class Product_Settings {

	/**
	 * Meta key.
	 */
	const META = '_mlsw_product_settings';

	/**
	 * Allowed values per setting. The first value is the default.
	 */
	const CHOICES = array(
		'return_policy' => array( 'default', 'no_returns', 'omit' ),
		'shipping'      => array( 'default', 'omit' ),
	);

	/**
	 * Overrides for a product, with defaults filled in and unknown values discarded.
	 *
	 * @param \WC_Product|mixed $product Product or variation.
	 * @return array<string, string>
	 */
	public static function get( $product ) {
		$settings = array();
		foreach ( self::CHOICES as $key => $choices ) {
			$settings[ $key ] = $choices[0];
		}

		if ( ! $product instanceof \WC_Product ) {
			return $settings;
		}

		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product ) {
				return $settings;
			}
		}

		$saved = $product->get_meta( self::META, true );
		return self::clean( is_array( $saved ) ? $saved : array() ) + $settings;
	}

	/**
	 * Keep only known keys with allowed values.
	 *
	 * @param array<string, mixed> $values Raw values.
	 * @return array<string, string>
	 */
	public static function clean( array $values ) {
		$clean = array();
		foreach ( self::CHOICES as $key => $choices ) {
			if ( isset( $values[ $key ] ) && in_array( $values[ $key ], $choices, true ) ) {
				$clean[ $key ] = $values[ $key ];
			}
		}
		return $clean;
	}
}
