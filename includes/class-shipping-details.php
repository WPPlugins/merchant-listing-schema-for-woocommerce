<?php
/**
 * OfferShippingDetails markup.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds schema.org OfferShippingDetails for a product from the store's WooCommerce shipping zones.
 *
 * Rates come from WooCommerce's own shipping methods, calculated for one unit of the product,
 * so flat rate formulas, shipping class costs and most third-party methods are respected.
 *
 * @link https://developers.google.com/search/docs/appearance/structured-data/shipping-policy
 */
final class Shipping_Details {

	/**
	 * Methods that are not delivery to the customer.
	 */
	const SKIP_METHODS = array( 'local_pickup', 'pickup_location' );

	/**
	 * Per-request cache keyed by product id.
	 *
	 * @var array<int, array<int, array<string, mixed>>>
	 */
	private static $cache = array();

	/**
	 * Shipping details for a product, or an empty list.
	 *
	 * @param \WC_Product|mixed $product Product.
	 * @return array<int, array<string, mixed>>
	 */
	public static function for_product( $product ) {
		if ( ! Settings::shipping_enabled() || ! $product instanceof \WC_Product ) {
			return array();
		}

		if ( 'omit' === Product_Settings::get( $product )['shipping'] ) {
			return array();
		}

		$id = $product->get_id();
		if ( isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}

		$details = array();
		$item    = self::rate_item( $product );

		if ( $item && $item->needs_shipping() ) {
			$times = (array) Settings::get( 'delivery_times' );

			foreach ( \WC_Shipping_Zones::get_zones() as $zone_data ) {
				$zone    = new \WC_Shipping_Zone( $zone_data['zone_id'] );
				$regions = self::regions( $zone );
				if ( empty( $regions ) ) {
					continue;
				}

				$cost = self::cheapest_cost( $zone, $item, $regions[0] );
				if ( null === $cost ) {
					continue;
				}

				$entry = array(
					'@type'               => 'OfferShippingDetails',
					'shippingRate'        => array(
						'@type'    => 'MonetaryAmount',
						'value'    => $cost,
						'currency' => get_woocommerce_currency(),
					),
					'shippingDestination' => 1 === count( $regions ) ? $regions[0] : $regions,
				);

				$zone_times = isset( $times[ $zone->get_id() ] ) ? (array) $times[ $zone->get_id() ] : array();
				$delivery   = self::delivery_time( $zone_times );
				if ( $delivery ) {
					$entry['deliveryTime'] = $delivery;
				}

				$details[] = $entry;
			}
		}

		/**
		 * Filters the OfferShippingDetails added to a product's offers.
		 *
		 * @param array       $details Shipping details, one per shipping zone.
		 * @param \WC_Product $product Product.
		 */
		self::$cache[ $id ] = apply_filters( 'mlsw_shipping_details_schema', $details, $product );

		return self::$cache[ $id ];
	}

	/**
	 * Clear the per-request cache.
	 *
	 * @return void
	 */
	public static function flush() {
		self::$cache = array();
	}

	/**
	 * The purchasable product to price shipping for. A variable product uses its cheapest visible variation.
	 *
	 * @param \WC_Product $product Product.
	 * @return \WC_Product|null
	 */
	private static function rate_item( \WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return $product;
		}

		$cheapest = null;
		foreach ( $product->get_visible_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child || '' === $child->get_price() ) {
				continue;
			}
			if ( null === $cheapest || (float) $child->get_price() < (float) $cheapest->get_price() ) {
				$cheapest = $child;
			}
		}
		return $cheapest;
	}

	/**
	 * DefinedRegion objects for a zone's locations.
	 *
	 * @param \WC_Shipping_Zone $zone Zone.
	 * @return array<int, array<string, mixed>>
	 */
	public static function regions( \WC_Shipping_Zone $zone ) {
		$countries  = array();
		$states     = array();
		$postcodes  = array();
		$continents = WC()->countries->get_continents();

		foreach ( $zone->get_zone_locations() as $location ) {
			switch ( $location->type ) {
				case 'country':
					$countries[] = $location->code;
					break;
				case 'state':
					list( $country, $state ) = array_pad( explode( ':', $location->code, 2 ), 2, '' );
					$countries[]             = $country;
					$states[ $country ][]    = $state;
					break;
				case 'continent':
					if ( isset( $continents[ $location->code ]['countries'] ) ) {
						$countries = array_merge( $countries, $continents[ $location->code ]['countries'] );
					}
					break;
				case 'postcode':
					$postcodes[] = $location->code;
					break;
			}
		}

		$regions = array();
		foreach ( array_unique( $countries ) as $country ) {
			$country = Return_Policy::country_code( $country );
			if ( '' === $country ) {
				continue;
			}

			$region = array(
				'@type'          => 'DefinedRegion',
				'addressCountry' => $country,
			);

			// Google accepts either regions or postal codes on a DefinedRegion, not both; postal codes are more specific.
			if ( $postcodes ) {
				$region = array_merge( $region, self::postal_fields( $postcodes ) );
			} elseif ( ! empty( $states[ $country ] ) ) {
				$codes                   = array_values( array_unique( $states[ $country ] ) );
				$region['addressRegion'] = 1 === count( $codes ) ? $codes[0] : $codes;
			}

			$regions[] = $region;
		}

		return $regions;
	}

	/**
	 * Convert WooCommerce postcode rules (exact, 941*, 90000...90299) to schema.org fields.
	 *
	 * @param string[] $postcodes Postcode rules.
	 * @return array<string, mixed>
	 */
	private static function postal_fields( array $postcodes ) {
		$exact  = array();
		$prefix = array();
		$ranges = array();

		foreach ( $postcodes as $code ) {
			$code = trim( (string) $code );
			if ( false !== strpos( $code, '...' ) ) {
				list( $begin, $end ) = array_map( 'trim', explode( '...', $code, 2 ) );
				$ranges[]            = array(
					'@type'           => 'PostalCodeRangeSpecification',
					'postalCodeBegin' => $begin,
					'postalCodeEnd'   => $end,
				);
			} elseif ( '*' === substr( $code, -1 ) ) {
				$prefix[] = rtrim( $code, '*' );
			} elseif ( '' !== $code ) {
				$exact[] = $code;
			}
		}

		$fields = array();
		if ( $exact ) {
			$fields['postalCode'] = 1 === count( $exact ) ? $exact[0] : $exact;
		}
		if ( $prefix ) {
			$fields['postalCodePrefix'] = 1 === count( $prefix ) ? $prefix[0] : $prefix;
		}
		if ( $ranges ) {
			$fields['postalCodeRange'] = 1 === count( $ranges ) ? $ranges[0] : $ranges;
		}
		return $fields;
	}

	/**
	 * Cheapest delivery cost for one unit of the product in a zone, or null when no method delivers it.
	 *
	 * @param \WC_Shipping_Zone    $zone   Zone.
	 * @param \WC_Product          $item   Product or variation.
	 * @param array<string, mixed> $region First region of the zone, used as the package destination.
	 * @return float|null
	 */
	private static function cheapest_cost( \WC_Shipping_Zone $zone, \WC_Product $item, array $region ) {
		$price   = (float) $item->get_price();
		$package = self::package( $item, $price, $region );
		$best    = null;

		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( in_array( $method->id, self::SKIP_METHODS, true ) ) {
				continue;
			}

			if ( 'free_shipping' === $method->id ) {
				$cost = self::free_shipping_cost( $method, $price );
			} else {
				$cost = self::method_cost( $method, $package );
			}

			if ( null !== $cost && ( null === $best || $cost < $best ) ) {
				$best = $cost;
			}
		}

		return null === $best ? null : round( $best, wc_get_price_decimals() );
	}

	/**
	 * Free shipping applies to a single unit when it needs nothing, or only a minimum amount the price meets.
	 * Coupon-based free shipping is not something every shopper gets, so it is ignored.
	 *
	 * @param \WC_Shipping_Method $method Free shipping method.
	 * @param float               $price  Product price.
	 * @return float|null 0.0 when free, null when not available.
	 */
	private static function free_shipping_cost( \WC_Shipping_Method $method, $price ) {
		$requires = (string) $method->get_option( 'requires', '' );
		$minimum  = (float) wc_format_decimal( $method->get_option( 'min_amount', 0 ) );

		if ( '' === $requires ) {
			return 0.0;
		}
		if ( in_array( $requires, array( 'min_amount', 'either' ), true ) && $price >= $minimum ) {
			return 0.0;
		}
		return null;
	}

	/**
	 * Ask a shipping method for its rates on a one-item package.
	 *
	 * @param \WC_Shipping_Method  $method  Shipping method instance.
	 * @param array<string, mixed> $package Package.
	 * @return float|null Cheapest rate, or null when the method returns none.
	 */
	private static function method_cost( \WC_Shipping_Method $method, array $package ) {
		try {
			if ( ! $method->is_available( $package ) ) {
				return null;
			}
			$method->rates = array();
			$method->calculate_shipping( $package );
		} catch ( \Throwable $e ) {
			return null;
		}

		$best = null;
		foreach ( (array) $method->rates as $rate ) {
			if ( $rate instanceof \WC_Shipping_Rate ) {
				$cost = (float) $rate->get_cost();
				if ( null === $best || $cost < $best ) {
					$best = $cost;
				}
			}
		}
		$method->rates = array();

		return $best;
	}

	/**
	 * A cart-like package holding one unit of the product.
	 *
	 * @param \WC_Product          $item   Product or variation.
	 * @param float                $price  Unit price.
	 * @param array<string, mixed> $region Destination region.
	 * @return array<string, mixed>
	 */
	private static function package( \WC_Product $item, $price, array $region ) {
		$state = '';
		if ( isset( $region['addressRegion'] ) ) {
			$state = is_array( $region['addressRegion'] ) ? $region['addressRegion'][0] : $region['addressRegion'];
		}

		$line = array(
			'key'               => 'mlsw',
			'product_id'        => $item->get_parent_id() ? $item->get_parent_id() : $item->get_id(),
			'variation_id'      => $item->is_type( 'variation' ) ? $item->get_id() : 0,
			'variation'         => array(),
			'quantity'          => 1,
			'data'              => $item,
			'line_tax_data'     => array(
				'subtotal' => array(),
				'total'    => array(),
			),
			'line_subtotal'     => $price,
			'line_subtotal_tax' => 0,
			'line_total'        => $price,
			'line_tax'          => 0,
		);

		return array(
			'contents'        => array( 'mlsw' => $line ),
			'contents_cost'   => $price,
			'applied_coupons' => array(),
			'user'            => array( 'ID' => 0 ),
			'destination'     => array(
				'country'   => $region['addressCountry'],
				'state'     => $state,
				'postcode'  => '',
				'city'      => '',
				'address'   => '',
				'address_1' => '',
				'address_2' => '',
			),
			'cart_subtotal'   => $price,
		);
	}

	/**
	 * ShippingDeliveryTime from a zone's saved handling and transit days.
	 *
	 * @param array<string, mixed> $times Keys handling_min, handling_max, transit_min, transit_max.
	 * @return array<string, mixed>|null Null when neither range is set.
	 */
	public static function delivery_time( array $times ) {
		$handling = self::day_range( $times, 'handling' );
		$transit  = self::day_range( $times, 'transit' );

		if ( ! $handling && ! $transit ) {
			return null;
		}

		$delivery = array( '@type' => 'ShippingDeliveryTime' );
		if ( $handling ) {
			$delivery['handlingTime'] = $handling;
		}
		if ( $transit ) {
			$delivery['transitTime'] = $transit;
		}
		return $delivery;
	}

	/**
	 * A QuantitativeValue in days, or null when the range is missing or invalid.
	 *
	 * @param array<string, mixed> $times  Saved times.
	 * @param string               $prefix handling or transit.
	 * @return array<string, mixed>|null
	 */
	private static function day_range( array $times, $prefix ) {
		$min = isset( $times[ $prefix . '_min' ] ) ? $times[ $prefix . '_min' ] : '';
		$max = isset( $times[ $prefix . '_max' ] ) ? $times[ $prefix . '_max' ] : '';
		if ( '' === $min || '' === $max || ! is_numeric( $min ) || ! is_numeric( $max ) ) {
			return null;
		}

		$min = max( 0, (int) $min );
		$max = max( $min, (int) $max );

		return array(
			'@type'    => 'QuantitativeValue',
			'minValue' => $min,
			'maxValue' => $max,
			'unitCode' => 'DAY',
		);
	}
}
