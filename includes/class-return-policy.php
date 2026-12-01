<?php
/**
 * MerchantReturnPolicy markup.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the schema.org MerchantReturnPolicy object from the settings.
 *
 * @link https://developers.google.com/search/docs/appearance/structured-data/return-policy
 */
final class Return_Policy {

	/**
	 * Setting value => schema.org returnPolicyCategory.
	 */
	const CATEGORIES = array(
		'finite'    => 'MerchantReturnFiniteReturnWindow',
		'unlimited' => 'MerchantReturnUnlimitedWindow',
		'none'      => 'MerchantReturnNotPermitted',
	);

	/**
	 * Setting value => schema.org returnMethod.
	 */
	const METHODS = array(
		'mail'  => 'ReturnByMail',
		'store' => 'ReturnInStore',
		'kiosk' => 'ReturnAtKiosk',
	);

	/**
	 * Setting value => schema.org returnFees.
	 */
	const FEES = array(
		'free'     => 'FreeReturn',
		'customer' => 'ReturnFeesCustomerResponsibility',
		'fixed'    => 'ReturnShippingFees',
	);

	/**
	 * Setting value => schema.org refundType.
	 */
	const REFUND_TYPES = array(
		'full'         => 'FullRefund',
		'exchange'     => 'ExchangeRefund',
		'store_credit' => 'StoreCreditRefund',
	);

	/**
	 * Setting value => schema.org itemCondition.
	 */
	const CONDITIONS = array(
		'new'     => 'NewCondition',
		'used'    => 'UsedCondition',
		'damaged' => 'DamagedCondition',
	);

	/**
	 * Cached policy for the current request.
	 *
	 * @var array<string, mixed>|null|false False until built.
	 */
	private static $cache = false;

	/**
	 * The store-wide return policy, or null when it is switched off.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function schema() {
		if ( false !== self::$cache ) {
			return self::$cache;
		}

		self::$cache = Settings::return_policy_enabled() ? self::build( Settings::all() ) : null;

		/**
		 * Filters the MerchantReturnPolicy added to products and the organization.
		 *
		 * @param array|null $policy Policy markup, or null when disabled.
		 */
		self::$cache = apply_filters( 'mlsw_return_policy_schema', self::$cache );

		return self::$cache;
	}

	/**
	 * The return policy for one product, applying its override.
	 *
	 * @param \WC_Product|mixed $product Product or variation.
	 * @return array<string, mixed>|null Null when no policy should be output.
	 */
	public static function for_product( $product ) {
		$policy = self::schema();
		if ( ! $policy ) {
			return null;
		}

		$override = Product_Settings::get( $product )['return_policy'];
		if ( 'omit' === $override ) {
			return null;
		}
		if ( 'no_returns' === $override ) {
			$policy = self::build( array_merge( Settings::all(), array( 'return_category' => 'none' ) ) );
		}

		/**
		 * Filters the return policy for a single product.
		 *
		 * @param array       $policy  Policy markup.
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'mlsw_product_return_policy_schema', $policy, $product );
	}

	/**
	 * Clear the per-request cache (used after settings are saved and in tests).
	 *
	 * @return void
	 */
	public static function flush() {
		self::$cache = false;
	}

	/**
	 * Build the policy from a settings array.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<string, mixed>
	 */
	public static function build( array $s ) {
		$base_country = self::country_code( WC()->countries->get_base_country() );

		$countries = array_values( array_unique( array_filter( array_map( array( __CLASS__, 'country_code' ), (array) $s['return_countries'] ) ) ) );
		if ( empty( $countries ) ) {
			$countries = array( $base_country );
		}

		$category = isset( self::CATEGORIES[ $s['return_category'] ] ) ? $s['return_category'] : 'finite';

		$policy = array(
			'@type'                => 'MerchantReturnPolicy',
			'applicableCountry'    => 1 === count( $countries ) ? $countries[0] : $countries,
			'returnPolicyCategory' => self::url( self::CATEGORIES[ $category ] ),
		);

		if ( 'none' !== $category ) {
			if ( 'finite' === $category ) {
				$days = (int) $s['return_days'];

				$policy['merchantReturnDays'] = $days > 0 ? $days : (int) Settings::defaults()['return_days'];
			}

			$method                 = isset( self::METHODS[ $s['return_method'] ] ) ? $s['return_method'] : 'mail';
			$policy['returnMethod'] = self::url( self::METHODS[ $method ] );

			$fees = isset( self::FEES[ $s['return_fees'] ] ) ? $s['return_fees'] : 'free';
			$fee  = (float) wc_format_decimal( $s['return_shipping_fee'] );
			if ( 'fixed' === $fees && $fee <= 0 ) {
				// A fixed fee with no amount is invalid markup; the customer pays instead.
				$fees = 'customer';
			}
			$policy['returnFees'] = self::url( self::FEES[ $fees ] );
			if ( 'fixed' === $fees ) {
				$policy['returnShippingFeesAmount'] = array(
					'@type'    => 'MonetaryAmount',
					'value'    => $fee,
					'currency' => get_woocommerce_currency(),
				);
			}

			$restocking = (float) wc_format_decimal( $s['restocking_fee'] );
			if ( $restocking > 0 ) {
				// A plain number is read as a percentage of the price.
				$policy['restockingFee'] = min( 100, $restocking );
			}

			if ( isset( self::REFUND_TYPES[ $s['refund_type'] ] ) ) {
				$policy['refundType'] = self::url( self::REFUND_TYPES[ $s['refund_type'] ] );
			}

			$conditions = array();
			foreach ( (array) $s['item_condition'] as $condition ) {
				if ( isset( self::CONDITIONS[ $condition ] ) ) {
					$conditions[] = self::url( self::CONDITIONS[ $condition ] );
				}
			}
			if ( $conditions ) {
				$policy['itemCondition'] = 1 === count( $conditions ) ? $conditions[0] : $conditions;
			}

			$return_country = self::country_code( $s['return_country'] );

			$policy['returnPolicyCountry'] = $return_country ? $return_country : $base_country;
		}

		$page_id = absint( $s['return_page'] );
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			$policy['merchantReturnLink'] = get_permalink( $page_id );
		}

		return $policy;
	}

	/**
	 * Two-letter country code from a WooCommerce country or "country:state" value.
	 *
	 * @param mixed $value Stored value.
	 * @return string Empty when invalid.
	 */
	public static function country_code( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return '';
		}
		$code = strtoupper( substr( $value, 0, 2 ) );
		return preg_match( '/^[A-Z]{2}$/', $code ) ? $code : '';
	}

	/**
	 * Full schema.org URL for an enumeration member.
	 *
	 * @param string $member Enumeration member name.
	 * @return string
	 */
	private static function url( $member ) {
		return 'https://schema.org/' . $member;
	}
}
