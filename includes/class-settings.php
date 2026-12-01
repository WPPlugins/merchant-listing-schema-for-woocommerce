<?php
/**
 * Settings storage.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the plugin settings stored in the mlsw_settings option.
 */
final class Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'mlsw_settings';

	/**
	 * Default values. The return policy is off until the merchant saves it,
	 * so the plugin never publishes a policy the store did not confirm.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'return_enabled'      => 'no',
			'return_countries'    => array(),
			'return_category'     => 'finite',
			'return_days'         => 30,
			'return_method'       => 'mail',
			'return_fees'         => 'free',
			'return_shipping_fee' => '',
			'restocking_fee'      => '',
			'refund_type'         => 'full',
			'item_condition'      => array( 'new' ),
			'return_country'      => '',
			'return_page'         => 0,
			'organization_level'  => 'yes',
			'shipping_enabled'    => 'no',
			'delivery_times'      => array(),
		);
	}

	/**
	 * All settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed|null
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * URL of the settings tab (WooCommerce → Settings → Merchant listings).
	 *
	 * Kept here rather than on the settings page class, which can only load inside WooCommerce settings screens.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=wc-settings&tab=mlsw' );
	}

	/**
	 * Whether shipping details are switched on.
	 *
	 * @return bool
	 */
	public static function shipping_enabled() {
		return 'yes' === self::get( 'shipping_enabled' );
	}

	/**
	 * Whether the return policy is switched on.
	 *
	 * @return bool
	 */
	public static function return_policy_enabled() {
		return 'yes' === self::get( 'return_enabled' );
	}
}
