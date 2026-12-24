<?php
/**
 * Author Transfer Class
 *
 * Lets authors take their stories from one site to another.
 *
 * @package FanfictionManager
 * @since 2.15.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Author_Transfer
 *
 * The section of the dashboard where authors export and import their stories.
 *
 * @since 2.15.0
 */
class Fanfic_Author_Transfer {

	/**
	 * Query variable that says what a request does.
	 */
	const ACTION = 'fanfic_transfer';

	/**
	 * Nonce action.
	 */
	const NONCE = 'fanfic_author_transfer';

	/**
	 * How many files an author can export or import in an hour.
	 */
	const HOURLY_LIMIT = 10;

	/**
	 * Most messages about an import to show.
	 */
	const MAX_MESSAGES = 30;

	/**
	 * Register hooks
	 *
	 * @since 2.15.0
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_request' ), 4 );
	}

	/**
	 * Whether a user can import stories
	 *
	 * Suspended authors can only export.
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_import( $user_id ) {
		return $user_id && user_can( $user_id, 'edit_fanfiction_stories' ) && ! fanfic_is_user_suspended( $user_id );
	}

	/**
	 * Handle the forms of the dashboard
	 *
	 * @since 2.15.0
	 * @return void
	 */
	public static function handle_request() {
		// phpcs:ignore WordPress.Security.NonceVerification -- Checked below.
		$action = isset( $_GET[ self::ACTION ] ) ? sanitize_key( wp_unslash( $_GET[ self::ACTION ] ) ) : '';
		if ( ! in_array( $action, array( 'export', 'import' ), true ) || ! is_user_logged_in() || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}

		$user_id = get_current_user_id();
		$result  = self::check_request( $action, $user_id );
		if ( ! is_wp_error( $result ) ) {
			$result = 'export' === $action ? self::export( $user_id ) : self::import( $user_id );
		}

		if ( is_wp_error( $result ) ) {
			Fanfic_Flash_Messages::add_message( 'error', $result->get_error_message() );
		} else {
			self::add_report( $result );
		}

		wp_safe_redirect( fanfic_get_dashboard_url() );
		exit;
	}

	/**
	 * Check whether a request is allowed
	 *
	 * @since 2.15.0
	 * @param string $action  "export" or "import".
	 * @param int    $user_id User ID.
	 * @return true|WP_Error
	 */
	private static function check_request( $action, $user_id ) {
		if ( Fanfic_Import::is_upload_too_large() ) {
			return Fanfic_Import::get_too_large_error();
		}
		if ( ! isset( $_POST['fanfic_transfer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_transfer_nonce'] ) ), self::NONCE ) ) {
			return new WP_Error( 'nonce', __( 'Security check failed. Please try again.', 'fanfiction-manager' ) );
		}
		if ( 'import' === $action && ! self::can_import( $user_id ) ) {
			return new WP_Error( 'permission', __( 'You do not have permission to import stories.', 'fanfiction-manager' ) );
		}

		$key = 'author_' . $action;
		if ( Fanfic_Rate_Limit::is_rate_limited( $user_id, $key, self::HOURLY_LIMIT, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limit', __( 'You did this too many times. Please try again in an hour.', 'fanfiction-manager' ) );
		}
		Fanfic_Rate_Limit::increment_counter( $user_id, $key, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Send the file with the stories of an author
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return WP_Error Only when it fails. Otherwise the request ends here.
	 */
	private static function export( $user_id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$path   = wp_tempnam( 'fanfic-export' );
		$result = Fanfic_Export::export_author( $path, $user_id );
		if ( is_wp_error( $result ) ) {
			wp_delete_file( $path );
			return $result;
		}

		Fanfic_Export::send_file( $path, Fanfic_Export::get_file_name( 'stories', 'zip' ) );
	}

	/**
	 * Import the uploaded file
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return array|WP_Error Report.
	 */
	private static function import( $user_id ) {
		// phpcs:ignore WordPress.Security -- The nonce is checked before, and the file when it is read.
		$path = Fanfic_Import::validate_uploaded_file( isset( $_FILES['fanfic_transfer_file'] ) ? $_FILES['fanfic_transfer_file'] : null, 'zip' );

		return is_wp_error( $path ) ? $path : Fanfic_Import::import_author( $path, $user_id );
	}

	/**
	 * Tell the author what was imported
	 *
	 * @since 2.15.0
	 * @param array $report Report.
	 * @return void
	 */
	private static function add_report( $report ) {
		Fanfic_Flash_Messages::add_message( $report['stories'] ? 'success' : 'info', implode( ' ', Fanfic_Import::get_summary( $report ) ) );
		if ( $report['stories'] ) {
			Fanfic_Flash_Messages::add_message( 'info', __( 'The imported stories are hidden. Check them and make them visible when you want.', 'fanfiction-manager' ) );
		}
		foreach ( array_slice( $report['messages'], 0, self::MAX_MESSAGES ) as $message ) {
			Fanfic_Flash_Messages::add_message( 'warning', $message );
		}
	}

	/**
	 * Render the section of the dashboard
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function render_section( $user_id ) {
		$url         = fanfic_get_dashboard_url();
		$has_stories = (bool) Fanfic_Export::get_story_ids(
			array(
				'author'         => $user_id,
				'posts_per_page' => 1,
			)
		);
		?>
		<section class="fanfic-dashboard-transfer" id="my-files" aria-labelledby="transfer-heading">
			<h2 id="transfer-heading"><?php esc_html_e( 'Take your stories with you', 'fanfiction-manager' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Save your stories in a file, with their chapters, images, genres, warnings and age rating. You can import the file in your account on another site that uses this plugin. Views, votes and comments stay here.', 'fanfiction-manager' ); ?></p>

			<?php if ( $has_stories ) : ?>
				<form method="post" action="<?php echo esc_url( add_query_arg( self::ACTION, 'export', $url ) ); ?>" class="fanfic-form-field">
					<?php wp_nonce_field( self::NONCE, 'fanfic_transfer_nonce', false ); ?>
					<button type="submit" class="fanfic-button">
						<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Export My Stories', 'fanfiction-manager' ), 'dashicons-download' ) ); ?>
					</button>
				</form>
			<?php endif; ?>

			<?php if ( self::can_import( $user_id ) ) : ?>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( add_query_arg( self::ACTION, 'import', $url ) ); ?>" class="fanfic-form-field">
					<?php wp_nonce_field( self::NONCE, 'fanfic_transfer_nonce', false ); ?>
					<label for="fanfic_transfer_file"><?php esc_html_e( 'File exported from another site', 'fanfiction-manager' ); ?></label>
					<input type="file" id="fanfic_transfer_file" name="fanfic_transfer_file" class="fanfic-input" accept=".zip" aria-describedby="fanfic_transfer_help" required>
					<p class="description" id="fanfic_transfer_help">
						<?php
						/* translators: %s: size, for example 64 MB */
						echo esc_html( sprintf( __( 'ZIP file, up to %s. The stories arrive hidden, so you can check them first.', 'fanfiction-manager' ), size_format( wp_max_upload_size() ) ) );
						?>
					</p>
					<button type="submit" class="fanfic-button secondary">
						<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Import Stories', 'fanfiction-manager' ), 'dashicons-upload' ) ); ?>
					</button>
				</form>
			<?php endif; ?>
		</section>
		<?php
	}
}
