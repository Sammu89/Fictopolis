<?php
/**
 * Transfer Files Class
 *
 * Splits large exports into parts, and receives files that are larger than the
 * server accepts in one request.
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
	 * AJAX action that receives a file.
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
	 * Most parts of an export, because each one is a download.
	 */
	const MAX_PARTS = 200;

	/**
	 * Most bytes to send in one request, even when the server accepts more.
	 */
	const MAX_CHUNK_BYTES = 4 * MB_IN_BYTES;

	/**
	 * Largest file that an author can import.
	 */
	const MAX_AUTHOR_BYTES = 512 * MB_IN_BYTES;

	/**
	 * Start of the transient with the export of a user that waits for its downloads.
	 */
	const EXPORT_TRANSIENT = 'fictop_export_parts_';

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
			// phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors -- Some systems do not have permissions.
			@chmod( self::get_base_folder(), 0700 );
		}

		return $folder;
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
		// phpcs:ignore WordPress.Security.NonceVerification -- Checked before the export starts.
		return isset( $_POST['part_size'] ) ? min( absint( $_POST['part_size'] ), 100000 ) * MB_IN_BYTES : 0;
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

		$slice = $part_bytes - self::HEADER_BYTES;
		$total = (int) ceil( $bytes / $slice );
		if ( $total > self::MAX_PARTS ) {
			wp_delete_file( $path );
			/* translators: 1: number of files, 2: largest number of files */
			return new WP_Error( 'too_many_parts', sprintf( __( 'With this size the export would have %1$d files, and the limit is %2$d. Choose a larger size.', 'fictopolis' ), $total, self::MAX_PARTS ) );
		}

		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- The result is checked.
		if ( ! @rename( $path, self::get_folder( $user_id ) . 'export-' . $kind ) ) {
			wp_delete_file( $path );
			return self::get_write_error();
		}

		set_transient(
			self::EXPORT_TRANSIENT . $kind . '_' . $user_id,
			array(
				'set'   => bin2hex( random_bytes( 8 ) ),
				'name'  => preg_replace( '/\.zip$/', '', $name ),
				'bytes' => $bytes,
				'slice' => $slice,
				'parts' => $total,
			),
			DAY_IN_SECONDS
		);

		return true;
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

		$export['path'] = self::get_folder( get_current_user_id() ) . 'export-' . $kind;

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
	 * This is not an AJAX action because suspended authors, who can export, cannot
	 * open anything of the admin area.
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
		if ( Fictop_Export::KIND_AUTHOR !== $kind && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ), '', array( 'response' => 403 ) );
		}

		$export = self::get_export( $kind );
		// phpcs:ignore WordPress.WP.AlternativeFunctions
		$file = $export && $export['set'] === $_GET['set'] && $part >= 1 && $part <= $export['parts'] ? fopen( $export['path'], 'rb' ) : false;
		if ( ! $file ) {
			wp_die( esc_html__( 'This file is no longer available. Export again to get new files.', 'fictopolis' ), '', array( 'response' => 404 ) );
		}

		$header = self::get_part_header( $export, $part );
		$left   = json_decode( $header, true )['size'];
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		// phpcs:ignore WordPress.PHP.NoSilencedErrors -- Some hosts do not allow it.
		@set_time_limit( 0 );
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( self::get_part_name( $export, $part ) ) . '"' );
		header( 'Content-Length: ' . ( strlen( $header ) + $left ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $header; // phpcs:ignore WordPress.Security.EscapeOutput -- A download, not a page.
		fseek( $file, ( $part - 1 ) * $export['slice'] );
		while ( $left > 0 && ! feof( $file ) ) {
			$text  = (string) fread( $file, min( $left, MB_IN_BYTES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$left -= strlen( $text );
			echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- A download, not a page.
			flush();
		}
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Get the name of a part, which sorts in the right order
	 *
	 * @since 1.0.48
	 * @param array $export Export.
	 * @param int   $part   Number of the part.
	 * @return string
	 */
	private static function get_part_name( $export, $part ) {
		return sprintf( '%1$s-%2$s-of-%3$d.part', $export['name'], str_pad( $part, strlen( $export['parts'] ), '0', STR_PAD_LEFT ), $export['parts'] );
	}

	/**
	 * Render the field with the size of the parts
	 *
	 * @since 1.0.48
	 * @param string $id    ID of the field.
	 * @param string $class CSS class of the field.
	 * @return void
	 */
	public static function render_size_field( $id, $class = '' ) {
		?>
		<p class="fictop-part-size">
			<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Largest size of each file, in MB (optional)', 'fictopolis' ); ?></label>
			<input type="number" id="<?php echo esc_attr( $id ); ?>" name="part_size" min="1" step="1" class="<?php echo esc_attr( $class ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-help">
		</p>
		<p class="description" id="<?php echo esc_attr( $id ); ?>-help"><?php esc_html_e( 'A larger export is split into several files of this size. Leave it empty to get a single file.', 'fictopolis' ); ?></p>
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
			<p class="description"><?php esc_html_e( 'Download them all within a day. To import them, choose them all at the same time.', 'fictopolis' ); ?></p>
			<p><button type="button" class="<?php echo esc_attr( $button_class ); ?>" data-fictop-download-all hidden><?php esc_html_e( 'Download all files', 'fictopolis' ); ?></button></p>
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
	 * Load the script that sends the files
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
	 * Handle a request of the script that sends the files
	 *
	 * @since 1.0.48
	 * @return void
	 */
	public static function handle_upload() {
		// phpcs:disable WordPress.Security.NonceVerification -- Checked by Fictop_AJAX_Security.
		$step  = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
		if ( 'start' === $step ) {
			$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON, checked by start().
			$files  = isset( $_POST['files'] ) ? json_decode( wp_unslash( $_POST['files'] ), true ) : null;
			$result = self::start( $kind, is_array( $files ) ? $files : array() );
		} elseif ( 'chunk' === $step ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- An uploaded file, checked here.
			$chunk  = isset( $_FILES['chunk'] ) ? $_FILES['chunk'] : array();
			$result = isset( $chunk['tmp_name'], $chunk['error'], $_POST['offset'] ) && UPLOAD_ERR_OK === $chunk['error'] && is_uploaded_file( $chunk['tmp_name'] )
				// phpcs:ignore WordPress.WP.AlternativeFunctions
				? self::add_chunk( $token, absint( $_POST['offset'] ), (string) file_get_contents( $chunk['tmp_name'] ) )
				: new WP_Error( 'upload_error', __( 'File upload failed.', 'fictopolis' ) );
		} elseif ( 'import' === $step ) {
			$result = self::import( $token, ! empty( $_POST['dry_run'] ) );
		} else {
			$result = new WP_Error( 'invalid_step', __( 'File upload failed.', 'fictopolis' ) );
		}
		// phpcs:enable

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
			return new WP_Error( 'permission', __( 'You do not have permission to perform this action.', 'fictopolis' ) );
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
		$token = bin2hex( random_bytes( 16 ) );
		// phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- The result is checked.
		if ( ! @touch( self::get_upload_path( $token ) ) ) {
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

		return in_array( $kind, array( Fictop_Export::KIND_CONTENT, Fictop_Settings_Transfer::KIND ), true ) && current_user_can( 'manage_options' );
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
						'files' => array( array( 'index' => $index, 'skip' => 0 ) ),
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
		return self::can_import( $upload['kind'] ) ? $upload : new WP_Error( 'permission', __( 'You do not have permission to perform this action.', 'fictopolis' ) );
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

		// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors -- Pieces are added to a large file.
		$path = self::get_upload_path( $token );
		$file = is_file( $path ) ? @fopen( $path, 'r+b' ) : false;
		if ( ! $file || ! flock( $file, LOCK_EX ) ) {
			return self::get_write_error();
		}

		$received = fstat( $file )['size'];
		$length   = strlen( $chunk );
		if ( $offset === $received && $received + $length <= $upload['bytes'] ) {
			fseek( $file, $received );
			if ( @fwrite( $file, $chunk ) !== $length || ! fflush( $file ) ) {
				ftruncate( $file, $received );
				fclose( $file );
				return self::get_write_error();
			}
			$received += $length;
		}
		fclose( $file );
		// phpcs:enable

		return array( 'received' => $received );
	}

	/**
	 * Import the received file, for as long as one request can take
	 *
	 * @since 1.0.48
	 * @param string $token   Token of the upload.
	 * @param bool   $dry_run Whether to only count what would be imported.
	 * @return array|WP_Error Whether it finished, and how many stories arrived.
	 */
	public static function import( $token, $dry_run = false ) {
		$upload = self::get_upload( $token );
		if ( is_wp_error( $upload ) ) {
			return $upload;
		}

		// The browser repeats a request that the web server stopped, while PHP may still work on the first one.
		// phpcs:disable WordPress.WP.AlternativeFunctions
		$path = self::get_upload_path( $token );
		$lock = fopen( $path . '.lock', 'c' );
		if ( ! $lock ) {
			return self::get_write_error();
		}
		if ( ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
			fclose( $lock );
			return array(
				'finished' => false,
				'busy'     => true,
			);
		}

		$result = self::import_received( $path, $dry_run );
		fclose( $lock );
		// phpcs:enable
		if ( is_wp_error( $result ) || $result['finished'] ) {
			wp_delete_file( $path );
			wp_delete_file( $path . '.lock' );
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
		if ( ! empty( $upload['finished'] ) ) {
			return array(
				'finished' => true,
				'stories'  => $upload['report']['stories'],
			);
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
				'remaining' => 0,
			);
		} else {
			$report = $is_author ? Fictop_Import::import_author( $path, get_current_user_id() ) : Fictop_Import::import_content( $path, $dry_run );
			if ( ! is_wp_error( $report ) ) {
				$is_stuck = ! array_sum( wp_array_slice_assoc( $report, array( 'stories', 'chapters', 'comments', 'users' ) ) );
				$report   = isset( $upload['report'] ) ? self::add_reports( $upload['report'], $report ) : $report;
			}
		}
		if ( is_wp_error( $report ) ) {
			return $report;
		}

		$upload['report']   = $report;
		$upload['finished'] = ! $report['remaining'] || $is_stuck;
		if ( $upload['finished'] && $is_author ) {
			Fictop_Author_Transfer::add_report( $report );
		} elseif ( $upload['finished'] && Fictop_Export::KIND_CONTENT === $upload['kind'] ) {
			Fictop_Export_Import_Admin::save_content_result( $report, $dry_run );
		}
		set_transient( $key, $upload, DAY_IN_SECONDS );

		return array(
			'finished' => $upload['finished'],
			'stories'  => $report['stories'],
		);
	}

	/**
	 * Join the reports of two requests that import the same file
	 *
	 * @since 1.0.48
	 * @param array $first  Report of the first request.
	 * @param array $second Report of the second one.
	 * @return array
	 */
	private static function add_reports( $first, $second ) {
		foreach ( array( 'stories', 'chapters', 'comments', 'users', 'failed_images' ) as $key ) {
			$second[ $key ] += $first[ $key ];
		}
		// The second request also skips what the first one imported.
		$second['skipped']  = max( 0, $second['skipped'] - $first['stories'] );
		$second['messages'] = array_values( array_unique( array_merge( $first['messages'], $second['messages'] ) ) );

		return $second;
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
