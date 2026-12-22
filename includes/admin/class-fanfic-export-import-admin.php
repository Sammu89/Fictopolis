<?php
/**
 * Export/Import Admin Interface Class
 *
 * Handles the admin interface for CSV export and import functionality.
 *
 * @package FanfictionManager
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Export_Import_Admin
 *
 * Manages the export/import admin page and AJAX handlers.
 *
 * @since 1.0.0
 */
class Fanfic_Export_Import_Admin {

	/**
	 * Initialize the export/import admin class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Handle export requests
		add_action( 'admin_post_fanfic_export_stories', array( __CLASS__, 'handle_export_stories' ) );
		add_action( 'admin_post_fanfic_export_chapters', array( __CLASS__, 'handle_export_chapters' ) );
		add_action( 'admin_post_fanfic_export_taxonomies', array( __CLASS__, 'handle_export_taxonomies' ) );

		// Handle import requests
		add_action( 'admin_post_fanfic_import_upload', array( __CLASS__, 'handle_import_upload' ) );
	}

	/**
	 * Render the export/import admin page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Get export statistics
		$stats = Fanfic_Export::get_export_stats();

		?>
		<div class="fanfic-export-import-admin">
			<?php self::display_notices(); ?>
			<p><?php esc_html_e( 'Export visible stories, chapters and taxonomies to CSV files, or add them from CSV files.', 'fanfiction-manager' ); ?></p>
			<p><?php esc_html_e( 'The files hold text, genres and status. They do not hold covers, fandoms, warnings, tags, comments, users or interactions, so they do not replace a site backup.', 'fanfiction-manager' ); ?></p>
			<p><?php esc_html_e( 'To copy stories, import the taxonomies file first, then stories, then chapters. Imported stories stay hidden until you publish them.', 'fanfiction-manager' ); ?></p>

			<div class="fanfic-export-import-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">

				<!-- Export Section -->
				<div class="fanfic-export-section">
					<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
						<h2 style="margin-top: 0;"><?php esc_html_e( 'Export Data', 'fanfiction-manager' ); ?></h2>
						<p><?php esc_html_e( 'Download your data as CSV files.', 'fanfiction-manager' ); ?></p>

						<!-- Export Statistics -->
						<div class="fanfic-export-stats" style="background: #f8f9fa; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
							<h3 style="margin-top: 0; font-size: 14px;"><?php esc_html_e( 'Available Data', 'fanfiction-manager' ); ?></h3>
							<ul style="margin: 0; padding-left: 20px;">
								<li>
									<?php
									printf(
										/* translators: %d: number of stories */
										esc_html__( 'Stories: %d visible', 'fanfiction-manager' ),
										absint( $stats['total_stories'] )
									);
									?>
								</li>
								<li>
									<?php
									printf(
										/* translators: %d: number of chapters */
										esc_html__( 'Chapters: %d visible', 'fanfiction-manager' ),
										absint( $stats['total_chapters'] )
									);
									?>
								</li>
								<li>
									<?php
									printf(
										/* translators: %d: number of genres */
										esc_html__( 'Genres: %d', 'fanfiction-manager' ),
										absint( $stats['total_genres'] )
									);
									?>
								</li>
								<li>
									<?php
									printf(
										/* translators: %d: number of statuses */
										esc_html__( 'Statuses: %d', 'fanfiction-manager' ),
										absint( $stats['total_statuses'] )
									);
									?>
								</li>
							</ul>
						</div>

						<!-- Export Stories -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom: 15px;">
							<input type="hidden" name="action" value="fanfic_export_stories">
							<?php wp_nonce_field( 'fanfic_export_stories_nonce', 'fanfic_export_stories_nonce' ); ?>

							<h3 style="font-size: 14px; margin-bottom: 10px;">
								<span class="dashicons dashicons-book" style="vertical-align: middle;"></span>
								<?php esc_html_e( 'Export Stories', 'fanfiction-manager' ); ?>
							</h3>
							<p class="description" style="margin-bottom: 10px;">
								<?php esc_html_e( 'Export all visible stories with metadata, genres, status, views, and ratings.', 'fanfiction-manager' ); ?>
							</p>
							<?php submit_button( __( 'Download Stories CSV', 'fanfiction-manager' ), 'secondary', 'submit', false, array( 'style' => 'margin-top: 10px;' ) ); ?>
						</form>

						<hr style="margin: 20px 0;">

						<!-- Export Chapters -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom: 15px;">
							<input type="hidden" name="action" value="fanfic_export_chapters">
							<?php wp_nonce_field( 'fanfic_export_chapters_nonce', 'fanfic_export_chapters_nonce' ); ?>

							<h3 style="font-size: 14px; margin-bottom: 10px;">
								<span class="dashicons dashicons-media-text" style="vertical-align: middle;"></span>
								<?php esc_html_e( 'Export Chapters', 'fanfiction-manager' ); ?>
							</h3>
							<p class="description" style="margin-bottom: 10px;">
								<?php esc_html_e( 'Export all visible chapters with their content, metadata, views, and ratings.', 'fanfiction-manager' ); ?>
							</p>
							<?php submit_button( __( 'Download Chapters CSV', 'fanfiction-manager' ), 'secondary', 'submit', false, array( 'style' => 'margin-top: 10px;' ) ); ?>
						</form>

						<hr style="margin: 20px 0;">

						<!-- Export Taxonomies -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="fanfic_export_taxonomies">
							<?php wp_nonce_field( 'fanfic_export_taxonomies_nonce', 'fanfic_export_taxonomies_nonce' ); ?>

							<h3 style="font-size: 14px; margin-bottom: 10px;">
								<span class="dashicons dashicons-tag" style="vertical-align: middle;"></span>
								<?php esc_html_e( 'Export Taxonomies', 'fanfiction-manager' ); ?>
							</h3>
							<p class="description" style="margin-bottom: 10px;">
								<?php esc_html_e( 'Export all genres, statuses, and custom taxonomies with their hierarchies.', 'fanfiction-manager' ); ?>
							</p>
							<?php submit_button( __( 'Download Taxonomies CSV', 'fanfiction-manager' ), 'secondary', 'submit', false, array( 'style' => 'margin-top: 10px;' ) ); ?>
						</form>
					</div>
				</div>

				<!-- Import Section -->
				<div class="fanfic-import-section">
					<div style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
						<h2 style="margin-top: 0;"><?php esc_html_e( 'Import Data', 'fanfiction-manager' ); ?></h2>
						<p><?php esc_html_e( 'Upload CSV files to import stories, chapters, or taxonomies.', 'fanfiction-manager' ); ?></p>

						<!-- Import Form -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" id="fanfic-import-form">
							<input type="hidden" name="action" value="fanfic_import_upload">
							<?php wp_nonce_field( 'fanfic_import_upload_nonce', 'fanfic_import_upload_nonce' ); ?>

							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th scope="row">
											<label for="import_type"><?php esc_html_e( 'Import Type', 'fanfiction-manager' ); ?></label>
										</th>
										<td>
											<select name="import_type" id="import_type" required>
												<option value=""><?php esc_html_e( '-- Select Type --', 'fanfiction-manager' ); ?></option>
												<option value="stories"><?php esc_html_e( 'Stories', 'fanfiction-manager' ); ?></option>
												<option value="chapters"><?php esc_html_e( 'Chapters', 'fanfiction-manager' ); ?></option>
												<option value="taxonomies"><?php esc_html_e( 'Taxonomies', 'fanfiction-manager' ); ?></option>
											</select>
										</td>
									</tr>

									<tr>
										<th scope="row">
											<label for="csv_file"><?php esc_html_e( 'CSV File', 'fanfiction-manager' ); ?></label>
										</th>
										<td>
											<input type="file" name="csv_file" id="csv_file" accept=".csv" required>
											<p class="description">
												<?php esc_html_e( 'Maximum file size: 10MB. Only CSV files are allowed.', 'fanfiction-manager' ); ?>
											</p>
										</td>
									</tr>

									<tr>
										<th scope="row">
											<label for="dry_run"><?php esc_html_e( 'Dry Run', 'fanfiction-manager' ); ?></label>
										</th>
										<td>
											<label>
												<input type="checkbox" name="dry_run" id="dry_run" value="1" checked>
												<?php esc_html_e( 'Preview import without making changes (recommended)', 'fanfiction-manager' ); ?>
											</label>
											<p class="description">
												<?php esc_html_e( 'When enabled, the import will validate the CSV file and show what would be imported without actually creating any data.', 'fanfiction-manager' ); ?>
											</p>
										</td>
									</tr>
								</tbody>
							</table>

							<p class="submit">
								<?php submit_button( __( 'Upload and Process', 'fanfiction-manager' ), 'primary', 'submit', false ); ?>
							</p>
						</form>

						<!-- Sample CSV Format -->
						<hr style="margin: 30px 0;">
						<div class="fanfic-csv-format-info">
							<h3 style="font-size: 14px;"><?php esc_html_e( 'CSV Format Requirements', 'fanfiction-manager' ); ?></h3>

							<details style="margin: 15px 0;">
								<summary style="cursor: pointer; font-weight: 600; padding: 5px 0;">
									<?php esc_html_e( 'Stories CSV Format', 'fanfiction-manager' ); ?>
								</summary>
								<div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
									<p><strong><?php esc_html_e( 'Required columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>Title</code> - Story title</li>
										<li><code>Author ID</code> - WordPress user ID</li>
										<li><code>Introduction</code> - Story summary/excerpt</li>
										<li><code>Genres</code> - Pipe-separated (e.g., "Drama|Romance")</li>
										<li><code>Status</code> - Story status (e.g., "Ongoing")</li>
									</ul>
									<p><strong><?php esc_html_e( 'Optional columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>ID</code> - Story ID that the chapters file uses</li>
										<li><code>Publication Date</code> - Publication date</li>
										<li><code>Featured</code> - "Yes" or "No"</li>
									</ul>
								</div>
							</details>

							<details style="margin: 15px 0;">
								<summary style="cursor: pointer; font-weight: 600; padding: 5px 0;">
									<?php esc_html_e( 'Chapters CSV Format', 'fanfiction-manager' ); ?>
								</summary>
								<div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
									<p><strong><?php esc_html_e( 'Required columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>Story ID</code> - Parent story ID</li>
										<li><code>Title</code> - Chapter title (may be empty)</li>
										<li><code>Content</code> - Chapter content (HTML allowed)</li>
									</ul>
									<p><strong><?php esc_html_e( 'Optional columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>Chapter Number</code> - Next free number if empty</li>
										<li><code>Chapter Type</code> - "prologue", "chapter", or "epilogue"</li>
										<li><code>Publication Date</code> - Publication date</li>
									</ul>
								</div>
							</details>

							<details style="margin: 15px 0;">
								<summary style="cursor: pointer; font-weight: 600; padding: 5px 0;">
									<?php esc_html_e( 'Taxonomies CSV Format', 'fanfiction-manager' ); ?>
								</summary>
								<div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
									<p><strong><?php esc_html_e( 'Required columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>Taxonomy</code> - Taxonomy slug (e.g., "fanfiction_genre")</li>
										<li><code>Term Name</code> - Term name</li>
										<li><code>Slug</code> - Term slug</li>
									</ul>
									<p><strong><?php esc_html_e( 'Optional columns:', 'fanfiction-manager' ); ?></strong></p>
									<ul style="margin: 5px 0; padding-left: 20px;">
										<li><code>Parent Name</code> - Parent term name (for hierarchical)</li>
										<li><code>Description</code> - Term description</li>
									</ul>
								</div>
							</details>
						</div>
					</div>
				</div>
			</div>
		</div>

		<style>
		.fanfic-export-import-admin h2 {
			color: #1d2327;
			font-size: 18px;
		}
		.fanfic-export-import-admin h3 {
			color: #1d2327;
		}
		.fanfic-export-import-admin .button {
			display: inline-flex;
			align-items: center;
			gap: 5px;
		}
		.fanfic-export-import-admin .dashicons {
			font-size: 16px;
		}
		.fanfic-export-import-admin details summary {
			transition: color 0.2s;
		}
		.fanfic-export-import-admin details summary:hover {
			color: #2271b1;
		}
		.fanfic-export-import-admin code {
			background: #fff;
			padding: 2px 6px;
			border-radius: 3px;
			font-family: Consolas, Monaco, monospace;
			font-size: 13px;
		}
		@media (max-width: 1024px) {
			.fanfic-export-import-container {
				grid-template-columns: 1fr !important;
			}
		}
		</style>
		<?php
	}

	/**
	 * Handle export stories request
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_export_stories() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_export_stories_nonce'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_export_stories_nonce'] ) ), 'fanfic_export_stories_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		// Export stories
		Fanfic_Export::export_stories();
	}

	/**
	 * Handle export chapters request
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_export_chapters() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_export_chapters_nonce'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_export_chapters_nonce'] ) ), 'fanfic_export_chapters_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		// Export chapters
		Fanfic_Export::export_chapters();
	}

	/**
	 * Handle export taxonomies request
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_export_taxonomies() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_export_taxonomies_nonce'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_export_taxonomies_nonce'] ) ), 'fanfic_export_taxonomies_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		// Export taxonomies
		Fanfic_Export::export_taxonomies();
	}

	/**
	 * Handle import upload request
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_import_upload() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_import_upload_nonce'] ) ||
		     ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_import_upload_nonce'] ) ), 'fanfic_import_upload_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fanfiction-manager' ) );
		}

		// Get import type
		$import_type = isset( $_POST['import_type'] ) ? sanitize_text_field( wp_unslash( $_POST['import_type'] ) ) : '';
		if ( ! in_array( $import_type, array( 'stories', 'chapters', 'taxonomies' ), true ) ) {
			wp_die( esc_html__( 'Invalid import type.', 'fanfiction-manager' ) );
		}

		// Check if file was uploaded
		if ( empty( $_FILES['csv_file'] ) || empty( $_FILES['csv_file']['tmp_name'] ) ) {
			self::redirect_with_error( __( 'No file was uploaded.', 'fanfiction-manager' ) );
			return;
		}

		// Validate file
		$file_path = Fanfic_Import::validate_uploaded_file( $_FILES['csv_file'] );
		if ( is_wp_error( $file_path ) ) {
			self::redirect_with_error( $file_path->get_error_message() );
			return;
		}

		// Check if dry run
		$dry_run = isset( $_POST['dry_run'] ) && '1' === $_POST['dry_run'];

		// Process import based on type
		switch ( $import_type ) {
			case 'stories':
				$result = Fanfic_Import::import_stories( $file_path, $dry_run );
				break;
			case 'chapters':
				$result = Fanfic_Import::import_chapters( $file_path, $dry_run );
				break;
			case 'taxonomies':
				$result = Fanfic_Import::import_taxonomies( $file_path, $dry_run );
				break;
			default:
				$result = new WP_Error( 'invalid_type', __( 'Invalid import type.', 'fanfiction-manager' ) );
		}

		// Handle result
		if ( is_wp_error( $result ) ) {
			self::redirect_with_error( $result->get_error_message() );
			return;
		}

		// Prepare success message
		$success_count = $result['success_count'];
		$error_count   = $result['error_count'];

		$message = $dry_run
			/* translators: %d: number of rows */
			? sprintf( __( 'Dry run complete: %d rows can be imported. Nothing was changed.', 'fanfiction-manager' ), $success_count )
			/* translators: %d: number of rows */
			: sprintf( __( 'Import complete: %d rows imported.', 'fanfiction-manager' ), $success_count );

		if ( $error_count > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: error count */
				__( '%d errors occurred.', 'fanfiction-manager' ),
				$error_count
			);
		}

		self::store_result( $error_count > 0 ? 'warning' : 'success', $message, $result['errors'] );
		wp_safe_redirect( admin_url( 'admin.php?page=fanfiction-settings&tab=import-export' ) );
		exit;
	}

	/**
	 * Redirect with error message
	 *
	 * @since 1.0.0
	 * @param string $message Error message.
	 * @return void
	 */
	private static function redirect_with_error( $message ) {
		self::store_result( 'error', $message );
		wp_safe_redirect( admin_url( 'admin.php?page=fanfiction-settings&tab=import-export' ) );
		exit;
	}

	/**
	 * Keep the import result for the page that follows
	 *
	 * @since 2.7.0
	 * @param string $type    Notice type: success, warning or error.
	 * @param string $message Message.
	 * @param array  $errors  Optional. Row errors.
	 * @return void
	 */
	private static function store_result( $type, $message, $errors = array() ) {
		set_transient( 'fanfic_import_result_' . get_current_user_id(), compact( 'type', 'message', 'errors' ), 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Display the import result
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function display_notices() {
		$key    = 'fanfic_import_result_' . get_current_user_id();
		$result = get_transient( $key );
		if ( ! $result ) {
			return;
		}
		delete_transient( $key );
		?>
		<div class="notice notice-<?php echo esc_attr( $result['type'] ); ?> is-dismissible">
			<p><?php echo esc_html( $result['message'] ); ?></p>
			<?php if ( $result['errors'] ) : ?>
				<ul style="padding-left: 20px; max-height: 300px; overflow-y: auto; list-style: disc;">
					<?php foreach ( $result['errors'] as $error ) : ?>
						<li><?php echo esc_html( $error ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

}
