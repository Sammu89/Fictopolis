<?php
/**
 * Languages Admin Interface
 *
 * Provides admin UI for managing the language catalogue.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.3.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Languages_Admin
 */
class Fictop_Languages_Admin {

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function init() {
		if ( ! Fictop_Languages::is_enabled() ) {
			return;
		}

		add_action( 'admin_post_fictop_add_language', array( __CLASS__, 'handle_add_language' ) );
		add_action( 'admin_post_fictop_update_language', array( __CLASS__, 'handle_update_language' ) );
		add_action( 'admin_post_fictop_toggle_language', array( __CLASS__, 'handle_toggle_language' ) );
		add_action( 'admin_post_fictop_delete_language', array( __CLASS__, 'handle_delete_language' ) );
		add_action( 'admin_post_fictop_bulk_languages', array( __CLASS__, 'handle_bulk_languages' ) );
		add_action( 'admin_post_fictop_import_languages', array( __CLASS__, 'handle_import' ) );
	}

	/**
	 * Render admin page
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		self::display_notices();

		if ( ! Fictop_Languages::tables_ready() ) {
			?>
			<div class="notice error-message">
				<p><?php esc_html_e( 'Language tables are missing. Please re-activate the plugin to create database tables.', 'fictopolis' ); ?></p>
			</div>
			<?php
			return;
		}

		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$filter_status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

		$languages = self::get_all_languages( $search, $filter_status );
		$total_count = self::count_languages( '', '' );
		$active_count = self::count_languages( '', 'active' );
		$inactive_count = self::count_languages( '', 'inactive' );

		?>
		<div class="wrap">
			<h2><?php esc_html_e( 'Languages', 'fictopolis' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Manage languages available for story classification. Users can select a language when creating or editing stories.', 'fictopolis' ); ?></p>

			<!-- Actions Bar -->
			<div class="fictop-languages-actions tablenav top">
				<div class="alignleft actions">
					<button type="button" class="button button-primary" id="fictop-add-language-btn">
						<?php esc_html_e( 'Add Language', 'fictopolis' ); ?>
					</button>
					<?php if ( ! Fictop_Languages::has_languages() ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
							<input type="hidden" name="action" value="fictop_import_languages">
							<?php wp_nonce_field( 'fictop_import_languages', 'fictop_import_languages_nonce' ); ?>
							<button type="submit" class="button">
								<?php esc_html_e( 'Import Default Languages', 'fictopolis' ); ?>
							</button>
						</form>
					<?php endif; ?>
				</div>

				<!-- Search -->
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="search-form alignright">
					<input type="hidden" name="page" value="fictopolis-taxonomies">
					<input type="hidden" name="tab" value="languages">
					<?php if ( $filter_status ) : ?>
						<input type="hidden" name="status" value="<?php echo esc_attr( $filter_status ); ?>">
					<?php endif; ?>
					<label class="screen-reader-text" for="fictop-language-search"><?php esc_html_e( 'Search languages', 'fictopolis' ); ?></label>
					<input type="search" id="fictop-language-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search languages...', 'fictopolis' ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Search', 'fictopolis' ); ?></button>
				</form>
			</div>

			<!-- Filter Links -->
			<ul class="subsubsub">
				<li class="all">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-taxonomies&tab=languages' ) ); ?>" <?php echo '' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'All', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $total_count ); ?>)</span>
					</a> |
				</li>
				<li class="active">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-taxonomies&tab=languages&status=active' ) ); ?>" <?php echo 'active' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'Active', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $active_count ); ?>)</span>
					</a> |
				</li>
				<li class="inactive">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-taxonomies&tab=languages&status=inactive' ) ); ?>" <?php echo 'inactive' === $filter_status ? 'class="current"' : ''; ?>>
						<?php esc_html_e( 'Inactive', 'fictopolis' ); ?> <span class="count">(<?php echo esc_html( $inactive_count ); ?>)</span>
					</a>
				</li>
			</ul>

			<!-- Languages Table -->
			<form id="fictop-languages-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_bulk_languages">
				<?php wp_nonce_field( 'fictop_bulk_languages', 'fictop_bulk_languages_nonce' ); ?>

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

				<table class="wp-list-table widefat fixed striped fictop-languages-table">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column">
								<label class="screen-reader-text" for="cb-select-all-1"><?php esc_html_e( 'Select all', 'fictopolis' ); ?></label>
								<input id="cb-select-all-1" type="checkbox">
							</td>
							<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-native"><?php esc_html_e( 'Native Name', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $languages ) ) : ?>
							<tr>
								<td colspan="6"><?php esc_html_e( 'No languages found.', 'fictopolis' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $languages as $language ) : ?>
								<?php
								$is_active = ! empty( $language['is_active'] );
								$edit_nonce = wp_create_nonce( 'fictop_update_language_' . $language['id'] );
								$delete_nonce = wp_create_nonce( 'fictop_delete_language_' . $language['id'] );
								$toggle_nonce = wp_create_nonce( 'fictop_toggle_language_' . $language['id'] );
								?>
								<tr data-id="<?php echo esc_attr( $language['id'] ); ?>">
									<th scope="row" class="check-column">
										<label class="screen-reader-text" for="cb-select-<?php echo esc_attr( $language['id'] ); ?>">
											<?php echo esc_html( sprintf( /* translators: %s: taxonomy or term name */ __( 'Select %s', 'fictopolis' ), $language['name'] ) ); ?>
										</label>
										<input id="cb-select-<?php echo esc_attr( $language['id'] ); ?>" type="checkbox" name="language_ids[]" value="<?php echo esc_attr( $language['id'] ); ?>">
									</th>
									<td class="column-name column-primary" data-colname="<?php esc_attr_e( 'Name', 'fictopolis' ); ?>">
										<strong><?php echo esc_html( $language['name'] ); ?></strong>
										<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'fictopolis' ); ?></span></button>
									</td>
									<td class="column-native" data-colname="<?php esc_attr_e( 'Native Name', 'fictopolis' ); ?>">
										<?php echo esc_html( $language['native_name'] ?: '—' ); ?>
									</td>
									<td class="column-slug" data-colname="<?php esc_attr_e( 'Slug', 'fictopolis' ); ?>">
										<code><?php echo esc_html( $language['slug'] ); ?></code>
									</td>
									<td class="column-status" data-colname="<?php esc_attr_e( 'Status', 'fictopolis' ); ?>">
										<?php if ( $is_active ) : ?>
											<span class="fictop-badge fictop-badge--status is-success fictop-status-active" data-badge-type="status" data-badge-scope="admin-language-status" data-status="active"><?php esc_html_e( 'Active', 'fictopolis' ); ?></span>
										<?php else : ?>
											<span class="fictop-badge fictop-badge--status is-muted fictop-status-inactive" data-badge-type="status" data-badge-scope="admin-language-status" data-status="inactive"><?php esc_html_e( 'Inactive', 'fictopolis' ); ?></span>
										<?php endif; ?>
									</td>
									<td class="column-actions" data-colname="<?php esc_attr_e( 'Actions', 'fictopolis' ); ?>">
										<button type="button" class="button button-small fictop-edit-language-btn"
											data-id="<?php echo esc_attr( $language['id'] ); ?>"
											data-name="<?php echo esc_attr( $language['name'] ); ?>"
											data-native="<?php echo esc_attr( $language['native_name'] ); ?>"
											data-slug="<?php echo esc_attr( $language['slug'] ); ?>"
											data-active="<?php echo $is_active ? '1' : '0'; ?>"
											data-delete-nonce="<?php echo esc_attr( $delete_nonce ); ?>"
											data-nonce="<?php echo esc_attr( $edit_nonce ); ?>">
											<?php esc_html_e( 'Edit', 'fictopolis' ); ?>
										</button>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
											<input type="hidden" name="action" value="fictop_toggle_language">
											<input type="hidden" name="language_id" value="<?php echo esc_attr( $language['id'] ); ?>">
											<input type="hidden" name="fictop_toggle_language_nonce" value="<?php echo esc_attr( $toggle_nonce ); ?>">
											<button type="submit" class="button button-small">
												<?php echo $is_active ? esc_html__( 'Deactivate', 'fictopolis' ) : esc_html__( 'Activate', 'fictopolis' ); ?>
											</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
					<tfoot>
						<tr>
							<td class="manage-column column-cb check-column">
								<label class="screen-reader-text" for="cb-select-all-2"><?php esc_html_e( 'Select all', 'fictopolis' ); ?></label>
								<input id="cb-select-all-2" type="checkbox">
							</td>
							<th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-native"><?php esc_html_e( 'Native Name', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
						</tr>
					</tfoot>
				</table>
			</form>

			<!-- Add Language Modal -->
			<div class="fictop-admin-modal" id="fictop-add-language-modal" aria-hidden="true">
				<div class="fictop-admin-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Add Language', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form">
						<input type="hidden" name="action" value="fictop_add_language">
						<?php wp_nonce_field( 'fictop_add_language', 'fictop_add_language_nonce' ); ?>

						<p>
							<label for="fictop-add-language-name"><?php esc_html_e( 'Name', 'fictopolis' ); ?> <span class="required">*</span></label>
							<input type="text" id="fictop-add-language-name" name="language_name" class="regular-text" required>
						</p>

						<p>
							<label for="fictop-add-language-native"><?php esc_html_e( 'Native Name', 'fictopolis' ); ?></label>
							<input type="text" id="fictop-add-language-native" name="language_native_name" class="regular-text">
							<span class="description"><?php esc_html_e( 'The name of the language in its own script.', 'fictopolis' ); ?></span>
						</p>

						<p>
							<label for="fictop-add-language-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></label>
							<input type="text" id="fictop-add-language-slug" name="language_slug" class="regular-text" maxlength="191">
							<span class="description"><?php esc_html_e( 'URL-friendly identifier (e.g., "en" for English). Leave blank to auto-generate.', 'fictopolis' ); ?></span>
						</p>

						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Language', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<!-- Edit Language Modal -->
			<div class="fictop-admin-modal" id="fictop-edit-language-modal" aria-hidden="true">
				<div class="fictop-admin-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Edit Language', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-edit-language-form">
						<input type="hidden" name="action" value="fictop_update_language">
						<input type="hidden" name="language_id" id="fictop-edit-language-id" value="">
						<input type="hidden" name="fictop_update_language_nonce" id="fictop-edit-language-nonce" value="">

						<p>
							<label for="fictop-edit-language-name"><?php esc_html_e( 'Name', 'fictopolis' ); ?> <span class="required">*</span></label>
							<input type="text" id="fictop-edit-language-name" name="language_name" class="regular-text" required>
						</p>

						<p>
							<label for="fictop-edit-language-native"><?php esc_html_e( 'Native Name', 'fictopolis' ); ?></label>
							<input type="text" id="fictop-edit-language-native" name="language_native_name" class="regular-text">
						</p>

						<p>
							<label for="fictop-edit-language-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></label>
							<input type="text" id="fictop-edit-language-slug" name="language_slug" class="regular-text" maxlength="191">
						</p>

						<p>
							<label>
								<input type="checkbox" name="language_is_active" id="fictop-edit-language-active" value="1">
								<?php esc_html_e( 'Active', 'fictopolis' ); ?>
							</label>
						</p>

						<div class="fictop-admin-modal-actions">
							<button type="button" class="button danger fictop-delete-language-btn"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
							<button type="button" class="button fictop-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'fictopolis' ); ?></button>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-delete-language-form" style="display: none;">
						<input type="hidden" name="action" value="fictop_delete_language">
						<input type="hidden" name="language_id" id="fictop-delete-language-id" value="">
						<input type="hidden" name="fictop_delete_language_nonce" id="fictop-delete-language-nonce" value="">
					</form>
				</div>
			</div>

		</div>
		<?php
		fictop_enqueue_script( 'admin/languages', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Handle add language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_add_language() {
		self::check_admin_nonce( 'fictop_add_language', 'fictop_add_language_nonce' );

		$name = isset( $_POST['language_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_name'] ) ) : '';
		$native_name = isset( $_POST['language_native_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_native_name'] ) ) : '';
		$slug = isset( $_POST['language_slug'] ) ? sanitize_title( wp_unslash( $_POST['language_slug'] ) ) : '';

		if ( '' === $name ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		if ( '' === $slug ) {
			$slug = sanitize_title( $name );
		}

		// Ensure unique slug
		$slug = self::ensure_unique_slug( $slug );

		global $wpdb;
		$table = self::get_languages_table();
		$wpdb->insert(
			$table,
			array(
				'slug'        => $slug,
				'name'        => $name,
				'native_name' => $native_name ?: null,
				'is_active'   => 1,
			),
			array( '%s', '%s', '%s', '%d' )
		);

		self::redirect_with_message( 'success', 'language_added' );
	}

	/**
	 * Handle update language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_update_language() {
		$language_id = isset( $_POST['language_id'] ) ? absint( $_POST['language_id'] ) : 0;
		self::check_admin_nonce( 'fictop_update_language_' . $language_id, 'fictop_update_language_nonce' );

		$name = isset( $_POST['language_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_name'] ) ) : '';
		$native_name = isset( $_POST['language_native_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_native_name'] ) ) : '';
		$slug = isset( $_POST['language_slug'] ) ? sanitize_title( wp_unslash( $_POST['language_slug'] ) ) : '';
		$is_active = isset( $_POST['language_is_active'] ) ? 1 : 0;

		if ( ! $language_id || '' === $name ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		if ( '' === $slug ) {
			$slug = sanitize_title( $name );
		}

		$slug = self::ensure_unique_slug( $slug, $language_id );

		global $wpdb;
		$table = self::get_languages_table();
		$wpdb->update(
			$table,
			array(
				'name'        => $name,
				'native_name' => $native_name ?: null,
				'slug'        => $slug,
				'is_active'   => $is_active,
			),
			array( 'id' => $language_id ),
			array( '%s', '%s', '%s', '%d' ),
			array( '%d' )
		);

		self::redirect_with_message( 'success', 'language_updated' );
	}

	/**
	 * Handle toggle language status
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_toggle_language() {
		$language_id = isset( $_POST['language_id'] ) ? absint( $_POST['language_id'] ) : 0;
		self::check_admin_nonce( 'fictop_toggle_language_' . $language_id, 'fictop_toggle_language_nonce' );

		if ( ! $language_id ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;
		$table = self::get_languages_table();
		$current = $wpdb->get_var(
			$wpdb->prepare( "SELECT is_active FROM {$table} WHERE id = %d", $language_id )
		);
		$new_value = (int) ( (int) $current === 1 ? 0 : 1 );

		$wpdb->update(
			$table,
			array( 'is_active' => $new_value ),
			array( 'id' => $language_id ),
			array( '%d' ),
			array( '%d' )
		);

		self::redirect_with_message( 'success', 'language_updated' );
	}

	/**
	 * Handle delete language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_delete_language() {
		$language_id = isset( $_POST['language_id'] ) ? absint( $_POST['language_id'] ) : 0;
		self::check_admin_nonce( 'fictop_delete_language_' . $language_id, 'fictop_delete_language_nonce' );

		if ( ! $language_id ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;

		// Delete language
		$table = self::get_languages_table();
		$wpdb->delete( $table, array( 'id' => $language_id ), array( '%d' ) );

		// Delete story relations
		$relations_table = self::get_story_languages_table();
		$wpdb->delete( $relations_table, array( 'language_id' => $language_id ), array( '%d' ) );

		self::redirect_with_message( 'success', 'language_deleted' );
	}

	/**
	 * Handle bulk actions for languages
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_bulk_languages() {
		self::check_admin_nonce( 'fictop_bulk_languages', 'fictop_bulk_languages_nonce' );

		$action = isset( $_POST['bulk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_action'] ) ) : '';
		$ids = isset( $_POST['language_ids'] ) ? array_map( 'absint', (array) $_POST['language_ids'] ) : array();

		if ( empty( $ids ) || '' === $action ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;
		$table = self::get_languages_table();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		if ( 'activate' === $action || 'deactivate' === $action ) {
			$is_active = 'activate' === $action ? 1 : 0;
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET is_active = %d WHERE id IN ({$placeholders})",
					array_merge( array( $is_active ), $ids )
				)
			);
			self::redirect_with_message( 'success', 'language_updated' );
		}

		if ( 'delete' === $action ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE id IN ({$placeholders})",
					$ids
				)
			);

			// Delete story relations
			$relations_table = self::get_story_languages_table();
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$relations_table} WHERE language_id IN ({$placeholders})",
					$ids
				)
			);

			self::redirect_with_message( 'success', 'language_deleted' );
		}

		self::redirect_with_message( 'error', 'missing_fields' );
	}

	/**
	 * Handle import
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_import() {
		self::check_admin_nonce( 'fictop_import_languages', 'fictop_import_languages_nonce' );

		$count = Fictop_Languages::import_from_json();
		$code = $count > 0 ? 'language_imported' : 'language_imported_none';

		self::redirect_with_message( 'success', $code );
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.3.0
	 * @return void
	 */
	private static function display_notices() {
		if ( isset( $_GET['success'] ) ) {
			$success = sanitize_text_field( wp_unslash( $_GET['success'] ) );
			$messages = array(
				'language_added'         => __( 'Language added.', 'fictopolis' ),
				'language_updated'       => __( 'Language updated.', 'fictopolis' ),
				'language_deleted'       => __( 'Language deleted.', 'fictopolis' ),
				'language_imported'      => __( 'Languages imported.', 'fictopolis' ),
				'language_imported_none' => __( 'No languages imported (file missing or already imported).', 'fictopolis' ),
			);

			if ( isset( $messages[ $success ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $messages[ $success ] ); ?></p>
				</div>
				<?php
			}
		}

		if ( isset( $_GET['error'] ) ) {
			$error = sanitize_text_field( wp_unslash( $_GET['error'] ) );
			$messages = array(
				'missing_fields' => __( 'Required fields are missing.', 'fictopolis' ),
			);

			if ( isset( $messages[ $error ] ) ) {
				?>
				<div class="notice error-message is-dismissible">
					<p><?php echo esc_html( $messages[ $error ] ); ?></p>
				</div>
				<?php
			}
		}
	}

	/**
	 * Get all languages
	 *
	 * @since 1.3.0
	 * @param string $search Search query.
	 * @param string $status Filter status (active/inactive).
	 * @return array
	 */
	private static function get_all_languages( $search = '', $status = '' ) {
		global $wpdb;
		$table = self::get_languages_table();

		$where = array( '1=1' );
		$args = array();

		if ( '' !== $search ) {
			$where[] = '(name LIKE %s OR native_name LIKE %s OR slug LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}

		if ( 'active' === $status ) {
			$where[] = 'is_active = 1';
		} elseif ( 'inactive' === $status ) {
			$where[] = 'is_active = 0';
		}

		$sql = "SELECT id, slug, name, native_name, is_active
			FROM {$table}
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY name ASC';

		if ( ! empty( $args ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
			$sql = $wpdb->prepare( $sql, $args );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		return $wpdb->get_results( $sql, ARRAY_A );
	}

	/**
	 * Count languages
	 *
	 * @since 1.3.0
	 * @param string $search Search query.
	 * @param string $status Filter status (active/inactive).
	 * @return int
	 */
	private static function count_languages( $search = '', $status = '' ) {
		global $wpdb;
		$table = self::get_languages_table();

		$where = array( '1=1' );
		$args = array();

		if ( '' !== $search ) {
			$where[] = '(name LIKE %s OR native_name LIKE %s OR slug LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$args[] = $like;
			$args[] = $like;
			$args[] = $like;
		}

		if ( 'active' === $status ) {
			$where[] = 'is_active = 1';
		} elseif ( 'inactive' === $status ) {
			$where[] = 'is_active = 0';
		}

		$sql = "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where );

		if ( ! empty( $args ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Check admin nonce and permissions
	 *
	 * @since 1.3.0
	 * @param string $action Nonce action.
	 * @param string $field Nonce field.
	 * @return void
	 */
	private static function check_admin_nonce( $action, $field ) {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), $action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}
	}

	/**
	 * Redirect with message
	 *
	 * @since 1.3.0
	 * @param string $type success|error.
	 * @param string $code Code.
	 * @return void
	 */
	private static function redirect_with_message( $type, $code ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'fictopolis-taxonomies',
					'tab'   => 'languages',
					$type   => $code,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Ensure unique slug
	 *
	 * @since 1.3.0
	 * @param string $slug Base slug.
	 * @param int    $exclude_id ID to exclude from check.
	 * @return string
	 */
	private static function ensure_unique_slug( $slug, $exclude_id = 0 ) {
		global $wpdb;
		$table = self::get_languages_table();
		$base = $slug ? $slug : 'lang';
		$unique = $base;
		$counter = 2;

		while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE slug = %s AND id != %d", $unique, $exclude_id ) ) > 0 ) {
			$unique = $base . '-' . $counter;
			$counter++;
		}

		return $unique;
	}

	/**
	 * Get languages table name
	 *
	 * @since 1.3.0
	 * @return string
	 */
	private static function get_languages_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_languages';
	}

	/**
	 * Get story_languages table name
	 *
	 * @since 1.3.0
	 * @return string
	 */
	private static function get_story_languages_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_story_languages';
	}
}
