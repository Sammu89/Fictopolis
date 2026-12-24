<?php
/**
 * Export/Import Admin Interface Class
 *
 * The page where the owner of the site exports and imports content and settings.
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
 * @since 1.0.0
 */
class Fanfic_Export_Import_Admin {

	/**
	 * Requests of this page, with the function that handles each one.
	 */
	const ACTIONS = array(
		'fanfic_export_content'  => 'export_content',
		'fanfic_export_settings' => 'export_settings',
		'fanfic_import_content'  => 'import_content',
		'fanfic_import_settings' => 'import_settings',
	);

	/**
	 * Start of the transient with the result to show to a user.
	 */
	const RESULT_TRANSIENT = 'fanfic_transfer_result_';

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
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		if ( Fanfic_Import::is_upload_too_large() ) {
			$result = Fanfic_Import::get_too_large_error();
		} else {
			$action = substr( current_action(), strlen( 'admin_post_' ) );
			check_admin_referer( $action );
			$result = call_user_func( array( __CLASS__, self::ACTIONS[ $action ] ) );
		}

		if ( is_wp_error( $result ) ) {
			$result = array(
				'type'  => 'error',
				'lines' => array( $result->get_error_message() ),
			);
		}
		set_transient( self::RESULT_TRANSIENT . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );

		wp_safe_redirect( admin_url( 'admin.php?page=fanfiction-settings&tab=import-export' ) );
		exit;
	}

	/**
	 * Send a file with stories
	 *
	 * @since 2.15.0
	 * @return WP_Error Only when it fails. Otherwise the request ends here.
	 */
	private static function export_content() {
		// phpcs:disable WordPress.Security.NonceVerification -- Checked in handle_request().
		$story_ids = array();
		if ( isset( $_POST['which'] ) && 'some' === $_POST['which'] ) {
			$story_ids = isset( $_POST['story_ids'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['story_ids'] ) ) ) : array();
			$story_ids = array_filter( $story_ids );
			if ( ! $story_ids ) {
				return new WP_Error( 'no_stories', __( 'Choose at least one story.', 'fanfiction-manager' ) );
			}
		}
		$with_readers = ! empty( $_POST['with_readers'] );
		// phpcs:enable

		$path   = wp_tempnam( 'fanfic-export' );
		$result = Fanfic_Export::export_content( $path, $story_ids, $with_readers );
		if ( is_wp_error( $result ) ) {
			wp_delete_file( $path );
			return $result;
		}

		Fanfic_Export::send_file( $path, Fanfic_Export::get_file_name( 'content', 'zip' ) );
	}

	/**
	 * Send a file with the settings
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private static function export_settings() {
		$path = wp_tempnam( 'fanfic-settings' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $path, wp_json_encode( Fanfic_Settings_Transfer::export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) );

		Fanfic_Export::send_file( $path, Fanfic_Export::get_file_name( 'settings', 'json' ) );
	}

	/**
	 * Import a content file, or only count what it has
	 *
	 * @since 2.15.0
	 * @return array|WP_Error Result to show.
	 */
	private static function import_content() {
		$path = self::get_upload( 'zip' );
		if ( is_wp_error( $path ) ) {
			return $path;
		}

		$dry_run = ! empty( $_POST['dry_run'] ); // phpcs:ignore WordPress.Security.NonceVerification -- Checked in handle_request().
		$report  = Fanfic_Import::import_content( $path, $dry_run );
		if ( is_wp_error( $report ) ) {
			return $report;
		}

		$lines = Fanfic_Import::get_summary( $report, $dry_run );
		if ( $dry_run ) {
			array_unshift( $lines, __( 'Nothing was changed. This is what the file would add:', 'fanfiction-manager' ) );
		} elseif ( $report['users'] ) {
			$lines[] = __( 'The new accounts got no email. Their owners choose a password with the "Lost your password?" link of the login page.', 'fanfiction-manager' );
		}

		return array(
			'type'  => $dry_run ? 'info' : ( $report['messages'] || $report['remaining'] ? 'warning' : 'success' ),
			'lines' => $lines,
			'more'  => $report['messages'],
		);
	}

	/**
	 * Import a settings file
	 *
	 * @since 2.15.0
	 * @return array|WP_Error Result to show.
	 */
	private static function import_settings() {
		$path = self::get_upload( 'json' );
		$data = is_wp_error( $path ) ? $path : Fanfic_Import::read_settings( $path );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$count = Fanfic_Settings_Transfer::import( $data );

		return array(
			'type'  => 'success',
			'lines' => array(
				__( 'Settings imported.', 'fanfiction-manager' ),
				/* translators: 1: number of added items, 2: number of changed items */
				sprintf( __( 'Genres, fandoms, warnings, languages and other lists: %1$d added, %2$d changed.', 'fanfiction-manager' ), $count['added'], $count['updated'] ),
			),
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
		// phpcs:ignore WordPress.Security -- The nonce is checked in handle_request(), and the file when it is read.
		return Fanfic_Import::validate_uploaded_file( isset( $_FILES['file'] ) ? $_FILES['file'] : null, $extension );
	}

	/**
	 * Render the export/import admin page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fanfiction-manager' ) );
		}

		/* translators: %s: size, for example 64 MB */
		$size_help = sprintf( __( 'This server accepts files up to %s.', 'fanfiction-manager' ), size_format( wp_max_upload_size() ) );

		self::render_result();
		?>
		<div class="fanfic-transfer">
			<div class="card">
				<h2><?php esc_html_e( 'Export content', 'fanfiction-manager' ); ?></h2>
				<p><?php esc_html_e( 'A ZIP file with stories, hidden ones too: chapters, images, genres, fandoms, warnings, tags, series, translations, authors, comments, views and votes.', 'fanfiction-manager' ); ?></p>
				<?php self::render_form_start( 'fanfic_export_content' ); ?>
					<?php self::render_story_choice(); ?>
					<p>
						<label>
							<input type="checkbox" name="with_readers" value="1" aria-describedby="fanfic-readers-help">
							<?php esc_html_e( 'Include the accounts of readers', 'fanfiction-manager' ); ?>
						</label>
					</p>
					<p class="description" id="fanfic-readers-help"><?php esc_html_e( 'With them, each comment, vote, follow and collection keeps its owner. Without them, comments keep only the name, votes stay as totals, and follows and collections of readers are left out.', 'fanfiction-manager' ); ?></p>
					<p class="description"><?php esc_html_e( 'The file always has the email addresses of the authors. Keep it in a safe place. It never has passwords, IP addresses, reports or blocks.', 'fanfiction-manager' ); ?></p>
					<?php submit_button( __( 'Export Content', 'fanfiction-manager' ), 'primary', 'submit', true, array( 'id' => 'fanfic-export-content' ) ); ?>
				</form>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'Import content', 'fanfiction-manager' ); ?></h2>
				<p><?php esc_html_e( 'Adds the stories of a content file. Stories that are already here are not repeated or changed.', 'fanfiction-manager' ); ?></p>
				<p><?php esc_html_e( 'Authors are recognized by their email address. An account is created for those who do not have one, and nobody gets an email.', 'fanfiction-manager' ); ?></p>
				<?php self::render_form_start( 'fanfic_import_content', true ); ?>
					<?php self::render_file_field( 'fanfic-content-file', __( 'Content file (.zip)', 'fanfiction-manager' ), '.zip', $size_help ); ?>
					<p>
						<label>
							<input type="checkbox" name="dry_run" value="1">
							<?php esc_html_e( 'Only check the file, without importing', 'fanfiction-manager' ); ?>
						</label>
					</p>
					<?php submit_button( __( 'Import Content', 'fanfiction-manager' ), 'secondary', 'submit', true, array( 'id' => 'fanfic-import-content' ) ); ?>
				</form>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'Export settings', 'fanfiction-manager' ); ?></h2>
				<p><?php esc_html_e( 'A file with the options, appearance, home page, email texts, and the lists of genres, statuses, fandoms, warnings, languages and your own taxonomies.', 'fanfiction-manager' ); ?></p>
				<p class="description"><?php esc_html_e( 'The reCAPTCHA keys, the pages and the addresses are left out, because they are different on each site.', 'fanfiction-manager' ); ?></p>
				<?php self::render_form_start( 'fanfic_export_settings' ); ?>
					<?php submit_button( __( 'Export Settings', 'fanfiction-manager' ), 'primary', 'submit', true, array( 'id' => 'fanfic-export-settings' ) ); ?>
				</form>
			</div>

			<div class="card">
				<h2><?php esc_html_e( 'Import settings', 'fanfiction-manager' ); ?></h2>
				<p><?php esc_html_e( 'Replaces the settings of this site with the ones in the file. The lists are completed, and nothing is deleted from them.', 'fanfiction-manager' ); ?></p>
				<p class="description"><?php esc_html_e( 'This cannot be undone. Export the current settings first if you may want them back.', 'fanfiction-manager' ); ?></p>
				<?php self::render_form_start( 'fanfic_import_settings', true ); ?>
					<?php self::render_file_field( 'fanfic-settings-file', __( 'Settings file (.json)', 'fanfiction-manager' ), '.json', $size_help ); ?>
					<?php submit_button( __( 'Import Settings', 'fanfiction-manager' ), 'secondary', 'submit', true, array( 'id' => 'fanfic-import-settings' ) ); ?>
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
				<ul class="ul-disc fanfic-transfer-messages">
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
	 * @param string $action   Action.
	 * @param bool   $has_file Whether the form uploads a file.
	 * @return void
	 */
	private static function render_form_start( $action, $has_file = false ) {
		printf(
			'<form method="post" action="%1$s"%2$s>',
			esc_url( add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) ) ),
			$has_file ? ' enctype="multipart/form-data"' : ''
		);
		wp_nonce_field( $action, '_wpnonce', false );
	}

	/**
	 * Render a file field
	 *
	 * @since 2.15.0
	 * @param string $id     ID of the field.
	 * @param string $label  Label.
	 * @param string $accept Extension.
	 * @param string $help   Text below the field.
	 * @return void
	 */
	private static function render_file_field( $id, $label, $accept, $help ) {
		?>
		<p>
			<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<input type="file" id="<?php echo esc_attr( $id ); ?>" name="file" accept="<?php echo esc_attr( $accept ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-help" required>
		</p>
		<p class="description" id="<?php echo esc_attr( $id ); ?>-help"><?php echo esc_html( $help ); ?></p>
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
			WHERE p.post_type = 'fanfiction_story' AND p.post_status IN ('publish', 'draft', 'pending', 'private', 'future') ORDER BY p.post_title, p.ID"
		);
		?>
		<fieldset class="fanfic-story-choice">
			<legend class="screen-reader-text"><?php esc_html_e( 'Stories to export', 'fanfiction-manager' ); ?></legend>
			<p>
				<label>
					<input type="radio" name="which" value="all" checked>
					<?php
					/* translators: %s: number of stories */
					echo esc_html( sprintf( __( 'All stories (%s)', 'fanfiction-manager' ), number_format_i18n( count( $stories ) ) ) );
					?>
				</label><br>
				<label>
					<input type="radio" name="which" value="some">
					<?php esc_html_e( 'Only the stories I choose', 'fanfiction-manager' ); ?>
				</label>
			</p>
			<div class="fanfic-story-picker" hidden>
				<input type="hidden" name="story_ids" value="">
				<label class="screen-reader-text" for="fanfic-story-filter"><?php esc_html_e( 'Filter by title or author', 'fanfiction-manager' ); ?></label>
				<input type="search" id="fanfic-story-filter" class="widefat" placeholder="<?php esc_attr_e( 'Filter by title or author', 'fanfiction-manager' ); ?>">
				<p>
					<button type="button" class="button button-small" data-fanfic-select="all"><?php esc_html_e( 'Select the ones shown', 'fanfiction-manager' ); ?></button>
					<button type="button" class="button button-small" data-fanfic-select="none"><?php esc_html_e( 'Clear', 'fanfiction-manager' ); ?></button>
					<span class="fanfic-story-count" aria-live="polite"></span>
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
										echo ' · ' . esc_html__( 'Hidden', 'fanfiction-manager' );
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
