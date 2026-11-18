<?php
/**
 * Plugin Name:       SMCstylus WOO Product Tab Manager
 * Plugin URI:        https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 * Description:       Secure, fast and multilingual WooCommerce product tab management for WordPress, with reusable templates and display conditions.
 * Version:           1.4.1
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Mihai Calin Simion
 * Author URI:        https://smcstylus.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smcstylus-wptm
 * Domain Path:       /languages
 *
 * SMCstylus Woo Product Tab Manager – plugin entry point.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 * @package   smcstylus-wptm
 */

defined( 'ABSPATH' ) || exit;

define( 'SMCSTYLUS_WPTM_VERSION', '1.4.1' );
define( 'SMCSTYLUS_WPTM_DB_VERSION', '1.3.0' );
define( 'SMCSTYLUS_WPTM_FILE', __FILE__ );
define( 'SMCSTYLUS_WPTM_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMCSTYLUS_WPTM_URL', plugin_dir_url( __FILE__ ) );

require_once SMCSTYLUS_WPTM_DIR . 'includes/class-smcstylus-wptm-db.php';
require_once SMCSTYLUS_WPTM_DIR . 'includes/class-smcstylus-wptm-conditions.php';
require_once SMCSTYLUS_WPTM_DIR . 'includes/class-smcstylus-wptm-frontend.php';
require_once SMCSTYLUS_WPTM_DIR . 'admin/class-smcstylus-wptm-admin.php';

final class SMCSTYLUS_WPTM {

	/** @var self|null */
	private static $instance = null;

	/** @return self */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Start the plugin (hooked to plugins_loaded). */
	public static function boot() {
		self::get_instance();
	}

	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 5 );
		add_action( 'init', array( $this, 'bootstrap' ), 20 );
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			'smcstylus-wptm',
			false,
			dirname( plugin_basename( SMCSTYLUS_WPTM_FILE ) ) . '/languages'
		);
	}

	public function bootstrap() {
		SMCSTYLUS_WPTM_DB::maybe_upgrade();

		if ( ! class_exists( 'WooCommerce' ) ) {
			if ( is_admin() ) {
				add_action( 'admin_notices', array( __CLASS__, 'woocommerce_notice' ) );
			}
			return;
		}

		SMCSTYLUS_WPTM_Frontend::init();
		SMCSTYLUS_WPTM_Admin::init();
	}

	public static function activate() {
		SMCSTYLUS_WPTM_DB::install();
	}

	public static function deactivate() {
		// Data is intentionally retained. Deactivation must be reversible.
	}

	public static function woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'SMCstylus WOO Product Tab Manager requires WooCommerce to be installed and activated.', 'smcstylus-wptm' )
		);
	}

	/** @return string */
	public static function current_language() {
		$lang = apply_filters( 'wpml_current_language', null );
		if ( is_string( $lang ) && '' !== $lang ) {
			return sanitize_key( $lang );
		}

		$locale = get_locale();
		return sanitize_key( (string) strtok( $locale, '_' ) );
	}

	/** @return string[] */
	public static function active_languages() {
		$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $languages ) && ! empty( $languages ) ) {
			return array_values( array_map( 'sanitize_key', array_keys( $languages ) ) );
		}
		return array( 'en' );
	}
}

register_activation_hook( SMCSTYLUS_WPTM_FILE, array( 'SMCSTYLUS_WPTM', 'activate' ) );
register_deactivation_hook( SMCSTYLUS_WPTM_FILE, array( 'SMCSTYLUS_WPTM', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'SMCSTYLUS_WPTM', 'boot' ) );
