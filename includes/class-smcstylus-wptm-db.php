<?php
/**
 * SMCstylus Woo Product Tab Manager – database and repository layer.
 *
 * @package smcstylus-wptm
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 */

defined( 'ABSPATH' ) || exit;

final class SMCSTYLUS_WPTM_DB {

	public static function tabs_table() {
		global $wpdb;
		return $wpdb->prefix . 'smcstylus_wptm_tabs';
	}

	public static function translations_table() {
		global $wpdb;
		return $wpdb->prefix . 'smcstylus_wptm_tab_translations';
	}

	/** @var array<int,array<string,mixed>>|null Active tabs with their translations, read once per request. */
	private static $frontend_cache = null;

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$tabs = self::tabs_table();
		$translations = self::translations_table();

		dbDelta( "CREATE TABLE {$tabs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			slug VARCHAR(120) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			sort_order INT NOT NULL DEFAULT 10,
			render_mode VARCHAR(30) NOT NULL DEFAULT 'content',
			builtin_key VARCHAR(80) NOT NULL DEFAULT '',
			template_file VARCHAR(255) NOT NULL DEFAULT '',
			icon_class VARCHAR(120) NOT NULL DEFAULT '',
			widget_area VARCHAR(120) NOT NULL DEFAULT '',
			conditions_json LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug),
			KEY status_order (status, sort_order)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$translations} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			tab_id BIGINT UNSIGNED NOT NULL,
			language_code VARCHAR(20) NOT NULL,
			title VARCHAR(255) NOT NULL DEFAULT '',
			content LONGTEXT NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY tab_language (tab_id, language_code),
			KEY language_code (language_code)
		) {$charset};" );

		// Never record success for tables that do not exist (no CREATE privilege, a failed query): the next
		// request tries again instead of running with a broken install.
		$missing = $tabs !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $tabs ) ) )
			|| $translations !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $translations ) ) );
		if ( $missing ) {
			return false;
		}

		// The starter tabs are created once. A tab the administrator deleted must not come back at the next
		// activation or database upgrade, and a site that already has tabs is never seeded.
		if ( ! get_option( 'smcstylus_wptm_seeded' ) ) {
			$existing = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $tabs ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( 0 === $existing ) {
				self::seed_defaults();
			}
			update_option( 'smcstylus_wptm_seeded', 1, true );
		}
		// Autoloaded: maybe_upgrade() reads it on every request.
		update_option( 'smcstylus_wptm_db_version', SMCSTYLUS_WPTM_DB_VERSION, true );
		return true;
	}

	public static function maybe_upgrade() {
		$installed = (string) get_option( 'smcstylus_wptm_db_version', '0' );
		if ( version_compare( $installed, SMCSTYLUS_WPTM_DB_VERSION, '<' ) && self::install() ) {
			self::migrate_120( $installed );
			update_option( 'smcstylus_wptm_db_version', SMCSTYLUS_WPTM_DB_VERSION, true );
		}
	}

	private static function migrate_120( $installed ) {
		if ( version_compare( $installed, '1.2.0', '>=' ) ) {
			return;
		}
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::tabs_table() . ' SET render_mode = %s, builtin_key = %s, template_file = %s WHERE slug = %s AND render_mode = %s AND builtin_key = %s AND template_file = %s',
				'template', '', 'smc-product-tab-technical-specifications.php', 'technical-specifications', 'builtin', 'additional_information', ''
			)
		);
		$seed_icons = array(
			'description' => 'bi bi-file-text',
			'technical-specifications' => 'bi bi-list-check',
			'user-guide' => 'bi bi-book',
			'product-information-request' => 'bi bi-envelope',
			'brick-calculator' => 'bi bi-calculator',
		);
		foreach ( $seed_icons as $slug => $icon ) {
			$wpdb->query(
				$wpdb->prepare(
					'UPDATE ' . self::tabs_table() . ' SET icon_class = %s WHERE slug = %s AND icon_class = %s',
					'', $slug, $icon
				)
			);
		}
	}

	private static function seed_defaults() {
		$defaults = array(
			array(
				'slug' => 'description', 'sort_order' => 10, 'render_mode' => 'builtin', 'builtin_key' => 'description', 'icon_class' => '',
				'translations' => array( 'en' => array( 'title' => 'Description', 'content' => '' ), 'ro' => array( 'title' => 'Descriere', 'content' => '' ) ),
			),
			array(
				'slug' => 'technical-specifications', 'sort_order' => 20, 'render_mode' => 'template', 'template_file' => 'smc-product-tab-technical-specifications.php', 'builtin_key' => '', 'icon_class' => '',
				'translations' => array( 'en' => array( 'title' => 'Technical Specifications', 'content' => '' ), 'ro' => array( 'title' => 'Specificații tehnice', 'content' => '' ) ),
			),
			array(
				'slug' => 'user-guide', 'sort_order' => 30, 'render_mode' => 'template', 'template_file' => 'smc-product-tab-user-guide.php', 'builtin_key' => '', 'icon_class' => '',
				'translations' => array( 'en' => array( 'title' => 'User Guide', 'content' => '' ), 'ro' => array( 'title' => 'Ghid de utilizare', 'content' => '' ) ),
			),
			array(
				'slug' => 'product-information-request', 'sort_order' => 40, 'render_mode' => 'template', 'template_file' => 'smc-product-tab-product-information-request.php', 'builtin_key' => '', 'icon_class' => '',
				'translations' => array(
					'en' => array( 'title' => 'Product information request', 'content' => '' ),
					'ro' => array( 'title' => 'Solicitare informații produs', 'content' => '' ),
				),
			),
			array(
				'slug' => 'brick-calculator', 'sort_order' => 50, 'render_mode' => 'template', 'builtin_key' => '', 'icon_class' => '',
				'template_file' => 'smc-product-tab-calculator.php',
				'conditions' => array(
					'match' => 'all',
					'rules' => array(
						array( 'field' => 'language', 'operator' => 'equals', 'value' => 'ro' ),
						array( 'field' => 'product_tag', 'operator' => 'includes', 'value' => 'caramida' ),
					),
				),
				'translations' => array( 'en' => array( 'title' => 'Brick Calculator', 'content' => '' ), 'ro' => array( 'title' => 'Calculator necesar cărămizi', 'content' => '' ) ),
			),
		);

		foreach ( $defaults as $default ) {
			$existing = self::get_tab_by_slug( $default['slug'] );
			if ( $existing ) {
				continue;
			}

			$default['conditions'] = isset( $default['conditions'] ) ? $default['conditions'] : array( 'match' => 'all', 'rules' => array() );
			$id = self::insert_tab( $default );
			if ( ! $id ) {
				continue;
			}
			foreach ( $default['translations'] as $language => $translation ) {
				self::save_translation( $id, $language, $translation['title'], $translation['content'] );
			}
		}
	}

	public static function get_tabs( $active_only = false ) {
		global $wpdb;
		$table = self::tabs_table();
		$sql = "SELECT * FROM {$table}";
		if ( $active_only ) {
			$sql .= " WHERE status = 'active'";
		}
		$sql .= ' ORDER BY sort_order ASC, id ASC';
		return (array) $wpdb->get_results( $sql, ARRAY_A );
	}

	/**
	 * Fetch active tabs and all localized fields in one query for the frontend.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_frontend_tabs() {
		global $wpdb;
		if ( null !== self::$frontend_cache ) {
			return self::$frontend_cache;
		}
		$sql = 'SELECT t.*, tr.language_code, tr.title AS translation_title, tr.content AS translation_content
			FROM ' . self::tabs_table() . ' t
			LEFT JOIN ' . self::translations_table() . ' tr ON tr.tab_id = t.id
			WHERE t.status = %s
			ORDER BY t.sort_order ASC, t.id ASC, tr.language_code ASC';
		$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, 'active' ), ARRAY_A );
		$tabs = array();
		foreach ( $rows as $row ) {
			$id = (int) $row['id'];
			if ( ! isset( $tabs[ $id ] ) ) {
				$tabs[ $id ] = array(
					'id' => $id,
					'slug' => $row['slug'],
					'status' => $row['status'],
					'sort_order' => (int) $row['sort_order'],
					'render_mode' => $row['render_mode'],
					'builtin_key' => $row['builtin_key'],
					'template_file' => $row['template_file'],
					'icon_class' => $row['icon_class'],
					'widget_area' => $row['widget_area'],
					'conditions' => json_decode( (string) $row['conditions_json'], true ),
					'translations' => array(),
				);
			}
			if ( ! empty( $row['language_code'] ) ) {
				$tabs[ $id ]['translations'][ $row['language_code'] ] = array(
					'title' => $row['translation_title'],
					'content' => $row['translation_content'],
				);
			}
		}
		foreach ( $tabs as &$tab ) {
			if ( ! is_array( $tab['conditions'] ) ) {
				$tab['conditions'] = array( 'match' => 'all', 'rules' => array() );
			}
		}
		unset( $tab );
		self::$frontend_cache = array_values( $tabs );
		return self::$frontend_cache;
	}

	/** Forget the per-request tab list after a write. */
	public static function flush_cache() {
		self::$frontend_cache = null;
	}

	public static function get_tab( $id ) {
		global $wpdb;
		$tab = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::tabs_table() . ' WHERE id = %d', absint( $id ) ), ARRAY_A );
		if ( ! $tab ) {
			return null;
		}
		$tab['translations'] = self::get_translations( $tab['id'] );
		$tab['conditions'] = json_decode( (string) $tab['conditions_json'], true );
		if ( ! is_array( $tab['conditions'] ) ) {
			$tab['conditions'] = array( 'match' => 'all', 'rules' => array() );
		}
		return $tab;
	}

	public static function get_tab_by_slug( $slug ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::tabs_table() . ' WHERE slug = %s', sanitize_key( $slug ) ) );
		return $id ? self::get_tab( $id ) : null;
	}

	public static function get_translations( $tab_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT language_code, title, content FROM ' . self::translations_table() . ' WHERE tab_id = %d', absint( $tab_id ) ), ARRAY_A );
		$out = array();
		foreach ( $rows as $row ) {
			$out[ $row['language_code'] ] = array( 'title' => $row['title'], 'content' => $row['content'] );
		}
		return $out;
	}

	public static function insert_tab( $data ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$status = isset( $data['status'] ) && in_array( $data['status'], array( 'active', 'inactive' ), true ) ? $data['status'] : 'active';
		$render_mode = isset( $data['render_mode'] ) ? sanitize_key( $data['render_mode'] ) : 'content';
		$ok = $wpdb->insert(
			self::tabs_table(),
			array(
				'slug' => sanitize_key( $data['slug'] ),
				'status' => $status,
				'sort_order' => absint( $data['sort_order'] ?? 10 ),
				'render_mode' => $render_mode,
				'builtin_key' => sanitize_key( $data['builtin_key'] ?? '' ),
				'template_file' => sanitize_file_name( $data['template_file'] ?? '' ),
				'icon_class' => self::sanitize_icon_class( $data['icon_class'] ?? '' ),
				'widget_area' => sanitize_key( $data['widget_area'] ?? '' ),
				'conditions_json' => wp_json_encode( $data['conditions'] ?? array( 'match' => 'all', 'rules' => array() ) ),
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		self::flush_cache();
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function update_tab( $id, $data ) {
		global $wpdb;
		$result = $wpdb->update(
			self::tabs_table(),
			array(
				'slug' => sanitize_key( $data['slug'] ),
				'status' => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
				'sort_order' => absint( $data['sort_order'] ?? 10 ),
				'render_mode' => sanitize_key( $data['render_mode'] ?? 'content' ),
				'builtin_key' => sanitize_key( $data['builtin_key'] ?? '' ),
				'template_file' => sanitize_file_name( $data['template_file'] ?? '' ),
				'icon_class' => self::sanitize_icon_class( $data['icon_class'] ?? '' ),
				'widget_area' => sanitize_key( $data['widget_area'] ?? '' ),
				'conditions_json' => wp_json_encode( $data['conditions'] ?? array( 'match' => 'all', 'rules' => array() ) ),
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => absint( $id ) ),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
		self::flush_cache();
		// Zero changed rows is fine (nothing differed), but the tab must exist.
		return false !== $result && ( $result > 0 || null !== $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::tabs_table() . ' WHERE id = %d', absint( $id ) ) ) );
	}

	private static function sanitize_icon_class( $icon_class ) {
		$icon_class = preg_replace( '/[^A-Za-z0-9 _-]/', '', (string) $icon_class );
		return trim( preg_replace( '/\s+/', ' ', $icon_class ) );
	}

	public static function save_translation( $tab_id, $language, $title, $content ) {
		global $wpdb;
		$table = self::translations_table();
		$language = sanitize_key( $language );
		$title = sanitize_text_field( $title );
		$content = wp_kses_post( $content );
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE tab_id = %d AND language_code = %s", absint( $tab_id ), $language ) );
		$data = array( 'title' => $title, 'content' => $content );
		self::flush_cache();
		if ( $existing ) {
			return false !== $wpdb->update( $table, $data, array( 'id' => absint( $existing ) ), array( '%s', '%s' ), array( '%d' ) );
		}
		return false !== $wpdb->insert( $table, array_merge( array( 'tab_id' => absint( $tab_id ), 'language_code' => $language ), $data ), array( '%d', '%s', '%s', '%s' ) );
	}

	public static function delete_tab( $id ) {
		global $wpdb;
		self::flush_cache();
		$wpdb->delete( self::translations_table(), array( 'tab_id' => absint( $id ) ), array( '%d' ) );
		return false !== $wpdb->delete( self::tabs_table(), array( 'id' => absint( $id ) ), array( '%d' ) );
	}
}
