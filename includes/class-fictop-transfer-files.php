<?php
/**
 * Transfer Files Class
 *
 * Runs exports and imports in several short requests, splits large exports into
 * parts, and receives files that are larger than the server accepts in one request.
 *
 * @package Fictopolis
 * @since 1.0.48
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Transfer_Files
 *
 * A part is one line of JSON that says which part it is, followed by a slice of
 * the exported file. The slices ignore where stories and images start, so a part
 * is never larger than the chosen size.
 *
 * The files stay in the temporary folder of the server, where visitors cannot
 * open them, for one day at most.
 *
 * @since 1.0.48
 */
class Fictop_Transfer_Files {

	/**
	 * AJAX action of the script that exports and imports.
	 */
	const UPLOAD_ACTION = 'fictop_transfer_upload';

	/**
	 * Query variable, and nonce action, of the download of a part.
	 */
	const PART_ACTION = 'fictop_export_part';

	/**
	 * What the first line of a part says it is.
	 */
	const PART_FORMAT = 'fictopolis-part';

	/**
	 * Most bytes of the first line of a part.
	 */
	const HEADER_BYTES = 512;

	/**
	 * Most parts of an export, because each one is a download. With more, the parts are larger.
	 */
	const MAX_PARTS = 200;

	/**
	 * Most bytes to send in one request, even when the server accepts more.
	 */
	const MAX_CHUNK_BYTES = 4 * MB_IN_BYTES;

	/**
	 * Size of the parts that the form proposes, in MB. Smaller exports have a single file.
	 */
	const DEFAULT_PART_SIZE = 50;

	/**
	 * Least seconds of work in one request, after the server stopped some.
	 */
	const MIN_SECONDS = 1;

	/**
	 * Largest file that an author can import.
	 */
	const MAX_AUTHOR_BYTES = 512 * MB_IN_BYTES;

	/**
	 * Start of the transient with the export of a user that waits for its downloads.
	 */
	const EXPORT_TRANSIENT = 'fictop_export_parts_';

	/**
	 * Start of the transient with the export of a user that is not finished.
	 */
	const EXPORT_JOB_TRANSIENT = 'fictop_export_job_';

	/**
	 * Start of the transient with the file that a user is sending.
	 */
	const UPLOAD_TRANSIENT = 'fictop_transfer_upload_';

	/**
	 * Register hooks
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'send_part' ), 1 );
		add_action( Fictop_Cron_Cleanup::CLEANUP_HOOK, array( __CLASS__, 'delete_old_files' ), 10, 0 );

		Fictop_AJAX_Security::register_ajax_handler(
			self::UPLOAD_ACTION,
			array( __CLASS__, 'handle_upload' ),
			true,
			array(
				// A large file needs many requests. Authors have a limit of files instead.
				'rate_limit' => false,
				// Suspended authors can export. Each step checks who can do it.
				'capability' => null,
			)
		);
	}

	/**
	 * Get the folder with the files of a user, and create it when it is missing
	 *
	 * @since 1.0.48
	 * @param int $user_id User ID.
	 * @return string Path with a slash at the end.
	 */
	private static function get_folder( $user_id ) {
		$folder = self::get_base_folder() . 'user-' . absint( $user_id ) . '/';
		if ( ! is_dir( $folder ) && wp_mkdir_p( $folder ) ) {
			// Other accounts of the same server may use the same temporary folder.
			@chmod( self::get_base_folder(), 0700 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Some systems do not have permissions.
		}
		self::deny_web_access();

		return $folder;
	}

	/**
	 * Get the path of a new private file of the current user, to write an export
	 *
	 * The file is created empty, in the folder that the web cannot read.
	 *
	 * @since 1.0.121
	 * @param string $prefix Start of the name.
	 * @return string
	 */
	public static function get_private_path( $prefix ) {
		$path = self::get_folder( get_current_user_id() ) . sanitize_key( $prefix ) . '-' . bin2hex( random_bytes( 12 ) );
		@touch( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_touch -- Writing to it later reports the failure.

		return $path;
	}

	/**
	 * Keep the web away from the files, when the temporary folder is inside the site
	 *
	 * @since 1.0.121
	 * @return void
	 */
	private static function deny_web_access() {
		$files = array(
			'.htaccess' => "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n",
			'index.php' => "<?php\n// Silence is golden.\n",
		);
		foreach ( $files as $name => $content ) {
			$path = self::get_base_folder() . $name;
			if ( ! is_file( $path ) && is_dir( self::get_base_folder() ) ) {
				@file_put_contents( $path, $content ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A second protection, because the name of the folder is already a secret.
			}
		}
	}

	/**
	 * Get the folder with the files of all users
	 *
	 * Its name is a secret, because some servers put temporary files in a public folder.
	 *
	 * @since 1.0.48
	 * @return string Path with a slash at the end.
	 */
	private static function get_base_folder() {
		return get_temp_dir() . 'fictopolis-' . wp_hash( 'fictop_transfer_files' ) . '/';
	}

	/**
	 * Delete the files that nobody came back for
	 *
	 * @since 1.0.48
	 * @param int $age Seconds since the last change of a file.
	 * @return void
	 */
	public static function delete_old_files( $age = DAY_IN_SECONDS ) {
		foreach ( (array) glob( self::get_base_folder() . 'user-*/*' ) as $file ) {
			if ( is_file( $file ) && filemtime( $file ) <= time() - (int) $age ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Get the chosen size of the parts from the form of an export
	 *
	 * @since 1.0.48
	 * @return int Bytes, 0 for a single file.
	 */
	public static function get_requested_part_bytes() {
		return isset( $_POST['part_size'] ) ? min( absint( $_POST['part_size'] ), 100000 ) * MB_IN_BYTES : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked before the export starts.
	}

	/**
	 * Send an export, or keep it to be downloaded in parts
	 *
	 * @since 1.0.48
	 * @param string $path       ZIP file.
	 * @param string $name       Name for the person who downloads it.
	 * @param string $kind       Kind of file.
	 * @param int    $part_bytes Largest size of each part, 0 for a single file.
	 * @return true|WP_Error Only when there are parts. Otherwise the request ends here.
	 */
	public static function deliver_export( $path, $name, $kind, $part_bytes ) {
		$bytes = filesize( $path );
		if ( ! $part_bytes || $bytes <= $part_bytes ) {
			Fictop_Export::send_file( $path, $name );
		}

		if ( ! @rename( $path, self::get_export_path( $kind ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- A private file of the server. The result is checked.
			wp_delete_file( $path );
			return self::get_write_error();
		}
		self::offer_export( $name, $kind, $part_bytes );

		return true;
	}

	/**
	 * Get the path of the export of the current user
	 *
	 * @since 1.0.49
	 * @param string $kind Kind of file.
	 * @return string
	 */
	private static function get_export_path( $kind ) {
		$user_id = get_current_user_id();

		// Nobody can guess the name, even on a server that ignores the deny rule.
		return self::get_folder( $user_id ) . 'export-' . $kind . '-' . wp_hash( 'fictop_export_' . $kind . $user_id );
	}

	/**
	 * Keep a finished export for a day, to be downloaded
	 *
	 * @since 1.0.49
	 * @param string $name       Name for the person who downloads it.
	 * @param string $kind       Kind of file.
	 * @param int    $part_bytes Largest size of each part, 0 for a single file.
	 * @return void
	 */
	private static function offer_export( $name, $kind, $part_bytes ) {
		$path = self::get_export_path( $kind );
		clearstatcache( true, $path );
		$bytes = filesize( $path );
		$slice = $part_bytes && $bytes > $part_bytes ? max( $part_bytes - self::HEADER_BYTES, (int) ceil( $bytes / self::MAX_PARTS ) ) : $bytes;

		set_transient(
			self::EXPORT_TRANSIENT . $kind . '_' . get_current_user_id(),
			array(
				'set'   => bin2hex( random_bytes( 8 ) ),
				'name'  => preg_replace( '/\.zip$/', '', $name ),
				'bytes' => $bytes,
				'slice' => $slice,
				'parts' => (int) ceil( $bytes / $slice ),
			),
			DAY_IN_SECONDS
		);
	}

	/**
	 * Whether the current user can export a kind of file
	 *
	 * @since 1.0.49
	 * @param string $kind Kind of file.
	 * @return bool
	 */
	private static function can_export( $kind ) {
		return Fictop_Export::KIND_AUTHOR === $kind ? is_user_logged_in() : Fictop_Export::KIND_CONTENT === $kind && current_user_can( 'manage_fictopolis_settings' );
	}

	/**
	 * Prepare an export that takes several requests
	 *
	 * @since 1.0.49
	 * @param string $kind       Kind of file.
	 * @param int    $part_bytes Largest size of each part, 0 for a single file.
	 * @return array|WP_Error Token.
	 */
	public static function start_export( $kind, $part_bytes = 0 ) {
		$user_id = get_current_user_id();
		if ( ! self::can_export( $kind ) ) {
			return self::get_permission_error();
		}

		$is_author = Fictop_Export::KIND_AUTHOR === $kind;
		$allowed   = $is_author ? Fictop_Author_Transfer::count_attempt( 'export', $user_id ) : true;
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		// The last export makes room for this one.
		$path = self::get_export_path( $kind );
		delete_transient( self::EXPORT_TRANSIENT . $kind . '_' . $user_id );
		array_map( 'wp_delete_file', (array) glob( $path . '*' ) );

		$started = $is_author ? Fictop_Export::start_author( $path, $user_id ) : Fictop_Export_Import_Admin::start_content_export( $path );
		if ( is_wp_error( $started ) ) {
			return $started;
		}

		$token = bin2hex( random_bytes( 16 ) );
		set_transient(
			self::EXPORT_JOB_TRANSIENT . $kind . '_' . $user_id,
			array(
				'token'      => $token,
				'name'       => Fictop_Export::get_file_name( $is_author ? 'stories' : 'content', 'zip' ),
				'part_bytes' => $part_bytes,
			),
			DAY_IN_SECONDS
		);

		return array( 'token' => $token );
	}

	/**
	 * Write the next stories of an export, for as long as one request can take
	 *
	 * @since 1.0.49
	 * @param string $kind  Kind of file.
	 * @param string $token Token of the export.
	 * @return array|WP_Error Whether it finished, and how many stories are done.
	 */
	public static function continue_export( $kind, $token ) {
		if ( ! self::can_export( $kind ) ) {
			return self::get_permission_error();
		}

		$path = self::get_export_path( $kind );

		return self::run_alone(
			$path,
			function () use ( $kind, $token, $path ) {
				$key = self::EXPORT_JOB_TRANSIENT . $kind . '_' . get_current_user_id();
				$job = get_transient( $key );
				if ( ! is_array( $job ) || ! hash_equals( $job['token'], $token ) ) {
					return new WP_Error( 'expired', __( 'The server no longer has this export, or you started another one. Export again.', 'fictopolis' ) );
				}
				if ( ! empty( $job['finished'] ) ) {
					return $job['result'];
				}

				$result = self::run_for_a_while(
					$key,
					$job,
					function ( $seconds ) use ( $path ) {
						return Fictop_Export::advance( $path, $seconds );
					}
				);
				if ( is_wp_error( $result ) ) {
					// What was written may be what fills the disk.
					wp_delete_file( $path );
				} elseif ( $result['finished'] ) {
					self::offer_export( $job['name'], $kind, $job['part_bytes'] );
					// The browser asks again when this answer is lost.
					$job['finished'] = true;
					$job['result']   = $result;
					set_transient( $key, $job, DAY_IN_SECONDS );
				}

				return $result;
			}
		);
	}

	/**
	 * Do something that only one request can do at a time
	 *
	 * The browser repeats a request that the web server stopped, while PHP may still
	 * work on the first one.
	 *
	 * @since 1.0.49
	 * @param string   $path     File that the work changes.
	 * @param callable $callback Work.
	 * @return array|WP_Error Result of the work.
	 */
	private static function run_alone( $path, $callback ) {
		$lock = fopen( $path . '.lock', 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A lock between requests, which WP_Filesystem does not have.
		if ( ! $lock ) {
			return self::get_write_error();
		}
		if ( ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
			fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- A lock between requests, which WP_Filesystem does not have.
			return array(
				'finished' => false,
				'busy'     => true,
			);
		}

		$result = $callback();
		fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- A lock between requests, which WP_Filesystem does not have.

		return $result;
	}

	/**
	 * Do as much work as one request can take
	 *
	 * Nobody can ask a server when it stops a request. So the time is halved before the
	 * work, and restored after it: when the server stops the work, the next request is shorter.
	 *
	 * @since 1.0.49
	 * @param string   $key      Transient with the job.
	 * @param array    $job      Job.
	 * @param callable $callback Work. Gets the seconds.
	 * @return array|WP_Error Result of the work.
	 */
	private static function run_for_a_while( $key, $job, $callback ) {
		$seconds = min( isset( $job['seconds'] ) ? $job['seconds'] : PHP_INT_MAX, Fictop_Transfer_Clock::get_seconds() );
		set_transient( $key, array( 'seconds' => max( self::MIN_SECONDS, $seconds / 2 ) ) + $job, DAY_IN_SECONDS );
		$result = $callback( $seconds );
		set_transient( $key, array( 'seconds' => $seconds ) + $job, DAY_IN_SECONDS );

		return $result;
	}

	/**
	 * Get the error for someone who cannot do this
	 *
	 * @since 1.0.49
	 * @return WP_Error
	 */
	private static function get_permission_error() {
		return new WP_Error( 'permission', __( 'You do not have permission to perform this action.', 'fictopolis' ) );
	}

	/**
	 * Get the export of the current user that waits for its downloads
	 *
	 * @since 1.0.48
	 * @param string $kind Kind of file.
	 * @return array|null
	 */
	private static function get_export( $kind ) {
		$export = get_transient( self::EXPORT_TRANSIENT . $kind . '_' . get_current_user_id() );
		if ( ! is_array( $export ) ) {
			return null;
		}

		$export['path'] = self::get_export_path( $kind );

		return is_file( $export['path'] ) && filesize( $export['path'] ) === $export['bytes'] ? $export : null;
	}

	/**
	 * Get the first line of a part
	 *
	 * @since 1.0.48
	 * @param array $export Export.
	 * @param int   $part   Number of the part, from 1.
	 * @return string
	 */
	public static function get_part_header( $export, $part ) {
		return wp_json_encode(
			array(
				'format' => self::PART_FORMAT,
				'set'    => $export['set'],
				'part'   => $part,
				'parts'  => $export['parts'],
				'size'   => min( $export['slice'], $export['bytes'] - ( $part - 1 ) * $export['slice'] ),
				'bytes'  => $export['bytes'],
			)
		) . "\n";
	}

	/**
	 * Send a part to the browser
	 *
	 * This is not an AJAX action, because the browser opens the address as a page when
	 * there is an error.
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function send_part() {
		if ( ! isset( $_GET[ self::PART_ACTION ], $_GET['kind'], $_GET['set'] ) || ! is_user_logged_in() ) {
			return;
		}

		check_admin_referer( self::PART_ACTION );
		$kind = sanitize_key( wp_unslash( $_GET['kind'] ) );
		$part = absint( $_GET[ self::PART_ACTION ] );
		if ( Fictop_Export::KIND_AUTHOR !== $kind && ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ), '', array( 'response' => 403 ) );
		}

		$export = self::get_export( $kind );
		$file   = $export && sanitize_key( wp_unslash( $_GET['set'] ) ) === $export['set'] && $part >= 1 && $part <= $export['parts'] ? fopen( $export['path'], 'rb' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Sends a large file piece by piece, to save memory.
		if ( ! $file ) {
			wp_die( esc_html__( 'This file is no longer available. Export again to get new files.', 'fictopolis' ), '', array( 'response' => 404 ) );
		}

		$is_single = 1 === $export['parts'];
		$header    = $is_single ? '' : self::get_part_header( $export, $part );
		$left      = min( $export['slice'], $export['bytes'] - ( $part - 1 ) * $export['slice'] );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		Fictop_Transfer_Clock::remove_limit();
		nocache_headers();
		header( 'Content-Type: ' . ( $is_single ? 'application/zip' : 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( self::get_part_name( $export, $part ) ) . '"' );
		header( 'Content-Length: ' . ( strlen( $header ) + $left ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A download, not a page.
		fseek( $file, ( $part - 1 ) * $export['slice'] );
		while ( $left > 0 && ! feof( $file ) ) {
			$text  = (string) fread( $file, min( $left, MB_IN_BYTES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Sends a large file piece by piece, to save memory.
			$left -= strlen( $text );
			echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A download, not a page.
			flush();
		}
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Sends a large file piece by piece, to save memory.
		exit;
	}

	/**
	 * Get the name of a part, which sorts in the right order, or of a single file
	 *
	 * @since 1.0.48
	 * @param array $export Export.
	 * @param int   $part   Number of the part.
	 * @return string
	 */
	private static function get_part_name( $export, $part ) {
		if ( 1 === $export['parts'] ) {
			return $export['name'] . '.zip';
		}

		return sprintf( '%1$s-%2$s-of-%3$d.part', $export['name'], str_pad( $part, strlen( $export['parts'] ), '0', STR_PAD_LEFT ), $export['parts'] );
	}

	/**
	 * Render the field with the size of the parts
	 *
	 * @since 1.0.48
	 * @param string $id    ID of the field.
	 * @param string $css_class CSS class of the field.
	 * @return void
	 */
	public static function render_size_field( $id, $css_class = '' ) {
		?>
		<p class="fictop-part-size">
			<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Largest size of each file, in MB', 'fictopolis' ); ?></label>
			<input type="number" id="<?php echo esc_attr( $id ); ?>" name="part_size" min="1" step="1" value="<?php echo absint( self::DEFAULT_PART_SIZE ); ?>" class="<?php echo esc_attr( $css_class ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-help">
		</p>
		<p class="description" id="<?php echo esc_attr( $id ); ?>-help"><?php esc_html_e( 'A larger export is split into several files, which are easier to download and to import again when the connection fails. Leave it empty to get a single file.', 'fictopolis' ); ?></p>
		<?php
	}

	/**
	 * Render the downloads of an export in parts
	 *
	 * @since 1.0.48
	 * @param string $kind         Kind of file.
	 * @param string $button_class CSS class of the button.
	 * @return void
	 */
	public static function render_parts( $kind, $button_class ) {
		$export = self::get_export( $kind );
		if ( ! $export ) {
			return;
		}
		?>
		<div class="fictop-export-parts">
			<p><strong>
				<?php
				/* translators: %d: number of files */
				echo esc_html( sprintf( _n( 'Your export is ready, in %d file.', 'Your export is ready, in %d files.', $export['parts'], 'fictopolis' ), $export['parts'] ) );
				?>
			</strong></p>
			<?php if ( $export['parts'] > 1 ) : ?>
				<p class="description"><?php esc_html_e( 'Download them all within a day. To import them, choose them all at the same time.', 'fictopolis' ); ?></p>
				<p><button type="button" class="<?php echo esc_attr( $button_class ); ?>" data-fictop-download-all hidden><?php esc_html_e( 'Download all files', 'fictopolis' ); ?></button></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Download it within a day.', 'fictopolis' ); ?></p>
			<?php endif; ?>
			<ol>
				<?php for ( $part = 1; $part <= $export['parts']; $part++ ) : ?>
					<?php
					$url = add_query_arg(
						array(
							self::PART_ACTION => $part,
							'kind'            => $kind,
							'set'             => $export['set'],
						),
						home_url( '/' )
					);
					?>
					<li><a href="<?php echo esc_url( wp_nonce_url( $url, self::PART_ACTION ) ); ?>" download><?php echo esc_html( self::get_part_name( $export, $part ) ); ?></a></li>
				<?php endfor; ?>
			</ol>
		</div>
		<?php
	}

	/**
	 * Render the limit of the server for browsers without JavaScript, which send the file in one request
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function render_size_limit() {
		/* translators: %s: size, for example 64 MB */
		printf( '<noscript>%s</noscript>', esc_html( sprintf( __( 'This server accepts files up to %s.', 'fictopolis' ), size_format( wp_max_upload_size() ) ) ) );
	}

	/**
	 * Load the script that exports and imports
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function enqueue_script() {
		fictop_enqueue_script(
			'fictopolis-transfer',
			array( 'wp-i18n' ),
			'fictopTransfer',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::UPLOAD_ACTION,
				'nonce'   => wp_create_nonce( self::UPLOAD_ACTION ),
				'format'  => self::PART_FORMAT,
				'header'  => self::HEADER_BYTES,
			)
		);
	}

	/**
	 * Handle a request of the script that exports and imports
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function handle_upload() {
		$step  = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
		$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
		$kind  = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
		if ( 'start_export' === $step ) {
			$result = self::start_export( $kind, self::get_requested_part_bytes() );
		} elseif ( 'export' === $step ) {
			$result = self::continue_export( $kind, $token );
		} elseif ( 'start' === $step ) {
			$files  = isset( $_POST['files'] ) ? json_decode( wp_unslash( $_POST['files'] ), true ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fictop_AJAX_Security verifies it before this runs. JSON, cleaned by clean_file_list().
			$result = self::start( $kind, self::clean_file_list( $files ) );
		} elseif ( 'chunk' === $step ) {
			$chunk  = isset( $_FILES['chunk'] ) ? $_FILES['chunk'] : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fictop_AJAX_Security verifies it before this runs. An uploaded file, checked in the next line.
			$result = isset( $chunk['tmp_name'], $chunk['error'], $_POST['offset'] ) && UPLOAD_ERR_OK === $chunk['error'] && is_uploaded_file( $chunk['tmp_name'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
				? self::add_chunk( $token, absint( $_POST['offset'] ), (string) file_get_contents( $chunk['tmp_name'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fictop_AJAX_Security verifies it before this runs. A piece of an uploaded file, in the temporary folder of PHP.
				: new WP_Error( 'upload_error', __( 'File upload failed.', 'fictopolis' ) );
		} elseif ( 'import' === $step ) {
			$result = self::import( $token, ! empty( $_POST['dry_run'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it before this runs.
		} else {
			$result = new WP_Error( 'invalid_step', __( 'File upload failed.', 'fictopolis' ) );
		}

		if ( is_wp_error( $result ) ) {
			Fictop_AJAX_Security::send_error_response( $result->get_error_code(), $result->get_error_message() );
		}
		Fictop_AJAX_Security::send_success_response( $result );
	}

	/**
	 * Check the chosen files and prepare to receive them
	 *
	 * Nothing of a set with a missing part is sent.
	 *
	 * @since 1.0.48
	 * @param string $kind  Kind of file.
	 * @param array  $files Size of each file, and its first line when it is a part.
	 * @return array|WP_Error Token, size of each request, and which files to send, in order.
	 */
	public static function start( $kind, $files ) {
		$user_id = get_current_user_id();
		if ( ! self::can_import( $kind ) ) {
			return self::get_permission_error();
		}

		$plan = self::get_plan( $files );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}

		if ( Fictop_Export::KIND_AUTHOR === $kind ) {
			if ( $plan['bytes'] > self::MAX_AUTHOR_BYTES ) {
				/* translators: %s: size, for example 512 MB */
				return new WP_Error( 'too_large', sprintf( __( 'The largest export you can import has %s.', 'fictopolis' ), size_format( self::MAX_AUTHOR_BYTES ) ) );
			}
			$allowed = Fictop_Author_Transfer::count_attempt( 'import', $user_id );
			if ( is_wp_error( $allowed ) ) {
				return $allowed;
			}
		}

		// One file for each user, so nobody can fill the disk with files that stopped halfway.
		array_map( 'wp_delete_file', (array) glob( self::get_folder( $user_id ) . 'upload-*' ) );
		if ( ! self::has_space( $plan['bytes'], Fictop_Settings_Transfer::KIND !== $kind ) ) {
			/* translators: %s: size, for example 512 MB */
			return new WP_Error( 'no_space', sprintf( __( 'The server does not have enough free disk space for this import, which needs about %s. Free some space and try again.', 'fictopolis' ), size_format( 2 * $plan['bytes'] ) ) );
		}
		$token = bin2hex( random_bytes( 16 ) );
		if ( ! @touch( self::get_upload_path( $token ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_touch -- A private file of the server. The result is checked.
			return self::get_write_error();
		}

		set_transient(
			self::UPLOAD_TRANSIENT . $user_id,
			array(
				'token' => $token,
				'kind'  => $kind,
				'bytes' => $plan['bytes'],
			),
			DAY_IN_SECONDS
		);

		// The other fields of the request also count for the limit of the server.
		$limit = wp_max_upload_size() - 16 * KB_IN_BYTES;

		return array(
			'token' => $token,
			'chunk' => $limit > 0 ? min( $limit, self::MAX_CHUNK_BYTES ) : MB_IN_BYTES,
			'bytes' => $plan['bytes'],
			'files' => $plan['files'],
		);
	}

	/**
	 * Whether a file fits on the disk, and its images too
	 *
	 * @since 1.0.49
	 * @param int  $bytes       Size of the file.
	 * @param bool $with_images Whether the images are copied to the uploads folder.
	 * @return bool True also when the server does not tell the free space.
	 */
	private static function has_space( $bytes, $with_images ) {
		$folder  = self::get_folder( get_current_user_id() );
		$uploads = wp_get_upload_dir()['basedir'];
		$get     = function ( $path ) {
			$free = function_exists( 'disk_free_space' ) && is_dir( $path ) ? @disk_free_space( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- The result is checked, and some hosts do not allow it.

			/**
			 * Filters the free disk space of a folder.
			 *
			 * @since 1.0.49
			 * @param float|false $free Bytes, false when the server does not tell.
			 * @param string      $path Folder.
			 */
			$free = apply_filters( 'fictop_free_disk_space', $free, $path );

			return false === $free ? INF : $free;
		};
		if ( ! $with_images || ! is_dir( $uploads ) || ! is_dir( $folder ) ) {
			return $get( $folder ) >= $bytes;
		}

		$folder_disk  = stat( $folder )['dev'];
		$uploads_disk = stat( $uploads )['dev'];

		return $folder_disk === $uploads_disk ? $get( $folder ) >= 2 * $bytes : min( $get( $folder ), $get( $uploads ) ) >= $bytes;
	}

	/**
	 * Whether the current user can import a kind of file
	 *
	 * @since 1.0.48
	 * @param string $kind Kind of file.
	 * @return bool
	 */
	private static function can_import( $kind ) {
		if ( Fictop_Export::KIND_AUTHOR === $kind ) {
			return Fictop_Author_Transfer::can_import( get_current_user_id() );
		}

		return in_array( $kind, array( Fictop_Export::KIND_CONTENT, Fictop_Settings_Transfer::KIND ), true ) && current_user_can( 'manage_fictopolis_settings' );
	}

	/**
	 * Keep only what the list of files of the browser can have
	 *
	 * The position of each file replaces its key, which the browser could choose.
	 *
	 * @param mixed $files Decoded list.
	 * @return array[] Size and first line of each file.
	 */
	private static function clean_file_list( $files ) {
		$clean = array();
		foreach ( is_array( $files ) ? array_values( $files ) : array() as $file ) {
			$clean[] = array(
				'size'   => isset( $file['size'] ) && is_int( $file['size'] ) ? max( 0, $file['size'] ) : 0,
				// The length of the line counts, so it is checked and not changed.
				'header' => isset( $file['header'] ) && is_string( $file['header'] ) ? wp_check_invalid_utf8( $file['header'] ) : '',
			);
		}

		return $clean;
	}

	/**
	 * Decide which files to receive, and in which order
	 *
	 * @since 1.0.48
	 * @param array $files Size of each file, and its first line when it is a part.
	 * @return array|WP_Error
	 */
	private static function get_plan( $files ) {
		$parts = array();
		$first = null;
		foreach ( $files as $index => $file ) {
			$size = isset( $file['size'] ) && is_int( $file['size'] ) ? $file['size'] : 0;
			$line = isset( $file['header'] ) && is_string( $file['header'] ) ? $file['header'] : '';
			if ( '' === $line ) {
				if ( 1 === count( $files ) && $size > 0 ) {
					return array(
						'bytes' => $size,
						'files' => array(
							array(
								'index' => $index,
								'skip'  => 0,
							),
						),
					);
				}
				return new WP_Error( 'mixed_files', __( 'Choose a single file, or all the files of the same export.', 'fictopolis' ) );
			}

			$header = self::read_part_header( $line );
			if ( ! $header || $size - strlen( $line ) !== $header['size'] ) {
				/* translators: %d: position of the file in the list of chosen files */
				return new WP_Error( 'damaged_part', $header ? sprintf( __( 'File %d of this export is incomplete. Download it again.', 'fictopolis' ), $header['part'] ) : __( 'This file was not exported by this plugin.', 'fictopolis' ) );
			}

			$first = $first ? $first : $header;
			if ( array( $first['set'], $first['parts'], $first['bytes'] ) !== array( $header['set'], $header['parts'], $header['bytes'] ) ) {
				return new WP_Error( 'mixed_files', __( 'Choose a single file, or all the files of the same export.', 'fictopolis' ) );
			}

			// The same part twice is no problem.
			$parts[ $header['part'] ] = array(
				'index' => $index,
				'skip'  => strlen( $line ),
				'size'  => $header['size'],
			);
		}

		if ( ! $first ) {
			return new WP_Error( 'no_file', __( 'No file was uploaded.', 'fictopolis' ) );
		}

		$missing = array_diff( range( 1, $first['parts'] ), array_keys( $parts ) );
		if ( $missing ) {
			/* translators: 1: number of files, 2: list of numbers, for example 3, 7 */
			return new WP_Error( 'missing_parts', sprintf( _n( 'This export has %1$d file. Missing: %2$s. Choose them all at the same time.', 'This export has %1$d files. Missing: %2$s. Choose them all at the same time.', $first['parts'], 'fictopolis' ), $first['parts'], implode( ', ', $missing ) ) );
		}

		ksort( $parts );
		if ( array_sum( wp_list_pluck( $parts, 'size' ) ) !== $first['bytes'] ) {
			return new WP_Error( 'damaged_part', __( 'This file was not exported by this plugin.', 'fictopolis' ) );
		}

		return array(
			'bytes' => $first['bytes'],
			'files' => array_values( $parts ),
		);
	}

	/**
	 * Read the first line of a part
	 *
	 * @since 1.0.48
	 * @param string $line Line.
	 * @return array|null Null when it is not valid.
	 */
	private static function read_part_header( $line ) {
		$header = json_decode( $line, true );
		if ( ! is_array( $header ) || ! isset( $header['format'], $header['set'] ) || self::PART_FORMAT !== $header['format'] ) {
			return null;
		}
		foreach ( array( 'part', 'parts', 'size', 'bytes' ) as $key ) {
			if ( ! isset( $header[ $key ] ) || ! is_int( $header[ $key ] ) || $header[ $key ] < 1 ) {
				return null;
			}
		}

		return $header['parts'] <= self::MAX_PARTS && $header['part'] <= $header['parts'] ? $header : null;
	}

	/**
	 * Get the path of the file that the current user is sending
	 *
	 * @since 1.0.48
	 * @param string $token Token of the upload.
	 * @return string
	 */
	private static function get_upload_path( $token ) {
		return self::get_folder( get_current_user_id() ) . 'upload-' . $token;
	}

	/**
	 * Get what is known about the file that the current user is sending
	 *
	 * @since 1.0.48
	 * @param string $token Token of the upload.
	 * @return array|WP_Error
	 */
	private static function get_upload( $token ) {
		$upload = get_transient( self::UPLOAD_TRANSIENT . get_current_user_id() );
		if ( ! is_array( $upload ) || ! hash_equals( $upload['token'], $token ) ) {
			return new WP_Error( 'expired', __( 'The server no longer has this file, or you started another import. Choose the file again.', 'fictopolis' ) );
		}

		// Something may have changed since the upload started, such as a suspension.
		return self::can_import( $upload['kind'] ) ? $upload : self::get_permission_error();
	}

	/**
	 * Add the next piece of a file
	 *
	 * A piece that arrives twice, because the answer was lost, is written once.
	 *
	 * @since 1.0.48
	 * @param string $token  Token of the upload.
	 * @param int    $offset Where the piece starts.
	 * @param string $chunk  Piece.
	 * @return array|WP_Error How many bytes the server has.
	 */
	public static function add_chunk( $token, $offset, $chunk ) {
		$upload = self::get_upload( $token );
		if ( is_wp_error( $upload ) ) {
			return $upload;
		}

		$path = self::get_upload_path( $token );
		$file = is_file( $path ) ? @fopen( $path, 'r+b' ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Adds a piece to a large file, which WP_Filesystem cannot do. The result is checked.
		if ( ! $file || ! flock( $file, LOCK_EX ) ) {
			return self::get_write_error();
		}

		$received = fstat( $file )['size'];
		$length   = strlen( $chunk );
		if ( $offset === $received && $received + $length <= $upload['bytes'] ) {
			fseek( $file, $received );
			if ( @fwrite( $file, $chunk ) !== $length || ! fflush( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Adds a piece to a large file, which WP_Filesystem cannot do. The result is checked.
				ftruncate( $file, $received );
				fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Adds a piece to a large file, which WP_Filesystem cannot do.
				return self::get_write_error();
			}
			$received += $length;
		}
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Adds a piece to a large file, which WP_Filesystem cannot do.

		return array( 'received' => $received );
	}

	/**
	 * Import the received file, for as long as one request can take
	 *
	 * @since 1.0.48
	 * @param string $token   Token of the upload.
	 * @param bool   $dry_run Whether to only count what would be imported.
	 * @return array|WP_Error Whether it finished, and how many stories are done.
	 */
	public static function import( $token, $dry_run = false ) {
		$upload = self::get_upload( $token );
		if ( is_wp_error( $upload ) ) {
			return $upload;
		}

		$path   = self::get_upload_path( $token );
		$result = self::run_alone(
			$path,
			function () use ( $path, $dry_run ) {
				return self::import_received( $path, $dry_run );
			}
		);
		if ( is_wp_error( $result ) || $result['finished'] ) {
			array_map( 'wp_delete_file', array( $path, $path . '.log', $path . '.lock' ) );
		}

		return $result;
	}

	/**
	 * Import the received file, when no other request is doing it
	 *
	 * @since 1.0.48
	 * @param string $path    File.
	 * @param bool   $dry_run Whether to only count what would be imported.
	 * @return array|WP_Error
	 */
	private static function import_received( $path, $dry_run ) {
		$key    = self::UPLOAD_TRANSIENT . get_current_user_id();
		$upload = get_transient( $key );
		if ( ! empty( $upload['result'] ) ) {
			return $upload['result'];
		}

		clearstatcache( true, $path );
		if ( ! is_file( $path ) || filesize( $path ) !== $upload['bytes'] ) {
			return new WP_Error( 'incomplete', __( 'File upload failed.', 'fictopolis' ) );
		}

		$is_author = Fictop_Export::KIND_AUTHOR === $upload['kind'];
		if ( Fictop_Settings_Transfer::KIND === $upload['kind'] ) {
			$report = Fictop_Export_Import_Admin::import_settings_file( $path );
			$report = is_wp_error( $report ) ? $report : array(
				'stories'   => 0,
				'total'     => 0,
				'remaining' => 0,
			);
		} else {
			$report = self::run_for_a_while(
				$key,
				$upload,
				function ( $seconds ) use ( $path, $is_author, $dry_run ) {
					return $is_author
						? Fictop_Import::import_author( $path, get_current_user_id(), $path . '.log', $seconds )
						: Fictop_Import::import_content( $path, $dry_run, $path . '.log', $seconds );
				}
			);
		}
		if ( is_wp_error( $report ) ) {
			return $report;
		}

		$result = array(
			'finished' => ! $report['remaining'],
			'done'     => max( 0, $report['total'] - $report['remaining'] ),
			'total'    => $report['total'],
		);
		if ( $result['finished'] ) {
			if ( $is_author ) {
				Fictop_Author_Transfer::add_report( $report );
			} elseif ( Fictop_Export::KIND_CONTENT === $upload['kind'] ) {
				Fictop_Export_Import_Admin::save_content_result( $report, $dry_run );
			}
			// The browser asks again when this answer is lost.
			$upload['result'] = $result;
			set_transient( $key, $upload, DAY_IN_SECONDS );
		}

		return $result;
	}

	/**
	 * Get the error for a file that cannot be kept
	 *
	 * @since 1.0.48
	 * @return WP_Error
	 */
	private static function get_write_error() {
		return new WP_Error( 'write_error', __( 'The file could not be written. Check the free disk space of the server.', 'fictopolis' ) );
	}
}
