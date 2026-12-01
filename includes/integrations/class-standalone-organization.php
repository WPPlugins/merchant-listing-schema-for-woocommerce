<?php
/**
 * Organization markup when no supported SEO plugin outputs one.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Integrations;

use BabarIlyas\MerchantListingSchema\Graph;
use BabarIlyas\MerchantListingSchema\Return_Policy;
use BabarIlyas\MerchantListingSchema\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Prints an OnlineStore node with the store-wide return policy on the front page.
 */
final class Standalone_Organization {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_head', array( $this, 'output' ), 30 );
	}

	/**
	 * Print the JSON-LD.
	 *
	 * @return void
	 */
	public function output() {
		if ( ! is_front_page() || 'yes' !== Settings::get( 'organization_level' ) ) {
			return;
		}

		// The policy is already attached to the SEO plugin's Organization.
		if ( Graph::organization_attached() || ( Yoast::active() && Yoast::outputs_organization() ) || ( Rank_Math::active() && Rank_Math::outputs_organization() ) ) {
			return;
		}

		/**
		 * Whether to print the plugin's own OnlineStore markup on the front page.
		 * Return false when another plugin or the theme already outputs an Organization.
		 *
		 * @param bool $output Default true.
		 */
		if ( ! apply_filters( 'mlsw_output_organization_schema', true ) ) {
			return;
		}

		$policy = Return_Policy::schema();
		if ( ! $policy ) {
			return;
		}

		$node = array(
			'@context'                => 'https://schema.org',
			'@type'                   => 'OnlineStore',
			'@id'                     => home_url( '/#mlsw-store' ),
			'name'                    => get_bloginfo( 'name' ),
			'url'                     => home_url( '/' ),
			'hasMerchantReturnPolicy' => $policy,
		);

		echo '<script type="application/ld+json" class="mlsw-schema">' . wp_json_encode( $node, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG, safe inside a script tag.
	}
}
