=== Merchant Listing Schema for WooCommerce ===
Contributors: babarilyas
Tags: woocommerce, schema, structured data, return policy, shipping
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fix Search Console's "Missing field hasMerchantReturnPolicy" and "shippingDetails" warnings. Adds return policy and shipping schema to WooCommerce.

== Description ==

Google can show your return policy and shipping cost right next to your products in search results and on Google Shopping. It only does that when your product structured data (schema) includes them. WooCommerce does not add them, so Search Console flags every product:

* Missing field "hasMerchantReturnPolicy" (in "offers")
* Missing field "shippingDetails" (in "offers")

**Merchant Listing Schema for WooCommerce** adds both, built from the settings your store already has. There is nothing to copy into code and nothing to keep in sync by hand.

= Return policy schema =

Set your return policy once under **WooCommerce → Settings → Merchant listings**:

* Return window (a number of days, any time, or no returns)
* How customers return items: by mail, in store or at a drop-off point
* Free returns, customer pays return shipping, or a fixed return fee
* Restocking fee, refund type and accepted item condition
* The countries the policy applies to, and a link to your returns page

The policy is added to every product's offer as `hasMerchantReturnPolicy`. It is also added to your store's Organization markup, so Google can show it in your store's knowledge panel.

= Shipping details schema from your shipping zones =

Shipping costs are worked out from your **existing WooCommerce shipping zones**. You don't type prices in twice:

* Flat rate costs, including formulas and shipping class costs
* Free shipping thresholds (e.g. free over $50)
* Countries, states, continents and postcode rules from each zone
* Handling and transit days per zone, set in a simple table

Each product gets `shippingDetails` with the cheapest delivery option per zone. Virtual and downloadable products are skipped automatically.

= Per-product overrides =

A **Merchant listing** tab in the product editor lets you:

* Mark a product as **non-returnable**, for downloads, gift cards or personalised items. This outputs "returns not permitted" so the warning stays fixed.
* Leave the return policy or shipping details out for a single product.

Variations follow their parent product.

= Test in Google in one click =

A **Test in Google** button in the product editor, and a link in the Products list, open Google's Rich Results Test for that product. You can check the result straight away.

= Works with your SEO plugin =

The plugin adds to the markup that is already on your pages instead of creating a second, duplicate Product:

* Yoast SEO
* Rank Math
* All in One SEO
* SEOPress
* No SEO plugin (WooCommerce's own markup)

When your SEO plugin outputs an Organization, the store-wide return policy is added to it. Otherwise the plugin adds a small store (OnlineStore) markup on your home page.

= Lightweight and private =

* No external requests, no tracking, no account and no API key.
* Nothing is loaded on the front end except the structured data itself.
* Settings are stored in one option, and per-product overrides only on the products you change.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Go to **Plugins → Add New**, search for "Merchant Listing Schema", then install and activate.
3. Go to **WooCommerce → Settings → Merchant listings**.
4. Under **Return policy**, tick **Enable**, fill in your policy and save.
5. Under **Shipping details**, tick **Enable**, add handling and transit days for each zone and save.
6. Open any product and click **Test in Google** to check the result.

Both features stay off until you enable them, so the plugin never publishes a policy you have not confirmed.

== Frequently Asked Questions ==

= Will this remove the warnings in Google Search Console? =

Yes, for "Missing field hasMerchantReturnPolicy" and "Missing field shippingDetails", once both features are enabled. Search Console updates after Google recrawls your product pages. You can ask for that with "Validate fix" in the report.

= How are shipping costs worked out? =

For each shipping zone, the plugin asks your WooCommerce shipping methods what one unit of the product would cost, and uses the cheapest delivery option. Flat rate formulas, shipping class costs and free shipping thresholds are respected. Local pickup and coupon-only free shipping are left out, because not every shopper gets them. The "Locations not covered by your other zones" zone is skipped, because it cannot be listed as specific countries.

= Does it work with Yoast SEO, Rank Math, All in One SEO or SEOPress? =

Yes. It adds the return policy and shipping details to the product markup that is already on the page, so you do not get two Product entries. The store-wide return policy is added to your SEO plugin's Organization when it outputs one. Otherwise the plugin adds its own store markup on the home page.

= Some products can't be returned. What do I do? =

Open the product, go to the **Merchant listing** tab and choose "This product cannot be returned". Google is told returns are not permitted for that product, which is valid markup and keeps the warning fixed.

= Do I still need Google Merchant Center? =

No. The plugin works without it. If you also set your return and shipping policies in Merchant Center or Search Console, Google uses those first.

= Does the plugin send any data anywhere? =

No. The **Test in Google** button is a plain link to Google's Rich Results Test, and it only opens when you click it. The plugin itself makes no external requests.

= Is there a Pro version? =

Not yet. Everything described here is free and complete.

== Screenshots ==

1. Return policy settings under WooCommerce → Settings → Merchant listings.
2. Shipping details: delivery times per shipping zone, with costs read from your zones.
3. The Merchant listing tab in the product editor, with per-product overrides and Test in Google.
4. Google's Rich Results Test showing the return policy and shipping details on a product.

== Changelog ==

= 1.0.1 =
* Improved: the settings tab only shows the return fields that apply (return window, return fee).
* Improved: the shipping option on the product tab is hidden for virtual products.
* Improved: tag icon for the Merchant listing product tab, and clearer help text listing all supported SEO plugins.

= 1.0.0 =
* First public release.
* Return policy settings, added to product offers and to your store's Organization markup.
* Shipping details from WooCommerce shipping zones, with delivery times per zone.
* Per-product overrides and Test in Google links.
* Support for Yoast SEO, Rank Math, All in One SEO and SEOPress.

== Upgrade Notice ==

= 1.0.1 =
Small admin interface improvements.

= 1.0.0 =
First public release.
