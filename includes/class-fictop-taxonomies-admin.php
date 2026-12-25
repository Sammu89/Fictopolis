<?php
/**
 * Taxonomies Admin Interface
 *
 * Provides the admin UI for managing fanfiction taxonomies including built-in
 * (Genre, Status) and custom admin-created taxonomies.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Taxonomies_Admin
 *
 * Manages the admin interface for taxonomy management including custom taxonomies.
 *
 * @since 1.0.0
 */
class Fictop_Taxonomies_Admin {

	/**
	 * Maximum number of custom taxonomies allowed
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const MAX_CUSTOM_TAXONOMIES = 10;

	/**
	 * Initialize admin hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Handle form submissions
		add_action( 'admin_post_fictop_save_taxonomy_settings', array( __CLASS__, 'save_taxonomy_settings' ) );

		// Status taxonomy protection
		add_action( 'admin_init', array( __CLASS__, 'block_required_status_term_deletion' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_status_taxonomy_notices' ) );
		add_action( 'wp_ajax_fictop_rebuild_status_terms', array( __CLASS__, 'ajax_rebuild_status_terms' ) );
	}

	/**
	 * Render taxonomies management page with tabs
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Added tabbed interface: General, Genres, Status, Warnings, Fandoms.
	 * @return void
	 */
	public static function render() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Get current tab with validation
		$allowed_tabs = array( 'general', 'genres', 'status', 'warnings', 'fandoms', 'languages' );
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';

		// Check for custom taxonomy tabs (custom-{slug})
		$is_custom_tab = false;
		if ( class_exists( 'Fictop_Custom_Taxonomies_Admin' ) && Fictop_Custom_Taxonomies_Admin::is_custom_taxonomy_tab( $current_tab ) ) {
			$is_custom_tab = true;
		} elseif ( ! in_array( $current_tab, $allowed_tabs, true ) ) {
			$current_tab = 'general';
		}

		// Display notices
		self::display_notices();

		// Check if fandoms is enabled
		$enable_fandoms = Fictop_Settings::get_setting( 'enable_fandom_classification', false );

		// Check if languages is enabled
		$enable_languages = Fictop_Settings::get_setting( 'enable_language_classification', false );

		// Check if warnings/tags are enabled
		$enable_warnings = Fictop_Settings::get_setting( 'enable_warnings', true );
		$enable_tags     = Fictop_Settings::get_setting( 'enable_tags', true );

		// Get custom taxonomy tabs
		$custom_taxonomy_tabs = array();
		if ( class_exists( 'Fictop_Custom_Taxonomies_Admin' ) ) {
			$custom_taxonomy_tabs = Fictop_Custom_Taxonomies_Admin::get_custom_taxonomy_tabs();
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=fictopolis-taxonomies&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'General', 'fictopolis' ); ?>
				</a>
				<a href="?page=fictopolis-taxonomies&tab=genres" class="nav-tab <?php echo $current_tab === 'genres' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Genres', 'fictopolis' ); ?>
				</a>
				<a href="?page=fictopolis-taxonomies&tab=status" class="nav-tab <?php echo $current_tab === 'status' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Status', 'fictopolis' ); ?>
				</a>
				<?php if ( $enable_warnings ) : ?>
					<a href="?page=fictopolis-taxonomies&tab=warnings" class="nav-tab <?php echo $current_tab === 'warnings' ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Warnings', 'fictopolis' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $enable_fandoms ) : ?>
					<a href="?page=fictopolis-taxonomies&tab=fandoms" class="nav-tab <?php echo $current_tab === 'fandoms' ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Fandoms', 'fictopolis' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $enable_languages ) : ?>
					<a href="?page=fictopolis-taxonomies&tab=languages" class="nav-tab <?php echo $current_tab === 'languages' ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Languages', 'fictopolis' ); ?>
					</a>
				<?php endif; ?>

				<?php foreach ( $custom_taxonomy_tabs as $tab_slug => $tab_name ) : ?>
					<a href="?page=fictopolis-taxonomies&tab=<?php echo esc_attr( $tab_slug ); ?>" class="nav-tab <?php echo $current_tab === $tab_slug ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $tab_name ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="tab-content">
				<?php
				if ( $is_custom_tab ) {
					// Render custom taxonomy terms page
					$taxonomy_slug = Fictop_Custom_Taxonomies_Admin::get_taxonomy_slug_from_tab( $current_tab );
					Fictop_Custom_Taxonomies_Admin::render_terms_page( $taxonomy_slug );
				} else {
					switch ( $current_tab ) {
						case 'genres':
							self::render_genres_tab();
							break;
						case 'status':
							self::render_status_tab();
							break;
						case 'warnings':
							if ( $enable_warnings && class_exists( 'Fictop_Warnings_Admin' ) ) {
								Fictop_Warnings_Admin::render();
							} else {
								self::render_warnings_placeholder();
							}
							break;
						case 'fandoms':
							if ( $enable_fandoms && class_exists( 'Fictop_Fandoms_Admin' ) ) {
								Fictop_Fandoms_Admin::render();
							} else {
								self::render_fandoms_placeholder();
							}
							break;
						case 'languages':
							if ( $enable_languages && class_exists( 'Fictop_Languages_Admin' ) ) {
								Fictop_Languages_Admin::render();
							} else {
								self::render_languages_placeholder();
							}
							break;

						case 'general':
						default:
							self::render_general_tab();
							break;
					}
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render General tab content
	 *
	 * Contains feature toggles and custom taxonomy management.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_general_tab() {


		$enable_fandoms  = Fictop_Settings::get_setting( 'enable_fandom_classification', false );
		$enable_languages = Fictop_Settings::get_setting( 'enable_language_classification', false );
		$enable_warnings = Fictop_Settings::get_setting( 'enable_warnings', true );
		$allow_sexual = Fictop_Settings::get_setting( 'allow_sexual_content', true );
		$allow_pornographic = Fictop_Settings::get_setting( 'allow_pornographic_content', false );
		$enable_story_age_confirmation = Fictop_Settings::get_setting( 'enable_story_age_confirmation', false );
		$story_age_confirmation_minimum = absint( Fictop_Settings::get_setting( 'story_age_confirmation_minimum', 18 ) );
		$story_age_confirmation_minimum = min( 18, max( 1, $story_age_confirmation_minimum ) );

		?>
		<!-- Feature Toggles -->
		<div class="fictop-taxonomies-settings">
			<h2><?php esc_html_e( 'Taxonomy choices', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Enable or disable taxonomy features for your fanfiction site.', 'fictopolis' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_save_taxonomy_settings">
				<?php wp_nonce_field( 'fictop_save_taxonomy_settings', 'fictop_save_taxonomy_settings_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Warnings & Age Classification', 'fictopolis' ); ?></th>
							<td>
								<label>
									<input type="checkbox" id="fictop-enable-warnings" name="enable_warnings" value="1" <?php checked( $enable_warnings, true ); ?>>
									<?php esc_html_e( 'Enable warnings and age classification', 'fictopolis' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Enable content warnings and derived age ratings.', 'fictopolis' ); ?></p>
							</td>
						</tr>
						<tr id="fictop-content-permission-row" style="<?php echo $enable_warnings ? '' : 'display:none;'; ?>">
							<th scope="row"></th>
							<td style="padding-left: 24px;">
								<label style="display: block; margin-bottom: 8px;">
									<input type="checkbox" id="fictop-allow-sexual-content" name="allow_sexual_content" value="1" <?php checked( $allow_sexual || $allow_pornographic ); ?> <?php disabled( $allow_pornographic ); ?>>
									<?php esc_html_e( 'Allow sexual content', 'fictopolis' ); ?>
								</label>
								<label style="display: block; margin-bottom: 8px;">
									<input type="checkbox" id="fictop-allow-pornographic-content" name="allow_pornographic_content" value="1" <?php checked( $allow_pornographic ); ?>>
									<?php esc_html_e( 'Allow pornographic content', 'fictopolis' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Authors can choose the warnings about this content only when it is allowed.', 'fictopolis' ); ?></p>
							</td>
						</tr>
						<tr id="fictop-story-age-confirmation-row" style="<?php echo $enable_warnings ? '' : 'display:none;'; ?>">
							<th scope="row"></th>
							<td style="padding-left: 24px;">
								<label for="fictop-enable-story-age-confirmation">
									<input type="checkbox" id="fictop-enable-story-age-confirmation" name="enable_story_age_confirmation" value="1" <?php checked( $enable_story_age_confirmation, true ); ?>>
									<?php esc_html_e( 'Ask the reader for age confirmation before showing the story', 'fictopolis' ); ?>
								</label>
								<div style="margin-top: 10px;">
									<label for="fictop-story-age-confirmation-minimum" style="display: inline-flex; align-items: center; gap: 8px;">
										<span><?php esc_html_e( 'Prompt when the story age rating is at or above', 'fictopolis' ); ?></span>
										<input type="number" id="fictop-story-age-confirmation-minimum" name="story_age_confirmation_minimum" value="<?php echo esc_attr( $story_age_confirmation_minimum ); ?>" min="1" max="18" style="width: 80px;">
									</label>
								</div>
								<p class="description"><?php esc_html_e( 'Example: set this to 16 to require confirmation for 16+ and 18+ stories.', 'fictopolis' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Fandom Classification', 'fictopolis' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="enable_fandom_classification" value="1" <?php checked( $enable_fandoms, true ); ?>>
									<?php esc_html_e( 'Enable fandom classification', 'fictopolis' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Enable the fandom classification system.', 'fictopolis' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Language', 'fictopolis' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="enable_language_classification" value="1" <?php checked( $enable_languages, true ); ?>>
									<?php esc_html_e( 'Enable language choice', 'fictopolis' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Enable the language system for stories. Authors can select the language their story is written in.', 'fictopolis' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<?php submit_button( __( 'Save Settings', 'fictopolis' ), 'primary', 'submit', false ); ?>
				</p>
			</form>
		</div>
		<?php
		fictop_enqueue_script( 'admin/taxonomy-settings', array( 'jquery' ) );
		if ( class_exists( 'Fictop_Custom_Taxonomies_Admin' ) ) {
			Fictop_Custom_Taxonomies_Admin::display_notices();
			
			if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
				return;
			}

			if ( ! Fictop_Custom_Taxonomies::tables_ready() ) {
				?>
				<div class="notice error-message">
					<p><?php esc_html_e( 'Custom taxonomy tables are missing. Please re-activate the plugin to create database tables.', 'fictopolis' ); ?></p>
				</div>
				<?php
				return;
			}
	
			$taxonomies = Fictop_Custom_Taxonomies::get_all_taxonomies();
			?>
			<div class="wrap">
				<h2><?php esc_html_e( 'Custom Taxonomies', 'fictopolis' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Create your own custom taxonomies for classifying stories. Each taxonomy creates a new tab for managing its terms.', 'fictopolis' ); ?></p>
	
				<!-- Create Taxonomy -->
				<div class="fictop-custom-taxonomy-create">
					<h3><?php esc_html_e( 'Create New Taxonomy', 'fictopolis' ); ?></h3>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-form-inline">
						<input type="hidden" name="action" value="fictop_create_custom_taxonomy">
						<?php wp_nonce_field( 'fictop_create_custom_taxonomy', 'fictop_create_custom_taxonomy_nonce' ); ?>
	
						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="taxonomy_name"><?php esc_html_e( 'Name', 'fictopolis' ); ?></label>
								</th>
								<td>
									<input type="text" id="taxonomy_name" name="taxonomy_name" class="regular-text" required>
									<p class="description"><?php esc_html_e( 'The display name for this taxonomy (e.g., "Characters", "Pairings").', 'fictopolis' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="taxonomy_selection_type"><?php esc_html_e( 'Selection Type', 'fictopolis' ); ?></label>
								</th>
								<td>
									<select id="taxonomy_selection_type" name="taxonomy_selection_type">
										<option value="single"><?php esc_html_e( 'Single choice', 'fictopolis' ); ?></option>
										<option value="multi"><?php esc_html_e( 'Multiple Choice', 'fictopolis' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( 'Single: user selects one term. Multiple: user can select many terms.', 'fictopolis' ); ?></p>
								</td>
							</tr>
							<tr id="taxonomy_display_format_row" style="display: none;">
								<th scope="row">
									<label for="taxonomy_display_format"><?php esc_html_e( 'Display on story form as', 'fictopolis' ); ?></label>
								</th>
								<td>
									<select id="taxonomy_display_format" name="taxonomy_display_format">
										<option value="grid"><?php esc_html_e( 'Checkbox Grid', 'fictopolis' ); ?></option>
										<option value="dropdown"><?php esc_html_e( 'Dropdown Multi-Select', 'fictopolis' ); ?></option>
										<option value="search"><?php esc_html_e( 'Searchable Field', 'fictopolis' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( 'Grid: shows all options as checkboxes (best for small lists). Dropdown: collapsible list with checkboxes (best for medium lists). Searchable: type-ahead search field (best for large lists).', 'fictopolis' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<?php esc_html_e( 'Make searchable', 'fictopolis' ); ?>
								</th>
								<td>
									<label>
										<input type="checkbox" name="taxonomy_is_searchable" value="1" checked>
										<?php esc_html_e( 'Include in search filters and story display', 'fictopolis' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'When enabled, this taxonomy appears in the search bar filters and on the story page. When disabled, it acts like a private tag that does not influence search or story display.', 'fictopolis' ); ?></p>
								</td>
							</tr>
						</table>
	
						<p class="submit">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Create Taxonomy', 'fictopolis' ); ?></button>
						</p>
					</form>
				</div>
	
				<?php if ( ! empty( $taxonomies ) ) : ?>
					<!-- Existing Taxonomies -->
					<div class="fictop-custom-taxonomies-list">
						<h3><?php esc_html_e( 'Existing Custom Taxonomies', 'fictopolis' ); ?></h3>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'fictopolis' ); ?></th>
									<th scope="col" class="manage-column column-type"><?php esc_html_e( 'Type', 'fictopolis' ); ?></th>
									<th scope="col" class="manage-column column-shortcode"><?php esc_html_e( 'Shortcode', 'fictopolis' ); ?></th>
									<th scope="col" class="manage-column column-stats"><?php esc_html_e( 'Stats', 'fictopolis' ); ?></th>
									<th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
									<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $taxonomies as $taxonomy ) : ?>
									<?php
									$stats      = Fictop_Custom_Taxonomies::get_taxonomy_stats( $taxonomy['id'] );
									$is_active  = ! empty( $taxonomy['is_active'] );
									$tab_link   = admin_url( 'admin.php?page=fictopolis-taxonomies&tab=custom-' . $taxonomy['slug'] );
									$edit_nonce = wp_create_nonce( 'fictop_update_custom_taxonomy_' . $taxonomy['id'] );
									?>
									<tr class="is-expanded">
										<td class="column-name column-primary">
											<strong><a href="<?php echo esc_url( $tab_link ); ?>"><?php echo esc_html( $taxonomy['name'] ); ?></a></strong>
										</td>
										<td class="column-type" data-colname="<?php esc_attr_e( 'Type', 'fictopolis' ); ?>">
											<?php
											if ( 'multi' === $taxonomy['selection_type'] ) {
												$format_labels = array(
													'grid'     => __( 'Grid', 'fictopolis' ),
													'dropdown' => __( 'Dropdown', 'fictopolis' ),
													'search'   => __( 'Searchable', 'fictopolis' ),
												);
												$df = isset( $taxonomy['display_format'] ) ? $taxonomy['display_format'] : 'grid';
												$df_label = isset( $format_labels[ $df ] ) ? $format_labels[ $df ] : $format_labels['grid'];
												printf(
													/* translators: %s: display format (Grid, Dropdown, Searchable) */
													esc_html__( 'Multiple (%s)', 'fictopolis' ),
													esc_html( $df_label )
												);
											} else {
												esc_html_e( 'Single', 'fictopolis' );
											}
											?>
										</td>
										<td class="column-shortcode" data-colname="<?php esc_attr_e( 'Shortcode', 'fictopolis' ); ?>">
											<code>[story-<?php echo esc_html( $taxonomy['slug'] ); ?>]</code>
										</td>
										<td class="column-stats" data-colname="<?php esc_attr_e( 'Stats', 'fictopolis' ); ?>">
											<?php
											printf(
												/* translators: 1: term count, 2: story count */
												esc_html__( '%1$d terms, %2$d stories', 'fictopolis' ),
												absint( $stats['term_count'] ),
												absint( $stats['story_count'] )
											);
											?>
										</td>
										<td class="column-status" data-colname="<?php esc_attr_e( 'Status', 'fictopolis' ); ?>">
											<?php if ( $is_active ) : ?>
												<span class="fictop-badge fictop-badge--status is-success fictop-status-active" data-badge-type="status" data-badge-scope="admin-taxonomy-status" data-status="active"><?php esc_html_e( 'Active', 'fictopolis' ); ?></span>
											<?php else : ?>
												<span class="fictop-badge fictop-badge--status is-muted fictop-status-inactive" data-badge-type="status" data-badge-scope="admin-taxonomy-status" data-status="inactive"><?php esc_html_e( 'Inactive', 'fictopolis' ); ?></span>
											<?php endif; ?>
										</td>
										<td class="column-actions" data-colname="<?php esc_attr_e( 'Actions', 'fictopolis' ); ?>">
											<a href="<?php echo esc_url( $tab_link ); ?>" class="button button-small">
												<?php esc_html_e( 'Manage Terms', 'fictopolis' ); ?>
											</a>
											<button type="button" class="button button-small fictop-edit-taxonomy-btn"
												data-id="<?php echo esc_attr( $taxonomy['id'] ); ?>"
												data-name="<?php echo esc_attr( $taxonomy['name'] ); ?>"
												data-active="<?php echo $is_active ? '1' : '0'; ?>"
												data-selection-type="<?php echo esc_attr( $taxonomy['selection_type'] ); ?>"
												data-display-format="<?php echo esc_attr( isset( $taxonomy['display_format'] ) ? $taxonomy['display_format'] : 'grid' ); ?>"
												data-searchable="<?php echo ! empty( $taxonomy['is_searchable'] ) ? '1' : '0'; ?>"
												data-nonce="<?php echo esc_attr( $edit_nonce ); ?>"
												data-delete-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_delete_custom_taxonomy' ) ); ?>">
												<?php esc_html_e( 'Edit', 'fictopolis' ); ?>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
	
			<!-- Edit Taxonomy Modal -->
			<div class="fictop-admin-modal" id="fictop-edit-taxonomy-modal" aria-hidden="true">
				<div class="fictop-admin-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Edit Taxonomy', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-edit-taxonomy-form">
						<input type="hidden" name="action" value="fictop_update_custom_taxonomy">
						<input type="hidden" name="taxonomy_id" id="fictop-edit-taxonomy-id" value="">
						<input type="hidden" name="fictop_update_custom_taxonomy_nonce" id="fictop-edit-taxonomy-nonce" value="">
	
						<p>
							<label for="fictop-edit-taxonomy-name"><?php esc_html_e( 'Name', 'fictopolis' ); ?> <span class="required">*</span></label>
							<input type="text" id="fictop-edit-taxonomy-name" name="taxonomy_name" class="regular-text" required>
						</p>

						<p>
							<label for="fictop-edit-taxonomy-selection-type"><?php esc_html_e( 'Selection Type', 'fictopolis' ); ?> <span class="required">*</span></label>
							<select id="fictop-edit-taxonomy-selection-type" name="taxonomy_selection_type" required>
								<option value="single"><?php esc_html_e( 'Single choice', 'fictopolis' ); ?></option>
								<option value="multi"><?php esc_html_e( 'Multiple Choice', 'fictopolis' ); ?></option>
							</select>
						</p>

						<p id="fictop-edit-taxonomy-display-format-row" style="display: none;">
							<label for="fictop-edit-taxonomy-display-format"><?php esc_html_e( 'Display on story form as', 'fictopolis' ); ?></label>
							<select id="fictop-edit-taxonomy-display-format" name="taxonomy_display_format">
								<option value="grid"><?php esc_html_e( 'Checkbox Grid', 'fictopolis' ); ?></option>
								<option value="dropdown"><?php esc_html_e( 'Dropdown Multi-Select', 'fictopolis' ); ?></option>
								<option value="search"><?php esc_html_e( 'Searchable Field', 'fictopolis' ); ?></option>
							</select>
							<span class="description"><?php esc_html_e( 'Grid: checkboxes (small lists). Dropdown: collapsible list (medium lists). Searchable: type-ahead (large lists).', 'fictopolis' ); ?></span>
						</p>

						<p>
							<label>
								<input type="checkbox" name="taxonomy_is_searchable" id="fictop-edit-taxonomy-searchable" value="1">
								<?php esc_html_e( 'Make searchable', 'fictopolis' ); ?>
							</label>
							<span class="description"><?php esc_html_e( 'Show in search filters and on story page.', 'fictopolis' ); ?></span>
						</p>

						<p>
							<label>
								<input type="checkbox" name="taxonomy_is_active" id="fictop-edit-taxonomy-active" value="1">
								<?php esc_html_e( 'Active', 'fictopolis' ); ?>
							</label>
						</p>
	
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button danger fictop-delete-taxonomy-btn"><?php esc_html_e( 'Delete Taxonomy', 'fictopolis' ); ?></button>
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'fictopolis' ); ?></button>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-delete-taxonomy-form" style="display: none;">
						<input type="hidden" name="action" value="fictop_delete_custom_taxonomy">
						<input type="hidden" name="taxonomy_id" id="fictop-delete-taxonomy-id" value="">
						<input type="hidden" name="fictop_delete_custom_taxonomy_nonce" id="fictop-delete-taxonomy-nonce" value="">
					</form>

				</div>
			</div>
		<?php
		fictop_enqueue_script( 'admin/custom-taxonomies', array( 'jquery', 'wp-i18n' ) );
		}
	}

	/**
	 * Render Genres tab content
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_genres_tab() {
		$genres = get_terms(
			array(
				'taxonomy'   => 'fictopolis_genre',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		$genre_count = is_array( $genres ) ? count( $genres ) : 0;

		?>
		<div class="fictop-taxonomy-tab">
			<h2><?php esc_html_e( 'Genres', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Manage story genres for categorizing fanfiction by literary genre.', 'fictopolis' ); ?></p>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Taxonomy Slug', 'fictopolis' ); ?></th>
						<td><code>fictopolis_genre</code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Term Count', 'fictopolis' ); ?></th>
						<td><?php echo esc_html( $genre_count ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Shortcodes', 'fictopolis' ); ?></th>
						<td>
							<code>[story-genres-pills]</code> - <?php esc_html_e( 'Display genre links', 'fictopolis' ); ?>
						</td>
					</tr>
				</tbody>
			</table>

			<p class="submit">
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=fictopolis_genre&post_type=fictopolis_story' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Manage Genre Terms', 'fictopolis' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Block deletion of the four required status terms via admin_init.
	 *
	 * Intercepts the delete action on edit-tags.php before WordPress processes it.
	 * Checks by stored term ID (canonical and rename-safe) with slug as fallback.
	 *
	 * @return void
	 */
	public static function block_required_status_term_deletion() {
		if (
			! is_admin() ||
			! isset( $_GET['action'], $_GET['taxonomy'], $_GET['tag_ID'] ) ||
			'delete' !== $_GET['action'] ||
			'fictopolis_status' !== $_GET['taxonomy']
		) {
			return;
		}

		$term_id      = absint( $_GET['tag_ID'] );
		$map          = get_option( 'fictop_default_status_term_ids', array() );
		$map          = is_array( $map ) ? $map : array();
		$map_ids      = array_map( 'absint', $map );
		$required_slugs = array_keys( Fictop_Taxonomies::get_default_statuses() );

		$term    = get_term( $term_id, 'fictopolis_status' );
		$is_required = in_array( $term_id, $map_ids, true ) ||
			( $term && ! is_wp_error( $term ) && in_array( $term->slug, $required_slugs, true ) );

		if ( ! $is_required ) {
			return;
		}

		// Store error notice and redirect back without deleting.
		$term_name = ( $term && ! is_wp_error( $term ) ) ? $term->name : __( 'this status', 'fictopolis' );
		set_transient( 'fictop_status_delete_blocked_' . get_current_user_id(), $term_name, 60 );
		wp_safe_redirect(
			admin_url( 'edit-tags.php?taxonomy=fictopolis_status&post_type=fictopolis_story' )
		);
		exit;
	}

	/**
	 * Render admin notices on the fictopolis_status taxonomy edit page.
	 *
	 * Shows:
	 * - Informational notice: names can be changed, terms must not be deleted.
	 * - Error notice: if a deletion was blocked (with the term name).
	 * - Error notice: if required terms are currently missing (with a Rebuild button).
	 *
	 * @return void
	 */
	public static function render_status_taxonomy_notices() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-tags' !== $screen->base || 'fictopolis_status' !== $screen->taxonomy ) {
			return;
		}

		// Notice: blocked deletion.
		$blocked_term = get_transient( 'fictop_status_delete_blocked_' . get_current_user_id() );
		if ( $blocked_term ) {
			delete_transient( 'fictop_status_delete_blocked_' . get_current_user_id() );
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Deletion blocked.', 'fictopolis' ),
				sprintf(
					/* translators: %s: status term name */
					esc_html__( '"%s" is a required plugin status and cannot be deleted. You may rename it, but removing it will break the automation system.', 'fictopolis' ),
					esc_html( $blocked_term )
				)
			);
		}

		// Notice: informational — always shown on this screen.
		echo '<div class="notice notice-info"><p>';
		esc_html_e( 'You can rename and re-slug these status terms freely — the plugin tracks them by ID. However, the four required statuses (Ongoing, Finished, On Hiatus, Abandoned) must not be deleted, as they power the story automation system.', 'fictopolis' );
		echo '</p></div>';

		// Notice: missing terms — show rebuild button.
		if ( class_exists( 'Fictop_Taxonomies' ) ) {
			$missing = Fictop_Taxonomies::get_missing_default_status_slugs();
			if ( ! empty( $missing ) ) {
				$missing_names = implode( ', ', array_map( 'esc_html', array_values( $missing ) ) );
				$nonce         = wp_create_nonce( 'fictop_rebuild_status_terms' );
				echo '<div class="notice notice-error"><p>';
				printf(
					/* translators: %s: comma-separated list of missing status slugs */
					esc_html__( 'The following required status terms are missing and must be restored: %s.', 'fictopolis' ),
					'<strong>' . esc_html( $missing_names ) . '</strong>'
				);
				echo '</p><p>';
				printf(
					'<button type="button" class="button button-primary" id="fictop-rebuild-statuses" data-nonce="%s">%s</button>',
					esc_attr( $nonce ),
					esc_html__( 'Rebuild Status Terms', 'fictopolis' )
				);
				echo '</p></div>';
				fictop_enqueue_script( 'admin/rebuild-statuses', array( 'wp-i18n' ) );
			}
		}
	}

	/**
	 * AJAX handler: rebuild missing required status terms.
	 *
	 * @return void
	 */
	public static function ajax_rebuild_status_terms() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'fictopolis' ) ) );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fictop_rebuild_status_terms' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		if ( ! class_exists( 'Fictop_Taxonomies' ) ) {
			wp_send_json_error( array( 'message' => __( 'Taxonomies class not available.', 'fictopolis' ) ) );
		}

		Fictop_Taxonomies::ensure_default_statuses();
		wp_send_json_success( array( 'message' => __( 'Status terms rebuilt successfully.', 'fictopolis' ) ) );
	}

	private static function render_status_tab() {
		$statuses = get_terms(
			array(
				'taxonomy'   => 'fictopolis_status',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		$status_count = is_array( $statuses ) ? count( $statuses ) : 0;

		?>
		<div class="fictop-taxonomy-tab">
			<h2><?php esc_html_e( 'Story Status', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Manage story status options (e.g., In Progress, Complete, On Hiatus).', 'fictopolis' ); ?></p>

			<div class="notice notice-warning inline">
				<p>
					<strong><?php esc_html_e( 'Important:', 'fictopolis' ); ?></strong>
					<?php esc_html_e( 'You are free to rename or re-slug any status term — the plugin tracks them by ID. However, the four required terms (Ongoing, Finished, On Hiatus, Abandoned) must never be deleted, as they drive the story automation system.', 'fictopolis' ); ?>
				</p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Taxonomy Slug', 'fictopolis' ); ?></th>
						<td><code>fictopolis_status</code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Term Count', 'fictopolis' ); ?></th>
						<td><?php echo esc_html( $status_count ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Shortcodes', 'fictopolis' ); ?></th>
						<td>
							<code>[story-status]</code> - <?php esc_html_e( 'Display story status', 'fictopolis' ); ?>
						</td>
					</tr>
				</tbody>
			</table>

			<p class="submit">
				<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=fictopolis_status&post_type=fictopolis_story' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Manage Status Terms', 'fictopolis' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render Warnings placeholder (when Warnings Admin class is not loaded)
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_warnings_placeholder() {
		?>
		<div class="fictop-taxonomy-tab">
			<h2><?php esc_html_e( 'Content Warnings', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Content warnings and age classifications are not enabled.', 'fictopolis' ); ?></p>

			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'Enable warnings in the General tab to manage content warnings.', 'fictopolis' ); ?>
					<a href="?page=fictopolis-taxonomies&tab=general"><?php esc_html_e( 'Go to General tab', 'fictopolis' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Fandoms placeholder (when disabled or not loaded)
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_fandoms_placeholder() {
		?>
		<div class="fictop-taxonomy-tab">
			<h2><?php esc_html_e( 'Fandoms', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Fandom classification is not enabled.', 'fictopolis' ); ?></p>

			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'Enable fandom classification in the General tab to manage fandoms.', 'fictopolis' ); ?>
					<a href="?page=fictopolis-taxonomies&tab=general"><?php esc_html_e( 'Go to General tab', 'fictopolis' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Languages placeholder (when disabled or not loaded)
	 *
	 * @since 1.3.0
	 * @return void
	 */
	private static function render_languages_placeholder() {
		?>
		<div class="fictop-taxonomy-tab">
			<h2><?php esc_html_e( 'Languages', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Language classification is not enabled.', 'fictopolis' ); ?></p>

			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'Enable language classification in the General tab to manage languages.', 'fictopolis' ); ?>
					<a href="?page=fictopolis-taxonomies&tab=general"><?php esc_html_e( 'Go to General tab', 'fictopolis' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Display admin notices
	 *
	 * Shows success or error messages based on URL parameters.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function display_notices() {
		// Success notices
		if ( isset( $_GET['success'] ) ) {
			$success_code = sanitize_text_field( wp_unslash( $_GET['success'] ) );
			$messages = array(
				'taxonomy_added'          => __( 'Custom taxonomy added successfully. Shortcodes have been generated automatically.', 'fictopolis' ),
				'taxonomy_deleted'        => __( 'Custom taxonomy deleted successfully. All terms have been removed from stories.', 'fictopolis' ),
				'fandom_settings_saved'   => __( 'Fandom classification settings saved.', 'fictopolis' ),
				'taxonomy_settings_saved' => __( 'Taxonomy settings saved successfully.', 'fictopolis' ),
				'warning_added'           => __( 'Warning added successfully.', 'fictopolis' ),
				'warning_updated'         => __( 'Warning updated successfully.', 'fictopolis' ),
				'warning_deleted'         => __( 'Warning deleted successfully.', 'fictopolis' ),
			);

			if ( isset( $messages[ $success_code ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $messages[ $success_code ] ); ?></p>
				</div>
				<?php
			}
		}

		// Error notices
		if ( isset( $_GET['error'] ) ) {
			$error_code = sanitize_text_field( wp_unslash( $_GET['error'] ) );
			$messages = array(
				'empty_name'          => __( 'Error: Taxonomy name is required.', 'fictopolis' ),
				'name_too_long'       => __( 'Error: Taxonomy name must be 50 characters or less.', 'fictopolis' ),
				'slug_too_long'       => __( 'Error: Taxonomy slug must be 50 characters or less.', 'fictopolis' ),
				'empty_slug'          => __( 'Error: Taxonomy slug cannot be empty.', 'fictopolis' ),
				'reserved_slug'       => __( 'Error: Taxonomy slug already exists.', 'fictopolis' ),
				'duplicate_slug'      => __( 'Error: Taxonomy slug already exists.', 'fictopolis' ),
				'taxonomy_exists'     => __( 'Error: Taxonomy slug already exists.', 'fictopolis' ),
				'limit_reached'       => sprintf(
					/* translators: %d: Maximum number of custom taxonomies */
					__( 'Error: Maximum %d custom taxonomies allowed.', 'fictopolis' ),
					self::MAX_CUSTOM_TAXONOMIES
				),
				'invalid_slug'        => __( 'Error: Invalid taxonomy slug provided.', 'fictopolis' ),
				'taxonomy_not_found'  => __( 'Error: Custom taxonomy not found.', 'fictopolis' ),
			);

			if ( isset( $messages[ $error_code ] ) ) {
				?>
				<div class="notice error-message is-dismissible">
					<p><?php echo esc_html( $messages[ $error_code ] ); ?></p>
				</div>
				<?php
			}
		}
	}


	/**
	 * Save taxonomy feature settings
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function save_taxonomy_settings() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		if ( ! isset( $_POST['fictop_save_taxonomy_settings_nonce'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_save_taxonomy_settings_nonce'] ) ), 'fictop_save_taxonomy_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		// Save fandom classification setting
		$enable_fandoms = isset( $_POST['enable_fandom_classification'] ) && '1' === $_POST['enable_fandom_classification'];
		Fictop_Settings::update_setting( 'enable_fandom_classification', $enable_fandoms );

		// Save warning settings
		$enable_warnings = isset( $_POST['enable_warnings'] ) && '1' === $_POST['enable_warnings'];
		$enable_story_age_confirmation = $enable_warnings && isset( $_POST['enable_story_age_confirmation'] ) && '1' === $_POST['enable_story_age_confirmation'];
		$story_age_confirmation_minimum = isset( $_POST['story_age_confirmation_minimum'] ) ? absint( wp_unslash( $_POST['story_age_confirmation_minimum'] ) ) : 18;
		$story_age_confirmation_minimum = min( 18, max( 1, $story_age_confirmation_minimum ) );
		Fictop_Settings::update_setting( 'enable_warnings', $enable_warnings );

		// Pornographic content requires sexual content
		$allow_pornographic = isset( $_POST['allow_pornographic_content'] ) && '1' === $_POST['allow_pornographic_content'];
		$allow_sexual       = $allow_pornographic || ( isset( $_POST['allow_sexual_content'] ) && '1' === $_POST['allow_sexual_content'] );
		Fictop_Settings::update_setting( 'allow_sexual_content', $allow_sexual );
		Fictop_Settings::update_setting( 'allow_pornographic_content', $allow_pornographic );

		Fictop_Settings::update_setting( 'enable_story_age_confirmation', $enable_story_age_confirmation );
		Fictop_Settings::update_setting( 'story_age_confirmation_minimum', $story_age_confirmation_minimum );

		// Save language classification setting
		$enable_languages = isset( $_POST['enable_language_classification'] ) && '1' === $_POST['enable_language_classification'];
		Fictop_Settings::update_setting( 'enable_language_classification', $enable_languages );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fictopolis-taxonomies',
					'tab'     => 'general',
					'success' => 'taxonomy_settings_saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
