<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# SMCstylus WOO Product Tab Manager

**A WordPress plugin for WooCommerce that manages the product page tabs from the admin: order, labels per language, content, templates, icons and display conditions.**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%20–%207.1%20tested-21759B?logo=wordpress&logoColor=white)](#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-11.1%20tested-96588A?logo=woocommerce&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![License: GPL v2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-2ea44f)](LICENSE)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Features](#features) · [Uninstall](#uninstall)

</div>

---

## What it does

- **Product Tabs screen** under **Products**: reorder tabs by drag and drop, turn them on or off, add and delete tabs.
- **Four render modes:** text content, shortcode, theme template or a built-in WooCommerce tab.
- **Multilingual:** a title and content per language; WPML languages are used when WPML is active, English is the fallback.
- **Display conditions:** show a tab only for products that match rules on language, ID, SKU, type, category, tag or attribute.
- **Optional icons** from the icon library your theme already loads.

## Requirements

- WordPress 6.0 or later (tested up to 7.1)
- WooCommerce (tested up to 11.1); the plugin shows a notice and does nothing without it
- PHP 7.4 or later
- WPML is optional
- No Composer, Node or remote dependency at run time

## Install

Prerequisites: a WordPress site with WooCommerce active, and shell access (or the Plugins screen in the admin).

With WP-CLI, from the WordPress root:

```bash
git clone https://github.com/smcstylus/wp-plugin-woo-product-tab-manager.git wp-content/plugins/smcstylus-woo-product-tab-manager \
  && wp plugin activate smcstylus-woo-product-tab-manager
```

<details>
<summary>Manual install from a zip</summary>

1. Download the repository as a zip from the GitHub page.
2. In the admin, open **Plugins > Add New > Upload Plugin**, choose the zip and install it.
3. Activate **SMCstylus WOO Product Tab Manager**.

If you unzip by hand, put the folder in `wp-content/plugins/` and name it `smcstylus-woo-product-tab-manager`.

</details>

**First run:** activation creates two tables and five starter tabs (Description, Technical Specifications, User Guide, Product Information Request, Brick Calculator). Open **Products > Product Tabs** to edit, reorder or delete them. Only Description works without extra files; the other four use theme templates (see [Theme templates](#theme-templates)) and stay hidden until the theme provides the template. The plugin replaces WooCommerce's native Additional information tab, so create a tab in the "WooCommerce built-in" mode if you want it back.

**Update:** replace the plugin folder with the new version (`git pull` if you cloned it). The database upgrades itself on the next page load.

## Features

### Product Tabs screen

Open **Products > Product Tabs** (needs the `manage_woocommerce` capability). Each tab has a slug, status, position, render mode, an optional icon, a title and content per language, and its conditions.

### Render modes

| Mode | What it does |
|---|---|
| Text content | Localized HTML written with the WordPress editor, run through the normal content filters. It can also append an active widget area registered by your theme or plugins. |
| Shortcode | Runs a WordPress shortcode that you enter per language. |
| Theme template | Includes an allowlisted `smc-product-tab-*.php` file. |
| WooCommerce built-in | Shows one native tab: Description, Additional information or Reviews. |

### Theme templates

A template file name must match `smc-product-tab-<name>.php`. The plugin looks for it in the child theme, then the parent theme, then the plugin's `templates/` folder. The template receives:

- `$product` (the `WC_Product`)
- `$smc_product_tab` (the tab record)
- `$smc_product_tab_translation` (title and content for the current language)
- `$smc_product_tab_language` (the current language code)

The plugin never runs PHP stored in the database.

### Display conditions

A tab can carry rules combined with "all" or "any". Available fields: Language, Product ID, SKU / EAN, Product type, Product category slug, Product tag slug and Product attribute, with operators such as is, is not, contains, is one of / includes, exists. A tab with no rules always shows.

- Category rules also match a product that sits in a child of the category. Category, tag and product-ID rules compare what is typed, so under WPML write the slug or ID of the language you want.
- Attribute rules: write the attribute name for "exists" and "does not exist"; write `name=text` for "contains" (the attribute whose values contain the text).

### Built-in tabs

A row in "WooCommerce built-in" mode follows WooCommerce: Description shows only when the product has a description, Additional information only when there is something to list, Reviews only when comments are open (and its title keeps the review count). Without a title in the current language a built-in tab uses WooCommerce's own translated title. An inactive row, or one whose conditions do not match, hides that native tab. If the plugin has no tab rows at all, WooCommerce keeps its own tabs. On equal priority your saved order wins over WooCommerce and other plugins' tabs.

### Icons

The plugin ships no icon font. Type the CSS classes of the library your theme loads (for example `bi bi-book` or `fa-solid fa-book`); the admin preview shows the icon when that library is also loaded in the admin. The icon is printed before the tab title on product pages.

### Hooks for developers

| Hook | Purpose |
|---|---|
| `smcstylus_wptm_condition_fields` | Add or change the condition fields. |
| `smcstylus_wptm_evaluate_condition` | Evaluate a custom condition field. |
| `smcstylus_wptm_should_display_tab` | Last word on whether a tab is shown. |
| `smcstylus_wptm_icon_class` | Normalize the icon classes for your icon library. |

### Translations

Source strings are English with the text domain `smcstylus-wptm`; the template is `languages/smcstylus-wptm.pot` and a complete Romanian translation (`ro_RO`) is included.

## Configuration

All settings live on the Product Tabs screen. Data is stored in two tables, `{prefix}smcstylus_wptm_tabs` and `{prefix}smcstylus_wptm_tab_translations`, and the options `smcstylus_wptm_db_version` and `smcstylus_wptm_seeded` (the five starter tabs are created once, so a tab you delete does not come back).

## Uninstall

Deactivating keeps all configuration. Deleting the plugin from the Plugins screen does not remove the two tables or the option; drop them yourself if you do not need the data:

```bash
wp db query "DROP TABLE IF EXISTS $(wp db prefix)smcstylus_wptm_tab_translations, $(wp db prefix)smcstylus_wptm_tabs"
wp option delete smcstylus_wptm_db_version smcstylus_wptm_seeded
```

Back up the database first.

## Links

- Repository: <https://github.com/smcstylus/wp-plugin-woo-product-tab-manager>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/wp-plugin-woo-product-tab-manager/issues>

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
