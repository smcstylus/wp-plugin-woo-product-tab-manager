<?php
/**
 * SMCstylus Woo Product Tab Manager – extensible, safe product-tab visibility conditions.
 *
 * @package smcstylus-wptm
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 */

defined( 'ABSPATH' ) || exit;

final class SMCSTYLUS_WPTM_Conditions {

	/** @var array<string,array<string,mixed>> */
	private static $fields = array();

	/** @var array<string,array<int,string>> */
	private static $cache = array();

	public static function init() {
		self::$fields = array(
			'language'     => array( 'label' => __( 'Language', 'smcstylus-wptm' ), 'operators' => array( 'equals', 'not_equals', 'includes' ) ),
			'product_id'  => array( 'label' => __( 'Product ID', 'smcstylus-wptm' ), 'operators' => array( 'equals', 'not_equals', 'includes' ) ),
			'sku'         => array( 'label' => __( 'SKU / EAN', 'smcstylus-wptm' ), 'operators' => array( 'equals', 'not_equals', 'contains', 'includes' ) ),
			'product_type' => array( 'label' => __( 'Product type', 'smcstylus-wptm' ), 'operators' => array( 'equals', 'not_equals', 'includes' ) ),
			'product_cat' => array( 'label' => __( 'Product category slug', 'smcstylus-wptm' ), 'operators' => array( 'includes', 'not_includes' ) ),
			'product_tag' => array( 'label' => __( 'Product tag slug', 'smcstylus-wptm' ), 'operators' => array( 'includes', 'not_includes' ) ),
			'attribute'   => array( 'label' => __( 'Product attribute', 'smcstylus-wptm' ), 'operators' => array( 'exists', 'not_exists', 'contains' ) ),
		);
		self::$fields = apply_filters( 'smcstylus_wptm_condition_fields', self::$fields );
	}

	/** @return array<string,array<string,mixed>> */
	public static function fields() {
		if ( empty( self::$fields ) ) {
			self::init();
		}
		return self::$fields;
	}

	/**
	 * Evaluate a normalized condition group for a product.
	 * No PHP expressions are accepted from the database or admin.
	 *
	 * @param array<string,mixed> $conditions
	 * @param WC_Product          $product
	 * @param string              $language
	 * @return bool
	 */
	public static function matches( $conditions, $product, $language ) {
		if ( ! is_array( $conditions ) || empty( $conditions['rules'] ) ) {
			return true;
		}

		$match = ( isset( $conditions['match'] ) && 'any' === $conditions['match'] ) ? 'any' : 'all';
		$results = array();
		foreach ( (array) $conditions['rules'] as $rule ) {
			$results[] = self::match_rule( $rule, $product, $language );
		}

		return 'any' === $match ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	/** @param array<string,mixed> $rule */
	private static function match_rule( $rule, $product, $language ) {
		$field = isset( $rule['field'] ) ? sanitize_key( $rule['field'] ) : '';
		$operator = isset( $rule['operator'] ) ? sanitize_key( $rule['operator'] ) : 'equals';
		$value = isset( $rule['value'] ) ? $rule['value'] : '';

		if ( 'language' === $field ) {
			$actual = $language;
		} elseif ( 'product_id' === $field ) {
			$actual = (string) $product->get_id();
		} elseif ( 'sku' === $field ) {
			$actual = (string) $product->get_sku();
		} elseif ( 'product_type' === $field ) {
			$actual = (string) $product->get_type();
		} elseif ( 'product_cat' === $field || 'product_tag' === $field ) {
			$actual = self::get_term_slugs( $product->get_id(), $field );
		} elseif ( 'attribute' === $field ) {
			// "name" for exists / not exists; "name=text" for contains (the attribute whose values must contain text).
			$parts  = explode( '=', (string) $value, 2 );
			$actual = self::get_attribute_values( $product, trim( $parts[0] ) );
			$value  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
		} else {
			$extension = apply_filters( 'smcstylus_wptm_evaluate_condition', null, $rule, $product, $language );
			return null !== $extension ? (bool) $extension : false;
		}

		if ( in_array( $operator, array( 'includes', 'not_includes' ), true ) && is_array( $actual ) ) {
			$wanted = array_map( 'sanitize_title', self::list_value( $value ) );
			$actual = array_map( 'sanitize_title', $actual );
			$has = (bool) array_intersect( $wanted, $actual );
			return 'not_includes' === $operator ? ! $has : $has;
		}

		if ( 'exists' === $operator ) {
			return is_array( $actual ) ? ! empty( $actual ) : '' !== trim( (string) $actual );
		}
		if ( 'not_exists' === $operator ) {
			return is_array( $actual ) ? empty( $actual ) : '' === trim( (string) $actual );
		}
		if ( 'contains' === $operator ) {
			if ( is_array( $actual ) ) {
				foreach ( $actual as $item ) {
					if ( false !== stripos( (string) $item, (string) $value ) ) {
						return true;
					}
				}
				return false;
			}
			return false !== stripos( (string) $actual, (string) $value );
		}

		// An operator that does not apply to a list of values never matches (stored rules are not trusted blindly).
		if ( is_array( $actual ) ) {
			return false;
		}

		$actual = strtolower( (string) $actual );
		$expected = array_map( 'strtolower', self::list_value( $value ) );
		if ( 'includes' === $operator ) {
			return in_array( $actual, $expected, true );
		}
		if ( 'not_equals' === $operator ) {
			return $actual !== strtolower( (string) $value );
		}
		return $actual === strtolower( (string) $value );
	}

	/** @return string[] */
	private static function list_value( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_filter( array_map( 'sanitize_text_field', $value ) ) );
		}
		return array_values( array_filter( array_map( 'sanitize_text_field', preg_split( '/[,\n]+/', (string) $value ) ) ) );
	}

	/** @return string[] */
	private static function get_term_slugs( $product_id, $taxonomy_key ) {
		$cache_key = absint( $product_id ) . ':' . $taxonomy_key;
		if ( isset( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}
		$taxonomy = 'product_cat' === $taxonomy_key ? 'product_cat' : 'product_tag';
		$terms = wp_get_post_terms( absint( $product_id ), $taxonomy );
		if ( is_wp_error( $terms ) ) {
			self::$cache[ $cache_key ] = array();
			return array();
		}

		// A category rule also matches a product that sits in a child of that category.
		$slugs = array();
		foreach ( (array) $terms as $term ) {
			$slugs[] = $term->slug;
			if ( 'product_cat' === $taxonomy ) {
				foreach ( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, $taxonomy );
					if ( $ancestor && ! is_wp_error( $ancestor ) ) {
						$slugs[] = $ancestor->slug;
					}
				}
			}
		}
		self::$cache[ $cache_key ] = array_values( array_unique( array_map( 'sanitize_title', $slugs ) ) );
		return self::$cache[ $cache_key ];
	}

	/** @return string[] */
	private static function get_attribute_values( $product, $attribute_key ) {
		$key = sanitize_title( (string) $attribute_key );
		$attributes = $product->get_attributes();
		foreach ( $attributes as $name => $attribute ) {
			if ( sanitize_title( $name ) !== $key && sanitize_title( str_replace( 'pa_', '', $name ) ) !== $key ) {
				continue;
			}
			if ( $attribute->is_taxonomy() ) {
				return array_map( 'sanitize_title', wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'slugs' ) ) );
			}
			return array_map( 'sanitize_text_field', (array) $attribute->get_options() );
		}
		return array();
	}
}
