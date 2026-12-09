=== SMCstylus WOO Product Tab Manager ===
Contributors: smcstylus
Tags: woocommerce, product tabs, wpml, templates, conditions
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce

Manage WooCommerce product tabs from the admin: order, per-language titles and content, templates, icons and display conditions.

== Description ==

SMCstylus WOO Product Tab Manager adds **Products > Product Tabs** to the WordPress admin.

* Reorder, enable, add and delete product tabs.
* Four render modes: text content (WordPress editor, normal content filters, optional widget area), shortcode, theme template (`smc-product-tab-*.php`) and a built-in WooCommerce tab.
* Titles and content per language; WPML languages are used when WPML is active, English is the fallback.
* Display conditions on language, product ID, SKU, type, category, tag or attribute.
* Optional icon classes from the icon library your theme already loads; no icon font is bundled.
* Developer hooks: `smcstylus_wptm_condition_fields`, `smcstylus_wptm_evaluate_condition`, `smcstylus_wptm_should_display_tab`, `smcstylus_wptm_icon_class`.

No PHP is ever evaluated from the database. WooCommerce is required.

== Installation ==

1. Upload the `smcstylus-woo-product-tab-manager` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New > Upload Plugin.
2. Activate the plugin (WooCommerce must be active).
3. Open Products > Product Tabs.

Activation creates five starter tabs. Four of them use theme templates and stay hidden until your theme provides the matching `smc-product-tab-*.php` file.

== Frequently Asked Questions ==

= What happens to the data when I delete the plugin? =

Nothing is removed automatically. The two tables `smcstylus_wptm_tabs` and `smcstylus_wptm_tab_translations` and the options `smcstylus_wptm_db_version` and `smcstylus_wptm_seeded` stay in the database.

== Changelog ==

= 1.4.2 =
* Changed: author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author. No change in behaviour.

= 1.4.1 =
* Licence changed from MIT to GPLv2 or later, the licence of WordPress. No change in behaviour.

= 1.4.0 =
* Fixed: no empty Description tab (and no Reviews tab with comments closed); a deleted starter tab does not come back at the next activation or upgrade; tabs follow the product WooCommerce is rendering; a refused save keeps what you typed; a tab deleted in another window no longer leaves orphan data; row links are tied to their tab; an inactive Reviews row hides the native tab and the review count is kept; your saved order wins on equal priority; a broken theme template no longer breaks the page; category rules match child categories; `name=text` attribute rules; translatable delete confirmation.
* Security: crafted array values in the editor form no longer cause errors; delete/toggle nonces are bound to one tab.
* Added: complete Romanian translation and an automated test suite.

= 1.3.2 =
* Icon library previews in the admin now match the front end.
* First public release, under the MIT licence.
