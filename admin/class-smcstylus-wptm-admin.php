<?php
/**
 * SMCstylus Woo Product Tab Manager – Product Tabs admin UI.
 *
 * @package smcstylus-wptm
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 */

defined( 'ABSPATH' ) || exit;

final class SMCSTYLUS_WPTM_Admin {

	const PAGE = 'smcstylus-wptm';
	const CAPABILITY = 'manage_woocommerce';

	/** @var bool */
	private static $initialized = false;

	public static function init() {
		if ( self::$initialized || ! is_admin() ) {
			return;
		}
		self::$initialized = true;
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_smcstylus_wptm_save_tab', array( __CLASS__, 'save_tab' ) );
		add_action( 'admin_post_smcstylus_wptm_delete_tab', array( __CLASS__, 'delete_tab' ) );
		add_action( 'admin_post_smcstylus_wptm_toggle_tab', array( __CLASS__, 'toggle_tab' ) );
		add_action( 'admin_post_smcstylus_wptm_sort_tabs', array( __CLASS__, 'sort_tabs' ) );
	}

	public static function register_menu() {
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'Product Tabs', 'smcstylus-wptm' ),
			__( 'Product Tabs', 'smcstylus-wptm' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'product_page_' . self::PAGE !== $screen->id ) {
			return;
		}
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'smcstylus-wptm-admin', SMCSTYLUS_WPTM_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), SMCSTYLUS_WPTM_VERSION, true );
		wp_enqueue_style( 'smcstylus-wptm-admin', SMCSTYLUS_WPTM_URL . 'assets/admin.css', array(), SMCSTYLUS_WPTM_VERSION );
	}

	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage product tabs.', 'smcstylus-wptm' ) );
		}
		$id = isset( $_GET['tab_id'] ) ? absint( $_GET['tab_id'] ) : 0;
		if ( ( isset( $_GET['action'] ) && 'edit' === sanitize_key( $_GET['action'] ) ) || $id ) {
			self::render_editor( $id );
			return;
		}
		self::render_list();
	}

	private static function render_list() {
		$tabs = SMCSTYLUS_WPTM_DB::get_tabs();
		$notice = isset( $_GET['wptm_notice'] ) ? sanitize_key( $_GET['wptm_notice'] ) : '';
		?>
		<div class="wrap smcstylus-wptm-admin">
			<div class="smc-wptm-header">
				<div>
					<h1><?php esc_html_e( 'Product Tabs', 'smcstylus-wptm' ); ?></h1>
					<p><?php esc_html_e( 'Manage the tabs displayed on WooCommerce product pages. Drag rows to change their order.', 'smcstylus-wptm' ); ?></p>
				</div>
				<a class="page-title-action" href="<?php echo esc_url( self::editor_url() ); ?>"><?php esc_html_e( 'Add New Tab', 'smcstylus-wptm' ); ?></a>
			</div>
			<?php self::notice( $notice ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smc-wptm-sort-form">
				<input type="hidden" name="action" value="smcstylus_wptm_sort_tabs">
				<?php wp_nonce_field( 'smcstylus_wptm_sort_tabs' ); ?>
				<div class="smc-wptm-card">
					<table class="widefat striped smc-wptm-table">
						<thead><tr><th class="smc-wptm-drag"></th><th><?php esc_html_e( 'Tab', 'smcstylus-wptm' ); ?></th><th><?php esc_html_e( 'Mode', 'smcstylus-wptm' ); ?></th><th><?php esc_html_e( 'Conditions', 'smcstylus-wptm' ); ?></th><th><?php esc_html_e( 'Status', 'smcstylus-wptm' ); ?></th><th><?php esc_html_e( 'Actions', 'smcstylus-wptm' ); ?></th></tr></thead>
						<tbody class="smc-wptm-sortable">
						<?php
						foreach ( $tabs as $tab ) :
							$translations = SMCSTYLUS_WPTM_DB::get_translations( $tab['id'] );
							$title = $translations['en']['title'] ?? $tab['slug'];
							?>
							<tr data-id="<?php echo esc_attr( $tab['id'] ); ?>">
								<td class="smc-wptm-drag"><span class="dashicons dashicons-menu" title="<?php esc_attr_e( 'Drag to reorder', 'smcstylus-wptm' ); ?>"></span><input type="hidden" name="tab_order[]" value="<?php echo esc_attr( $tab['id'] ); ?>"></td>
								<td><?php $display_icon = apply_filters( 'smcstylus_wptm_icon_class', $tab['icon_class'] ?? '', $tab ); ?>
								<?php
								if ( ! empty( $display_icon ) ) :
									?>
									<i class="<?php echo esc_attr( $display_icon ); ?> smc-wptm-tab-icon" aria-hidden="true"></i><?php endif; ?><strong><?php echo esc_html( $title ); ?></strong><br><code><?php echo esc_html( $tab['slug'] ); ?></code></td>
								<td><?php echo esc_html( self::mode_label( $tab['render_mode'] ) ); ?>
								<?php
								if ( $tab['template_file'] ) :
									?>
									<br><code><?php echo esc_html( $tab['template_file'] ); ?></code><?php endif; ?></td>
								<td><?php echo esc_html( self::condition_summary( $tab['conditions_json'] ) ); ?></td>
								<td><span class="smc-wptm-status smc-wptm-status--<?php echo esc_attr( $tab['status'] ); ?>"><?php echo esc_html( 'active' === $tab['status'] ? __( 'Active', 'smcstylus-wptm' ) : __( 'Inactive', 'smcstylus-wptm' ) ); ?></span></td>
								<td class="smc-wptm-actions"><a href="<?php echo esc_url( self::editor_url( $tab['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'smcstylus-wptm' ); ?></a> · <a href="<?php echo esc_url( self::action_url( 'smcstylus_wptm_toggle_tab', $tab['id'] ) ); ?>"><?php echo esc_html( 'active' === $tab['status'] ? __( 'Deactivate', 'smcstylus-wptm' ) : __( 'Activate', 'smcstylus-wptm' ) ); ?></a>
								<?php
								if ( empty( $tab['builtin_key'] ) ) :
									?>
									· <a class="smc-wptm-delete" data-confirm="<?php echo esc_attr__( 'Delete this product tab?', 'smcstylus-wptm' ); ?>" href="<?php echo esc_url( self::action_url( 'smcstylus_wptm_delete_tab', $tab['id'] ) ); ?>"><?php esc_html_e( 'Delete', 'smcstylus-wptm' ); ?></a><?php endif; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Order', 'smcstylus-wptm' ); ?></button></p>
				</div>
			</form>
			<div class="smc-wptm-help"><strong><?php esc_html_e( 'Template contract', 'smcstylus-wptm' ); ?></strong><br><?php esc_html_e( 'Theme templates use the $product, $smc_product_tab, $smc_product_tab_translation and $smc_product_tab_language variables.', 'smcstylus-wptm' ); ?></div>
		</div>
		<?php
	}

	private static function render_editor( $id ) {
		$tab = $id ? SMCSTYLUS_WPTM_DB::get_tab( $id ) : null;
		if ( $id && ! $tab ) {
			wp_die( esc_html__( 'Product tab not found.', 'smcstylus-wptm' ) );
		}
		$tab = $tab ?: array( 'id' => 0, 'slug' => '', 'status' => 'active', 'sort_order' => 60, 'render_mode' => 'content', 'builtin_key' => '', 'template_file' => '', 'icon_class' => '', 'widget_area' => '', 'conditions' => array( 'match' => 'all', 'rules' => array() ), 'translations' => array() );

		// Back from a refused save: show what was typed again, with the reason.
		$notice = isset( $_GET['wptm_notice'] ) ? sanitize_key( $_GET['wptm_notice'] ) : '';
		$draft  = in_array( $notice, array( 'invalid', 'duplicate', 'error' ), true ) ? get_transient( 'smcstylus_wptm_draft_' . get_current_user_id() ) : false;
		if ( is_array( $draft ) && (int) $draft['id'] === (int) $id ) {
			delete_transient( 'smcstylus_wptm_draft_' . get_current_user_id() );
			$tab                 = array_merge( $tab, $draft['data'] );
			$tab['translations'] = $draft['translations'];
		}
		?>
		<div class="wrap smcstylus-wptm-admin smc-wptm-editor">
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=' . self::PAGE ) ); ?>">← <?php esc_html_e( 'Back to Product Tabs', 'smcstylus-wptm' ); ?></a>
			<h1><?php echo esc_html( $id ? __( 'Edit Product Tab', 'smcstylus-wptm' ) : __( 'Add Product Tab', 'smcstylus-wptm' ) ); ?></h1>
			<?php self::notice( $notice ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="smcstylus_wptm_save_tab"><input type="hidden" name="tab_id" value="<?php echo esc_attr( $tab['id'] ); ?>">
				<?php wp_nonce_field( 'smcstylus_wptm_save_tab' ); ?>
				<div class="smc-wptm-grid">
					<div class="smc-wptm-card">
						<h2><?php esc_html_e( 'Tab settings', 'smcstylus-wptm' ); ?></h2>
						<table class="form-table"><tbody>
						<tr><th><label for="smc-wptm-slug"><?php esc_html_e( 'Internal slug', 'smcstylus-wptm' ); ?></label></th><td><input class="regular-text" id="smc-wptm-slug" name="slug" value="<?php echo esc_attr( $tab['slug'] ); ?>" required pattern="[A-Za-z0-9_-]+"><p class="description"><?php esc_html_e( 'Used internally. Use lowercase letters, numbers and hyphens.', 'smcstylus-wptm' ); ?></p></td></tr>
						<tr><th><label for="smc-wptm-order"><?php esc_html_e( 'Order', 'smcstylus-wptm' ); ?></label></th><td><input type="number" min="1" step="1" id="smc-wptm-order" name="sort_order" value="<?php echo esc_attr( $tab['sort_order'] ); ?>"></td></tr>
						<tr><th><label for="smc-wptm-status"><?php esc_html_e( 'Status', 'smcstylus-wptm' ); ?></label></th><td><select id="smc-wptm-status" name="status"><option value="active" <?php selected( $tab['status'], 'active' ); ?>><?php esc_html_e( 'Active', 'smcstylus-wptm' ); ?></option><option value="inactive" <?php selected( $tab['status'], 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'smcstylus-wptm' ); ?></option></select></td></tr>
						<tr><th><label for="smc-wptm-icon"><?php esc_html_e( 'Icon CSS classes', 'smcstylus-wptm' ); ?></label></th><td><input class="regular-text" id="smc-wptm-icon" name="icon_class" value="<?php echo esc_attr( $tab['icon_class'] ?? '' ); ?>" placeholder="bi bi-book" autocomplete="off"><span class="smc-wptm-icon-preview" aria-live="polite"></span><p class="description"><?php esc_html_e( 'Choose any icon from an icon library loaded by the active theme, for example Bootstrap Icons (bi bi-book), Font Awesome (fa-solid fa-book) or Remix Icon (ri-mail-send-line). The preview depends on that library being loaded in admin.', 'smcstylus-wptm' ); ?></p></td></tr>
						<tr><th><label for="smc-wptm-mode"><?php esc_html_e( 'Render mode', 'smcstylus-wptm' ); ?></label></th><td><select id="smc-wptm-mode" name="render_mode"><option value="content" <?php selected( $tab['render_mode'], 'content' ); ?>><?php esc_html_e( 'Text content', 'smcstylus-wptm' ); ?></option><option value="template" <?php selected( $tab['render_mode'], 'template' ); ?>><?php esc_html_e( 'Theme template', 'smcstylus-wptm' ); ?></option><option value="shortcode" <?php selected( $tab['render_mode'], 'shortcode' ); ?>><?php esc_html_e( 'Shortcode', 'smcstylus-wptm' ); ?></option><option value="builtin" <?php selected( $tab['render_mode'], 'builtin' ); ?>><?php esc_html_e( 'WooCommerce built-in', 'smcstylus-wptm' ); ?></option></select><div class="smc-wptm-mode-help"><p class="smc-wptm-help-content"><?php esc_html_e( 'Text: write the tab content separately for every active language.', 'smcstylus-wptm' ); ?></p><p class="smc-wptm-help-template"><?php esc_html_e( 'Theme template: choose a smc-product-tab-*.php file. The template receives the product and current tab data.', 'smcstylus-wptm' ); ?></p><p class="smc-wptm-help-shortcode"><?php esc_html_e( 'Shortcode: enter a shortcode in the language content field, for example a contact form or gallery shortcode.', 'smcstylus-wptm' ); ?></p><p class="smc-wptm-help-builtin"><?php esc_html_e( 'WooCommerce built-in: select one native WooCommerce tab below. No PHP callback is entered here.', 'smcstylus-wptm' ); ?></p></div></td></tr>
						<tr class="smc-wptm-builtin-row"><th><label for="smc-wptm-builtin-key"><?php esc_html_e( 'WooCommerce tab', 'smcstylus-wptm' ); ?></label></th><td><select id="smc-wptm-builtin-key" name="builtin_key"><option value="">— <?php esc_html_e( 'Select a native tab', 'smcstylus-wptm' ); ?> —</option>
						<?php
						foreach ( self::builtin_options() as $key => $label ) :
							?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $tab['builtin_key'], $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Supported native tabs are Description, Additional information and Reviews. Their callbacks remain controlled by WooCommerce.', 'smcstylus-wptm' ); ?></p></td></tr>
						<tr class="smc-wptm-template-row"><th><label for="smc-wptm-template"><?php esc_html_e( 'Template file', 'smcstylus-wptm' ); ?></label></th><td><select id="smc-wptm-template" name="template_file"><option value="">— <?php esc_html_e( 'Select a template', 'smcstylus-wptm' ); ?> —</option>
						<?php
						foreach ( self::template_files() as $file ) :
							?>
							<option value="<?php echo esc_attr( $file ); ?>" <?php selected( $tab['template_file'], $file ); ?>><?php echo esc_html( $file ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Only smc-product-tab-*.php files inside the active theme or this plugin are allowed.', 'smcstylus-wptm' ); ?></p></td></tr>
						<tr class="smc-wptm-widget-row"><th><label for="smc-wptm-widget-area"><?php esc_html_e( 'Widget area (optional)', 'smcstylus-wptm' ); ?></label></th><td><select id="smc-wptm-widget-area" name="widget_area"><option value="">— <?php esc_html_e( 'No widget area', 'smcstylus-wptm' ); ?> —</option>
						<?php
						foreach ( self::widget_areas() as $widget_id => $widget_name ) :
							?>
							<option value="<?php echo esc_attr( $widget_id ); ?>" <?php selected( $tab['widget_area'] ?? '', $widget_id ); ?>><?php echo esc_html( $widget_name ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Appends the active widgets registered in this area by the theme or plugins. This option is used with Text content.', 'smcstylus-wptm' ); ?></p></td></tr>
						</tbody></table>
					</div>
					<div class="smc-wptm-card">
						<h2><?php esc_html_e( 'Display conditions', 'smcstylus-wptm' ); ?></h2>
						<p><?php esc_html_e( 'Leave the rules empty to display the tab whenever it has renderable content.', 'smcstylus-wptm' ); ?></p>
						<p class="description"><?php esc_html_e( 'Attribute rules: write the attribute name for "exists" and "does not exist", or name=text for "contains" (the attribute whose values contain the text).', 'smcstylus-wptm' ); ?></p>
						<select name="conditions_match"><option value="all" <?php selected( $tab['conditions']['match'] ?? 'all', 'all' ); ?>><?php esc_html_e( 'All rules must match', 'smcstylus-wptm' ); ?></option><option value="any" <?php selected( $tab['conditions']['match'] ?? 'all', 'any' ); ?>><?php esc_html_e( 'Any rule may match', 'smcstylus-wptm' ); ?></option></select>
						<div id="smc-wptm-conditions" data-next-index="<?php echo esc_attr( count( $tab['conditions']['rules'] ?? array() ) ); ?>">
							<?php
							foreach ( (array) ( $tab['conditions']['rules'] ?? array() ) as $index => $rule ) :
								self::condition_row( $index, $rule );
endforeach;
							?>
						</div>
						<p><button type="button" class="button" id="smc-wptm-add-condition">+ <?php esc_html_e( 'Add condition', 'smcstylus-wptm' ); ?></button></p>
						<script type="text/template" id="smc-wptm-condition-template"><?php self::condition_row( '__INDEX__', array() ); ?></script>
					</div>
				</div>
				<div class="smc-wptm-card smc-wptm-translations"><h2><?php esc_html_e( 'Localized tab content', 'smcstylus-wptm' ); ?></h2><div class="smc-wptm-language-grid">
				<?php
				foreach ( SMCSTYLUS_WPTM::active_languages() as $language ) :
					$translation = $tab['translations'][ $language ] ?? array( 'title' => '', 'content' => '' );
					?>
					<div class="smc-wptm-language-panel"><h3><?php echo esc_html( strtoupper( $language ) ); ?></h3><p><label><strong><?php esc_html_e( 'Tab title', 'smcstylus-wptm' ); ?></strong><input type="text" name="translations[<?php echo esc_attr( $language ); ?>][title]" value="<?php echo esc_attr( $translation['title'] ); ?>" class="large-text" required></label></p><div class="smc-wptm-content-row"><label><strong><?php esc_html_e( 'Content', 'smcstylus-wptm' ); ?></strong></label><?php wp_editor( $translation['content'], 'smc_wptm_content_' . sanitize_key( $language ), array( 'textarea_name' => 'translations[' . $language . '][content]', 'textarea_rows' => 8, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true, 'tinymce' => true ) ); ?><p class="description smc-wptm-content-help"><?php esc_html_e( 'Use this editor for normal text. WordPress content filters also process compatible theme and plugin shortcodes.', 'smcstylus-wptm' ); ?></p></div><p class="description smc-wptm-external-content-row"><?php esc_html_e( 'This render mode gets its content from WooCommerce or the selected template.', 'smcstylus-wptm' ); ?></p></div>
				<?php endforeach; ?></div></div>
			<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Product Tab', 'smcstylus-wptm' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	private static function condition_row( $index, $rule ) {
		$fields = SMCSTYLUS_WPTM_Conditions::fields();
		$field = isset( $rule['field'] ) ? sanitize_key( $rule['field'] ) : 'language';
		$operator = isset( $rule['operator'] ) ? sanitize_key( $rule['operator'] ) : 'equals';
		$value = isset( $rule['value'] ) ? $rule['value'] : '';
		?>
		<div class="smc-wptm-condition-row"><select name="conditions_rules[<?php echo esc_attr( $index ); ?>][field]" class="smc-wptm-condition-field">
		<?php
		foreach ( $fields as $key => $config ) :
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $field, $key ); ?>><?php echo esc_html( $config['label'] ); ?></option><?php endforeach; ?></select><select name="conditions_rules[<?php echo esc_attr( $index ); ?>][operator]">
			<?php
			foreach ( self::operators() as $key => $label ) :
				?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $operator, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select><input type="text" name="conditions_rules[<?php echo esc_attr( $index ); ?>][value]" value="<?php echo esc_attr( is_array( $value ) ? implode( ', ', $value ) : $value ); ?>" placeholder="<?php esc_attr_e( 'Value, slug or comma-separated list', 'smcstylus-wptm' ); ?>"><button type="button" class="button-link-delete smc-wptm-remove-condition" aria-label="<?php esc_attr_e( 'Remove condition', 'smcstylus-wptm' ); ?>">×</button></div>
		<?php
	}

	public static function save_tab() {
		self::guard();
		$id  = absint( self::post_text( 'tab_id' ) );
		$old = $id ? SMCSTYLUS_WPTM_DB::get_tab( $id ) : null;
		if ( $id && ! $old ) {
			self::redirect( 'missing' ); // Deleted by somebody else while this editor was open.
		}

		$slug = sanitize_key( self::post_text( 'slug' ) );
		$data = array(
			'slug'          => $slug,
			'status'        => in_array( self::post_text( 'status' ), array( 'active', 'inactive' ), true ) ? self::post_text( 'status' ) : 'active',
			'sort_order'    => max( 1, (int) self::post_text( 'sort_order' ) ?: 10 ),
			'render_mode'   => in_array( self::post_text( 'render_mode' ), array( 'content', 'template', 'shortcode', 'builtin' ), true ) ? self::post_text( 'render_mode' ) : 'content',
			'template_file' => self::valid_template( self::post_text( 'template_file' ) ) ? sanitize_file_name( self::post_text( 'template_file' ) ) : '',
			'icon_class'    => self::post_text( 'icon_class' ),
			'widget_area'   => self::valid_widget_area( self::post_text( 'widget_area' ) ) ? sanitize_key( self::post_text( 'widget_area' ) ) : '',
			'builtin_key'   => self::valid_builtin_key( self::post_text( 'builtin_key' ) ) ? sanitize_key( self::post_text( 'builtin_key' ) ) : '',
			'conditions'    => self::clean_conditions( self::post_text( 'conditions_match' ) ?: 'all', is_array( $_POST['conditions_rules'] ?? null ) ? $_POST['conditions_rules'] : array() ),
		);
		if ( 'builtin' === $data['render_mode'] && empty( $data['builtin_key'] ) ) {
			$data['render_mode'] = 'content';
		}
		if ( 'builtin' !== $data['render_mode'] ) {
			$data['builtin_key'] = '';
		}
		if ( 'content' !== $data['render_mode'] ) {
			$data['widget_area'] = '';
		}

		// Cleaned translations of the active languages (kept in the draft too, so a refusal does not lose them).
		$translations = array();
		$posted       = is_array( $_POST['translations'] ?? null ) ? $_POST['translations'] : array();
		foreach ( $posted as $language => $translation ) {
			$language = sanitize_key( $language );
			if ( ! is_array( $translation ) || ! in_array( $language, SMCSTYLUS_WPTM::active_languages(), true ) ) {
				continue;
			}
			$translations[ $language ] = array(
				'title'   => sanitize_text_field( self::text( $translation['title'] ?? '' ) ),
				'content' => wp_kses_post( self::text( $translation['content'] ?? '' ) ),
			);
		}

		if ( '' === $slug ) {
			self::refuse( 'invalid', $id, $data, $translations );
		}
		$duplicate = SMCSTYLUS_WPTM_DB::get_tab_by_slug( $slug );
		if ( $duplicate && (int) $duplicate['id'] !== $id ) {
			self::refuse( 'duplicate', $id, $data, $translations );
		}

		if ( $id ) {
			if ( ! SMCSTYLUS_WPTM_DB::update_tab( $id, $data ) ) {
				self::refuse( 'error', $id, $data, $translations );
			}
		} else {
			$id = SMCSTYLUS_WPTM_DB::insert_tab( $data );
			if ( ! $id ) {
				self::refuse( 'error', 0, $data, $translations );
			}
		}
		foreach ( $translations as $language => $translation ) {
			SMCSTYLUS_WPTM_DB::save_translation( $id, $language, $translation['title'], $translation['content'] );
		}
		self::redirect( 'saved' );
	}

	/** A save that cannot go through returns to the editor with what was typed (kept for a few minutes). */
	private static function refuse( $notice, $id, $data, $translations ) {
		set_transient(
			'smcstylus_wptm_draft_' . get_current_user_id(),
			array(
				'id'           => (int) $id,
				'data'         => $data,
				'translations' => $translations,
			),
			10 * MINUTE_IN_SECONDS
		);
		self::redirect( $notice, self::editor_url( $id ) );
	}

	public static function delete_tab() {
		self::guard();
		$id  = absint( $_GET['tab_id'] ?? 0 );
		$tab = SMCSTYLUS_WPTM_DB::get_tab( $id );
		if ( ! $tab ) {
			self::redirect( 'missing' );
		}
		if ( ! empty( $tab['builtin_key'] ) ) {
			self::redirect( 'protected' );
		}
		self::redirect( SMCSTYLUS_WPTM_DB::delete_tab( $id ) ? 'deleted' : 'error' );
	}

	public static function toggle_tab() {
		self::guard();
		$id  = absint( $_GET['tab_id'] ?? 0 );
		$tab = SMCSTYLUS_WPTM_DB::get_tab( $id );
		if ( ! $tab ) {
			self::redirect( 'missing' );
		}
		$tab['status'] = 'active' === $tab['status'] ? 'inactive' : 'active';
		self::redirect( SMCSTYLUS_WPTM_DB::update_tab( $id, $tab ) ? 'saved' : 'error' );
	}

	public static function sort_tabs() {
		self::guard();
		$order = is_array( $_POST['tab_order'] ?? null ) ? $_POST['tab_order'] : array();
		foreach ( array_values( $order ) as $position => $id ) {
			$tab = SMCSTYLUS_WPTM_DB::get_tab( absint( is_scalar( $id ) ? $id : 0 ) );
			if ( $tab ) {
				$tab['sort_order'] = ( (int) $position + 1 ) * 10;
				SMCSTYLUS_WPTM_DB::update_tab( $tab['id'], $tab );
			}
		}
		self::redirect( 'saved' );
	}

	/** A posted value as an unslashed string; an array or other non-scalar (a crafted request) reads as empty. */
	private static function text( $value ) {
		return is_scalar( $value ) ? (string) wp_unslash( $value ) : '';
	}

	private static function post_text( $key ) {
		return self::text( $_POST[ $key ] ?? '' );
	}

	private static function clean_conditions( $mode, $rules ) {
		$fields = SMCSTYLUS_WPTM_Conditions::fields();
		$out = array( 'match' => 'any' === $mode ? 'any' : 'all', 'rules' => array() );
		foreach ( (array) $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$field = sanitize_key( $rule['field'] ?? '' );
			$operator = sanitize_key( $rule['operator'] ?? 'equals' );
			if ( ! isset( $fields[ $field ] ) || ! in_array( $operator, self::allowed_operators(), true ) || ! in_array( $operator, $fields[ $field ]['operators'], true ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $rule['value'] ?? '' ) );
			if ( '' === $value && ! in_array( $operator, array( 'exists', 'not_exists' ), true ) ) {
				continue;
			}
			$out['rules'][] = array( 'field' => $field, 'operator' => $operator, 'value' => $value );
		}
		return $out;
	}

	private static function guard() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage product tabs.', 'smcstylus-wptm' ) );
		}
		$action = sanitize_key( self::text( $_POST['action'] ?? $_GET['action'] ?? '' ) );
		if ( 'smcstylus_wptm_save_tab' === $action ) {
			check_admin_referer( 'smcstylus_wptm_save_tab' );
		} elseif ( 'smcstylus_wptm_sort_tabs' === $action ) {
			check_admin_referer( 'smcstylus_wptm_sort_tabs' );
		} else {
			// Row actions: the nonce belongs to one tab, so a leaked link cannot act on another.
			check_admin_referer( 'smcstylus_wptm_row_action_' . absint( $_GET['tab_id'] ?? 0 ) );
		}
	}

	private static function redirect( $notice, $base = '' ) {
		$base = '' !== $base ? $base : admin_url( 'edit.php?post_type=product&page=' . self::PAGE );
		$url  = add_query_arg( 'wptm_notice', sanitize_key( $notice ), $base );
		wp_safe_redirect( $url );
		exit;
	}

	private static function editor_url( $id = 0 ) {
		$url = admin_url( 'edit.php?post_type=product&page=' . self::PAGE . '&action=edit' );
		return $id ? add_query_arg( 'tab_id', absint( $id ), $url ) : $url;
	}

	private static function action_url( $action, $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&tab_id=' . absint( $id ) ), 'smcstylus_wptm_row_action_' . absint( $id ) );
	}

	private static function valid_template( $file ) {
		$file = sanitize_file_name( $file );
		return (bool) preg_match( '/\Asmc-product-tab-[a-z0-9-]+\.php\z/', $file ) && in_array( $file, self::template_files(), true );
	}

	private static function template_files() {
		$files = array();
		foreach ( array( get_stylesheet_directory(), get_template_directory(), SMCSTYLUS_WPTM_DIR . 'templates' ) as $root ) {
			$found = glob( trailingslashit( $root ) . 'smc-product-tab-*.php' );
			foreach ( (array) $found as $file ) {
				$base = basename( $file );
				if ( preg_match( '/\Asmc-product-tab-[a-z0-9-]+\.php\z/', $base ) ) {
					$files[ $base ] = $base;
				}
			}
		}
		ksort( $files );
		return array_values( $files );
	}

	private static function widget_areas() {
		global $wp_registered_sidebars;
		$areas = array();
		foreach ( (array) $wp_registered_sidebars as $sidebar ) {
			if ( empty( $sidebar['id'] ) ) {
				continue;
			}
			$areas[ sanitize_key( $sidebar['id'] ) ] = isset( $sidebar['name'] ) ? (string) $sidebar['name'] : sanitize_key( $sidebar['id'] );
		}
		return apply_filters( 'smcstylus_wptm_widget_areas', $areas );
	}

	private static function valid_widget_area( $widget_area ) {
		$widget_area = sanitize_key( $widget_area );
		return '' === $widget_area || array_key_exists( $widget_area, self::widget_areas() );
	}

	private static function mode_label( $mode ) {
		$labels = array( 'content' => __( 'Text content', 'smcstylus-wptm' ), 'template' => __( 'Theme template', 'smcstylus-wptm' ), 'shortcode' => __( 'Shortcode', 'smcstylus-wptm' ), 'builtin' => __( 'WooCommerce built-in', 'smcstylus-wptm' ) );
		return $labels[ $mode ] ?? $mode;
	}

	private static function builtin_options() {
		return array(
			'description'            => __( 'Description', 'smcstylus-wptm' ),
			'additional_information' => __( 'Additional information', 'smcstylus-wptm' ),
			'reviews'                => __( 'Reviews', 'smcstylus-wptm' ),
		);
	}

	private static function valid_builtin_key( $key ) {
		return array_key_exists( sanitize_key( $key ), self::builtin_options() );
	}

	private static function condition_summary( $json ) {
		$conditions = json_decode( (string) $json, true );
		if ( empty( $conditions['rules'] ) ) {
			return __( 'Always', 'smcstylus-wptm' );
		}
		/* translators: 1: number of rules, 2: \"any\" or \"all\" */
		return sprintf( _n( '%1$d rule (%2$s)', '%1$d rules (%2$s)', count( $conditions['rules'] ), 'smcstylus-wptm' ), count( $conditions['rules'] ), 'any' === ( $conditions['match'] ?? 'all' ) ? __( 'any', 'smcstylus-wptm' ) : __( 'all', 'smcstylus-wptm' ) );
	}

	private static function operators() {
		return array( 'equals' => __( 'is', 'smcstylus-wptm' ), 'not_equals' => __( 'is not', 'smcstylus-wptm' ), 'includes' => __( 'is one of / includes', 'smcstylus-wptm' ), 'not_includes' => __( 'does not include', 'smcstylus-wptm' ), 'contains' => __( 'contains', 'smcstylus-wptm' ), 'exists' => __( 'exists', 'smcstylus-wptm' ), 'not_exists' => __( 'does not exist', 'smcstylus-wptm' ) );
	}

	private static function allowed_operators() {
		return array_keys( self::operators() );
	}

	private static function notice( $notice ) {
		$messages = array( 'saved' => array( 'updated', __( 'Product tab saved.', 'smcstylus-wptm' ) ), 'deleted' => array( 'updated', __( 'Product tab deleted.', 'smcstylus-wptm' ) ), 'duplicate' => array( 'error', __( 'That internal slug is already in use.', 'smcstylus-wptm' ) ), 'invalid' => array( 'error', __( 'Please provide a valid internal slug.', 'smcstylus-wptm' ) ), 'error' => array( 'error', __( 'The product tab could not be saved.', 'smcstylus-wptm' ) ), 'missing' => array( 'error', __( 'That product tab no longer exists.', 'smcstylus-wptm' ) ), 'protected' => array( 'error', __( 'Built-in tabs cannot be deleted.', 'smcstylus-wptm' ) ) );
		if ( isset( $messages[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $notice ][0] ), esc_html( $messages[ $notice ][1] ) );
		}
	}
}
