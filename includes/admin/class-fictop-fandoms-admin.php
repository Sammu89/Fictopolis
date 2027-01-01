<?php
/**
 * Fandoms Admin Interface
 *
 * Provides admin UI for managing the fandom catalogue.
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
 * Class Fictop_Fandoms_Admin
 */
class Fictop_Fandoms_Admin {

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		if ( ! Fictop_Fandoms::is_enabled() ) {
			return;
		}

		add_action( 'admin_post_fictop_add_fandom', array( __CLASS__, 'handle_add_fandom' ) );
		add_action( 'admin_post_fictop_add_category', array( __CLASS__, 'handle_add_category' ) );
		add_action( 'admin_post_fictop_bulk_add_fandoms', array( __CLASS__, 'handle_bulk_add_fandoms' ) );
		add_action( 'admin_post_fictop_update_fandom', array( __CLASS__, 'handle_update_fandom' ) );
		add_action( 'admin_post_fictop_delete_fandom', array( __CLASS__, 'handle_delete_fandom' ) );
		add_action( 'admin_post_fictop_bulk_fandoms', array( __CLASS__, 'handle_bulk_fandoms' ) );
		add_action( 'admin_post_fictop_bulk_move_fandoms', array( __CLASS__, 'handle_bulk_move_fandoms' ) );
		add_action( 'admin_post_fictop_bulk_categories', array( __CLASS__, 'handle_bulk_categories' ) );
		add_action( 'admin_post_fictop_move_fandom', array( __CLASS__, 'handle_move_fandom' ) );
		add_action( 'admin_post_fictop_category_action', array( __CLASS__, 'handle_category_action' ) );
		add_action( 'admin_post_fictop_import_fandoms', array( __CLASS__, 'handle_import' ) );
	}

	/**
	 * Render admin page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		self::display_notices();

		if ( ! Fictop_Fandoms::tables_ready() ) {
			?>
			<div class="notice error-message">
				<p><?php esc_html_e( 'Fandom tables are missing. Please re-activate the plugin to create database tables.', 'fictopolis' ); ?></p>
			</div>
			<?php
			return;
		}

		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.

		$categories          = self::get_categories();
		$fandoms             = self::get_all_fandoms();
		$fandoms_by_category = self::group_fandoms_by_category( $fandoms );
		$search_results      = '' !== $search ? self::search_fandoms( $search ) : array();

		?>
		<div>
			<div class="fictop-fandoms-manager">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="fictop-fandoms-search">
					<input type="hidden" name="page" value="fictopolis-taxonomies">
					<input type="hidden" name="tab" value="fandoms">
					<label class="screen-reader-text" for="fictop-fandom-search"><?php esc_html_e( 'Search fandoms', 'fictopolis' ); ?></label>
					<input type="search" id="fictop-fandom-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search fandoms...', 'fictopolis' ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Search', 'fictopolis' ); ?></button>
				</form>

				<div class="fictop-fandoms-actions">
					<button type="button" class="button button-primary fictop-action-add-category"><?php esc_html_e( 'Add Category', 'fictopolis' ); ?></button>
					<button type="button" class="button fictop-action-add-fandom"><?php esc_html_e( 'Add Fandom', 'fictopolis' ); ?></button>
					<button type="button" class="button fictop-action-move" disabled><?php esc_html_e( 'Move Category', 'fictopolis' ); ?></button>
					<button type="button" class="button fictop-action-activate" disabled><?php esc_html_e( 'Activate', 'fictopolis' ); ?></button>
					<button type="button" class="button fictop-action-deactivate" disabled><?php esc_html_e( 'Deactivate', 'fictopolis' ); ?></button>
					<button type="button" class="button fictop-action-rename" disabled><?php esc_html_e( 'Rename', 'fictopolis' ); ?></button>
					<button type="button" class="button danger fictop-action-delete" disabled><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
				</div>

				<?php if ( '' !== $search ) : ?>
					<div class="fictop-fandoms-search-results">
						<h2><?php esc_html_e( 'Search Results', 'fictopolis' ); ?></h2>
						<div class="fictop-category-tags fictop-category-tags--results">
							<?php if ( empty( $search_results ) ) : ?>
								<p class="description"><?php esc_html_e( 'No fandoms match your search.', 'fictopolis' ); ?></p>
							<?php else : ?>
								<?php foreach ( $search_results as $fandom ) : ?>
									<?php self::render_fandom_tag( $fandom ); ?>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="fictop-fandoms-grid">
					<?php foreach ( $categories as $category_slug ) : ?>
						<?php
						$category_label   = self::format_category_label( $category_slug );
						$category_fandoms = isset( $fandoms_by_category[ $category_slug ] ) ? $fandoms_by_category[ $category_slug ] : array();
						?>
						<section class="fictop-category-card is-collapsed" data-category="<?php echo esc_attr( $category_slug ); ?>">
							<div class="fictop-category-header">
								<input type="checkbox" class="fictop-category-select" data-category="<?php echo esc_attr( $category_slug ); ?>" aria-label="<?php esc_attr_e( 'Select category', 'fictopolis' ); ?>">
								<h2><?php echo esc_html( $category_label ); ?></h2>
								<span class="fictop-category-count"><?php echo esc_html( count( $category_fandoms ) ); ?></span>
								<button type="button" class="button-link fictop-category-toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Toggle category', 'fictopolis' ); ?>">></button>
							</div>
							<div class="fictop-category-tags" data-category="<?php echo esc_attr( $category_slug ); ?>">
								<?php if ( empty( $category_fandoms ) ) : ?>
									<p class="description"><?php esc_html_e( 'Drop fandoms here or use Add Fandom.', 'fictopolis' ); ?></p>
								<?php else : ?>
									<?php foreach ( $category_fandoms as $fandom ) : ?>
										<?php self::render_fandom_tag( $fandom ); ?>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			</div>

			<form id="fictop-fandom-bulk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_bulk_fandoms">
				<?php wp_nonce_field( 'fictop_bulk_fandoms', 'fictop_bulk_fandoms_nonce' ); ?>
				<input type="hidden" name="bulk_action" value="">
				<input type="hidden" name="fandom_ids" value="">
			</form>

			<form id="fictop-category-bulk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_bulk_categories">
				<?php wp_nonce_field( 'fictop_bulk_categories', 'fictop_bulk_categories_nonce' ); ?>
				<input type="hidden" name="category_action" value="">
				<input type="hidden" name="category_slugs" value="">
				<input type="hidden" name="category_name" value="">
			</form>

			<form id="fictop-fandom-move-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_move_fandom">
				<?php wp_nonce_field( 'fictop_move_fandom', 'fictop_move_fandom_nonce' ); ?>
				<input type="hidden" name="fandom_id" value="">
				<input type="hidden" name="new_category" value="">
			</form>

			<div class="fictop-admin-modal fictop-fandoms-modal" id="fictop-bulk-move-modal" aria-hidden="true">
				<div class="fictop-fandoms-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Move to Category', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-bulk-move-form">
						<input type="hidden" name="action" value="fictop_bulk_move_fandoms">
						<?php wp_nonce_field( 'fictop_bulk_move_fandoms', 'fictop_bulk_move_fandoms_nonce' ); ?>
						<input type="hidden" name="fandom_ids" value="">
						<label for="fictop-bulk-move-category"><?php esc_html_e( 'Category', 'fictopolis' ); ?> <span class="required">*</span></label>
						<select id="fictop-bulk-move-category" name="new_category" required>
							<option value=""><?php esc_html_e( 'Select a category', 'fictopolis' ); ?></option>
							<?php foreach ( $categories as $category_slug ) : ?>
								<option value="<?php echo esc_attr( $category_slug ); ?>"><?php echo esc_html( self::format_category_label( $category_slug ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-fandoms-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Move', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<div class="fictop-admin-modal fictop-fandoms-modal" id="fictop-category-rename-modal" aria-hidden="true">
				<div class="fictop-fandoms-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Rename Category', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-category-rename-form">
						<input type="hidden" name="action" value="fictop_bulk_categories">
						<?php wp_nonce_field( 'fictop_bulk_categories', 'fictop_bulk_categories_nonce' ); ?>
						<input type="hidden" name="category_action" value="rename">
						<input type="hidden" name="category_slugs" value="">
						<label for="fictop-category-rename-input"><?php esc_html_e( 'New Category Name', 'fictopolis' ); ?> <span class="required">*</span></label>
						<input type="text" id="fictop-category-rename-input" name="category_name" class="regular-text" required>
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-fandoms-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Rename', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<div class="fictop-admin-modal fictop-fandoms-modal" id="fictop-add-category-modal" aria-hidden="true">
				<div class="fictop-fandoms-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Add Category', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form">
						<input type="hidden" name="action" value="fictop_add_category">
						<?php wp_nonce_field( 'fictop_add_category', 'fictop_add_category_nonce' ); ?>
						<label for="fictop-category-name"><?php esc_html_e( 'Category Name', 'fictopolis' ); ?> <span class="required">*</span></label>
						<input type="text" id="fictop-category-name" name="category_name" class="regular-text" required>
						<label for="fictop-category-fandoms"><?php esc_html_e( 'Add Fandoms (comma-separated)', 'fictopolis' ); ?></label>
						<textarea id="fictop-category-fandoms" name="fandom_names" rows="4"></textarea>
						<p class="description"><?php esc_html_e( 'Optional: add fandom names separated by commas.', 'fictopolis' ); ?></p>
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-fandoms-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<div class="fictop-admin-modal fictop-fandoms-modal" id="fictop-add-fandom-modal" aria-hidden="true">
				<div class="fictop-fandoms-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2><?php esc_html_e( 'Add Fandoms', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form">
						<input type="hidden" name="action" value="fictop_bulk_add_fandoms">
						<?php wp_nonce_field( 'fictop_bulk_add_fandoms', 'fictop_bulk_add_fandoms_nonce' ); ?>
						<label for="fictop-fandom-names"><?php esc_html_e( 'Fandom Names (comma-separated)', 'fictopolis' ); ?> <span class="required">*</span></label>
						<textarea id="fictop-fandom-names" name="fandom_names" rows="4" required></textarea>
						<label for="fictop-fandom-category"><?php esc_html_e( 'Category', 'fictopolis' ); ?> <span class="required">*</span></label>
						<select id="fictop-fandom-category" name="fandom_category" required>
							<option value=""><?php esc_html_e( 'Select a category', 'fictopolis' ); ?></option>
							<?php foreach ( $categories as $category_slug ) : ?>
								<option value="<?php echo esc_attr( $category_slug ); ?>"><?php echo esc_html( self::format_category_label( $category_slug ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-fandoms-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'fictopolis' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<div class="fictop-admin-modal fictop-fandoms-modal" id="fictop-fandom-edit-modal" aria-hidden="true">
				<div class="fictop-fandoms-modal-overlay"></div>
				<div class="fictop-admin-modal-content">
					<h2 class="fictop-fandom-edit-title"><?php esc_html_e( 'Edit Fandom', 'fictopolis' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-fandom-edit-form">
						<input type="hidden" name="action" value="fictop_update_fandom">
						<input type="hidden" name="fandom_id" value="">
						<input type="hidden" name="fictop_update_fandom_nonce" value="">
						<div class="fictop-fandom-edit-grid">
							<div class="fictop-fandom-edit-left">
								<label for="fictop-edit-name"><?php esc_html_e( 'Name', 'fictopolis' ); ?> <span class="required">*</span></label>
								<input type="text" id="fictop-edit-name" name="fandom_name" class="regular-text" required>
								<label for="fictop-edit-slug"><?php esc_html_e( 'Slug', 'fictopolis' ); ?></label>
								<input type="text" id="fictop-edit-slug" name="fandom_slug" class="regular-text">
							</div>
							<div class="fictop-fandom-edit-right">
								<label for="fictop-edit-category"><?php esc_html_e( 'Category', 'fictopolis' ); ?> <span class="required">*</span></label>
								<select id="fictop-edit-category" name="fandom_category" required>
									<?php foreach ( $categories as $category_slug ) : ?>
										<option value="<?php echo esc_attr( $category_slug ); ?>"><?php echo esc_html( self::format_category_label( $category_slug ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="fictop-fandom-edit-footer">
							<label class="fictop-fandom-edit-active">
								<input type="checkbox" name="fandom_is_active" value="1">
								<?php esc_html_e( 'Active', 'fictopolis' ); ?>
							</label>
							<button type="submit" form="fictop-fandom-delete-form" class="button danger"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
						</div>
						<div class="fictop-admin-modal-actions">
							<button type="button" class="button fictop-fandoms-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Update', 'fictopolis' ); ?></button>
						</div>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form" id="fictop-fandom-delete-form">
						<input type="hidden" name="action" value="fictop_delete_fandom">
						<input type="hidden" name="fandom_id" value="">
						<input type="hidden" name="fictop_delete_fandom_nonce" value="">
					</form>
				</div>
			</div>

		</div>
		<?php
	}

	/**
	 * Render a fandom tag
	 *
	 * @since 1.0.0
	 * @param array $fandom Fandom data.
	 * @return void
	 */
	private static function render_fandom_tag( $fandom ) {
		$is_active = ! empty( $fandom['is_active'] );
		$classes   = array( 'fictop-fandom-tag' );
		if ( ! $is_active ) {
			$classes[] = 'fictop-fandom-tag--inactive';
		}
		?>
		<div
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			data-id="<?php echo esc_attr( $fandom['id'] ); ?>"
			data-name="<?php echo esc_attr( $fandom['name'] ); ?>"
			data-slug="<?php echo esc_attr( $fandom['slug'] ); ?>"
			data-category="<?php echo esc_attr( $fandom['category'] ); ?>"
			data-active="<?php echo $is_active ? '1' : '0'; ?>"
			data-update-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_update_fandom_' . $fandom['id'] ) ); ?>"
			data-delete-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_delete_fandom_' . $fandom['id'] ) ); ?>"
			role="button"
			tabindex="0"
		>
			<span class="fictop-fandom-label"><?php echo esc_html( $fandom['name'] ); ?></span>
		</div>
		<?php
	}

	/**
	 * Handle add fandom
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_add_fandom() {
		self::check_admin_nonce( 'fictop_add_fandom', 'fictop_add_fandom_nonce' );

		$name     = isset( $_POST['fandom_name'] ) ? sanitize_text_field( wp_unslash( $_POST['fandom_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$category = isset( $_POST['fandom_category'] ) ? sanitize_title( wp_unslash( $_POST['fandom_category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.

		if ( '' === $name || '' === $category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $category );

		$slug = sanitize_title( $name );
		$slug = self::ensure_unique_slug( $slug );

		global $wpdb;
		$table = self::get_fandoms_table();
		$wpdb->insert(
			$table,
			array(
				'slug'      => $slug,
				'name'      => $name,
				'category'  => $category,
				'is_active' => 1,
			),
			array( '%s', '%s', '%s', '%d' )
		);

		self::redirect_with_message( 'success', 'fandom_added' );
	}

	/**
	 * Handle add category
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_add_category() {
		self::check_admin_nonce( 'fictop_add_category', 'fictop_add_category_nonce' );

		$name         = isset( $_POST['category_name'] ) ? sanitize_text_field( wp_unslash( $_POST['category_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$fandom_names = isset( $_POST['fandom_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fandom_names'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$category     = sanitize_title( $name );

		if ( '' === $category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $category );

		$names = self::split_names( $fandom_names );
		if ( ! empty( $names ) ) {
			foreach ( $names as $fandom_name ) {
				self::insert_fandom( $fandom_name, $category );
			}
		}

		self::redirect_with_message( 'success', 'category_added' );
	}

	/**
	 * Handle bulk add fandoms
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_bulk_add_fandoms() {
		self::check_admin_nonce( 'fictop_bulk_add_fandoms', 'fictop_bulk_add_fandoms_nonce' );

		$category     = isset( $_POST['fandom_category'] ) ? sanitize_title( wp_unslash( $_POST['fandom_category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$fandom_names = isset( $_POST['fandom_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fandom_names'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.

		if ( '' === $category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		$names = self::split_names( $fandom_names );
		if ( empty( $names ) ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $category );

		foreach ( $names as $fandom_name ) {
			self::insert_fandom( $fandom_name, $category );
		}

		self::redirect_with_message( 'success', 'fandom_added' );
	}

	/**
	 * Handle update fandom
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_update_fandom() {
		$fandom_id = isset( $_POST['fandom_id'] ) ? absint( $_POST['fandom_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		self::check_admin_nonce( 'fictop_update_fandom_' . $fandom_id, 'fictop_update_fandom_nonce' );

		$name      = isset( $_POST['fandom_name'] ) ? sanitize_text_field( wp_unslash( $_POST['fandom_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$slug      = isset( $_POST['fandom_slug'] ) ? sanitize_title( wp_unslash( $_POST['fandom_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$category  = isset( $_POST['fandom_category'] ) ? sanitize_title( wp_unslash( $_POST['fandom_category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$is_active = isset( $_POST['fandom_is_active'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.

		if ( ! $fandom_id || '' === $name || '' === $category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $category );
		$slug = '' !== $slug ? $slug : sanitize_title( $name );
		$slug = self::ensure_unique_slug( $slug, $fandom_id );

		global $wpdb;
		$table = self::get_fandoms_table();
		$wpdb->update(
			$table,
			array(
				'name'      => $name,
				'slug'      => $slug,
				'category'  => $category,
				'is_active' => $is_active,
			),
			array( 'id' => $fandom_id ),
			array( '%s', '%s', '%s', '%d' ),
			array( '%d' )
		);

		do_action( 'fictop_fandom_updated', $fandom_id );

		self::redirect_with_message( 'success', 'fandom_updated' );
	}


	/**
	 * Handle delete fandom
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_delete_fandom() {
		$fandom_id = isset( $_POST['fandom_id'] ) ? absint( $_POST['fandom_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		self::check_admin_nonce( 'fictop_delete_fandom_' . $fandom_id, 'fictop_delete_fandom_nonce' );

		if ( ! $fandom_id ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;
		$table = self::get_fandoms_table();
		$wpdb->delete( $table, array( 'id' => $fandom_id ), array( '%d' ) );

		self::redirect_with_message( 'success', 'fandom_deleted' );
	}

	/**
	 * Handle bulk actions for fandoms
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_bulk_fandoms() {
		self::check_admin_nonce( 'fictop_bulk_fandoms', 'fictop_bulk_fandoms_nonce' );

		$action  = isset( $_POST['bulk_action'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$ids_raw = isset( $_POST['fandom_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['fandom_ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$ids     = array_filter( array_map( 'absint', explode( ',', $ids_raw ) ) );

		if ( empty( $ids ) || '' === $action ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;

		if ( 'activate' === $action || 'deactivate' === $action ) {
			$is_active = 'activate' === $action ? 1 : 0;
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_fandoms SET is_active = %d WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
					array_merge( array( $is_active ), $ids )
				)
			);
			self::redirect_with_message( 'success', 'fandom_updated' );
		}

		if ( 'delete' === $action ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->prefix}fictop_fandoms WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
					$ids
				)
			);
			self::redirect_with_message( 'success', 'fandom_deleted' );
		}

		self::redirect_with_message( 'error', 'missing_fields' );
	}

	/**
	 * Handle bulk move for fandoms
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_bulk_move_fandoms() {
		self::check_admin_nonce( 'fictop_bulk_move_fandoms', 'fictop_bulk_move_fandoms_nonce' );

		$ids_raw      = isset( $_POST['fandom_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['fandom_ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$new_category = isset( $_POST['new_category'] ) ? sanitize_title( wp_unslash( $_POST['new_category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$ids          = array_filter( array_map( 'absint', explode( ',', $ids_raw ) ) );

		if ( empty( $ids ) || '' === $new_category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $new_category );

		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}fictop_fandoms SET category = %s WHERE id IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')',
				array_merge( array( $new_category ), $ids )
			)
		);

		self::redirect_with_message( 'success', 'fandom_updated' );
	}

	/**
	 * Handle bulk category actions
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_bulk_categories() {
		self::check_admin_nonce( 'fictop_bulk_categories', 'fictop_bulk_categories_nonce' );

		$action    = isset( $_POST['category_action'] ) ? sanitize_text_field( wp_unslash( $_POST['category_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$slugs_raw = isset( $_POST['category_slugs'] ) ? sanitize_text_field( wp_unslash( $_POST['category_slugs'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$new_name  = isset( $_POST['category_name'] ) ? sanitize_text_field( wp_unslash( $_POST['category_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$slugs     = array_filter( array_map( 'sanitize_title', explode( ',', $slugs_raw ) ) );

		if ( empty( $slugs ) || '' === $action ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;
		$table = self::get_fandoms_table();

		if ( 'activate' === $action || 'deactivate' === $action ) {
			$is_active = 'activate' === $action ? 1 : 0;
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->prefix}fictop_fandoms SET is_active = %d WHERE category IN (" . implode( ',', array_fill( 0, count( $slugs ), '%s' ) ) . ')',
					array_merge( array( $is_active ), $slugs )
				)
			);
			self::redirect_with_message( 'success', 'category_updated' );
		}

		if ( 'delete' === $action ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->prefix}fictop_fandoms WHERE category IN (" . implode( ',', array_fill( 0, count( $slugs ), '%s' ) ) . ')',
					$slugs
				)
			);
			foreach ( $slugs as $slug ) {
				self::remove_category( $slug );
			}
			self::redirect_with_message( 'success', 'category_deleted' );
		}

		if ( 'rename' === $action ) {
			if ( count( $slugs ) !== 1 ) {
				self::redirect_with_message( 'error', 'missing_fields' );
			}
			$new_category = sanitize_title( $new_name );
			if ( '' === $new_category ) {
				self::redirect_with_message( 'error', 'missing_fields' );
			}
			$old = $slugs[0];
			$wpdb->update(
				$table,
				array( 'category' => $new_category ),
				array( 'category' => $old ),
				array( '%s' ),
				array( '%s' )
			);
			self::rename_category( $old, $new_category );
			self::redirect_with_message( 'success', 'category_updated' );
		}

		self::redirect_with_message( 'error', 'missing_fields' );
	}

	/**
	 * Handle move fandom between categories
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_move_fandom() {
		self::check_admin_nonce( 'fictop_move_fandom', 'fictop_move_fandom_nonce' );

		$fandom_id    = isset( $_POST['fandom_id'] ) ? absint( wp_unslash( $_POST['fandom_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$new_category = isset( $_POST['new_category'] ) ? sanitize_title( wp_unslash( $_POST['new_category'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.

		if ( ! $fandom_id || '' === $new_category ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		self::store_category( $new_category );

		global $wpdb;
		$table = self::get_fandoms_table();
		$wpdb->update(
			$table,
			array( 'category' => $new_category ),
			array( 'id' => $fandom_id ),
			array( '%s' ),
			array( '%d' )
		);

		self::redirect_with_message( 'success', 'fandom_updated' );
	}

	/**
	 * Handle category actions
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_category_action() {
		self::check_admin_nonce( 'fictop_category_action', 'fictop_category_action_nonce' );

		$category = isset( $_POST['category_slug'] ) ? sanitize_title( wp_unslash( $_POST['category_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$action   = isset( $_POST['category_action'] ) ? sanitize_text_field( wp_unslash( $_POST['category_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.
		$new_name = isset( $_POST['category_name'] ) ? sanitize_text_field( wp_unslash( $_POST['category_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_admin_nonce() verifies it above.

		if ( '' === $category || '' === $action ) {
			self::redirect_with_message( 'error', 'missing_fields' );
		}

		global $wpdb;
		$table = self::get_fandoms_table();

		if ( 'rename' === $action ) {
			$new_category = sanitize_title( $new_name );
			if ( '' === $new_category ) {
				self::redirect_with_message( 'error', 'missing_fields' );
			}

			$wpdb->update(
				$table,
				array( 'category' => $new_category ),
				array( 'category' => $category ),
				array( '%s' ),
				array( '%s' )
			);

			self::rename_category( $category, $new_category );
			self::redirect_with_message( 'success', 'category_updated' );
		}

		if ( 'activate' === $action || 'deactivate' === $action ) {
			$is_active = 'activate' === $action ? 1 : 0;
			$wpdb->update(
				$table,
				array( 'is_active' => $is_active ),
				array( 'category' => $category ),
				array( '%d' ),
				array( '%s' )
			);
			self::redirect_with_message( 'success', 'category_updated' );
		}

		if ( 'delete' === $action ) {
			$wpdb->delete( $table, array( 'category' => $category ), array( '%s' ) );
			self::remove_category( $category );
			self::redirect_with_message( 'success', 'category_deleted' );
		}

		self::redirect_with_message( 'error', 'missing_fields' );
	}

	/**
	 * Handle import
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_import() {
		self::check_admin_nonce( 'fictop_import_fandoms', 'fictop_import_fandoms_nonce' );

		$count = 0;
		if ( ! Fictop_Fandoms::has_fandoms() ) {
			$count = Fictop_Fandoms::import_from_json();
		}
		$code = $count > 0 ? 'fandom_imported' : 'fandom_imported_none';

		self::redirect_with_message( 'success', $code );
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function display_notices() {
		if ( isset( $_GET['success'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$success  = sanitize_text_field( wp_unslash( $_GET['success'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$messages = array(
				'category_added'       => __( 'Category added.', 'fictopolis' ),
				'category_updated'     => __( 'Category updated.', 'fictopolis' ),
				'category_deleted'     => __( 'Category deleted.', 'fictopolis' ),
				'fandom_added'         => __( 'Fandom added.', 'fictopolis' ),
				'fandom_updated'       => __( 'Fandom updated.', 'fictopolis' ),
				'fandom_deleted'       => __( 'Fandom deleted.', 'fictopolis' ),
				'fandom_imported'      => __( 'Fandoms imported.', 'fictopolis' ),
				'fandom_imported_none' => __( 'No fandoms imported (file missing or already imported).', 'fictopolis' ),
			);

			if ( isset( $messages[ $success ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $messages[ $success ] ); ?></p>
				</div>
				<?php
			}
		}

		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$error    = sanitize_text_field( wp_unslash( $_GET['error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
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
	 * Get distinct categories
	 *
	 * @since 1.0.0
	 * @return string[]
	 */
	private static function get_categories() {
		$db_categories = self::get_category_slugs_from_db();
		$stored        = self::get_stored_categories();
		$merged        = array_unique( array_merge( $db_categories, $stored ) );
		sort( $merged, SORT_STRING );
		return $merged;
	}

	/**
	 * Get category slugs from database
	 *
	 * @since 1.0.0
	 * @return string[]
	 */
	private static function get_category_slugs_from_db() {
		global $wpdb;
		$rows = $wpdb->get_col( "SELECT DISTINCT category FROM {$wpdb->prefix}fictop_fandoms ORDER BY category ASC" );
		return array_filter( array_map( 'sanitize_title', $rows ) );
	}

	/**
	 * Get stored category list
	 *
	 * @since 1.0.0
	 * @return string[]
	 */
	private static function get_stored_categories() {
		$stored = get_option( 'fictop_fandom_categories', array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		return array_filter( array_map( 'sanitize_title', $stored ) );
	}

	/**
	 * Store category slug
	 *
	 * @since 1.0.0
	 * @param string $category Category slug.
	 * @return void
	 */
	private static function store_category( $category ) {
		if ( '' === $category ) {
			return;
		}
		$stored = self::get_stored_categories();
		if ( in_array( $category, $stored, true ) ) {
			return;
		}
		$stored[] = $category;
		update_option( 'fictop_fandom_categories', array_values( array_unique( $stored ) ) );
	}

	/**
	 * Remove category slug
	 *
	 * @since 1.0.0
	 * @param string $category Category slug.
	 * @return void
	 */
	private static function remove_category( $category ) {
		$stored = self::get_stored_categories();
		$stored = array_values(
			array_filter(
				$stored,
				function ( $item ) use ( $category ) {
					return $item !== $category;
				}
			)
		);
		update_option( 'fictop_fandom_categories', $stored );
	}

	/**
	 * Rename category slug
	 *
	 * @since 1.0.0
	 * @param string $old_name Old slug.
	 * @param string $new_name New slug.
	 * @return void
	 */
	private static function rename_category( $old_name, $new_name ) {
		if ( $old_name === $new_name ) {
			self::store_category( $new_name );
			return;
		}
		$stored   = self::get_stored_categories();
		$stored   = array_values(
			array_filter(
				$stored,
				function ( $item ) use ( $old_name ) {
					return $item !== $old_name;
				}
			)
		);
		$stored[] = $new_name;
		update_option( 'fictop_fandom_categories', array_values( array_unique( $stored ) ) );
	}

	/**
	 * Fetch all fandoms
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private static function get_all_fandoms() {
		global $wpdb;
		$sql = "SELECT id, name, slug, category, is_active
			FROM {$wpdb->prefix}fictop_fandoms
			ORDER BY category ASC, name ASC";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		return $wpdb->get_results( $sql, ARRAY_A );
	}

	/**
	 * Search fandoms
	 *
	 * @since 1.0.0
	 * @param string $search Search query.
	 * @return array
	 */
	private static function search_fandoms( $search ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( $search ) . '%';
		$sql  = "SELECT id, name, slug, category, is_active
			FROM {$wpdb->prefix}fictop_fandoms
			WHERE name LIKE %s
			ORDER BY name ASC
			LIMIT 200";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed table names, columns and conditions are joined to the query. Values go through prepare() or esc_sql().
		return $wpdb->get_results( $wpdb->prepare( $sql, $like ), ARRAY_A );
	}

	/**
	 * Group fandoms by category
	 *
	 * @since 1.0.0
	 * @param array $fandoms Fandom list.
	 * @return array
	 */
	private static function group_fandoms_by_category( $fandoms ) {
		$grouped = array();
		foreach ( $fandoms as $fandom ) {
			$category = $fandom['category'];
			if ( ! isset( $grouped[ $category ] ) ) {
				$grouped[ $category ] = array();
			}
			$grouped[ $category ][] = $fandom;
		}
		return $grouped;
	}

	/**
	 * Insert fandom record
	 *
	 * @since 1.0.0
	 * @param string $name Fandom name.
	 * @param string $category Category slug.
	 * @return void
	 */
	private static function insert_fandom( $name, $category ) {
		$clean_name = sanitize_text_field( $name );
		if ( '' === $clean_name || '' === $category ) {
			return;
		}
		$slug = sanitize_title( $clean_name );
		$slug = self::ensure_unique_slug( $slug );

		global $wpdb;
		$table = self::get_fandoms_table();
		$wpdb->insert(
			$table,
			array(
				'slug'      => $slug,
				'name'      => $clean_name,
				'category'  => $category,
				'is_active' => 1,
			),
			array( '%s', '%s', '%s', '%d' )
		);
	}

	/**
	 * Split comma-separated names
	 *
	 * @since 1.0.0
	 * @param string $names Raw list.
	 * @return string[]
	 */
	private static function split_names( $names ) {
		if ( '' === $names ) {
			return array();
		}
		$parts = array_map( 'trim', explode( ',', $names ) );
		$parts = array_filter(
			$parts,
			function ( $value ) {
				return '' !== $value;
			}
		);
		return array_values( $parts );
	}

	/**
	 * Check admin nonce and permissions
	 *
	 * @since 1.0.0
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
	 * @since 1.0.0
	 * @param string $type success|error.
	 * @param string $code Code.
	 * @return void
	 */
	private static function redirect_with_message( $type, $code ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => 'fictopolis-taxonomies',
					'tab'  => 'fandoms',
					$type  => $code,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Ensure unique slug
	 *
	 * @since 1.0.0
	 * @param string $slug Base slug.
	 * @return string
	 */
	private static function ensure_unique_slug( $slug, $exclude_id = 0 ) {
		global $wpdb;
		$base    = $slug ? $slug : 'fandom';
		$unique  = $base;
		$counter = 2;

		while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_fandoms WHERE slug = %s AND id != %d", $unique, $exclude_id ) ) > 0 ) {
			$unique = $base . '-' . $counter;
			++$counter;
		}

		return $unique;
	}

	/**
	 * Format category label
	 *
	 * @since 1.0.0
	 * @param string $slug Category slug.
	 * @return string
	 */
	private static function format_category_label( $slug ) {
		$label = str_replace( array( '-', '_' ), ' ', $slug );
		return ucwords( $label );
	}

	/**
	 * Get fandoms table name
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function get_fandoms_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_fandoms';
	}
}
