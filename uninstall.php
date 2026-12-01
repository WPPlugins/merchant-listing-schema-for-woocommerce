<?php
/**
 * Removes plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package MerchantListingSchema
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mlsw_settings' );
delete_post_meta_by_key( '_mlsw_product_settings' );
