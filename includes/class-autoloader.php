<?php
/**
 * Class autoloader.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Loads plugin classes from includes/ using WordPress file naming.
 *
 * BabarIlyas\MerchantListingSchema\Shipping_Details  => includes/class-shipping-details.php
 * BabarIlyas\MerchantListingSchema\Admin\Settings    => includes/admin/class-settings.php
 */
final class Autoloader {

	/**
	 * Namespace prefix handled by this autoloader.
	 */
	const PREFIX = __NAMESPACE__ . '\\';

	/**
	 * Register the autoloader with PHP.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file if it belongs to this plugin.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );
		$dir      = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file     = MLSW_PATH . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
