<?php
/**
 * Custom Taxonomies Admin Interface
 *
 * Provides admin UI for managing custom taxonomies and their terms.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.4.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Custom_Taxonomies_Admin
 */
class Fictop_Custom_Taxonomies_Admin {

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function init() {
		// Register action handlers for taxonomies.
		add_action( 'admin_post_fictop_create_custom_taxonomy', array( __CLASS__, 'handle_create_taxonomy' ) );
		add_action( 'admin_post_fictop_update_custom_taxonomy', array( __CLASS__, 'handle_update_taxonomy' ) );
		add_action( 'admin_post_fictop_delete_custom_taxonomy', array( __CLASS__, 'handle_delete_taxonomy' ) );

		// Register action handlers for terms.
		add_action( 'admin_post_fictop_add_custom_term', array( __CLASS__, 'handle_add_term' ) );
		add_action( 'admin_post_fictop_update_custom_term', array( __CLASS__, 'handle_update_term' ) );
		add_action( 'admin_post_fictop_toggle_custom_term', array( __CLASS__, 'handle_toggle_term' ) );
		add_action( 'admin_post_fictop_delete_custom_term', array( __CLASS__, 'handle_delete_term' ) );
		add_action( 'admin_post_fictop_bulk_custom_terms', array( __CLASS__, 'handle_bulk_terms' ) );
	}

	/**
	 * Get allowed tabs including custom taxonomies.
	 *
	 * @since 1.4.0
	 * @return array Array of tab slugs.
	 */
	public static function get_custom_taxonomy_tabs() {
		$taxonomies = Fictop_Custom_Taxonomies::get_all_taxonomies();
		$tabs       = array();

		foreach ( $taxonomies as $taxonomy ) {
			$tabs[ 'custom-' . $taxonomy['slug'] ] = $taxonomy['name'];
		}

		return $tabs;
	}

	/**
	 * Check if a tab is a custom taxonomy tab.
	 *
	 * @since 1.4.0
	 * @param string $tab Tab slug.
	 * @return bool True if custom taxonomy tab.
	 */
	public static function is_custom_taxonomy_tab( $tab ) {
		return 0 === strpos( $tab, 'custom-' );
	}

	/**
	 * Get taxonomy slug from tab.
	 *
	 * @since 1.4.0
	 * @param string $tab Tab slug.
	 * @return string Taxonomy slug.
	 */
	public static function get_taxonomy_slug_from_tab( $tab ) {
		return str_replace( 'custom-', '', $tab );
	}



	/**
	 * Render terms management page for a custom taxonomy.
	 *
	 * @since 1.4.0
	 * @param string $taxonomy_slug Taxonomy slug.
	 * @return void
	 */
	public static function render_terms_page( $taxonomy_slug ) {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( $taxonomy_slug );
		if ( ! $taxonomy ) {
			?>
			<div class="notice error-message">
				<p><?php esc_html_e( 'Taxonomy not found.', 'fictopolis' ); ?></p>
			</div>
			<?php
			return;
		}

		self::display_notices();

		$search        = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$filter_status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

		$terms         = self::get_filtered_terms( $taxonomy['id'], $search, $filter_status );
		$total_count   = self::count_terms( $taxonomy['id'], '', '' );
		$active_count  = self::count_terms( $taxonomy['id'], '', 'active' );
		$inactive_count = self::count_terms( $taxonomy['id'], '', 'inactive' );

		$base_url = admin_url( 'admin.php?page=fictopolis-taxonomies&tab=custom-' . $taxonomy_slug );
		?>
		<div class="wrap">
			<h2><?php echo esc_html( $taxonomy['name'] ); ?></h2>
			<div class="fictop-terms-actions">
				<button type="button"
					class="button button-secondary fictop-edit-taxonomy-btn"
					data-id="<?php echo esc_attr( $taxonomy['id'] ); ?>"
					data-name="<?php echo esc_attr( $taxonomy['name'] ); ?>"
					data-selection-type="<?php echo esc_attr( $taxonomy['selection_type'] ); ?>"
					data-display-format="<?php echo esc_attr( isset( $taxonomy['display_format'] ) ? $taxonomy['display_format'] : 'grid' ); ?>"
					data-searchable="<?php echo ! empty( $taxonomy['is_searchable'] ) ? '1' : '0'; ?>"
					data-active="<?php echo ! empty( $taxonomy['is_active'] ) ? '1' : '0'; ?>"
					data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_update_custom_taxonomy_' . $taxonomy['id'] ) ); ?>">
					<?php esc_html_e( 'Edit Taxonomy', 'fictopolis' ); ?>
				</button>
			</div>
			<p class="description">
				<?php
				printf(
					/* translators: %s: shortcode */
					esc_html__( 'Manage terms for this taxonomy. Use the shortcode %s to display on stories.', 'fictopolis' ),
					'<code>[story-' . esc_html( $taxonomy_slug ) . ']</code>'
				);
				?>
			</p>

			<!-- Actions Bar -->
			<div class="fictop-terms-actions tablenav top">
				<div class="alignleft actions">
					<button type="button" class="button button-primary" id="fictop-add-term-btn">
						<?php esc_html_e( 'Add Term', 'fictopolis' ); ?>
					</button>
				</div>

				<!-- Search -->
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="search-form alignright">
					<input type="hidden" name="page" value="fictopolis-taxonomies">
					<input type="hidden" name="tab" value="custom-<?php echo esc_attr( $taxonomy_slug ); ?>">
					<?php if ( $filter_status ) : ?>
						<input type="hidden" name="status" value="<?php echo esc_attr( $filter_status ); ?>">
					<?php endif; ?>
					<label class="screen-reader-text" for="fictop-term-search"><?php esc_html_e( 'Search terms', 'fictopolis' ); ?></label>
					<input type="search" id="fictop-term-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search terms...', 'fictopolis' ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Search', 'fictopolis' ); ?></button>
				</form>
			</div>

			<!-- Filter Links -->
			<ul class="subsubsub">
				<li class="all">
					<a href="<?php echo esc_url( $base_url ); ?>" <?php echo '' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'All', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $total_count ); ?>)</span>
					</a> |
				</li>
				<li class="active">
					<a href="<?php echo esc_url( $base_url . '&status=active' ); ?>" <?php echo 'active' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'Active', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $active_count ); ?>)</span>
					</a> |
				</li>
				<li class="inactive">
					<a href="<?php echo esc_url( $base_url . '&status=inactive' ); ?>" <?php echo 'inactive' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'Inactive', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $inactive_count ); ?>)</span>
					</a>
				</li>
			</ul>

			<!-- Terms Table -->
			<form id="fictop-terms-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_bulk_custom_terms">
				<input type="hidden" name="taxonomy_id" value="<?php echo esc_attr( $taxonomy['id'] ); ?>">
				<input type="hidden" name="taxonomy_slug" value="<?php echo esc_attr( $taxonomy_slug ); ?>">
				<?php wp_nonce_field( 'fictop_bulk_custom_terms', 'fictop_bulk_custom_terms_nonce' ); ?>

				<div class="tablenav top">
					<div class="alignleft actions bulkactions">
						<label for="bulk-action-selector-top" class="screen-reader-text"><?php esc_html_e( 'Select bulk action', 'fictopolis' ); ?></label>
						<select name="bulk_action" id="bulk-action-selector-top">
							<option value=""><?php esc_html_e( 'Bulk Actions', 'fictopolis' ); ?></option>
							<option value="activate"><?php esc_html_e( 'Activate', 'fictopolis' ); ?></option>
							<option value="deactivate"><?php esc_html_e( 'Deactivate', 'fictopolis' ); ?></option>
							<option value="delete"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></option>
						</select>
						<button type="submit" class="button action"><?php esc_html_e( 'Apply', 'fictopolis' ); ?></button>
					</div>
				</div>

				<table class="wp-list-table widefat fixed striped fictop-terms-table">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column">
								<label class="screen-reader-text" for="cb-select-all-1"><?php esc_html_e( 'Select all', 'fictopolis' ); ?></label>
								<input id="cb-select-all-1" type="checkbox">
							</td>
							<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $terms ) ) : ?>
							<tr>
								<td colspan="5"><?php esc_html_e( 'No terms found.', 'fictopolis' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $terms as $term ) : ?>
								<?php
								$is_active    = ! empty( $term['is_active'] );
								$edit_nonce   = wp_create_nonce( 'fictop_update_custom_term_' . $term['id'] );
								$delete_nonce = wp_create_nonce( 'fictop_delete_custom_term_' . $term['id'] );
								$toggle_nonce = wp_create_nonce( 'fictop_toggle_custom_term_' . $term['id'] );
								?>
								<tr data-id="<?php echo esc_attr( $term['id'] ); ?>">
									<th scope="row" class="check-column">
										<label class="screen-reader-text" for="cb-select-<?php echo esc_attr( $term['id'] ); ?>">
											<?php echo esc_html( sprintf( /* translators: %s: taxonomy or term name */ __( 'Select %s', 'fictopolis' ), $term['name'] ) ); ?>
										</label>
										<input id="cb-select-<?php echo esc_attr( $term['id'] ); ?>" type="checkbox" name="term_ids[]" value="<?php echo esc_attr( $term['id'] ); ?>">
									</th>
									<td class="column-name column-primary" data-colname="<?php esc_attr_e( 'Name', 'fictopolis' ); ?>">
										<strong><?php echo esc_html( $term['name'] ); ?></strong>
										<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'fictopolis' ); ?></span></button>
									</td>
									<td class="column-slug" data-colname="<?php esc_attr_e( 'Slug', 'fictopolis' ); ?>">
										<code><?php echo esc_html( $term['slug'] ); ?></code>
									</td>
									<td class="column-status" data-colname="<?php esc_attr_e( 'Status', 'fictopolis' ); ?>">
										<?php if ( $is_active ) : ?>
											<span class="fictop-badge fictop-badge--status is-success fictop-status-active" data-badge-type="status" data-badge-scope="admin-custom-taxonomy-status" data-status="active"><?php esc_html_e( 'Active', 'fictopolis' ); ?></span>
										<?php else : ?>
											<span class="fictop-badge fictop-badge--status is-muted fictop-status-inactive" data-badge-type="status" data-badge-scope="admin-custom-taxonomy-status" data-status="inactive"><?php esc_html_e( 'Inactive', 'fictopolis' ); ?></span>
										<?php endif; ?>
									</td>
									<td class="column-actions" data-colname="<?php esc_attr_e( 'Actions', 'fictopolis' ); ?>">
										<button type="button" class="button button-small fictop-edit-term-btn"
											data-id="<?php echo esc_attr( $term['id'] ); ?>"
											data-name="<?php echo esc_attr( $term['name'] ); ?>"
											data-slug="<?php echo esc_attr( $term['slug'] ); ?>"
											data-active="<?php echo $is_active ? '1' : '0'; ?>"
											data-nonce="<?php echo esc_attr( $edit_nonce ); ?>"
											data-delete-nonce="<?php echo esc_attr( $delete_nonce ); ?>">
											<?php esc_html_e( 'Edit', 'fictopolis' ); ?>
										</button>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
											<input type="hidden" name="action" value="fictop_toggle_custom_term">
											<input type="hidden" name="term_id" value="<?php echo esc_attr( $term['id'] ); ?>">
											<input type="hidden" name="taxonomy_slug" value="<?php echo esc_attr( $taxonomy_slug ); ?>">
											<input type="hidden" name="fictop_toggle_custom_term_nonce" value="<?php echo esc_attr( $toggle_nonce ); ?>">
											<button type="submit" class="button button-small">
												<?php echo $is_active ? esc_html__( 'Deactivate', 'fictopolis' ) : esc_html__( 'Activate', 'fictopolis' ); ?>
											</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</form>

			<!-- Add Term Modal -->
			<div class="fictop-admin-modal" id="fictop-add-term-modal" aria-hidden="true">
				<div class="fictop-admin-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Add Terms', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form">
						<input type="hidden" name="action" value="fictop_add_custom_term">
						<input type="hidden" name="taxonomy_id" value="<?php echo esc_attr( $taxonomy['id'] ); ?>">
						<input type="hidden" name="taxonomy_slug" value="<?php echo esc_attr( $taxonomy_slug ); ?>">
						<?php wp_nonce_field( 'fictop_add_custom_term', 'fictop_add_custom_term_nonce' ); ?>

						<p>
							<label for="fictop-add-term-names"><?php esc_html_e( 'Term Names (comma-separated)', 'fictopolis' ); ?> <span class="required">*</span></label>
							<textarea id="fictop-add-term-names" name="term_names" rows="4" required></textarea>
							<span class="description"><?php esc_html_e( 'Add one or more terms separated by commas.', 'fictopolis' ); ?></span>
						</p>

						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Terms', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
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
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<!-- Edit Term Modal -->
			<div class="fictop-admin-modal" id="fictop-edit-term-modal" aria-hidden="true">
				<div class="fictop-admin-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Edit Term', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-edit-term-form">
						<input type="hidden" name="action" value="fictop_update_custom_term">
						<input type="hidden" name="term_id" id="fictop-edit-term-id" value="">
						<input type="hidden" name="taxonomy_slug" value="<?php echo esc_attr( $taxonomy_slug ); ?>">
						<input type="hidden" name="fictop_update_custom_term_nonce" id="fictop-edit-term-nonce" value="">

						<p>
							<label for="fictop-edit-term-name"><?php esc_html_e( 'Name', 'fictopolis' ); ?> <span class="required">*</span></label>
							<input type="text" id="fictop-edit-term-name" name="term_name" class="regular-text" required>
						</p>

						<p>
							<label for="fictop-edit-term-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></label>
							<input type="text" id="fictop-edit-term-slug" name="term_slug" class="regular-text" readonly>
							<span class="description"><?php esc_html_e( 'Slug cannot be changed after creation.', 'fictopolis' ); ?></span>
						</p>

						<p>
							<label>
								<input type="checkbox" name="term_is_active" id="fictop-edit-term-active" value="1">
								<?php esc_html_e( 'Active', 'fictopolis' ); ?>
							</label>
						</p>

						<div class="fictop-admin-modal-actions">
							<button type="button" class="button danger fictop-delete-term-btn"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'fictopolis' ); ?></button>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-delete-term-form" style="display: none;">
						<input type="hidden" name="action" value="fictop_delete_custom_term">
						<input type="hidden" name="term_id" id="fictop-delete-term-id" value="">
						<input type="hidden" name="taxonomy_slug" value="<?php echo esc_attr( $taxonomy_slug ); ?>">
						<input type="hidden" name="fictop_delete_custom_term_nonce" id="fictop-delete-term-nonce" value="">
					</form>
				</div>
			</div>
		</div>
		<?php
		fictop_enqueue_script( 'admin/custom-taxonomy-terms', array( 'jquery', 'wp-i18n' ) );
	}

	// =========================================================================
	// Taxonomy Handlers
	// =========================================================================

	/**
	 * Handle create taxonomy.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_create_taxonomy() {
		self::check_admin_nonce( 'fictop_create_custom_taxonomy', 'fictop_create_custom_taxonomy_nonce' );

		$name           = isset( $_POST['taxonomy_name'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_name'] ) ) : '';
		$selection_type = isset( $_POST['taxonomy_selection_type'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_selection_type'] ) ) : 'single';
		$display_format = isset( $_POST['taxonomy_display_format'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_display_format'] ) ) : 'grid';
		$is_searchable  = isset( $_POST['taxonomy_is_searchable'] ) ? 1 : 0;
		$name           = '' !== $name ? ucfirst( $name ) : '';

		if ( '' === $name ) {
			self::redirect_with_message( 'general', 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::create_taxonomy(
			array(
				'name'           => $name,
				'selection_type' => $selection_type,
				'display_format' => $display_format,
				'is_searchable'  => $is_searchable,
			)
		);

		if ( is_wp_error( $result ) ) {
			self::redirect_with_message( 'general', 'error', $result->get_error_code() );
		}

		self::redirect_with_message( 'general', 'success', 'taxonomy_created' );
	}

	/**
	 * Handle update taxonomy.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_update_taxonomy() {
		$taxonomy_id = isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0;
		self::check_admin_nonce( 'fictop_update_custom_taxonomy_' . $taxonomy_id, 'fictop_update_custom_taxonomy_nonce' );

		$name           = isset( $_POST['taxonomy_name'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_name'] ) ) : '';
		$name           = '' !== $name ? ucfirst( $name ) : '';
		$selection_type = isset( $_POST['taxonomy_selection_type'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_selection_type'] ) ) : 'single';
		$display_format = isset( $_POST['taxonomy_display_format'] ) ? sanitize_text_field( wp_unslash( $_POST['taxonomy_display_format'] ) ) : 'grid';
		$is_searchable  = isset( $_POST['taxonomy_is_searchable'] ) ? 1 : 0;
		$is_active      = isset( $_POST['taxonomy_is_active'] ) ? 1 : 0;

		if ( ! $taxonomy_id || '' === $name ) {
			self::redirect_with_message( 'general', 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::update_taxonomy(
			$taxonomy_id,
			array(
				'name'           => $name,
				'selection_type' => $selection_type,
				'display_format' => $display_format,
				'is_searchable'  => $is_searchable,
				'is_active'      => $is_active,
			)
		);

		if ( is_wp_error( $result ) ) {
			self::redirect_with_message( 'general', 'error', $result->get_error_code() );
		}

		self::redirect_with_message( 'general', 'success', 'taxonomy_updated' );
	}

	/**
	 * Handle delete taxonomy.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_delete_taxonomy() {
		self::check_admin_nonce( 'fictop_delete_custom_taxonomy', 'fictop_delete_custom_taxonomy_nonce' );

		$taxonomy_id = isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0;

		if ( ! $taxonomy_id ) {
			self::redirect_with_message( 'general', 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::delete_taxonomy( $taxonomy_id );

		if ( is_wp_error( $result ) ) {
			self::redirect_with_message( 'general', 'error', $result->get_error_code() );
		}

		self::redirect_with_message( 'general', 'success', 'taxonomy_deleted' );
	}

	// =========================================================================
	// Term Handlers
	// =========================================================================

	/**
	 * Handle add term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_add_term() {
		self::check_admin_nonce( 'fictop_add_custom_term', 'fictop_add_custom_term_nonce' );

		$taxonomy_id   = isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0;
		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';
		$raw_names     = isset( $_POST['term_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['term_names'] ) ) : '';
		$name          = isset( $_POST['term_name'] ) ? sanitize_text_field( wp_unslash( $_POST['term_name'] ) ) : '';
		$slug          = isset( $_POST['term_slug'] ) ? sanitize_title( wp_unslash( $_POST['term_slug'] ) ) : '';

		$names = self::split_names( $raw_names );
		if ( empty( $names ) && '' !== $name ) {
			$names = array( $name );
		}

		if ( ! $taxonomy_id || empty( $names ) ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		foreach ( $names as $term_name ) {
			$term_data = array( 'name' => $term_name );
			if ( 1 === count( $names ) && '' !== $slug ) {
				$term_data['slug'] = $slug;
			}

			$result = Fictop_Custom_Taxonomies::create_term( $taxonomy_id, $term_data );
			if ( is_wp_error( $result ) ) {
				self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', $result->get_error_code() );
			}
		}

		self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_added' );
	}

	/**
	 * Handle update term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_update_term() {
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		self::check_admin_nonce( 'fictop_update_custom_term_' . $term_id, 'fictop_update_custom_term_nonce' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';
		$name          = isset( $_POST['term_name'] ) ? sanitize_text_field( wp_unslash( $_POST['term_name'] ) ) : '';
		$is_active     = isset( $_POST['term_is_active'] ) ? 1 : 0;

		if ( ! $term_id || '' === $name ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::update_term(
			$term_id,
			array(
				'name'      => $name,
				'is_active' => $is_active,
			)
		);

		if ( is_wp_error( $result ) ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', $result->get_error_code() );
		}

		self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_updated' );
	}

	/**
	 * Handle toggle term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_toggle_term() {
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		self::check_admin_nonce( 'fictop_toggle_custom_term_' . $term_id, 'fictop_toggle_custom_term_nonce' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';

		if ( ! $term_id ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		$term = Fictop_Custom_Taxonomies::get_term_by_id( $term_id );
		if ( ! $term ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'not_found' );
		}

		$new_status = empty( $term['is_active'] ) ? 1 : 0;
		Fictop_Custom_Taxonomies::update_term( $term_id, array( 'is_active' => $new_status ) );

		self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_updated' );
	}

	/**
	 * Handle delete term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_delete_term() {
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		self::check_admin_nonce( 'fictop_delete_custom_term_' . $term_id, 'fictop_delete_custom_term_nonce' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';

		if ( ! $term_id ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::delete_term( $term_id );

		if ( is_wp_error( $result ) ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', $result->get_error_code() );
		}

		self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_deleted' );
	}

	/**
	 * Handle bulk terms.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_bulk_terms() {
		self::check_admin_nonce( 'fictop_bulk_custom_terms', 'fictop_bulk_custom_terms_nonce' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '';
		$action        = isset( $_POST['bulk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_action'] ) ) : '';
		$term_ids      = isset( $_POST['term_ids'] ) ? array_map( 'absint', (array) $_POST['term_ids'] ) : array();

		if ( empty( $term_ids ) || '' === $action ) {
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		if ( 'activate' === $action || 'deactivate' === $action ) {
			$is_active = 'activate' === $action ? 1 : 0;
			foreach ( $term_ids as $term_id ) {
				Fictop_Custom_Taxonomies::update_term( $term_id, array( 'is_active' => $is_active ) );
			}
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_updated' );
		}

		if ( 'delete' === $action ) {
			foreach ( $term_ids as $term_id ) {
				Fictop_Custom_Taxonomies::delete_term( $term_id );
			}
			self::redirect_with_message( 'custom-' . $taxonomy_slug, 'success', 'term_deleted' );
		}

		self::redirect_with_message( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
	}

	// =========================================================================
	// Helpers
	// =========================================================================

	/**
	 * Display admin notices.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	// =========================================================================
	// Helpers
	// =========================================================================

	/**
	 * Display admin notices.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function display_notices() {
		$success_messages = array(
			'taxonomy_created' => __( 'Taxonomy created successfully.', 'fictopolis' ),
			'taxonomy_updated' => __( 'Taxonomy updated.', 'fictopolis' ),
			'term_added'       => __( 'Term added.', 'fictopolis' ),
			'term_updated'     => __( 'Term updated.', 'fictopolis' ),
			'term_deleted'     => __( 'Term deleted.', 'fictopolis' ),
		);

		$error_messages = array(
			'missing_fields'  => __( 'Required fields are missing.', 'fictopolis' ),
			'invalid_data'    => __( 'Name and slug are required.', 'fictopolis' ),
			'tables_not_ready' => __( 'Custom taxonomy tables are missing. Please re-activate the plugin to create database tables.', 'fictopolis' ),
			'duplicate_slug'  => __( 'A taxonomy with this slug already exists.', 'fictopolis' ),
			'reserved_slug'   => __( 'This slug is reserved and cannot be used.', 'fictopolis' ),
			'not_found'       => __( 'Item not found.', 'fictopolis' ),
			'insert_failed'   => __( 'Failed to save. Please try again.', 'fictopolis' ),
			'update_failed'   => __( 'Failed to update. Please try again.', 'fictopolis' ),
			'delete_failed'   => __( 'Failed to delete. Please try again.', 'fictopolis' ),
		);

		if ( isset( $_GET['success'] ) ) {
			$code = sanitize_text_field( wp_unslash( $_GET['success'] ) );
			if ( isset( $success_messages[ $code ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $success_messages[ $code ] ); ?></p>
				</div>
				<?php
			}
		}

		if ( isset( $_GET['error'] ) ) {
			$code = sanitize_text_field( wp_unslash( $_GET['error'] ) );
			if ( isset( $error_messages[ $code ] ) ) {
				?>
				<div class="notice error-message is-dismissible">
					<p><?php echo esc_html( $error_messages[ $code ] ); ?></p>
				</div>
				<?php
			}
		}
	}
	
	private static function get_filtered_terms( $taxonomy_id, $search = '', $status = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'fictop_custom_terms';

		$where = array( 'taxonomy_id = %d' );
		$args  = array( $taxonomy_id );

		if ( '' !== $search ) {
			$where[] = 'name LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( 'active' === $status ) {
			$where[] = 'is_active = 1';
		} elseif ( 'inactive' === $status ) {
			$where[] = 'is_active = 0';
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY sort_order ASC, name ASC';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A );
	}

	/**
	 * Split comma-separated names.
	 *
	 * @since 1.4.0
	 * @param string $names Raw list.
	 * @return string[]
	 */
	private static function split_names( $names ) {
		if ( '' === $names ) {
			return array();
		}
		$parts = array_map( 'trim', explode( ',', $names ) );
		$parts = array_filter( $parts, function( $value ) {
			return '' !== $value;
		} );
		return array_values( $parts );
	}

	/**
	 * Count terms.
	 *
	 * @since 1.4.0
	 * @param int    $taxonomy_id Taxonomy ID.
	 * @param string $search      Search query.
	 * @param string $status      Filter status.
	 * @return int
	 */
	private static function count_terms( $taxonomy_id, $search = '', $status = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'fictop_custom_terms';

		$where = array( 'taxonomy_id = %d' );
		$args  = array( $taxonomy_id );

		if ( '' !== $search ) {
			$where[] = 'name LIKE %s';
			$args[]  = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( 'active' === $status ) {
			$where[] = 'is_active = 1';
		} elseif ( 'inactive' === $status ) {
			$where[] = 'is_active = 0';
		}

		$sql = "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
	}

	/**
	 * Check admin nonce and permissions.
	 *
	 * @since 1.4.0
	 * @param string $action Nonce action.
	 * @param string $field  Nonce field.
	 * @return void
	 */
	private static function check_admin_nonce( $action, $field ) {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions.', 'fictopolis' ) );
		}

		if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), $action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}
	}

	/**
	 * Redirect with message.
	 *
	 * @since 1.4.0
	 * @param string $tab  Tab slug.
	 * @param string $type success|error.
	 * @param string $code Message code.
	 * @return void
	 */
	private static function redirect_with_message( $tab, $type, $code ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => 'fictopolis-taxonomies',
					'tab'  => $tab,
					$type  => $code,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
