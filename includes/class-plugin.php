<?php
/**
 * Main plugin class.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema;

defined( 'ABSPATH' ) || exit;

/**
 * Boots the plugin once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get (and create on first call) the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Set up hooks.
	 */
	private function __construct() {
		if ( ! self::woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'notice_woocommerce_missing' ) );
			return;
		}

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MLSW_FILE ), array( $this, 'action_links' ) );

		if ( is_admin() ) {
			( new Admin\Product_Panel() )->register();
			( new Admin\Assets() )->register();
		}

		( new Integrations\WooCommerce() )->register();

		if ( Integrations\Yoast::active() ) {
			( new Integrations\Yoast() )->register();
		}

		if ( Integrations\Rank_Math::active() ) {
			( new Integrations\Rank_Math() )->register();
		}

		if ( Integrations\AIOSEO::active() ) {
			( new Integrations\AIOSEO() )->register();
		}

		if ( Integrations\SEOPress::active() ) {
			( new Integrations\SEOPress() )->register();
		}

		// Prints our own OnlineStore node only when no SEO plugin provides an Organization (checked at render time).
		( new Integrations\Standalone_Organization() )->register();

		/**
		 * Fires once the plugin has loaded and WooCommerce is available.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'mlsw_loaded', $this );
	}

	/**
	 * Whether WooCommerce is loaded.
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Register the Merchant listings tab under WooCommerce → Settings.
	 *
	 * @param array<int, \WC_Settings_Page> $pages Settings pages.
	 * @return array<int, \WC_Settings_Page>
	 */
	public function add_settings_page( $pages ) {
		$pages[] = new Admin\Settings_Page();
		return $pages;
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array<string, string> $links Action links.
	 * @return array<string, string>
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( Settings::url() ),
			esc_html__( 'Settings', 'merchant-listing-schema-for-woocommerce' )
		);
		return array( 'mlsw_settings' => $settings ) + $links;
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 *
	 * @return void
	 */
	public function notice_woocommerce_missing() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Merchant Listing Schema for WooCommerce needs WooCommerce to be installed and active.', 'merchant-listing-schema-for-woocommerce' )
		);
	}
}
