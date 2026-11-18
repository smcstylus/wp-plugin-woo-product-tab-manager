<?php
/**
 * SMCstylus Woo Product Tab Manager – WooCommerce product-tab integration.
 *
 * @package smcstylus-wptm
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 */

defined( 'ABSPATH' ) || exit;

final class SMCSTYLUS_WPTM_Frontend {

	/** @var bool */
	private static $initialized = false;

	/** @var array<int,mixed> */
	private static $content_cache = array();

	public static function init() {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;
		SMCSTYLUS_WPTM_Conditions::init();
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'filter_tabs' ), 999 );
		add_filter( 'woocommerce_product_additional_information_heading', array( __CLASS__, 'additional_information_heading' ), 999 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 20 );
	}

	public static function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}
		wp_enqueue_style(
			'smcstylus-wptm-frontend',
			SMCSTYLUS_WPTM_URL . 'assets/frontend.css',
			array(),
			SMCSTYLUS_WPTM_VERSION
		);
	}

	public static function additional_information_heading( $heading ) {
		// The per-request tab list already has the translations: no extra queries.
		foreach ( SMCSTYLUS_WPTM_DB::get_frontend_tabs() as $tab ) {
			if ( 'additional_information' !== $tab['builtin_key'] ) {
				continue;
			}
			$translation = self::translation( $tab, SMCSTYLUS_WPTM::current_language() );
			return '' !== $translation['title'] ? $translation['title'] : $heading;
		}
		return $heading;
	}

	public static function filter_tabs( $tabs ) {
		if ( ! is_product() ) {
			return $tabs;
		}

		// The product WooCommerce is rendering (a [product_page] or a builder widget can show another one than the
		// queried product), else the queried one.
		$product = isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product
			? $GLOBALS['product']
			: ( function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null );
		if ( ! $product ) {
			return $tabs;
		}

		// Without any tab row (tables emptied or reinstalled) WooCommerce keeps its own tabs: removing Description
		// from every product because the plugin's list is empty would be worse than showing the default.
		$rows = SMCSTYLUS_WPTM_DB::get_tabs();
		if ( empty( $rows ) ) {
			return $tabs;
		}

		// Which native tabs WooCommerce itself offers for this product: it shows Description only when there is a
		// description, Additional information only when there is something to list, Reviews only when comments are open.
		$native_present = array(
			'description'            => isset( $tabs['description'] ),
			'additional_information' => isset( $tabs['additional_information'] ),
			'reviews'                => isset( $tabs['reviews'] ),
		);
		$native_titles = array();
		foreach ( array_keys( $native_present ) as $native_key ) {
			$native_titles[ $native_key ] = isset( $tabs[ $native_key ]['title'] ) ? (string) $tabs[ $native_key ]['title'] : '';
		}

		$native_callbacks = array(
			'description'            => isset( $tabs['description']['callback'] ) ? $tabs['description']['callback'] : 'woocommerce_product_description_tab',
			'additional_information' => isset( $tabs['additional_information']['callback'] ) ? $tabs['additional_information']['callback'] : 'woocommerce_product_additional_information_tab',
			'reviews'                => isset( $tabs['reviews']['callback'] ) ? $tabs['reviews']['callback'] : 'comments_template',
		);

		// Description and Additional information are always replaced by the plugin's rows; a native tab that a
		// built-in row manages (Reviews too) is replaced or removed by that row, whatever its status or conditions.
		unset( $tabs['description'], $tabs['additional_information'] );
		foreach ( $rows as $row ) {
			if ( 'builtin' === $row['render_mode'] && '' !== $row['builtin_key'] ) {
				unset( $tabs[ $row['builtin_key'] ] );
			}
		}

		$lang = SMCSTYLUS_WPTM::current_language();
		$managed = array();
		foreach ( SMCSTYLUS_WPTM_DB::get_frontend_tabs() as $tab ) {
			if ( ! SMCSTYLUS_WPTM_Conditions::matches( $tab['conditions'], $product, $lang ) ) {
				continue;
			}
			if ( ! apply_filters( 'smcstylus_wptm_should_display_tab', true, $tab, $product, $lang ) ) {
				continue;
			}

			$is_builtin = 'builtin' === $tab['render_mode'] && isset( $native_callbacks[ $tab['builtin_key'] ] );

			// A built-in tab follows what WooCommerce offers: no empty Description tab, no Reviews with comments closed.
			if ( 'builtin' === $tab['render_mode'] && empty( $native_present[ $tab['builtin_key'] ] ) ) {
				continue;
			}

			$translation = self::translation( $tab, $lang );
			if ( ! self::has_renderable_content( $tab, $translation, $product, $lang ) ) {
				continue;
			}

			$title = $translation['title'];
			if ( $is_builtin ) {
				$own = isset( $tab['translations'][ $lang ]['title'] ) ? trim( (string) $tab['translations'][ $lang ]['title'] ) : '';
				if ( '' === $own && '' !== $native_titles[ $tab['builtin_key'] ] ) {
					// No title in this language: WooCommerce's own (already translated, "Reviews (3)" included).
					$title = wp_strip_all_tags( $native_titles[ $tab['builtin_key'] ] );
				} elseif ( 'reviews' === $tab['builtin_key'] && $product->get_review_count() > 0 ) {
					$title .= ' (' . (int) $product->get_review_count() . ')';
				}
			}

			$key = self::tab_key( $tab );
			unset( $tabs[ $key ] );
			$managed[ $key ] = array(
				'title'     => self::title_html( $title, $tab['icon_class'] ?? '' ),
				'priority'  => max( 1, (int) $tab['sort_order'] ),
				'callback'  => $is_builtin ? $native_callbacks[ $tab['builtin_key'] ] : function () use ( $tab, $product ) {
					self::render_tab( $tab, $product );
				},
			);
		}

		// Managed tabs first: on equal priority the order the administrator saved wins over a native or third-party tab.
		$tabs = array_merge( $managed, $tabs );
		uasort(
			$tabs,
			static function ( $a, $b ) {
				return ( (int) ( $a['priority'] ?? 10 ) ) <=> ( (int) ( $b['priority'] ?? 10 ) );
			}
		);
		return $tabs;
	}

	private static function title_html( $title, $icon_class ) {
		$title = esc_html( $title );
		$icon_class = apply_filters( 'smcstylus_wptm_icon_class', $icon_class, $title );
		$icon_class = preg_replace( '/[^A-Za-z0-9 _-]/', '', (string) $icon_class );
		$icon_class = trim( preg_replace( '/\s+/', ' ', $icon_class ) );
		if ( '' === $icon_class ) {
			return $title;
		}
		return '<i class="' . esc_attr( $icon_class ) . ' smc-wptm-tab-icon" aria-hidden="true"></i><span class="smc-wptm-tab-label">' . $title . '</span>';
	}

	public static function render_tab( $tab, $product = null ) {
		$product = $product instanceof WC_Product ? $product : ( function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null );
		if ( ! $product || ! is_array( $tab ) ) {
			return;
		}
		$lang = SMCSTYLUS_WPTM::current_language();
		$translation = self::translation( $tab, $lang );

		switch ( $tab['render_mode'] ) {
			case 'template':
				self::render_template( $tab, $product, $lang, $translation );
				break;
			case 'shortcode':
				echo '<div class="smcstylus-wptm-tab-content">' . do_shortcode( $translation['content'] ) . '</div>';
				break;
			case 'content':
			default:
				$content = apply_filters( 'the_content', $translation['content'] );
				$content .= self::widget_area_output( $tab['widget_area'] ?? '' );
				echo '<div class="smcstylus-wptm-tab-content">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already filtered by the_content (and widgets).
				break;
		}
	}

	private static function widget_area_output( $widget_area ) {
		$widget_area = sanitize_key( $widget_area );
		if ( '' === $widget_area || ! is_active_sidebar( $widget_area ) ) {
			return '';
		}
		ob_start();
		dynamic_sidebar( $widget_area );
		return (string) ob_get_clean();
	}

	private static function render_template( $tab, $product, $lang, $translation ) {
		echo self::template_output( $tab, $product, $lang, $translation ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output of an allowlisted theme template, escaped by the template.
	}

	private static function template_output( $tab, $product, $lang, $translation ) {
		$cache_key = (int) $tab['id'] . ':' . (int) $product->get_id() . ':' . $lang;
		if ( isset( self::$content_cache[ $cache_key ] ) ) {
			return self::$content_cache[ $cache_key ];
		}
		$file = self::allowed_template( $tab['template_file'] );
		if ( ! $file ) {
			return '';
		}
		$smc_product_tab = $tab;
		$smc_product_tab_translation = $translation;
		$smc_product_tab_language = $lang;
		$had_global_product = isset( $GLOBALS['product'] );
		$previous_global_product = $GLOBALS['product'] ?? null;
		$GLOBALS['product'] = $product;
		$level              = ob_get_level();
		ob_start();
		try {
			include $file;
			self::$content_cache[ $cache_key ] = (string) ob_get_clean();
		} catch ( \Throwable $error ) {
			// A broken theme template must not take the product page down or leave a buffer open.
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
			self::$content_cache[ $cache_key ] = '';
		} finally {
			if ( $had_global_product ) {
				$GLOBALS['product'] = $previous_global_product;
			} else {
				unset( $GLOBALS['product'] );
			}
		}
		return self::$content_cache[ $cache_key ];
	}

	private static function allowed_template( $filename ) {
		$filename = sanitize_file_name( $filename );
		if ( ! preg_match( '/\Asmc-product-tab-[a-z0-9-]+\.php\z/', $filename ) ) {
			return false;
		}

		$roots = array( get_stylesheet_directory(), get_template_directory(), SMCSTYLUS_WPTM_DIR . 'templates' );
		foreach ( $roots as $root ) {
			$path = realpath( trailingslashit( $root ) . $filename );
			$root_path = realpath( $root );
			if ( $path && $root_path && 0 === strpos( $path, trailingslashit( $root_path ) ) && is_file( $path ) && is_readable( $path ) ) {
				return $path;
			}
		}
		return false;
	}

	private static function translation( $tab, $language ) {
		$translations = isset( $tab['translations'] ) && is_array( $tab['translations'] ) ? $tab['translations'] : array();
		$translation  = isset( $translations[ $language ] ) ? $translations[ $language ] : ( isset( $translations['en'] ) ? $translations['en'] : array( 'title' => '', 'content' => '' ) );

		// An empty title (the language was never filled in) falls back to the English title, then to the slug.
		if ( '' === trim( (string) $translation['title'] ) ) {
			$english              = isset( $translations['en']['title'] ) ? trim( (string) $translations['en']['title'] ) : '';
			$translation['title'] = '' !== $english ? $english : $tab['slug'];
		}
		return $translation;
	}

	private static function has_renderable_content( $tab, $translation, $product, $lang ) {
		if ( 'builtin' === $tab['render_mode'] ) {
			return true;
		}
		if ( 'template' === $tab['render_mode'] ) {
			return '' !== trim( self::template_output( $tab, $product, $lang, $translation ) );
		}
		if ( 'content' === $tab['render_mode'] && ! empty( $tab['widget_area'] ) && is_active_sidebar( sanitize_key( $tab['widget_area'] ) ) ) {
			return true;
		}
		return '' !== trim( (string) $translation['content'] );
	}

	private static function tab_key( $tab ) {
		if ( 'builtin' === $tab['render_mode'] && in_array( $tab['builtin_key'], array( 'description', 'additional_information', 'reviews' ), true ) ) {
			return $tab['builtin_key'];
		}
		return 'smc_wptm_' . sanitize_key( $tab['slug'] );
	}
}
