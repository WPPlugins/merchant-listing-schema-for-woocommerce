<?php
/**
 * Merchant listing tab on the product edit screen, and the Test in Google links.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Admin;

use BabarIlyas\MerchantListingSchema\Product_Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a "Merchant listing" tab to the Product data box for per-product overrides,
 * plus links that open Google's Rich Results Test for a product.
 */
final class Product_Panel {

	/**
	 * Nonce action and field name.
	 */
	const NONCE = 'mlsw_product_settings_nonce';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
	}

	/**
	 * Google's Rich Results Test URL for a page.
	 *
	 * @param string $url Page URL.
	 * @return string
	 */
	public static function test_url( $url ) {
		return 'https://search.google.com/test/rich-results?url=' . rawurlencode( $url );
	}

	/**
	 * Add the tab.
	 *
	 * @param array<string, array<string, mixed>> $tabs Product data tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_tab( $tabs ) {
		$tabs['mlsw'] = array(
			'label'    => __( 'Merchant listing', 'merchant-listing-schema-for-woocommerce' ),
			'target'   => 'mlsw_product_data',
			'class'    => array(),
			'priority' => 85,
		);
		return $tabs;
	}

	/**
	 * Render the panel.
	 *
	 * @return void
	 */
	public function render_panel() {
		global $product_object;

		$settings = Product_Settings::get( $product_object );
		?>
		<div id="mlsw_product_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php
				wp_nonce_field( self::NONCE, self::NONCE );

				woocommerce_wp_select(
					array(
						'id'          => 'mlsw_return_policy',
						'name'        => 'mlsw_product_settings[return_policy]',
						'label'       => __( 'Return policy', 'merchant-listing-schema-for-woocommerce' ),
						'value'       => $settings['return_policy'],
						'options'     => array(
							'default'    => __( 'Use the store return policy', 'merchant-listing-schema-for-woocommerce' ),
							'no_returns' => __( 'This product cannot be returned', 'merchant-listing-schema-for-woocommerce' ),
							'omit'       => __( 'Leave the return policy out for this product', 'merchant-listing-schema-for-woocommerce' ),
						),
						'desc_tip'    => true,
						'description' => __( 'Overrides the policy from WooCommerce → Settings → Merchant listings. Use "cannot be returned" for items like downloads, gift cards or personalised products.', 'merchant-listing-schema-for-woocommerce' ),
					)
				);

				woocommerce_wp_select(
					array(
						'id'            => 'mlsw_shipping',
						'name'          => 'mlsw_product_settings[shipping]',
						'label'         => __( 'Shipping details', 'merchant-listing-schema-for-woocommerce' ),
						'value'         => $settings['shipping'],
						'wrapper_class' => 'hide_if_virtual',
						'options'       => array(
							'default' => __( 'Use the store shipping zones', 'merchant-listing-schema-for-woocommerce' ),
							'omit'    => __( 'Leave shipping details out for this product', 'merchant-listing-schema-for-woocommerce' ),
						),
						'desc_tip'      => true,
						'description'   => __( 'Use this for products that ship differently from your zones, for example freight items. Virtual products never get shipping details.', 'merchant-listing-schema-for-woocommerce' ),
					)
				);
				?>
			</div>
			<?php if ( $product_object instanceof \WC_Product && 'publish' === $product_object->get_status() ) : ?>
				<div class="options_group">
					<p class="form-field">
						<label><?php esc_html_e( 'Check in Google', 'merchant-listing-schema-for-woocommerce' ); ?></label>
						<a class="button" href="<?php echo esc_url( self::test_url( $product_object->get_permalink() ) ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Test in Google Rich Results', 'merchant-listing-schema-for-woocommerce' ); ?>
						</a>
						<span class="description" style="display:block;clear:both;margin-top:6px;"><?php esc_html_e( 'Opens Google\'s Rich Results Test for this product in a new tab. Save your changes first.', 'merchant-listing-schema-for-woocommerce' ); ?></span>
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the overrides. WooCommerce has already checked edit permission for the product;
	 * the panel's own nonce is verified here as well.
	 *
	 * @param \WC_Product $product Product being saved.
	 * @return void
	 */
	public function save( $product ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		$raw = isset( $_POST['mlsw_product_settings'] ) && is_array( $_POST['mlsw_product_settings'] )
			? map_deep( wp_unslash( $_POST['mlsw_product_settings'] ), 'sanitize_text_field' )
			: array();

		$values = Product_Settings::clean( $raw );

		// Store only what differs from the defaults, so untouched products carry no meta.
		foreach ( Product_Settings::CHOICES as $key => $choices ) {
			if ( isset( $values[ $key ] ) && $choices[0] === $values[ $key ] ) {
				unset( $values[ $key ] );
			}
		}

		if ( $values ) {
			$product->update_meta_data( Product_Settings::META, $values );
		} else {
			$product->delete_meta_data( Product_Settings::META );
		}
	}

	/**
	 * "Test in Google" link in the Products list.
	 *
	 * @param array<string, string> $actions Row actions.
	 * @param \WP_Post              $post    Post.
	 * @return array<string, string>
	 */
	public function row_action( $actions, $post ) {
		if ( 'product' !== $post->post_type || 'publish' !== $post->post_status ) {
			return $actions;
		}

		$actions['mlsw_test'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( self::test_url( get_permalink( $post ) ) ),
			esc_html__( 'Test in Google', 'merchant-listing-schema-for-woocommerce' )
		);
		return $actions;
	}
}
