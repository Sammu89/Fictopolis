<?php
/**
 * Export/Import Admin Interface Class
 *
 * The page where the owner of the site exports and imports content and settings.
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
 * Class Fictop_Export_Import_Admin
 *
 * @since 1.0.0
 */
class Fictop_Export_Import_Admin {

	/**
	 * Requests of this page, with the function that handles each one.
	 */
	const ACTIONS = array(
		'fictop_export_content'  => 'export_content',
		'fictop_export_settings' => 'export_settings',
		'fictop_import_content'  => 'import_content',
		'fictop_import_settings' => 'import_settings',
	);

	/**
	 * Start of the transient with the result to show to a user.
	 */
	const RESULT_TRANSIENT = 'fictop_transfer_result_';

	/**
	 * Initialize the export/import admin class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		foreach ( array_keys( self::ACTIONS ) as $action ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, 'handle_request' ) );
		}
	}

	/**
	 * Check a request of this page and handle it
	 *
	 * @since 2.15.0
	 * @return void
	 */
	public static function handle_request() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		if ( Fictop_Import::is_upload_too_large() ) {
			$result = Fictop_Import::get_too_large_error();
		} else {
			$action = substr( current_action(), strlen( 'admin_post_' ) );
			check_admin_referer( $action );
			$result = call_user_func( array( __CLASS__, self::ACTIONS[ $action ] ) );
		}

		if ( is_wp_error( $result ) ) {
			self::save_result( 'error', array( $result->get_error_message() ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-settings&tab=import-export' ) );
		exit;
	}

	/**
	 * Send a file with stories
	 *
	 * @since 2.15.0
	 * @return true|WP_Error True when the page shows the parts. A single file ends the request here.
	 */
	private static function export_content() {
		$path   = Fictop_Transfer_Files::get_private_path( 'export' );
		$result = self::start_content_export( $path );
		$result = is_wp_error( $result ) ? $result : Fictop_Export::advance( $path );
		if ( is_wp_error( $result ) ) {
			wp_delete_file( $path );
			return $result;
		}

		return Fictop_Transfer_Files::deliver_export( $path, Fictop_Export::get_file_name( 'content', 'zip' ), Fictop_Export::KIND_CONTENT, Fictop_Transfer_Files::get_requested_part_bytes() );
	}

	/**
	 * Prepare an export with the choices of the form
	 *
	 * @since 1.0.49
	 * @param string $path Path of the file to write.
	 * @return true|WP_Error
	 */
	public static function start_content_export( $path ) {
		$story_ids = array();
		if ( isset( $_POST['which'] ) && 'some' === $_POST['which'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in handle_request(), or by Fictop_AJAX_Security.
			$story_ids = isset( $_POST['story_ids'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['story_ids'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in handle_request(), or by Fictop_AJAX_Security.
			$story_ids = array_filter( $story_ids );
			if ( ! $story_ids ) {
				return new WP_Error( 'no_stories', __( 'Choose at least one story.', 'fictopolis' ) );
			}
		}
		$with_readers = ! empty( $_POST['with_readers'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in handle_request(), or by Fictop_AJAX_Security.

		return Fictop_Export::start_content( $path, $story_ids, $with_readers );
	}

	/**
	 * Send a file with the settings
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private static function export_settings() {
		$path = Fictop_Transfer_Files::get_private_path( 'settings' );
		file_put_contents( $path, wp_json_encode( Fictop_Settings_Transfer::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A private file that is sent and deleted in the next line.

		Fictop_Export::send_file( $path, Fictop_Export::get_file_name( 'settings', 'json' ) );
	}

	/**
	 * Import a content file, or only count what it has
	 *
	 * @since 2.15.0
	 * @return true|WP_Error
	 */
	private static function import_content() {
		$path = self::get_upload( 'zip' );
		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$dry_run = ! empty( $_POST['dry_run'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in handle_request().
		$report  = Fictop_Import::import_content( $path, $dry_run );
		if ( is_wp_error( $report ) ) {
			return $report;
		}

		self::save_content_result( $report, $dry_run );

		return true;
	}

	/**
	 * Keep the result of a content import, to show it on the next page
	 *
	 * @since 1.0.48
	 * @param array $report  Report.
	 * @param bool  $dry_run Whether nothing was imported.
	 * @return void
	 */
	public static function save_content_result( $report, $dry_run ) {
		$lines = Fictop_Import::get_summary( $report, $dry_run );
		if ( $dry_run ) {
			array_unshift( $lines, __( 'Nothing was changed. This is what the file would add:', 'fictopolis' ) );
		} elseif ( $report['users'] ) {
			$lines[] = __( 'The new accounts got no email. Their owners choose a password with the "Lost your password?" link of the login page.', 'fictopolis' );
		}

		self::save_result(
			$dry_run ? 'info' : ( $report['messages'] || $report['remaining'] ? 'warning' : 'success' ),
			$lines,
			$report['messages']
		);
	}

	/**
	 * Import a settings file from the form
	 *
	 * @since 2.15.0
	 * @return true|WP_Error
	 */
	private static function import_settings() {
		$path = self::get_upload( 'json' );

		return is_wp_error( $path ) ? $path : self::import_settings_file( $path );
	}

	/**
	 * Import a settings file, and keep the result to show it on the next page
	 *
	 * @since 1.0.48
	 * @param string $path File.
	 * @return true|WP_Error
	 */
	public static function import_settings_file( $path ) {
		$data = Fictop_Import::read_settings( $path );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$count = Fictop_Settings_Transfer::import( $data );
		self::save_result(
			'success',
			array(
				__( 'Settings imported.', 'fictopolis' ),
				/* translators: 1: number of pages, 2: number of layouts */
				sprintf( __( 'Pages of the plugin changed: %1$d. Layouts imported: %2$d.', 'fictopolis' ), $count['pages'], $count['layouts'] ),
				/* translators: 1: number of added items, 2: number of changed items */
				sprintf( __( 'Classifications: %1$d added, %2$d changed.', 'fictopolis' ), $count['added'], $count['updated'] ),
			)
		);

		return true;
	}

	/**
	 * Keep a result for the next page that the current user opens
	 *
	 * @since 1.0.48
	 * @param string   $type  Type of notice.
	 * @param string[] $lines Sentences.
	 * @param string[] $more  List below them.
	 * @return void
	 */
	private static function save_result( $type, $lines, $more = array() ) {
		set_transient(
			self::RESULT_TRANSIENT . get_current_user_id(),
			array(
				'type'  => $type,
				'lines' => $lines,
				'more'  => $more,
			),
			10 * MINUTE_IN_SECONDS
		);
	}

	/**
	 * Get the uploaded file
	 *
	 * @since 2.15.0
	 * @param string $extension Expected extension.
	 * @return string|WP_Error Path.
	 */
	private static function get_upload( $extension ) {
		return Fictop_Import::validate_uploaded_file( isset( $_FILES['file'] ) ? $_FILES['file'] : null, $extension ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked in handle_request(). validate_uploaded_file() checks it.
	}

	/**
	 * Render the export/import admin page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		self::render_result();
		Fictop_Transfer_Files::enqueue_script();
		?>
		<div class="notice notice-info inline fictop-transfer-warning">
			<p>
				<strong><?php esc_html_e( 'This is not a full backup of the site.', 'fictopolis' ); ?></strong>
				<?php esc_html_e( 'It only exports the stories and the settings of Fictopolis. The theme, your own pages, the other plugins and the passwords stay out. For a full backup, ask the company that hosts your site.', 'fictopolis' ); ?>
			</p>
		</div>

		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'The stories', 'fictopolis' ); ?></h2>
			</div>
			<div class="fictop-transfer-block" id="fictop-export">
				<h3><?php esc_html_e( 'Export the stories', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'Creates a file with the stories, to import on another site or to keep safe. Nothing changes on this site.', 'fictopolis' ); ?></p>
				<ul class="ul-disc">
					<li><strong><?php esc_html_e( 'It has:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'the stories, hidden ones too, with their chapters, images, classifications, series, comments, votes and views, and the accounts of the authors, with their email addresses.', 'fictopolis' ); ?></li>
					<li><strong><?php esc_html_e( 'It never has:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'passwords, IP addresses, reports and blocks.', 'fictopolis' ); ?></li>
				</ul>
				<?php self::render_form_start( 'fictop_export_content', Fictop_Export::KIND_CONTENT, 'export' ); ?>
					<?php self::render_story_choice(); ?>
					<p>
						<label>
							<input type="checkbox" name="with_readers" value="1" aria-describedby="fictop-readers-help">
							<?php esc_html_e( 'Export the accounts of the readers too', 'fictopolis' ); ?>
						</label>
					</p>
					<p class="description" id="fictop-readers-help"><?php esc_html_e( 'On: the readers get an account on the other site, with their name and email address, and keep their comments, votes, collections and the stories they follow. They ask for a new password there. Off: the comments keep only the name, the votes only count for the total, and the rest of the readers stays out.', 'fictopolis' ); ?></p>
					<p class="description"><?php esc_html_e( 'Keep the file in a safe place, because it has email addresses.', 'fictopolis' ); ?></p>
					<?php Fictop_Transfer_Files::render_size_field( 'fictop-part-size', 'small-text' ); ?>
					<?php submit_button( __( 'Export the stories', 'fictopolis' ), 'primary', 'submit', true, array( 'id' => 'fictop-export-content' ) ); ?>
				</form>
				<?php Fictop_Transfer_Files::render_parts( Fictop_Export::KIND_CONTENT, 'button' ); ?>
			</div>

			<div class="fictop-transfer-block">
				<h3><?php esc_html_e( 'Import the stories', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'Adds the stories of the file to this site. Stories that are already here are not repeated or changed.', 'fictopolis' ); ?></p>
				<p><?php esc_html_e( 'People are recognized by their email address. Those who do not have an account here get one, and nobody gets an email.', 'fictopolis' ); ?></p>
				<?php self::render_form_start( 'fictop_import_content', Fictop_Export::KIND_CONTENT ); ?>
					<?php self::render_file_field( 'fictop-content-file', __( 'Files with the stories', 'fictopolis' ), __( 'If the export has several files, choose them all at once: hold Ctrl (or ⌘ on a Mac) and click each one. On a phone, tap and hold the first one, then tap the others. The order does not matter, but none can be missing.', 'fictopolis' ) ); ?>
					<p>
						<label>
							<input type="checkbox" name="dry_run" value="1" aria-describedby="fictop-dry-run-help">
							<?php esc_html_e( 'See first what will be imported', 'fictopolis' ); ?>
						</label>
					</p>
					<p class="description" id="fictop-dry-run-help"><?php esc_html_e( 'Shows what the file has, and changes nothing.', 'fictopolis' ); ?></p>
					<?php submit_button( __( 'Import the stories', 'fictopolis' ), 'secondary', 'submit', true, array( 'id' => 'fictop-import-content' ) ); ?>
				</form>
			</div>
		</div>

		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'The settings', 'fictopolis' ); ?></h2>
			</div>
			<div class="fictop-transfer-block">
				<h3><?php esc_html_e( 'Export the settings', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'Use it to start another site like this one, to try changes on a test site first, or to be able to go back before you change many things.', 'fictopolis' ); ?></p>
				<ul class="ul-disc">
					<li><strong><?php esc_html_e( 'It has:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'the options, the appearance, the titles and texts of the pages of the plugin, the layouts that you made, the texts of the emails and the classifications.', 'fictopolis' ); ?></li>
					<li><strong><?php esc_html_e( 'It does not have:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'the reCAPTCHA keys and the addresses of the pages, because they are different on each site, and the widgets and menus, because they belong to WordPress.', 'fictopolis' ); ?></li>
				</ul>
				<?php self::render_form_start( 'fictop_export_settings' ); ?>
					<?php submit_button( __( 'Export the settings', 'fictopolis' ), 'primary', 'submit', true, array( 'id' => 'fictop-export-settings' ) ); ?>
				</form>
			</div>

			<div class="fictop-transfer-block">
				<h3><?php esc_html_e( 'Import the settings', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'Replaces the settings, the pages of the plugin and the layouts of this site with the ones in the file. Classifications that are missing here are added, and none is deleted.', 'fictopolis' ); ?></p>
				<p class="description"><?php esc_html_e( 'There is no way back. Export the settings that you have now first. Images inside the texts of the pages are not in the file: they are still shown from the other site.', 'fictopolis' ); ?></p>
				<?php self::render_form_start( 'fictop_import_settings', Fictop_Settings_Transfer::KIND ); ?>
					<?php self::render_file_field( 'fictop-settings-file', __( 'File with the settings (.json)', 'fictopolis' ) ); ?>
					<?php submit_button( __( 'Import the settings', 'fictopolis' ), 'secondary', 'submit', true, array( 'id' => 'fictop-import-settings' ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the result of the last import
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private static function render_result() {
		$key    = self::RESULT_TRANSIENT . get_current_user_id();
		$result = get_transient( $key );
		if ( ! is_array( $result ) ) {
			return;
		}
		delete_transient( $key );
		?>
		<div class="notice notice-<?php echo esc_attr( $result['type'] ); ?> is-dismissible">
			<?php foreach ( $result['lines'] as $line ) : ?>
				<p><?php echo esc_html( $line ); ?></p>
			<?php endforeach; ?>
			<?php if ( ! empty( $result['more'] ) ) : ?>
				<ul class="ul-disc fictop-transfer-messages">
					<?php foreach ( $result['more'] as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the start of a form
	 *
	 * The action is in the address, because PHP drops the fields of a file that is too large.
	 *
	 * @since 2.15.0
	 * @param string $action Action.
	 * @param string $kind   Kind of file that the script exports or imports, if any.
	 * @param string $what   "import" or "export".
	 * @return void
	 */
	private static function render_form_start( $action, $kind = '', $what = 'import' ) {
		printf(
			'<form method="post" action="%1$s"%2$s>',
			esc_url( add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) ) ),
			$kind ? ' enctype="multipart/form-data" data-fictop-' . esc_attr( $what ) . '="' . esc_attr( $kind ) . '"' : ''
		);
		wp_nonce_field( $action, '_wpnonce', false );
	}

	/**
	 * Render a file field
	 *
	 * @since 2.15.0
	 * @param string $id    ID of the field.
	 * @param string $label Label.
	 * @param string $help  Text below the field.
	 * @return void
	 */
	private static function render_file_field( $id, $label, $help = '' ) {
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<input type="file" id="<?php echo esc_attr( $id ); ?>" name="file" aria-describedby="<?php echo esc_attr( $id ); ?>-help" required>
		</p>
		<p class="description" id="<?php echo esc_attr( $id ); ?>-help">
			<?php echo esc_html( $help ); ?>
			<?php Fictop_Transfer_Files::render_size_limit(); ?>
		</p>
		<?php
	}

	/**
	 * Render the choice between all stories and some
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private static function render_story_choice() {
		global $wpdb;

		// One query with only what the list shows, because a site can have thousands of stories.
		$stories = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_status, u.display_name FROM {$wpdb->posts} p LEFT JOIN {$wpdb->users} u ON u.ID = p.post_author
			WHERE p.post_type = 'fictopolis_story' AND p.post_status IN ('publish', 'draft', 'pending', 'private', 'future') ORDER BY p.post_title, p.ID"
		);
		?>
		<fieldset class="fictop-story-choice">
			<legend class="screen-reader-text"><?php esc_html_e( 'Stories to export', 'fictopolis' ); ?></legend>
			<p>
				<label>
					<input type="radio" name="which" value="all" checked>
					<?php
					/* translators: %s: number of stories */
					echo esc_html( sprintf( __( 'All stories (%s)', 'fictopolis' ), number_format_i18n( count( $stories ) ) ) );
					?>
				</label>
				<label>
					<input type="radio" name="which" value="some">
					<?php esc_html_e( 'Only the stories I choose', 'fictopolis' ); ?>
				</label>
			</p>
			<div class="fictop-story-picker" hidden>
				<input type="hidden" name="story_ids" value="">
				<label class="screen-reader-text" for="fictop-story-filter"><?php esc_html_e( 'Filter by title or author', 'fictopolis' ); ?></label>
				<input type="search" id="fictop-story-filter" class="widefat" placeholder="<?php esc_attr_e( 'Filter by title or author', 'fictopolis' ); ?>">
				<p>
					<button type="button" class="button button-small" data-fictop-select="all"><?php esc_html_e( 'Select the ones shown', 'fictopolis' ); ?></button>
					<button type="button" class="button button-small" data-fictop-select="none"><?php esc_html_e( 'Clear', 'fictopolis' ); ?></button>
					<span class="fictop-story-count" aria-live="polite"></span>
				</p>
				<ul>
					<?php foreach ( $stories as $story ) : ?>
						<li>
							<label>
								<input type="checkbox" value="<?php echo absint( $story->ID ); ?>">
								<?php echo esc_html( $story->post_title ); ?>
								<span class="description">
									<?php
									echo esc_html( '· ' . $story->display_name );
									if ( 'publish' !== $story->post_status ) {
										echo ' · ' . esc_html__( 'Hidden', 'fictopolis' );
									}
									?>
								</span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</fieldset>
		<?php
	}
}
