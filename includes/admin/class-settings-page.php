<?php
/**
 * WooCommerce → Settings → Merchant listings tab.
 *
 * @package MerchantListingSchema
 */

namespace BabarIlyas\MerchantListingSchema\Admin;

use BabarIlyas\MerchantListingSchema\Return_Policy;
use BabarIlyas\MerchantListingSchema\Settings;
use BabarIlyas\MerchantListingSchema\Shipping_Details;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on WooCommerce's settings API, which handles the form, nonce,
 * capability check and saving. Every field is stored inside the mlsw_settings option.
 */
class Settings_Page extends \WC_Settings_Page {

	/**
	 * Tab id, used in the URL: admin.php?page=wc-settings&tab=mlsw.
	 */
	const TAB = 'mlsw';

	/**
	 * Set up the tab.
	 */
	public function __construct() {
		$this->id    = self::TAB;
		$this->label = __( 'Merchant listings', 'merchant-listing-schema-for-woocommerce' );
		parent::__construct();

		add_action( 'woocommerce_admin_field_mlsw_delivery_times', array( $this, 'render_delivery_times' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize_delivery_times' ), 10, 2 );
	}

	/**
	 * Fields for the default section.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function get_settings_for_default_section() {
		$defaults = Settings::defaults();
		$base     = WC()->countries->get_base_country();
		$currency = get_woocommerce_currency_symbol();

		$settings = array(
			array(
				'id'    => 'mlsw_return_policy',
				'type'  => 'title',
				'title' => __( 'Return policy', 'merchant-listing-schema-for-woocommerce' ),
				'desc'  => __( 'Adds your return policy to the structured data Google reads for merchant listings. This fixes the "Missing field hasMerchantReturnPolicy" warning in Search Console. Make sure these settings match the policy on your returns page.', 'merchant-listing-schema-for-woocommerce' ),
			),
			array(
				'id'      => self::field( 'return_enabled' ),
				'type'    => 'checkbox',
				'title'   => __( 'Enable', 'merchant-listing-schema-for-woocommerce' ),
				'desc'    => __( 'Add my return policy to product structured data', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['return_enabled'],
			),
			array(
				'id'       => self::field( 'return_countries' ),
				'type'     => 'multi_select_countries',
				'title'    => __( 'Countries the policy applies to', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip' => __( 'The countries where customers can return items under this policy. Leave empty to use your store country.', 'merchant-listing-schema-for-woocommerce' ),
				'default'  => array(),
			),
			array(
				'id'      => self::field( 'return_category' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'Returns accepted', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['return_category'],
				'options' => array(
					'finite'    => __( 'Within a set number of days', 'merchant-listing-schema-for-woocommerce' ),
					'unlimited' => __( 'Any time (no time limit)', 'merchant-listing-schema-for-woocommerce' ),
					'none'      => __( 'Returns not accepted', 'merchant-listing-schema-for-woocommerce' ),
				),
			),
			array(
				'id'                => self::field( 'return_days' ),
				'type'              => 'number',
				'title'             => __( 'Return window (days)', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip'          => __( 'Used when returns are accepted within a set number of days.', 'merchant-listing-schema-for-woocommerce' ),
				'default'           => $defaults['return_days'],
				'css'               => 'width:90px;',
				'custom_attributes' => array(
					'min'  => 1,
					'step' => 1,
				),
			),
			array(
				'id'      => self::field( 'return_method' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'How customers return items', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['return_method'],
				'options' => array(
					'mail'  => __( 'By mail', 'merchant-listing-schema-for-woocommerce' ),
					'store' => __( 'In store', 'merchant-listing-schema-for-woocommerce' ),
					'kiosk' => __( 'At a kiosk / drop-off point', 'merchant-listing-schema-for-woocommerce' ),
				),
			),
			array(
				'id'      => self::field( 'return_fees' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'Return shipping cost', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['return_fees'],
				'options' => array(
					'free'     => __( 'Free returns', 'merchant-listing-schema-for-woocommerce' ),
					'customer' => __( 'Customer pays return shipping', 'merchant-listing-schema-for-woocommerce' ),
					'fixed'    => __( 'Fixed return shipping fee (enter below)', 'merchant-listing-schema-for-woocommerce' ),
				),
			),
			array(
				'id'                => self::field( 'return_shipping_fee' ),
				'type'              => 'text',
				/* translators: %s: currency symbol. */
				'title'             => sprintf( __( 'Return shipping fee (%s)', 'merchant-listing-schema-for-woocommerce' ), $currency ),
				'desc_tip'          => __( 'The amount customers pay for return shipping.', 'merchant-listing-schema-for-woocommerce' ),
				'default'           => '',
				'css'               => 'width:90px;',
				'class'             => 'wc_input_price',
				'custom_attributes' => array( 'inputmode' => 'decimal' ),
			),
			array(
				'id'                => self::field( 'restocking_fee' ),
				'type'              => 'number',
				'title'             => __( 'Restocking fee (%)', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip'          => __( 'Percentage of the price kept when an item is returned. Leave empty for none.', 'merchant-listing-schema-for-woocommerce' ),
				'default'           => '',
				'css'               => 'width:90px;',
				'custom_attributes' => array(
					'min'  => 0,
					'max'  => 100,
					'step' => 'any',
				),
			),
			array(
				'id'      => self::field( 'refund_type' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'Refund type', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['refund_type'],
				'options' => array(
					'full'         => __( 'Full refund', 'merchant-listing-schema-for-woocommerce' ),
					'exchange'     => __( 'Exchange only', 'merchant-listing-schema-for-woocommerce' ),
					'store_credit' => __( 'Store credit', 'merchant-listing-schema-for-woocommerce' ),
				),
			),
			array(
				'id'      => self::field( 'item_condition' ),
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'Accepted item condition', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['item_condition'],
				'options' => array(
					'new'     => __( 'New / unused', 'merchant-listing-schema-for-woocommerce' ),
					'used'    => __( 'Used', 'merchant-listing-schema-for-woocommerce' ),
					'damaged' => __( 'Damaged', 'merchant-listing-schema-for-woocommerce' ),
				),
			),
			array(
				'id'       => self::field( 'return_country' ),
				'type'     => 'single_select_country',
				'title'    => __( 'Items are returned to', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip' => __( 'The country customers send returns to. Defaults to your store country.', 'merchant-listing-schema-for-woocommerce' ),
				'default'  => $base,
			),
			array(
				'id'       => self::field( 'return_page' ),
				'type'     => 'single_select_page',
				'title'    => __( 'Returns policy page', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip' => __( 'Linked from the markup so Google can read your full policy.', 'merchant-listing-schema-for-woocommerce' ),
				'default'  => (int) get_option( 'woocommerce_refund_returns_page_id', 0 ),
				'class'    => 'wc-page-search',
			),
			array(
				'id'       => self::field( 'organization_level' ),
				'type'     => 'checkbox',
				'title'    => __( 'Store-wide markup', 'merchant-listing-schema-for-woocommerce' ),
				'desc'     => __( 'Also add the policy to your store\'s Organization markup', 'merchant-listing-schema-for-woocommerce' ),
				'desc_tip' => __( 'Lets Google show the policy in your store\'s knowledge panel as well as on products. Uses the Organization from your SEO plugin (Yoast SEO, Rank Math, All in One SEO or SEOPress) when it outputs one; otherwise the plugin adds its own store markup on the home page.', 'merchant-listing-schema-for-woocommerce' ),
				'default'  => $defaults['organization_level'],
			),
			array(
				'id'   => 'mlsw_return_policy',
				'type' => 'sectionend',
			),
			array(
				'id'    => 'mlsw_shipping',
				'type'  => 'title',
				'title' => __( 'Shipping details', 'merchant-listing-schema-for-woocommerce' ),
				'desc'  => __( 'Adds shipping costs and delivery times to product structured data. This fixes the "Missing field shippingDetails" warning in Search Console. Costs are worked out from your shipping zones for one unit of each product, using the cheapest delivery method. Local pickup and coupon-only free shipping are left out. The "Locations not covered by your other zones" zone is skipped, because it cannot be listed as countries.', 'merchant-listing-schema-for-woocommerce' ),
			),
			array(
				'id'      => self::field( 'shipping_enabled' ),
				'type'    => 'checkbox',
				'title'   => __( 'Enable', 'merchant-listing-schema-for-woocommerce' ),
				'desc'    => __( 'Add shipping details to product structured data', 'merchant-listing-schema-for-woocommerce' ),
				'default' => $defaults['shipping_enabled'],
			),
			array(
				'id'    => self::field( 'delivery_times' ),
				'type'  => 'mlsw_delivery_times',
				'title' => __( 'Delivery times', 'merchant-listing-schema-for-woocommerce' ),
				'desc'  => __( 'Business days. Handling time is how long you take to dispatch an order; transit time is how long the carrier takes. Leave a row empty to leave delivery times out for that zone.', 'merchant-listing-schema-for-woocommerce' ),
			),
			array(
				'id'   => 'mlsw_shipping',
				'type' => 'sectionend',
			),
		);

		/**
		 * Filters the fields on the Merchant listings settings tab.
		 *
		 * @param array $settings Settings fields.
		 */
		return apply_filters( 'mlsw_settings_fields', $settings );
	}

	/**
	 * Render the delivery times table: one row per shipping zone.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @return void
	 */
	public function render_delivery_times( $field ) {
		$saved = (array) Settings::get( 'delivery_times' );
		$zones = \WC_Shipping_Zones::get_zones();
		$cols  = array(
			'handling' => __( 'Handling (days)', 'merchant-listing-schema-for-woocommerce' ),
			'transit'  => __( 'Transit (days)', 'merchant-listing-schema-for-woocommerce' ),
		);
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<?php if ( empty( $zones ) ) : ?>
					<p>
						<?php
						printf(
							/* translators: %s: link to the shipping zones screen. */
							esc_html__( 'You have no shipping zones yet. %s', 'merchant-listing-schema-for-woocommerce' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ) . '">' . esc_html__( 'Add shipping zones', 'merchant-listing-schema-for-woocommerce' ) . '</a>'
						);
						?>
					</p>
				<?php else : ?>
					<table class="widefat striped" style="max-width:640px;">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Shipping zone', 'merchant-listing-schema-for-woocommerce' ); ?></th>
								<?php foreach ( $cols as $label ) : ?>
									<th><?php echo esc_html( $label ); ?></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( $zones as $zone ) :
								$zone_id = (int) $zone['zone_id'];
								$values  = isset( $saved[ $zone_id ] ) ? (array) $saved[ $zone_id ] : array();
								?>
								<tr>
									<td>
										<strong><?php echo esc_html( $zone['zone_name'] ); ?></strong><br />
										<span class="description"><?php echo esc_html( $zone['formatted_zone_location'] ); ?></span>
									</td>
									<?php foreach ( array_keys( $cols ) as $col ) : ?>
										<td>
											<?php foreach ( array( 'min', 'max' ) as $end ) : ?>
												<?php
												$key = $col . '_' . $end;
												$val = isset( $values[ $key ] ) ? $values[ $key ] : '';
												?>
												<input type="number" min="0" step="1" style="width:60px;"
													name="<?php echo esc_attr( Settings::OPTION . '[delivery_times][' . $zone_id . '][' . $key . ']' ); ?>"
													value="<?php echo esc_attr( $val ); ?>"
													placeholder="<?php echo esc_attr( 'min' === $end ? __( 'min', 'merchant-listing-schema-for-woocommerce' ) : __( 'max', 'merchant-listing-schema-for-woocommerce' ) ); ?>"
													aria-label="<?php echo esc_attr( $zone['zone_name'] . ' ' . $cols[ $col ] . ' ' . $end ); ?>" />
												<?php echo 'min' === $end ? '&ndash;' : ''; ?>
											<?php endforeach; ?>
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Keep only known zones and whole, non-negative day counts.
	 *
	 * @param mixed                $value  Value after WooCommerce's generic cleaning.
	 * @param array<string, mixed> $option Field definition.
	 * @return mixed
	 */
	public function sanitize_delivery_times( $value, $option ) {
		if ( ! isset( $option['id'] ) || self::field( 'delivery_times' ) !== $option['id'] ) {
			return $value;
		}

		$clean = array();
		$known = array_map( 'intval', wp_list_pluck( \WC_Shipping_Zones::get_zones(), 'zone_id' ) );

		foreach ( (array) $value as $zone_id => $times ) {
			$zone_id = (int) $zone_id;
			if ( ! in_array( $zone_id, $known, true ) || ! is_array( $times ) ) {
				continue;
			}
			foreach ( array( 'handling_min', 'handling_max', 'transit_min', 'transit_max' ) as $key ) {
				$raw                       = isset( $times[ $key ] ) ? trim( (string) $times[ $key ] ) : '';
				$clean[ $zone_id ][ $key ] = ( '' === $raw || ! is_numeric( $raw ) ) ? '' : (string) max( 0, (int) $raw );
			}
		}
		return $clean;
	}

	/**
	 * Save, then clear the cached policy.
	 *
	 * @return void
	 */
	public function save() {
		parent::save();
		Return_Policy::flush();
		Shipping_Details::flush();
	}

	/**
	 * Field id that WooCommerce stores inside the mlsw_settings array option.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function field( $key ) {
		return Settings::OPTION . '[' . $key . ']';
	}
}
