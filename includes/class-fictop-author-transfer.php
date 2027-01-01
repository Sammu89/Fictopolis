<?php
/**
 * Author Transfer Class
 *
 * Lets authors take their stories from one site to another.
 *
 * @package Fictopolis
 * @since 2.15.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Author_Transfer
 *
 * The section of the dashboard where authors export and import their stories.
 *
 * @since 2.15.0
 */
class Fictop_Author_Transfer {

	/**
	 * Query variable that says what a request does.
	 */
	const ACTION = 'fictop_transfer';

	/**
	 * Nonce action.
	 */
	const NONCE = 'fictop_author_transfer';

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
		return $user_id && user_can( $user_id, 'edit_fictopolis_stories' ) && ! fictop_is_user_suspended( $user_id );
	}

	/**
	 * Handle the forms of the dashboard
	 *
	 * @since 2.15.0
	 * @return void
	 */
	public static function handle_request() {
		$action = isset( $_GET[ self::ACTION ] ) ? sanitize_key( wp_unslash( $_GET[ self::ACTION ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- check_request() verifies it below.
		if ( ! in_array( $action, array( 'export', 'import' ), true ) || ! is_user_logged_in() || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}

		$user_id = get_current_user_id();
		$result  = self::check_request( $action, $user_id );
		if ( ! is_wp_error( $result ) ) {
			$result = 'export' === $action ? self::export( $user_id ) : self::import( $user_id );
		}

		if ( is_wp_error( $result ) ) {
			Fictop_Flash_Messages::add_message( 'error', $result->get_error_message() );
		} elseif ( is_array( $result ) ) {
			self::add_report( $result );
		}

		wp_safe_redirect( fictop_get_dashboard_url( 'account' ) . ( true === $result ? '#my-files' : '' ) );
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
		if ( Fictop_Import::is_upload_too_large() ) {
			return Fictop_Import::get_too_large_error();
		}
		if ( ! isset( $_POST['fictop_transfer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_transfer_nonce'] ) ), self::NONCE ) ) {
			return new WP_Error( 'nonce', __( 'Security check failed. Please try again.', 'fictopolis' ) );
		}
		if ( 'import' === $action && ! self::can_import( $user_id ) ) {
			return new WP_Error( 'permission', __( 'You do not have permission to import stories.', 'fictopolis' ) );
		}

		return self::count_attempt( $action, $user_id );
	}

	/**
	 * Count an export or import, and refuse it when there were too many
	 *
	 * @since 1.0.48
	 * @param string $action  "export" or "import".
	 * @param int    $user_id User ID.
	 * @return true|WP_Error
	 */
	public static function count_attempt( $action, $user_id ) {
		$key = 'author_' . $action;
		if ( Fictop_Rate_Limit::is_rate_limited( $user_id, $key, self::HOURLY_LIMIT, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limit', __( 'You did this too many times. Please try again in an hour.', 'fictopolis' ) );
		}
		Fictop_Rate_Limit::increment_counter( $user_id, $key, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Send the file with the stories of an author
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return true|WP_Error True when the dashboard shows the parts. A single file ends the request here.
	 */
	private static function export( $user_id ) {
		$path   = Fictop_Transfer_Files::get_private_path( 'export' );
		$result = Fictop_Export::export_author( $path, $user_id );
		if ( is_wp_error( $result ) ) {
			wp_delete_file( $path );
			return $result;
		}

		return Fictop_Transfer_Files::deliver_export( $path, Fictop_Export::get_file_name( 'stories', 'zip' ), Fictop_Export::KIND_AUTHOR, Fictop_Transfer_Files::get_requested_part_bytes() );
	}

	/**
	 * Import the uploaded file
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return array|WP_Error Report.
	 */
	private static function import( $user_id ) {
		$path = Fictop_Import::validate_uploaded_file( isset( $_FILES['fictop_transfer_file'] ) ? $_FILES['fictop_transfer_file'] : null, 'zip' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- check_request() ran before. validate_uploaded_file() checks it.

		return is_wp_error( $path ) ? $path : Fictop_Import::import_author( $path, $user_id );
	}

	/**
	 * Tell the author what was imported
	 *
	 * @since 2.15.0
	 * @param array $report Report.
	 * @return void
	 */
	public static function add_report( $report ) {
		Fictop_Flash_Messages::add_message( $report['stories'] ? 'success' : 'info', implode( ' ', Fictop_Import::get_summary( $report ) ) );
		if ( $report['stories'] ) {
			Fictop_Flash_Messages::add_message( 'info', __( 'The imported stories are hidden. Check them and make them visible when you want.', 'fictopolis' ) );
		}
		foreach ( array_slice( $report['messages'], 0, self::MAX_MESSAGES ) as $message ) {
			Fictop_Flash_Messages::add_message( 'warning', $message );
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
		$url         = fictop_get_dashboard_url( 'account' );
		$has_stories = (bool) Fictop_Export::get_story_ids(
			array(
				'author'         => $user_id,
				'posts_per_page' => 1,
			)
		);
		?>
		<section class="fictop-dashboard-transfer" id="my-files" aria-label="<?php esc_attr_e( 'Take your stories with you', 'fictopolis' ); ?>">
			<p class="description"><?php esc_html_e( 'Save your stories in a file, with their chapters, images, genres, warnings and age rating. You can import the file in your account on another site that uses this plugin. Views, votes and comments stay here.', 'fictopolis' ); ?></p>

			<?php Fictop_Transfer_Files::enqueue_script(); ?>
			<?php if ( $has_stories ) : ?>
				<form method="post" data-fictop-export="<?php echo esc_attr( Fictop_Export::KIND_AUTHOR ); ?>" action="<?php echo esc_url( add_query_arg( self::ACTION, 'export', $url ) ); ?>" class="fictop-form-field">
					<?php wp_nonce_field( self::NONCE, 'fictop_transfer_nonce', false ); ?>
					<?php Fictop_Transfer_Files::render_size_field( 'fictop_transfer_part_size', 'fictop-input' ); ?>
					<button type="submit" class="fictop-button">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Export My Stories', 'fictopolis' ), 'dashicons-download' ) ); ?>
					</button>
				</form>
				<?php Fictop_Transfer_Files::render_parts( Fictop_Export::KIND_AUTHOR, 'fictop-button secondary' ); ?>
			<?php endif; ?>

			<?php if ( self::can_import( $user_id ) ) : ?>
				<form method="post" enctype="multipart/form-data" data-fictop-import="<?php echo esc_attr( Fictop_Export::KIND_AUTHOR ); ?>" action="<?php echo esc_url( add_query_arg( self::ACTION, 'import', $url ) ); ?>" class="fictop-form-field">
					<?php wp_nonce_field( self::NONCE, 'fictop_transfer_nonce', false ); ?>
					<label for="fictop_transfer_file"><?php esc_html_e( 'File exported from another site', 'fictopolis' ); ?></label>
					<input type="file" id="fictop_transfer_file" name="fictop_transfer_file" class="fictop-input" aria-describedby="fictop_transfer_help" required>
					<p class="description" id="fictop_transfer_help">
						<?php esc_html_e( 'Choose the ZIP file, or all the files of an export in parts. The stories arrive hidden, so you can check them first.', 'fictopolis' ); ?>
						<?php Fictop_Transfer_Files::render_size_limit(); ?>
					</p>
					<button type="submit" class="fictop-button secondary">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Import Stories', 'fictopolis' ), 'dashicons-upload' ) ); ?>
					</button>
				</form>
			<?php endif; ?>
		</section>
		<?php
	}
}
