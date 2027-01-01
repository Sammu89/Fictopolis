<?php
/**
 * Import Class
 *
 * Reads the files that Fictop_Export writes.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Import
 *
 * Anyone can change a file before importing it, so everything in it is
 * cleaned as if it came from a form. An author can only add their own hidden
 * stories: numbers, comments and accounts in an author's file are ignored.
 *
 * Every imported story remembers where it came from. Importing the same file
 * again skips those stories.
 *
 * Small servers stop long requests, so an import can take several. With a log, each
 * image, chapter and comment is written down when it is done, and the next request
 * continues there. Without one, only whole stories are kept.
 *
 * @since 1.0.0
 */
class Fictop_Import {

	/**
	 * Post meta with the site and the ID that a story, series or collection came from.
	 */
	const SOURCE_META = '_fictop_import_source';

	/**
	 * Post meta of a story that is still being imported.
	 */
	const UNFINISHED_META = '_fictop_import_unfinished';

	/**
	 * How many times to try an image. The server may stop because of its size.
	 */
	const IMAGE_ATTEMPTS = 2;

	/**
	 * Largest text of one story, with its chapters, in an author's file.
	 */
	const MAX_AUTHOR_STORY_BYTES = 20 * MB_IN_BYTES;

	/**
	 * Largest text of one story, with its chapters and comments, in a content file.
	 */
	const MAX_CONTENT_STORY_BYTES = 200 * MB_IN_BYTES;

	/**
	 * Largest image in a content file.
	 */
	const MAX_CONTENT_IMAGE_BYTES = 64 * MB_IN_BYTES;

	/**
	 * Numbers that the plugin gives to special chapters.
	 */
	const FIXED_CHAPTER_NUMBERS = array(
		'prologue' => 0,
		'epilogue' => 1000,
	);

	/**
	 * Open ZIP file.
	 *
	 * @var ZipArchive
	 */
	private $zip;

	/**
	 * Kind of file.
	 *
	 * @var string
	 */
	private $kind;

	/**
	 * Address of the site that made the file.
	 *
	 * @var string
	 */
	private $site;

	/**
	 * User who imports. Owns the stories of an author's file.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * Accounts in the file, by their ID there.
	 *
	 * @var array<int,array>
	 */
	private $users = array();

	/**
	 * What is done, by group. The log has the same.
	 *
	 * - image: imported images, by owner and address: "url" and "attachment_id", false for a
	 *   failure, or how many times the import tried.
	 * - user: accounts of this site, by the ID in the file.
	 * - story: stories of this site, by the ID in the file, 0 for a damaged one.
	 * - current: parts of the story that is being imported.
	 * - other: everything else.
	 *
	 * @var array<string,array>
	 */
	private $done = array(
		'image'   => array(),
		'user'    => array(),
		'story'   => array(),
		'current' => array(),
		'other'   => array(),
	);

	/**
	 * Log to continue in another request.
	 *
	 * @var resource|null
	 */
	private $log = null;

	/**
	 * How much of the current story is done, as a fraction.
	 *
	 * @var float
	 */
	private $part = 0;

	/**
	 * Time of this request.
	 *
	 * @var Fictop_Transfer_Clock
	 */
	private $clock;

	/**
	 * Counters and messages for the person who imports.
	 *
	 * @var array
	 */
	private $report = array(
		'stories'       => 0,
		'chapters'      => 0,
		'comments'      => 0,
		'users'         => 0,
		'skipped'       => 0,
		'total'         => 0,
		'remaining'     => 0,
		'failed_images' => 0,
		'messages'      => array(),
	);

	/**
	 * Import a content file, for the owner of the site
	 *
	 * @since 2.15.0
	 * @param string     $path    ZIP file.
	 * @param bool       $dry_run Whether to only count what would be imported.
	 * @param string     $log     File to continue in another request, empty for none.
	 * @param float|null $seconds Seconds of work, null for what this server allows.
	 * @return array|WP_Error Report of all the requests with this log.
	 */
	public static function import_content( $path, $dry_run = false, $log = '', $seconds = null ) {
		$import = new self( Fictop_Export::KIND_CONTENT, get_current_user_id() );

		return $import->import( $path, $dry_run, $log, $seconds );
	}

	/**
	 * Import an author's file into the account of that author
	 *
	 * @since 2.15.0
	 * @param string     $path    ZIP file.
	 * @param int        $user_id Author. Must be the current user.
	 * @param string     $log     File to continue in another request, empty for none.
	 * @param float|null $seconds Seconds of work, null for what this server allows.
	 * @return array|WP_Error Report of all the requests with this log.
	 */
	public static function import_author( $path, $user_id, $log = '', $seconds = null ) {
		$import = new self( Fictop_Export::KIND_AUTHOR, absint( $user_id ) );

		return $import->import( $path, false, $log, $seconds );
	}

	/**
	 * Read a settings file
	 *
	 * @since 2.15.0
	 * @param string $path JSON file.
	 * @return array|WP_Error Content of the file.
	 */
	public static function read_settings( $path ) {
		$data  = json_decode( (string) file_get_contents( $path, false, null, 0, 50 * MB_IN_BYTES ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The uploaded file, and no more than 50 MB of it.
		$valid = self::check_manifest( $data, Fictop_Settings_Transfer::KIND );

		return is_wp_error( $valid ) ? $valid : $data;
	}

	/**
	 * Check an uploaded file
	 *
	 * @since 1.0.0
	 * @param mixed  $file      Entry of $_FILES.
	 * @param string $extension Expected extension.
	 * @return string|WP_Error Path.
	 */
	public static function validate_uploaded_file( $file, $extension ) {
		$error = is_array( $file ) && isset( $file['error'] ) ? $file['error'] : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return new WP_Error( 'no_file', __( 'No file was uploaded.', 'fictopolis' ) );
		}
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return self::get_too_large_error();
		}
		if ( UPLOAD_ERR_OK !== $error || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'upload_error', __( 'File upload failed.', 'fictopolis' ) );
		}
		if ( strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) !== $extension ) {
			/* translators: %s: file extension */
			return new WP_Error( 'wrong_extension', sprintf( __( 'Choose a .%s file.', 'fictopolis' ), $extension ) );
		}

		return $file['tmp_name'];
	}

	/**
	 * Whether PHP dropped the whole form because its file is too large
	 *
	 * @since 2.15.0
	 * @return bool
	 */
	public static function is_upload_too_large() {
		return empty( $_POST ) && empty( $_FILES ) && ! empty( $_SERVER['CONTENT_LENGTH'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- There is no nonce, because PHP dropped everything.
	}

	/**
	 * Get the error for a file that is too large
	 *
	 * @since 2.15.0
	 * @return WP_Error
	 */
	public static function get_too_large_error() {
		/* translators: %s: size, for example 64 MB */
		return new WP_Error( 'too_large', sprintf( __( 'The file is larger than this server accepts (%s).', 'fictopolis' ), size_format( wp_max_upload_size() ) ) );
	}

	/**
	 * Describe a report
	 *
	 * @since 2.15.0
	 * @param array $report  Report of an import.
	 * @param bool  $dry_run Whether nothing was imported yet.
	 * @return string[] Sentences.
	 */
	public static function get_summary( $report, $dry_run = false ) {
		$lines = array(
			/* translators: 1: number of stories, 2: number of chapters */
			sprintf( $dry_run ? __( 'Stories: %1$d. Chapters: %2$d.', 'fictopolis' ) : /* translators: 1: number of stories, 2: number of chapters */ __( 'Imported stories: %1$d. Chapters: %2$d.', 'fictopolis' ), $report['stories'], $report['chapters'] ),
		);
		if ( $report['comments'] || $report['users'] ) {
			/* translators: 1: number of comments, 2: number of accounts */
			$lines[] = sprintf( __( 'Comments: %1$d. New accounts: %2$d.', 'fictopolis' ), $report['comments'], $report['users'] );
		}
		if ( $report['skipped'] ) {
			/* translators: %d: number of stories */
			$lines[] = sprintf( _n( '%d story was already here.', '%d stories were already here.', $report['skipped'], 'fictopolis' ), $report['skipped'] );
		}
		if ( $report['failed_images'] ) {
			/* translators: %d: number of images */
			$lines[] = sprintf( _n( '%d image could not be copied and still points to the old site.', '%d images could not be copied and still point to the old site.', $report['failed_images'], 'fictopolis' ), $report['failed_images'] );
		}
		if ( $report['remaining'] ) {
			$lines[] = __( 'The import is not finished, because there was no time for everything. Import the same file again to continue where it stopped.', 'fictopolis' );
		}

		return $lines;
	}

	/**
	 * Start an import
	 *
	 * @since 2.15.0
	 * @param string $kind    Kind of file.
	 * @param int    $user_id User who imports.
	 */
	private function __construct( $kind, $user_id ) {
		$this->kind    = $kind;
		$this->user_id = $user_id;
	}

	/**
	 * Import a file, or as much of it as there is time for
	 *
	 * @since 1.0.49
	 * @param string     $path    ZIP file.
	 * @param bool       $dry_run Whether to only count what would be imported.
	 * @param string     $log     File to continue in another request, empty for none.
	 * @param float|null $seconds Seconds of work, null for what this server allows.
	 * @return array|WP_Error Report.
	 */
	private function import( $path, $dry_run, $log, $seconds ) {
		ignore_user_abort( true );
		wp_raise_memory_limit( 'admin' );
		$this->clock = new Fictop_Transfer_Clock( null === $seconds ? Fictop_Transfer_Clock::get_seconds() : $seconds );

		$opened = $this->open( $path );
		if ( is_wp_error( $opened ) ) {
			return $opened;
		}
		if ( $log && ! $this->open_log( $log ) ) {
			return new WP_Error( 'write_error', __( 'The file could not be written. Check the free disk space of the server.', 'fictopolis' ) );
		}
		if ( $this->is_content() ) {
			$this->load_users();
		}

		$entries = $this->get_story_entries();
		if ( empty( $entries ) && ! $dry_run ) {
			return new WP_Error( 'no_stories', __( 'This file has no stories.', 'fictopolis' ) );
		}

		$this->report['total']     = count( $entries );
		$this->report['remaining'] = 0;
		try {
			if ( $dry_run ) {
				$this->count( $entries );
			} else {
				$this->run( $entries );
			}
		} catch ( Fictop_Transfer_Pause $pause ) {
			// More than 0, because accounts and series come after the stories.
			$this->report['remaining'] = max( 0.01, count( array_diff_key( $entries, $this->done['story'] ) ) - $this->part );
		}
		$this->remember_counters();

		return $this->report;
	}

	/**
	 * Read what other requests did, and prepare to write down the rest
	 *
	 * @since 1.0.49
	 * @param string $path File.
	 * @return bool
	 */
	private function open_log( $path ) {
		$this->log = @fopen( $path, 'a+b' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A log that grows line by line. The result is checked.
		if ( ! $this->log ) {
			return false;
		}

		rewind( $this->log );
		$line = fgets( $this->log );
		while ( false !== $line ) {
			$row  = json_decode( $line, true );
			$line = fgets( $this->log );
			if ( ! is_array( $row ) ) {
				continue;
			}
			list( $group, $key, $value ) = $row;
			if ( 'message' === $group ) {
				$this->report['messages'][] = $value;
			} elseif ( null === $key ) {
				$this->done[ $group ] = array();
			} else {
				$this->done[ $group ][ $key ] = $value;
			}
		}
		if ( isset( $this->done['other']['counters'] ) ) {
			$this->report = $this->done['other']['counters'] + $this->report;
		}

		// The server may have stopped in the middle of a line.
		return $this->write_log( '' );
	}

	/**
	 * Write a line in the log
	 *
	 * @since 1.0.49
	 * @param string $line Line.
	 * @return bool
	 */
	private function write_log( $line ) {
		return ! $this->log || @fwrite( $this->log, $line . "\n" ) === strlen( $line ) + 1; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- A log that grows line by line. The result is checked.
	}

	/**
	 * Remember that something is done
	 *
	 * @since 1.0.49
	 * @param string          $group Group.
	 * @param string|int|null $key   What is done, null to forget the group.
	 * @param mixed           $value What to know about it.
	 * @return void
	 */
	private function remember( $group, $key, $value = 1 ) {
		if ( null === $key ) {
			$this->done[ $group ] = array();
		} else {
			$this->done[ $group ][ $key ] = $value;
		}
		$this->write_log( wp_json_encode( array( $group, $key, $value ) ) );
	}

	/**
	 * Remember the counters of the report
	 *
	 * @since 1.0.49
	 * @return void
	 */
	private function remember_counters() {
		$this->remember( 'other', 'counters', array_diff_key( $this->report, array( 'messages' => 1 ) ) );
	}

	/**
	 * Tell the user that a limit of this site left something out
	 *
	 * @param string $title Story title.
	 * @param string $what  What was left out.
	 * @param int    $count How many the file has.
	 * @param int    $max   Most that this site accepts, 0 for no limit.
	 * @return void
	 */
	private function tell_cut( $title, $what, $count, $max ) {
		if ( $max && $count > $max ) {
			/* translators: 1: story title, 2: what was left out, such as "fandoms" or "visible tags", 3: number. */
			$this->add_message( sprintf( __( '%1$s: some %2$s were not imported. Maximum on this site: %3$d.', 'fictopolis' ), $title, $what, $max ) );
		}
	}

	/**
	 * Add a message to the report
	 *
	 * @since 1.0.49
	 * @param string $message Message.
	 * @return void
	 */
	private function add_message( $message ) {
		$this->report['messages'][] = $message;
		$this->write_log( wp_json_encode( array( 'message', 0, $message ), JSON_INVALID_UTF8_SUBSTITUTE ) );
	}

	/**
	 * Ask for time to do a part of a story
	 *
	 * @since 1.0.49
	 * @return void
	 * @throws Fictop_Transfer_Pause When there is no time, and another request can continue here.
	 */
	private function next_part() {
		if ( $this->log ) {
			$this->clock->next();
		}
	}

	/**
	 * Whether the owner of the site imports a content file
	 *
	 * @since 2.15.0
	 * @return bool
	 */
	private function is_content() {
		return Fictop_Export::KIND_CONTENT === $this->kind;
	}

	/**
	 * Open the ZIP file and check what it is
	 *
	 * @since 2.15.0
	 * @param string $path ZIP file.
	 * @return true|WP_Error
	 */
	private function open( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'no_zip', __( 'This server cannot open ZIP files. Ask your host to turn on the PHP extension "zip".', 'fictopolis' ) );
		}

		$this->zip = new ZipArchive();
		if ( true !== $this->zip->open( $path ) ) {
			return new WP_Error( 'invalid_file', __( 'This is not a valid ZIP file.', 'fictopolis' ) );
		}

		$manifest = $this->read_json( 'manifest.json' );
		$valid    = self::check_manifest( $manifest, $this->kind );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$this->site = untrailingslashit( esc_url_raw( (string) $manifest['site'] ) );

		return true;
	}

	/**
	 * Check the manifest of a file
	 *
	 * @since 2.15.0
	 * @param mixed  $manifest Manifest.
	 * @param string $kind     Expected kind of file.
	 * @return true|WP_Error
	 */
	private static function check_manifest( $manifest, $kind ) {
		if ( ! is_array( $manifest ) || ! isset( $manifest['format'], $manifest['version'], $manifest['kind'], $manifest['site'] ) || Fictop_Export::FORMAT !== $manifest['format'] || ! is_string( $manifest['site'] ) ) {
			return new WP_Error( 'invalid_file', __( 'This file was not exported by this plugin.', 'fictopolis' ) );
		}
		if ( (int) $manifest['version'] > Fictop_Export::FORMAT_VERSION ) {
			return new WP_Error( 'newer_version', __( 'This file comes from a later version of the plugin. Update the plugin on this site first.', 'fictopolis' ) );
		}
		if ( $kind !== $manifest['kind'] ) {
			$labels = array(
				Fictop_Export::KIND_CONTENT    => __( 'This file has the content of a whole site. Only the owner of a site can import it, in the plugin settings.', 'fictopolis' ),
				Fictop_Export::KIND_AUTHOR     => __( 'This file has the stories of one author. That author imports it in their dashboard.', 'fictopolis' ),
				Fictop_Settings_Transfer::KIND => __( 'This file has settings. Import it as settings.', 'fictopolis' ),
			);
			return new WP_Error( 'wrong_kind', isset( $labels[ $manifest['kind'] ] ) ? $labels[ $manifest['kind'] ] : __( 'This file was not exported by this plugin.', 'fictopolis' ) );
		}

		return true;
	}

	/**
	 * Read data from the ZIP file
	 *
	 * Nothing is ever extracted to a path that the file chooses.
	 *
	 * @since 2.15.0
	 * @param string $name Path in the ZIP file.
	 * @return array Empty when it is missing, too large or damaged.
	 */
	private function read_json( $name ) {
		$text = $this->read_entry( $name, $this->is_content() ? self::MAX_CONTENT_STORY_BYTES : self::MAX_AUTHOR_STORY_BYTES );
		$data = null === $text ? null : json_decode( $text, true );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Read an entry of the ZIP file
	 *
	 * @since 2.15.0
	 * @param string $name      Path in the ZIP file.
	 * @param int    $max_bytes Largest size after decompression.
	 * @return string|null Null when it is missing or too large.
	 */
	private function read_entry( $name, $max_bytes ) {
		$stream = $this->zip->getStream( $name );
		if ( ! $stream ) {
			return null;
		}

		// The size that the file declares may be a lie, so the real one is measured.
		$text = stream_get_contents( $stream, $max_bytes + 1 );
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- A file inside the ZIP, read piece by piece to save memory.

		return false === $text || strlen( $text ) > $max_bytes ? null : $text;
	}

	/**
	 * Get the paths of the stories in the ZIP file, by ID
	 *
	 * @since 2.15.0
	 * @return array<int,string>
	 */
	private function get_story_entries() {
		$entries = array();
		for ( $i = 0; $i < $this->zip->numFiles; $i++ ) {
			$name = (string) $this->zip->getNameIndex( $i );
			if ( preg_match( '#^stories/([1-9]\d{0,17})\.json$#', $name, $match ) ) {
				$entries[ (int) $match[1] ] = $name;
			}
		}
		ksort( $entries );

		return $entries;
	}

	/**
	 * Count what a content file would add
	 *
	 * @since 2.15.0
	 * @param array<int,string> $entries Paths of the stories, by ID.
	 * @return void
	 */
	private function count( $entries ) {
		foreach ( array_diff_key( $entries, $this->done['story'] ) as $source_id => $name ) {
			$this->next_part();
			$story = $this->read_json( $name );
			if ( $this->find_imported( 'fictopolis_story', $source_id, $story ) ) {
				++$this->report['skipped'];
			} else {
				++$this->report['stories'];
				$this->report['comments'] += count( self::get_array( $story, 'comments' ) );
				foreach ( self::get_array( $story, 'chapters' ) as $chapter ) {
					++$this->report['chapters'];
					$this->report['comments'] += count( self::get_array( $chapter, 'comments' ) );
				}
			}
			$this->remember_counters();
			$this->remember( 'story', $source_id, 0 );
		}

		foreach ( array_diff_key( $this->users, $this->done['user'] ) as $source_id => $user ) {
			$this->next_part();
			$email                  = self::get_text( $user, 'email' );
			$this->report['users'] += is_email( $email ) && ! email_exists( $email ) ? 1 : 0;
			$this->remember( 'user', $source_id, 0 );
		}
	}

	/**
	 * Import what is not done yet
	 *
	 * @since 2.15.0
	 * @param array<int,string> $entries Paths of the stories, by ID.
	 * @return void
	 * @throws Fictop_Transfer_Pause When there is no time for everything.
	 */
	private function run( $entries ) {
		$muted = self::mute();
		try {
			if ( $this->is_content() && ! isset( $this->done['other']['lists'] ) ) {
				Fictop_Settings_Transfer::import_lists( $this->read_json( 'lists.json' ), false );
				$this->remember( 'other', 'lists' );
			}

			foreach ( array_diff_key( $entries, $this->done['story'] ) as $source_id => $name ) {
				$story    = $this->read_json( $name );
				$existing = $this->is_current( $source_id ) ? 0 : $this->find_imported( 'fictopolis_story', $source_id, $story );
				if ( $existing ) {
					$this->next_part();
					++$this->report['skipped'];
				} else {
					if ( ! $this->log ) {
						$this->clock->next();
					}
					$existing = $this->import_story( $source_id, $story );
				}
				$this->remember_counters();
				$this->remember( 'story', $source_id, $existing );
				$this->remember( 'current', null );
				$this->part = 0;
			}

			$this->import_other_users();
			$this->import_relations();
		} finally {
			self::unmute( $muted );
			Fictop_Cache::clear_all();
		}
	}

	/**
	 * Stop notices, emails, moderation records and repeated indexing of imported content
	 *
	 * @since 2.15.0
	 * @return array Hooks to give to unmute().
	 */
	private static function mute() {
		$hooks = array(
			array( 'transition_post_status', array( 'Fictop_Notifications', 'handle_post_transition' ), 3 ),
			array( 'transition_post_status', array( 'Fictop_Series', 'on_story_status_change' ), 3 ),
			array( 'set_object_terms', array( 'Fictop_Notifications', 'handle_taxonomy_change' ), 6 ),
			array( 'wp_insert_comment', array( 'Fictop_Notifications', 'handle_new_comment' ), 2 ),
			array( 'post_updated', array( 'Fictop_Moderation_Stamps', 'track_post_edit' ), 3 ),
			// These read the whole story again after each chapter. It is indexed once, when it is complete.
			array( 'save_post_fictopolis_story', array( 'Fictop_Search_Index', 'on_story_save' ), 3 ),
			array( 'save_post_fictopolis_chapter', array( 'Fictop_Search_Index', 'on_chapter_save' ), 3 ),
			array( 'transition_post_status', array( 'Fictop_Search_Index', 'on_chapter_status_transition' ), 3 ),
		);

		$muted = array();
		foreach ( $hooks as $hook ) {
			$priority = has_filter( $hook[0], $hook[1] );
			if ( false !== $priority ) {
				remove_action( $hook[0], $hook[1], $priority );
				$muted[] = array( $hook[0], $hook[1], $priority, $hook[2] );
			}
		}

		return $muted;
	}

	/**
	 * Undo mute()
	 *
	 * @since 2.15.0
	 * @param array $muted Result of mute().
	 * @return void
	 */
	private static function unmute( $muted ) {
		foreach ( $muted as $hook ) {
			add_action( ...$hook );
		}
	}

	/**
	 * Find a post that this site already has
	 *
	 * @since 2.15.0
	 * @param string $post_type Post type.
	 * @param int    $source_id ID in the file.
	 * @param mixed  $data      Story, series or collection.
	 * @return int Post ID, 0 when there is none.
	 */
	private function find_imported( $post_type, $source_id, $data ) {
		// The file may come from this same site.
		$is_same_site = untrailingslashit( home_url() ) === $this->site;
		if ( $is_same_site ) {
			$post = get_post( $source_id );
			if ( $post && $post_type === $post->post_type && 'trash' !== $post->post_status && ( $this->is_content() || (int) $post->post_author === $this->user_id ) && self::is_same_post( $post, $data ) ) {
				return $post->ID;
			}
		}

		$args = array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => self::SOURCE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- It stops at the first one, and only an import asks.
			'meta_value'     => $this->get_source( $source_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- It stops at the first one, and only an import asks.
		);
		if ( ! $this->is_content() ) {
			$args['author'] = $this->user_id;
		}
		$ids = get_posts( $args );
		if ( ! $ids ) {
			return 0;
		}

		// The server stopped in the middle of this story, so it starts again.
		if ( get_post_meta( $ids[0], self::UNFINISHED_META, true ) ) {
			foreach ( self::get_chapter_ids( $ids[0] ) as $chapter_id ) {
				wp_delete_post( $chapter_id, true );
			}
			wp_delete_post( $ids[0], true );
			return 0;
		}

		return ! $is_same_site || self::is_same_post( get_post( $ids[0] ), $data ) ? (int) $ids[0] : 0;
	}

	/**
	 * Whether a post is the one in the file
	 *
	 * The ID is not enough for a file of this same site. After a new installation, or
	 * after an import, another post can have it.
	 *
	 * @since 2.15.0
	 * @param WP_Post $post Post.
	 * @param mixed   $data Story, series or collection.
	 * @return bool
	 */
	private static function is_same_post( $post, $data ) {
		$date  = self::get_text( $data, 'date' );
		$title = self::get_text( $data, 'title' );

		return Fictop_Export::get_gmt_date( $post ) === $date || $post->post_title === $title;
	}

	/**
	 * Whether another request started this story, and this one can continue it
	 *
	 * @since 1.0.49
	 * @param int $source_id ID in the file.
	 * @return bool
	 */
	private function is_current( $source_id ) {
		$current = $this->done['current'];
		if ( isset( $current['source'] ) && ( $current['source'] !== $source_id || ( isset( $current['id'] ) && ! get_post_meta( $current['id'], self::UNFINISHED_META, true ) ) ) ) {
			// Someone deleted the story, or it is complete and only the last line of the log is missing.
			$this->remember( 'current', null );
			return false;
		}

		return isset( $current['id'] );
	}

	/**
	 * Get the value that identifies where a post came from
	 *
	 * @since 2.15.0
	 * @param int $source_id ID in the file.
	 * @return string
	 */
	private function get_source( $source_id ) {
		return md5( $this->site ) . ':' . $source_id;
	}

	/**
	 * Get all chapters of a story
	 *
	 * @since 2.15.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	private static function get_chapter_ids( $story_id ) {
		return get_posts(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => $story_id,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
	}

	/**
	 * Import a story with its chapters
	 *
	 * @since 2.15.0
	 * @param int   $source_id ID in the file.
	 * @param array $data      Story.
	 * @return int Story ID, 0 when it cannot be imported.
	 */
	private function import_story( $source_id, $data ) {
		$title = sanitize_text_field( self::get_text( $data, 'title' ) );
		if ( '' === $title ) {
			/* translators: %d: number of the story in the file */
			$this->add_message( sprintf( __( 'Story %d is damaged and was left out.', 'fictopolis' ), $source_id ) );
			return 0;
		}

		if ( ! isset( $this->done['current']['source'] ) ) {
			$this->remember( 'current', 'source', $source_id );
		}
		$author_id = $this->user_id;
		if ( $this->is_content() ) {
			$author_id = $this->get_user_id( self::get_int( $data, 'author' ) );
			$author_id = $author_id ? $author_id : $this->user_id;
		}

		$images   = $this->import_images( $data, $author_id, true );
		$date     = $this->get_date( $data );
		$story_id = isset( $this->done['current']['id'] ) ? $this->done['current']['id'] : 0;
		if ( ! $story_id ) {
			$this->next_part();
			$story_id = $this->insert_story( $source_id, $title, $data, $author_id, $date, $images );
			if ( is_wp_error( $story_id ) ) {
				$this->add_message( $title . ': ' . $story_id->get_error_message() );
				return 0;
			}
			$this->remember( 'current', 'id', $story_id );
		} else {
			$this->delete_lost_chapters( $story_id );
		}

		if ( ! isset( $this->done['current']['classification'] ) ) {
			$this->import_cover( $story_id, self::get_text( $data, 'cover' ), $author_id );
			self::import_cover_design( $story_id, $data, 'cover' );
			$this->import_classification( $story_id, $title, self::get_array( $data, 'classification' ) );
			$licence = self::get_text( $data, 'licence' );
			if ( '' !== $licence ) {
				Fictop_Licence::save_story_licence( $story_id, $licence );
			}
			$this->remember( 'current', 'classification' );
		}

		$chapters = array_values( self::get_array( $data, 'chapters' ) );
		$max      = $this->is_content() ? 0 : absint( Fictop_Settings::get_setting( 'max_import_chapters', 1000 ) );
		if ( $max && count( $chapters ) > $max ) {
			$chapters = array_slice( $chapters, 0, $max );
			// Another request may come here again for the same story.
			if ( ! isset( $this->done['current']['cut'] ) ) {
				/* translators: 1: story title, 2: number of chapters. */
				$this->add_message( sprintf( __( '%1$s: some chapters were not imported. Maximum on this site: %2$d.', 'fictopolis' ), $title, $max ) );
				$this->remember( 'current', 'cut' );
			}
		}
		$updated = self::get_past_date( self::get_text( $data, 'updated' ), $date );
		$numbers = array();
		foreach ( $chapters as $index => $chapter ) {
			$this->import_chapter( $index, $story_id, $author_id, $chapter, $images, $numbers );
			$this->part = ( $index + 1 ) / ( count( $chapters ) + 1 );
		}

		if ( $this->is_content() ) {
			$this->import_coauthors( $story_id, $title, $author_id, self::get_array( $data, 'coauthors' ) );
			$this->import_comments( $story_id, self::get_array( $data, 'comments' ) );
			$this->import_interactions( $story_id, self::get_array( $data, 'interactions' ) );
		}

		$this->next_part();
		if ( ! $numbers ) {
			update_post_meta( $story_id, '_fictop_content_updated_date', get_date_from_gmt( $updated ) );
		} else {
			fictop_sync_story_content_updated_date( $story_id );
		}
		if ( $this->is_content() ) {
			if ( self::is_on( $data, 'featured' ) ) {
				update_post_meta( $story_id, Fictop_Featured_Stories::META_IS_FEATURED, 1 );
				update_post_meta( $story_id, Fictop_Featured_Stories::META_FEATURED_TYPE, 'manual' );
				update_post_meta( $story_id, Fictop_Featured_Stories::META_FEATURED_AT, current_time( 'mysql' ) );
			}
			if ( self::is_on( $data, 'announced' ) ) {
				update_post_meta( $story_id, Fictop_Notifications::ANNOUNCED_META, 1 );
			}
			if ( 'publish' === self::get_text( $data, 'status' ) ) {
				$this->publish_story( $story_id, $title );
			}
		}

		Fictop_Search_Index::update_index( $story_id );
		if ( $this->is_content() ) {
			$this->save_story_stats( $story_id, self::get_array( $data, 'stats' ) );
		}
		++$this->report['stories'];
		delete_post_meta( $story_id, self::UNFINISHED_META );

		return $story_id;
	}

	/**
	 * Create a story, hidden until it is complete
	 *
	 * @since 1.0.49
	 * @param int                  $source_id ID in the file.
	 * @param string               $title     Title.
	 * @param array                $data      Story.
	 * @param int                  $author_id Author.
	 * @param string               $date      Date in UTC.
	 * @param array<string,string> $images    New addresses of the images, by old address.
	 * @return int|WP_Error Story ID.
	 */
	private function insert_story( $source_id, $title, $data, $author_id, $date, $images ) {
		$slug = sanitize_title( self::get_text( $data, 'slug' ), sanitize_title( $title, 'story' ) );

		return wp_insert_post(
			wp_slash(
				array(
					'post_type'     => 'fictopolis_story',
					'post_title'    => $title,
					'post_name'     => wp_unique_post_slug( $slug, 0, 'publish', 'fictopolis_story', 0 ),
					'post_excerpt'  => self::clean_html( self::get_text( $data, 'introduction' ), $images ),
					'post_status'   => 'draft',
					'post_author'   => $author_id,
					'post_date'     => get_date_from_gmt( $date ),
					'post_date_gmt' => $date,
					'meta_input'    => array(
						self::SOURCE_META          => $this->get_source( $source_id ),
						self::UNFINISHED_META      => 1,
						'_fictop_comments_enabled' => self::is_on( $data, 'comments_open' ) ? '1' : '0',
					) + self::get_notes_meta( self::get_array( $data, 'notes' ), $images ),
				)
			),
			true
		);
	}

	/**
	 * Delete the chapters that the server stopped before they were written in the log
	 *
	 * @since 1.0.49
	 * @param int $story_id Story ID.
	 * @return void
	 */
	private function delete_lost_chapters( $story_id ) {
		$known = array();
		foreach ( $this->done['current'] as $key => $value ) {
			if ( 0 === strpos( $key, 'chapter-id-' ) ) {
				$known[] = $value;
			}
		}
		foreach ( array_diff( self::get_chapter_ids( $story_id ), $known ) as $chapter_id ) {
			wp_delete_post( $chapter_id, true );
		}
	}

	/**
	 * Make a story visible again, unless this site does not allow it
	 *
	 * @since 2.15.0
	 * @param int    $story_id Story ID.
	 * @param string $title    Title.
	 * @return void
	 */
	private function publish_story( $story_id, $title ) {
		$check = Fictop_Validation::can_publish_story( $story_id );
		if ( ! $check['can_publish'] ) {
			$this->add_message( $title . ': ' . implode( ' ', $check['missing_fields'] ) . ' ' . __( 'It stays hidden.', 'fictopolis' ) );
			return;
		}

		wp_update_post(
			array(
				'ID'          => $story_id,
				'post_status' => 'publish',
			)
		);
	}

	/**
	 * Import a chapter
	 *
	 * @since 2.15.0
	 * @param int                  $index     Position in the file.
	 * @param int                  $story_id  Story ID.
	 * @param int                  $author_id Author of the story.
	 * @param mixed                $data      Chapter.
	 * @param array<string,string> $images    New addresses of the images, by old address.
	 * @param array<int,bool>      $numbers   Chapter numbers already used, as keys. Adds this one.
	 * @return void
	 */
	private function import_chapter( $index, $story_id, $author_id, $data, $images, &$numbers ) {
		if ( isset( $this->done['current'][ 'chapter-' . $index ] ) ) {
			$numbers[ $this->done['current'][ 'chapter-' . $index ] ] = true;
			return;
		}

		$content = self::clean_html( self::get_text( $data, 'content' ), $images );
		if ( ! Fictop_Validation::has_text( $content ) ) {
			return;
		}

		$type = self::get_text( $data, 'type' );
		if ( ! in_array( $type, array( 'prologue', 'chapter', 'epilogue' ), true ) || ( isset( self::FIXED_CHAPTER_NUMBERS[ $type ] ) && isset( $numbers[ self::FIXED_CHAPTER_NUMBERS[ $type ] ] ) ) ) {
			$type = 'chapter';
		}
		if ( isset( self::FIXED_CHAPTER_NUMBERS[ $type ] ) ) {
			$number = self::FIXED_CHAPTER_NUMBERS[ $type ];
		} else {
			$number = max( 1, self::get_int( $data, 'number' ) );
			while ( isset( $numbers[ $number ] ) || in_array( $number, self::FIXED_CHAPTER_NUMBERS, true ) ) {
				++$number;
			}
		}
		$numbers[ $number ] = true;

		$status = self::get_text( $data, 'status' );
		$date   = $this->get_date( $data );
		if ( 'future' === $status && $this->is_content() ) {
			// WordPress publishes it now if its date has passed.
			$date = self::get_valid_date( self::get_text( $data, 'date' ), $date );
		} elseif ( 'publish' !== $status ) {
			$status = 'draft';
		}

		if ( $this->is_content() ) {
			$chapter_author = $this->get_user_id( self::get_int( $data, 'author' ) );
			$author_id      = $chapter_author ? $chapter_author : $author_id;
		}

		$meta  = array(
			'_fictop_chapter_number'           => $number,
			'_fictop_chapter_type'             => $type,
			'_fictop_chapter_comments_enabled' => self::is_on( $data, 'comments_open' ) ? '1' : '0',
		) + self::get_notes_meta( self::get_array( $data, 'notes' ), $images );
		$image = self::get_text( $data, 'image' );
		if ( '' !== $image ) {
			$meta['_fictop_chapter_image_url'] = esc_url_raw( isset( $images[ $image ] ) ? $images[ $image ] : $image );
		} else {
			$design = Fictop_Cover_Maker::sanitize( self::get_array( $data, 'cover_design' ) );
			if ( $design ) {
				$meta[ Fictop_Cover_Maker::META_KEY ] = $design;
			}
		}
		if ( $this->is_content() && self::is_on( $data, 'announced' ) ) {
			$meta[ Fictop_Notifications::ANNOUNCED_META ] = 1;
		}

		$chapter_id = isset( $this->done['current'][ 'chapter-id-' . $index ] ) ? $this->done['current'][ 'chapter-id-' . $index ] : 0;
		if ( ! $chapter_id ) {
			$this->next_part();
			$chapter_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => 'fictopolis_chapter',
						'post_title'    => sanitize_text_field( self::get_text( $data, 'title' ) ),
						'post_content'  => $content,
						'post_status'   => $status,
						'post_parent'   => $story_id,
						'post_author'   => $author_id,
						'post_date'     => get_date_from_gmt( $date ),
						'post_date_gmt' => $date,
						'meta_input'    => $meta,
					)
				),
				true
			);
			if ( is_wp_error( $chapter_id ) ) {
				$this->add_message( $chapter_id->get_error_message() );
				$this->remember( 'current', 'chapter-' . $index, $number );
				return;
			}
			$this->remember( 'current', 'chapter-id-' . $index, $chapter_id );
		}

		// The plugin writes the current time when a chapter is created.
		update_post_meta( $chapter_id, '_fictop_chapter_content_updated_date', get_date_from_gmt( self::get_past_date( self::get_text( $data, 'updated' ), min( $date, gmdate( 'Y-m-d H:i:s' ) ) ) ) );

		if ( $this->is_content() ) {
			$this->import_comments( $chapter_id, self::get_array( $data, 'comments' ) );
			$this->import_interactions( $chapter_id, self::get_array( $data, 'interactions' ) );
			$this->save_chapter_stats( $chapter_id, $story_id, self::get_array( $data, 'stats' ) );
		}

		++$this->report['chapters'];
		$this->remember_counters();
		$this->remember( 'current', 'chapter-' . $index, $number );
	}

	/**
	 * Get the meta of the author's notes
	 *
	 * @since 2.15.0
	 * @param array                $notes  Notes.
	 * @param array<string,string> $images New addresses of the images, by old address.
	 * @return array<string,string>
	 */
	private static function get_notes_meta( $notes, $images ) {
		return array(
			Fictop_Export::NOTES_META['enabled']  => self::is_on( $notes, 'enabled' ) ? '1' : '0',
			Fictop_Export::NOTES_META['position'] => 'above' === self::get_text( $notes, 'position' ) ? 'above' : 'below',
			Fictop_Export::NOTES_META['text']     => self::clean_html( self::get_text( $notes, 'text' ), $images ),
		);
	}

	/**
	 * Set the genres, warnings, tags and so on of a story
	 *
	 * An author gets only what this site already has, and is told what is missing.
	 *
	 * @since 2.15.0
	 * @param int    $story_id Story ID.
	 * @param string $title    Title of the story.
	 * @param array  $data     Classification.
	 * @return void
	 */
	private function import_classification( $story_id, $title, $data ) {
		$missing = array();

		$genres = array();
		foreach ( self::get_array( $data, 'genres' ) as $row ) {
			$term_id = Fictop_Settings_Transfer::find_term( 'fictopolis_genre', $row );
			if ( $term_id ) {
				$genres[] = $term_id;
			} else {
				$missing[] = self::get_text( $row, 'name' );
			}
		}
		wp_set_post_terms( $story_id, $genres, 'fictopolis_genre' );

		$status = Fictop_Settings_Transfer::find_term( 'fictopolis_status', self::get_array( $data, 'status' ) );
		if ( ! $status ) {
			$status = Fictop_Settings_Transfer::find_term(
				'fictopolis_status',
				array(
					'key'  => 'ongoing',
					'slug' => 'ongoing',
				)
			);
		}
		if ( $status ) {
			wp_set_post_terms( $story_id, array( $status ), 'fictopolis_status' );
		}

		// Features that are turned off here do not matter to an author.
		if ( $this->is_content() || Fictop_Fandoms::is_enabled() ) {
			$ids = $this->find_rows( 'fandoms', self::get_array( $data, 'fandoms' ), 'AND is_active = 1', $missing );
			Fictop_Fandoms::save_story_fandoms( $story_id, $ids, self::is_on( $data, 'original' ) );
			$this->tell_cut( $title, __( 'fandoms', 'fictopolis' ), count( $ids ), Fictop_Fandoms::get_max_fandoms() );
		}
		if ( $this->is_content() || Fictop_Languages::is_enabled() ) {
			$language = self::get_array( $data, 'language' );
			$ids      = $this->find_rows( 'languages', $language ? array( $language ) : array(), 'AND is_active = 1', $missing );
			Fictop_Languages::save_story_language( $story_id, $ids ? $ids[0] : 0 );
		}
		foreach ( self::get_array( $data, 'custom' ) as $slug => $rows ) {
			$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( (string) $slug );
			if ( $taxonomy && is_array( $rows ) ) {
				$ids = $this->find_rows( 'custom_terms', $rows, 'AND is_active = 1 AND taxonomy_id = ' . (int) $taxonomy['id'], $missing );
				Fictop_Custom_Taxonomies::save_story_terms( $story_id, $taxonomy['id'], $ids );
			}
		}
		if ( $this->is_content() || Fictop_Settings::get_setting( 'enable_tags', true ) ) {
			foreach ( array( 'visible', 'invisible' ) as $kind ) {
				$this->tell_cut( $title, 'visible' === $kind ? __( 'visible tags', 'fictopolis' ) : __( 'search tags', 'fictopolis' ), count( array_filter( self::get_array( $data, $kind . '_tags' ), 'is_string' ) ), fictop_get_max_tags( $kind ) );
			}
			fictop_save_all_tags(
				$story_id,
				array_filter( self::get_array( $data, 'visible_tags' ), 'is_string' ),
				array_filter( self::get_array( $data, 'invisible_tags' ), 'is_string' )
			);
		}

		// Last, because the age rating comes from the warnings and may remove genres.
		if ( $this->is_content() || Fictop_Settings::get_setting( 'enable_warnings', true ) ) {
			$ids = $this->find_rows( 'warnings', self::get_array( $data, 'warnings' ), '', $missing );
			if ( ! $this->is_content() ) {
				foreach ( $ids as $index => $id ) {
					if ( ! Fictop_Warnings::is_warning_available( $id ) ) {
						$missing[] = Fictop_Warnings::get_by_id( $id )['name'];
						unset( $ids[ $index ] );
					}
				}
			}
			$this->tell_cut( $title, __( 'content warnings', 'fictopolis' ), count( $ids ), Fictop_Warnings::get_max_warnings() );
			Fictop_Warnings::save_story_warnings( $story_id, $ids );

			$old_age = Fictop_Warnings::sanitize_age_label( self::get_text( $data, 'age' ) );
			$new_age = Fictop_Warnings::sanitize_age_label( (string) get_post_meta( $story_id, '_fictop_age_rating', true ) );
			if ( (int) $old_age > (int) $new_age ) {
				$this->add_message(
					sprintf(
					/* translators: 1: story title, 2: old age rating, 3: new age rating */
						__( '%1$s: the age rating was %2$s and is %3$s here. Check the warnings before you make it visible.', 'fictopolis' ),
						$title,
						fictop_get_age_display_label( $old_age ),
						fictop_get_age_display_label( $new_age )
					)
				);
			}
		}

		$missing = array_filter( array_unique( array_map( 'sanitize_text_field', $missing ) ) );
		if ( $missing ) {
			/* translators: 1: story title, 2: names of genres, fandoms, warnings and so on */
			$this->add_message( sprintf( __( '%1$s: this site does not have %2$s.', 'fictopolis' ), $title, implode( ', ', array_slice( $missing, 0, 20 ) ) ) );
		}
	}

	/**
	 * Find fandoms, languages, warnings or custom terms on this site
	 *
	 * @since 2.15.0
	 * @param string   $table   Table, without prefix.
	 * @param array    $rows    Items with "slug" and "name".
	 * @param string   $where   More SQL conditions, already safe.
	 * @param string[] $missing Adds the names that this site does not have.
	 * @return array<int>
	 */
	private function find_rows( $table, $rows, $where, &$missing ) {
		$ids = array();
		foreach ( array_slice( $rows, 0, 100 ) as $row ) {
			$id = Fictop_Settings_Transfer::find_row( $table, $row, $where );
			if ( $id ) {
				$ids[] = $id;
			} else {
				$missing[] = self::get_text( $row, 'name' );
			}
		}

		return $ids;
	}

	/**
	 * Set the cover of a story
	 *
	 * @since 2.15.0
	 * @param int    $story_id  Story ID.
	 * @param string $url       Address in the file.
	 * @param int    $author_id Author.
	 * @return void
	 */
	private function import_cover( $story_id, $url, $author_id ) {
		if ( '' === $url ) {
			return;
		}

		$image = $this->get_image( $author_id, $url );
		update_post_meta( $story_id, '_fictop_featured_image', wp_slash( esc_url_raw( $image ? $image['url'] : $url ) ) );
		if ( $image && $image['attachment_id'] ) {
			set_post_thumbnail( $story_id, $image['attachment_id'] );
		}
	}

	/**
	 * Set the drawn cover of a story, chapter or series that has no picture
	 *
	 * @since 1.0.93
	 * @param int    $post_id Story, chapter or series ID.
	 * @param array  $data    Item of the file.
	 * @param string $image   Key of the picture in the item.
	 * @return void
	 */
	private static function import_cover_design( $post_id, $data, $image ) {
		if ( '' === self::get_text( $data, $image ) ) {
			Fictop_Cover_Maker::save( $post_id, Fictop_Cover_Maker::sanitize( self::get_array( $data, 'cover_design' ) ) );
		}
	}

	/**
	 * Get an image that was copied to this site
	 *
	 * @since 1.0.49
	 * @param int    $owner_id Owner.
	 * @param string $url      Address in the file.
	 * @return array{url:string,attachment_id:int}|false
	 */
	private function get_image( $owner_id, $url ) {
		$key = $owner_id . '|' . $url;

		return isset( $this->done['image'][ $key ] ) && is_array( $this->done['image'][ $key ] ) ? $this->done['image'][ $key ] : false;
	}

	/**
	 * Copy the images of a story, account or series to this site
	 *
	 * An image that cannot be copied keeps its old address.
	 *
	 * @since 2.15.0
	 * @param array $data      Item with "images", and "cover", "image" or "avatar".
	 * @param int   $author_id Owner.
	 * @param bool  $is_story  Whether it is a story, which another request can continue.
	 * @return array<string,string> New addresses by old address.
	 */
	private function import_images( $data, $author_id, $is_story = false ) {
		$urls   = array();
		$failed = 0;
		if ( ! $this->is_content() && ! fictop_current_user_can_add_images() ) {
			$failed         = count( self::get_array( $data, 'images' ) );
			$data['images'] = array();
		}

		foreach ( self::get_array( $data, 'images' ) as $url => $name ) {
			$url = (string) $url;
			// Only whole addresses are replaced, so the file cannot rewrite the text around them.
			if ( ! is_string( $name ) || ! preg_match( '#^https?://[^\s"\'<>]+$#i', $url ) || ! preg_match( '#^images/[a-z0-9]+\.(jpe?g|jpe|png|gif|webp)$#', $name ) ) {
				continue;
			}
			$key  = $author_id . '|' . $url;
			$done = isset( $this->done['image'][ $key ] ) ? $this->done['image'][ $key ] : 0;
			if ( is_int( $done ) ) {
				$max    = $this->is_content() ? 0 : absint( Fictop_Settings::get_setting( 'max_import_images', 500 ) );
				$is_cut = $max && count( $this->done['image'] ) >= $max;
				if ( $is_cut && ! isset( $this->done['cut']['images'] ) ) {
					/* translators: %d: number of images. */
					$this->add_message( sprintf( __( 'Some images were not imported. Maximum from one file on this site: %d.', 'fictopolis' ), $max ) );
					$this->remember( 'cut', 'images' );
				}
				if ( $is_cut || $done >= self::IMAGE_ATTEMPTS ) {
					$this->remember( 'image', $key, false );
				} else {
					if ( $is_story ) {
						$this->next_part();
					}
					$this->remember( 'image', $key, $done + 1 );
					$this->remember( 'image', $key, $this->import_image( $name, $author_id ) );
				}
			}
			$image = $this->get_image( $author_id, $url );
			if ( $image ) {
				$urls[ $url ] = $image['url'];
			} else {
				++$failed;
			}
		}

		// Another request may come here again for the same story.
		if ( ! $is_story || ! isset( $this->done['current']['images'] ) ) {
			$this->report['failed_images'] += $failed;
			if ( $is_story ) {
				$this->remember_counters();
				$this->remember( 'current', 'images' );
			}
		}

		return $urls;
	}

	/**
	 * Copy an image to the media library
	 *
	 * @since 2.15.0
	 * @param string $name     Path in the ZIP file.
	 * @param int    $owner_id Owner.
	 * @return array{url:string,attachment_id:int}|false
	 */
	private function import_image( $name, $owner_id ) {
		$stream = $this->zip->getStream( $name );
		if ( ! $stream ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		// The limit of the server is only for what a browser sends in one request.
		$max_bytes = $this->is_content() ? self::MAX_CONTENT_IMAGE_BYTES : fictop_get_image_upload_settings()['max_bytes'];
		$path      = wp_tempnam( 'fictop-image' );
		$copy      = fopen( $path, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- A file inside the ZIP, read piece by piece to save memory.
		$bytes     = $copy ? stream_copy_to_stream( $stream, $copy, $max_bytes + 1 ) : 0;
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- A file inside the ZIP, read piece by piece to save memory.
		$is_complete = $copy && fclose( $copy ) && $bytes && $bytes <= $max_bytes; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- A file inside the ZIP, read piece by piece to save memory.
		if ( ! $is_complete ) {
			wp_delete_file( $path );
			return false;
		}

		$file   = array(
			'name'     => basename( $name ),
			'tmp_name' => $path,
			'size'     => $bytes,
			'error'    => UPLOAD_ERR_OK,
		);
		$upload = wp_handle_sideload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => FICTOP_IMAGE_MIMES,
			)
		);
		if ( isset( $upload['error'] ) ) {
			if ( file_exists( $path ) ) {
				wp_delete_file( $path );
			}
			return false;
		}

		$image = fictop_create_image_attachment( $upload, basename( $name ), ! $this->is_content(), $owner_id );

		return $image['url'] ? $image : false;
	}

	/**
	 * Read the accounts of a content file
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private function load_users() {
		for ( $i = 0; $i < $this->zip->numFiles; $i++ ) {
			$name = (string) $this->zip->getNameIndex( $i );
			if ( ! preg_match( '#^users(-\d+)?\.json$#', $name ) ) {
				continue;
			}
			foreach ( $this->read_json( $name ) as $user ) {
				$id = self::get_int( $user, 'id' );
				if ( $id ) {
					$this->users[ $id ] = $user;
				}
			}
		}
	}

	/**
	 * Get the account of this site for an account of the file, and create it if it is missing
	 *
	 * An account that already exists is not changed.
	 *
	 * @since 2.15.0
	 * @param int $source_id ID in the file.
	 * @return int User ID, 0 when there is none.
	 */
	private function get_user_id( $source_id ) {
		if ( isset( $this->done['user'][ $source_id ] ) || ! isset( $this->users[ $source_id ] ) ) {
			return isset( $this->done['user'][ $source_id ] ) ? $this->done['user'][ $source_id ] : 0;
		}

		$data    = $this->users[ $source_id ];
		$email   = sanitize_email( self::get_text( $data, 'email' ) );
		$user_id = is_email( $email ) ? (int) email_exists( $email ) : 0;
		if ( ! $user_id && is_email( $email ) ) {
			$this->next_part();
			$user_id = $this->create_user( $data, $email );
		}

		$this->remember( 'user', $source_id, $user_id );

		return $user_id;
	}

	/**
	 * Create an account, without telling the person
	 *
	 * The password is random. The person chooses one with the "lost password" link.
	 *
	 * @since 2.15.0
	 * @param array  $data  Account.
	 * @param string $email Email address.
	 * @return int User ID, 0 on failure.
	 */
	private function create_user( $data, $email ) {
		$base  = substr( sanitize_user( self::get_text( $data, 'login' ), true ), 0, 50 );
		$base  = '' === $base ? 'user' : $base;
		$login = $base;
		$i     = 2;
		while ( username_exists( $login ) ) {
			$login = $base . '-' . $i;
			++$i;
		}

		$suspended = self::is_on( $data, 'suspended' );
		$role      = self::is_on( $data, 'is_author' ) ? 'fictopolis_author' : get_option( 'default_role' );
		$name      = sanitize_text_field( self::get_text( $data, 'name' ) );
		// A slow hash protects passwords that people choose. Nobody can guess this random one,
		// and thousands of slow hashes would take many minutes.
		$fast_hash = function ( $options ) {
			return array( 'cost' => 4 ) + $options;
		};
		add_filter( 'wp_hash_password_options', $fast_hash );
		$user_id = wp_insert_user(
			wp_slash(
				array(
					'user_login'      => $login,
					'user_pass'       => wp_generate_password( 32 ),
					'user_email'      => $email,
					'display_name'    => '' === $name ? $login : $name,
					'user_url'        => esc_url_raw( self::get_text( $data, 'url' ) ),
					'description'     => sanitize_textarea_field( self::get_text( $data, 'bio' ) ),
					'user_registered' => self::get_past_date( self::get_text( $data, 'registered' ), gmdate( 'Y-m-d H:i:s' ) ),
					'role'            => $suspended ? 'fictopolis_banned_user' : $role,
				)
			)
		);
		remove_filter( 'wp_hash_password_options', $fast_hash );
		if ( is_wp_error( $user_id ) ) {
			$this->add_message( $login . ': ' . $user_id->get_error_message() );
			return 0;
		}

		if ( $suspended ) {
			update_user_meta( $user_id, 'fictop_original_role', $role );
			update_user_meta( $user_id, 'fictop_banned', '1' );
			update_user_meta( $user_id, 'fictop_banned_by', $this->user_id );
			update_user_meta( $user_id, 'fictop_banned_at', current_time( 'mysql' ) );
		}
		if ( self::is_on( $data, 'no_collections' ) ) {
			update_user_meta( $user_id, Fictop_Collections::OPT_OUT_META, 1 );
		}
		if ( self::is_on( $data, 'public_favorites' ) ) {
			update_user_meta( $user_id, Fictop_Follows::PUBLIC_META, 1 );
		}
		$settings = array_intersect_key( self::get_array( $data, 'notifications' ), Fictop_Notification_Preferences::get_defaults() );
		if ( $settings ) {
			update_user_meta( $user_id, Fictop_Notification_Preferences::META_KEY, array_map( 'boolval', $settings ) );
		}

		$avatar = self::get_text( $data, 'avatar' );
		if ( '' !== $avatar ) {
			$this->import_images( $data, $user_id );
			$image = $this->get_image( $user_id, $avatar );
			update_user_meta( $user_id, '_fictop_avatar_url', wp_slash( esc_url_raw( $image ? $image['url'] : $avatar ) ) );
			if ( $image ) {
				update_user_meta( $user_id, '_fictop_avatar_attachment_id', $image['attachment_id'] );
			}
		}

		++$this->report['users'];

		return $user_id;
	}

	/**
	 * Create the accounts that no story needed, and the follows between accounts
	 *
	 * @since 2.15.0
	 * @return void
	 * @throws Fictop_Transfer_Pause When there is no time for all.
	 */
	private function import_other_users() {
		foreach ( array_keys( array_diff_key( $this->users, $this->done['user'] ) ) as $source_id ) {
			$this->clock->next();
			$this->get_user_id( $source_id );
		}

		foreach ( $this->users as $source_id => $user ) {
			if ( isset( $this->done['other'][ 'follows-' . $source_id ] ) || ! self::get_array( $user, 'follows' ) ) {
				continue;
			}
			$this->clock->next();
			$follower_id = $this->get_user_id( $source_id );
			foreach ( self::get_array( $user, 'follows' ) as $followed ) {
				$followed_id = is_int( $followed ) ? $this->get_user_id( $followed ) : 0;
				if ( $follower_id && $followed_id && $follower_id !== $followed_id ) {
					self::insert_interaction( $follower_id, $followed_id, 'follow_author', null, gmdate( 'Y-m-d H:i:s' ) );
				}
			}
			$this->remember( 'other', 'follows-' . $source_id );
		}
	}

	/**
	 * Add the co-authors of a story, who already accepted on the other site
	 *
	 * @since 2.15.0
	 * @param int   $story_id  Story ID.
	 * @param string $title     Story title.
	 * @param int    $author_id Author.
	 * @param array  $coauthors IDs in the file.
	 * @return void
	 */
	private function import_coauthors( $story_id, $title, $author_id, $coauthors ) {
		global $wpdb;

		$user_ids = array();
		foreach ( array_unique( array_filter( $coauthors, 'is_int' ) ) as $source_id ) {
			$user_id = $this->get_user_id( $source_id );
			if ( $user_id && $user_id !== $author_id ) {
				$user_ids[] = $user_id;
			}
		}
		$user_ids = array_values( array_unique( $user_ids ) );
		$max      = Fictop_Coauthors::get_max_coauthors();
		$this->tell_cut( $title, __( 'co-authors', 'fictopolis' ), count( $user_ids ), $max );

		foreach ( $max ? array_slice( $user_ids, 0, $max ) : $user_ids as $user_id ) {
			// Replaced, because another request may come here again for the same story.
			$wpdb->replace(
				$wpdb->prefix . 'fictop_coauthors',
				array(
					'story_id'     => $story_id,
					'user_id'      => $user_id,
					'invited_by'   => $author_id,
					'status'       => 'accepted',
					'created_at'   => current_time( 'mysql' ),
					'responded_at' => current_time( 'mysql' ),
				)
			);
		}
	}

	/**
	 * Add the comments of a story or chapter
	 *
	 * @since 2.15.0
	 * @param int   $post_id  Story or chapter ID.
	 * @param array $comments Comments, replies after what they answer.
	 * @return void
	 */
	private function import_comments( $post_id, $comments ) {
		$key  = 'comments-' . $post_id . '-';
		$ids  = array();
		$done = array();
		foreach ( array_keys( $comments ) as $index ) {
			if ( isset( $this->done['current'][ $key . $index ] ) ) {
				list( $source_id, $comment_id ) = $this->done['current'][ $key . $index ];

				$ids[ $source_id ] = $comment_id;
				$done[ $index ]    = $comment_id;
			}
		}
		if ( $comments && $this->log && ! isset( $this->done['current'][ $key . 'end' ] ) ) {
			// The server may have stopped before the last comment was written in the log.
			foreach ( array_diff(
				get_comments(
					array(
						'post_id' => $post_id,
						'status'  => 'all',
						'fields'  => 'ids',
					)
				),
				$done
			) as $comment_id ) {
				wp_delete_comment( $comment_id, true );
			}
		}

		foreach ( array_diff_key( $comments, $done ) as $index => $data ) {
			$content = wp_kses_post( self::get_text( $data, 'content' ) );
			if ( '' === trim( $content ) ) {
				continue;
			}

			$user_id = $this->get_user_id( self::get_int( $data, 'user' ) );
			$this->next_part();
			$user   = get_userdata( $user_id );
			$date   = self::get_past_date( self::get_text( $data, 'date' ), gmdate( 'Y-m-d H:i:s' ) );
			$parent = self::get_int( $data, 'parent' );

			$comment_id = wp_insert_comment(
				wp_slash(
					array(
						'comment_post_ID'      => $post_id,
						'comment_author'       => $user ? $user->display_name : sanitize_text_field( self::get_text( $data, 'name' ) ),
						'comment_author_email' => $user ? $user->user_email : '',
						'comment_content'      => $content,
						'comment_date'         => get_date_from_gmt( $date ),
						'comment_date_gmt'     => $date,
						'comment_approved'     => self::is_on( $data, 'approved' ) ? 1 : 0,
						'comment_parent'       => isset( $ids[ $parent ] ) ? $ids[ $parent ] : 0,
						'comment_type'         => 'comment',
						'user_id'              => $user ? $user->ID : 0,
					)
				)
			);
			if ( $comment_id ) {
				$source_id         = self::get_int( $data, 'id' );
				$ids[ $source_id ] = (int) $comment_id;
				++$this->report['comments'];
				$this->remember( 'current', $key . $index, array( $source_id, (int) $comment_id ) );
			}
		}
		if ( $comments ) {
			$this->remember( 'current', $key . 'end' );
		}
	}

	/**
	 * Add the likes, ratings, reads and follows of a story, chapter or series
	 *
	 * @since 2.15.0
	 * @param int   $post_id      Post ID.
	 * @param array $interactions Interactions.
	 * @return void
	 */
	private function import_interactions( $post_id, $interactions ) {
		$key   = 'interactions-' . $post_id;
		$first = isset( $this->done['current'][ $key ] ) ? $this->done['current'][ $key ] : 0;
		foreach ( array_slice( $interactions, $first ) as $index => $data ) {
			$type = self::get_text( $data, 'type' );
			try {
				$user_id = $this->get_user_id( self::get_int( $data, 'user' ) );
				$this->next_part();
			} catch ( Fictop_Transfer_Pause $pause ) {
				$this->remember( 'current', $key, $first + $index );
				throw $pause;
			}
			if ( ! $user_id || ! in_array( $type, array( 'like', 'dislike', 'rating', 'read', 'follow' ), true ) ) {
				continue;
			}
			$value = null;
			if ( 'rating' === $type ) {
				$value = isset( $data['value'] ) && is_numeric( $data['value'] ) ? min( 5, max( 0.5, (float) $data['value'] ) ) : 0;
				if ( ! $value ) {
					continue;
				}
			}
			self::insert_interaction( $user_id, $post_id, $type, $value, self::get_past_date( self::get_text( $data, 'date' ), gmdate( 'Y-m-d H:i:s' ) ) );
		}
		$this->remember( 'current', $key, count( $interactions ) );
	}

	/**
	 * Add an interaction, unless it exists
	 *
	 * @since 2.15.0
	 * @param int        $user_id User ID.
	 * @param int        $post_id Post ID, or user ID for a followed author.
	 * @param string     $type    Type.
	 * @param float|null $value   Rating.
	 * @param string     $date    Date.
	 * @return void
	 */
	private static function insert_interaction( $user_id, $post_id, $type, $value, $date ) {
		global $wpdb;

		$value = null === $value ? 'NULL' : sprintf( '%.1F', $value );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- A formatted number. $value is a formatted number, or NULL.
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->prefix}fictop_interactions (user_id, chapter_id, interaction_type, value, created_at, updated_at) VALUES (%d, %d, %s, {$value}, %s, %s)", $user_id, $post_id, $type, $date, $date ) );
	}

	/**
	 * Clean the totals of a story or chapter
	 *
	 * @since 2.15.0
	 * @param array $stats Totals.
	 * @return array<string,int|float>
	 */
	private static function get_totals( $stats ) {
		$count = max( 0, self::get_int( $stats, 'rating_count' ) );
		$sum   = isset( $stats['rating_sum'] ) && is_numeric( $stats['rating_sum'] ) ? min( 5 * $count, max( 0, (float) $stats['rating_sum'] ) ) : 0;

		return array(
			'likes_total'        => max( 0, self::get_int( $stats, 'likes' ) ),
			'dislikes_total'     => max( 0, self::get_int( $stats, 'dislikes' ) ),
			'rating_sum_total'   => $sum,
			'rating_count_total' => $count,
			'rating_avg_total'   => $count ? $sum / $count : 0,
		);
	}

	/**
	 * Save the totals of a chapter
	 *
	 * @since 2.15.0
	 * @param int   $chapter_id Chapter ID.
	 * @param int   $story_id   Story ID.
	 * @param array $stats      Totals.
	 * @return void
	 */
	private function save_chapter_stats( $chapter_id, $story_id, $stats ) {
		global $wpdb;

		$wpdb->replace(
			$wpdb->prefix . 'fictop_chapter_search_index',
			array(
				'chapter_id'  => $chapter_id,
				'story_id'    => $story_id,
				'views_total' => max( 0, self::get_int( $stats, 'views' ) ),
			) + self::get_totals( $stats )
		);
	}

	/**
	 * Save the totals of a story
	 *
	 * @since 2.15.0
	 * @param int   $story_id Story ID.
	 * @param array $stats    Totals.
	 * @return void
	 */
	private function save_story_stats( $story_id, $stats ) {
		global $wpdb;

		$post_ids = implode( ',', array_map( 'intval', array_merge( array( $story_id ), self::get_chapter_ids( $story_id ) ) ) );
		$follows  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_interactions WHERE interaction_type = 'follow' AND chapter_id = %d", $story_id ) );
		$comments = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = '1' AND comment_post_ID IN ({$post_ids})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only whole numbers are joined to the query, all through intval().

		$wpdb->update(
			$wpdb->prefix . 'fictop_story_search_index',
			array(
				'view_count'    => max( 0, self::get_int( $stats, 'views' ) ),
				'follow_count'  => $follows,
				'comment_count' => $comments,
			) + self::get_totals( $stats ),
			array( 'story_id' => $story_id )
		);
	}

	/**
	 * Import the series, collections and translations
	 *
	 * @since 2.15.0
	 * @return void
	 */
	private function import_relations() {
		$relations = $this->read_json( 'relations.json' );
		if ( ! $this->is_content() ) {
			unset( $relations['collections'] );
		}

		foreach ( array( 'series', 'collections', 'translations' ) as $kind ) {
			foreach ( self::get_array( $relations, $kind ) as $index => $data ) {
				if ( isset( $this->done['other'][ $kind . '-' . $index ] ) ) {
					continue;
				}
				$this->next_part();
				if ( 'translations' === $kind ) {
					$this->import_translations( $this->get_story_ids( is_array( $data ) ? $data : array() ) );
				} else {
					$this->import_story_list( 'series' === $kind ? Fictop_Series::class : Fictop_Collections::class, $data );
				}
				$this->remember( 'other', $kind . '-' . $index );
			}
		}
	}

	/**
	 * Get the stories of this site for stories of the file
	 *
	 * @since 2.15.0
	 * @param array $source_ids IDs in the file.
	 * @return array<int>
	 */
	private function get_story_ids( $source_ids ) {
		$ids = array();
		foreach ( $source_ids as $source_id ) {
			if ( is_int( $source_id ) && ! empty( $this->done['story'][ $source_id ] ) && 'fictopolis_story' === get_post_type( $this->done['story'][ $source_id ] ) ) {
				$ids[] = $this->done['story'][ $source_id ];
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Import a series or collection
	 *
	 * One that is already here only gets the stories that it does not have, because
	 * they may come in another file.
	 *
	 * @since 2.15.0
	 * @param string $list_class Fictop_Series or Fictop_Collections.
	 * @param mixed  $data  Series or collection.
	 * @return void
	 */
	private function import_story_list( $list_class, $data ) {
		$source_id = self::get_int( $data, 'id' );
		$title     = sanitize_text_field( self::get_text( $data, 'title' ) );
		$story_ids = $this->get_story_ids( self::get_array( $data, 'stories' ) );
		if ( ! $source_id || '' === $title || ! $story_ids ) {
			return;
		}

		$list_id = $this->find_imported( $list_class::POST_TYPE, $source_id, $data );
		if ( ! $this->is_content() ) {
			$this->import_own_series( $list_id, $source_id, $title, $data, $story_ids );
			return;
		}
		if ( $list_id ) {
			self::add_stories_to_list( $list_class, $list_id, $story_ids );
			// Another request of this same import created it, and stopped in the middle of the next part.
			if ( isset( $this->done['other'][ 'list-' . $list_id ] ) ) {
				$this->import_interactions( $list_id, self::get_array( $data, 'interactions' ) );
			}
			return;
		}

		$owner_id = $this->get_user_id( self::get_int( $data, 'author' ) );
		if ( ! $owner_id ) {
			return;
		}

		$images    = $this->import_images( $data, $owner_id );
		$cover     = self::get_text( $data, 'cover' );
		$date      = $this->get_date( $data );
		$is_series = Fictop_Series::class === $list_class;
		$list_id   = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => $list_class::POST_TYPE,
					'post_title'    => $title,
					'post_name'     => sanitize_title( self::get_text( $data, 'slug' ) ),
					'post_content'  => sanitize_textarea_field( self::get_text( $data, 'description' ) ),
					'post_status'   => ! $is_series && self::is_on( $data, 'private' ) ? 'private' : 'publish',
					'post_author'   => $owner_id,
					'post_date'     => get_date_from_gmt( $date ),
					'post_date_gmt' => $date,
					'meta_input'    => array( self::SOURCE_META => $this->get_source( $source_id ) ),
				)
			),
			true
		);
		if ( is_wp_error( $list_id ) ) {
			$this->add_message( $title . ': ' . $list_id->get_error_message() );
			return;
		}

		if ( $cover ) {
			update_post_meta( $list_id, Fictop_Series::COVER_META, wp_slash( esc_url_raw( isset( $images[ $cover ] ) ? $images[ $cover ] : $cover ) ) );
		}
		self::import_cover_design( $list_id, $data, 'cover' );
		if ( ! $is_series ) {
			update_post_meta( $list_id, Fictop_Collections::ORDERED_META, self::is_on( $data, 'ordered' ) ? 1 : 0 );
		}

		$this->remember( 'other', 'list-' . $list_id );

		self::add_stories_to_list( $list_class, $list_id, $story_ids );
		$this->import_interactions( $list_id, self::get_array( $data, 'interactions' ) );
	}

	/**
	 * Add stories to the end of a series or collection
	 *
	 * @since 2.15.0
	 * @param string     $list_class     Fictop_Series or Fictop_Collections.
	 * @param int        $list_id   Series or collection.
	 * @param array<int> $story_ids Stories. The ones that it already has are ignored.
	 * @return void
	 */
	private static function add_stories_to_list( $list_class, $list_id, $story_ids ) {
		global $wpdb;

		$table     = $wpdb->prefix . $list_class::TABLE;
		$column    = $list_class::LIST_COLUMN;
		$is_series = Fictop_Series::class === $list_class;
		$known     = $wpdb->get_col( $wpdb->prepare( "SELECT story_id FROM {$table} WHERE {$column} = %d", $list_id ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table and the column are constants of the class.
		$position  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(position) FROM {$table} WHERE {$column} = %d", $list_id ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table and the column are constants of the class.
		foreach ( array_diff( $story_ids, array_map( 'intval', $known ) ) as $story_id ) {
			$row = array(
				$column      => $list_id,
				'story_id'   => $story_id,
				'position'   => ++$position,
				'status'     => $is_series ? Fictop_Series::STATUS_ACCEPTED : Fictop_Collections::STATUS_LISTED,
				'created_at' => current_time( 'mysql' ),
			);
			if ( $is_series ) {
				$row['invited_by'] = (int) get_post_field( 'post_author', $list_id );
				if ( get_post_meta( $story_id, Fictop_Notifications::ANNOUNCED_META, true ) ) {
					add_post_meta( $list_id, Fictop_Series::ANNOUNCED_META, $story_id );
				}
			}
			$wpdb->insert( $table, $row );
		}
	}

	/**
	 * Import a series for the author who imports, with the limits of this site
	 *
	 * @since 2.15.0
	 * @param int        $series_id Series that is already here, 0 to create it.
	 * @param int        $source_id ID in the file.
	 * @param string     $title     Title.
	 * @param array      $data      Series.
	 * @param array<int> $story_ids Stories of this author.
	 * @return void
	 */
	private function import_own_series( $series_id, $source_id, $title, $data, $story_ids ) {
		if ( ! Fictop_Series::is_enabled() ) {
			return;
		}

		if ( ! $series_id ) {
			$series_id = Fictop_Series::create( $this->user_id, $title );
			if ( is_wp_error( $series_id ) ) {
				$this->add_message( $title . ': ' . $series_id->get_error_message() );
				return;
			}

			$images = $this->import_images( $data, $this->user_id );
			$cover  = self::get_text( $data, 'cover' );
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $series_id,
						'post_content' => sanitize_textarea_field( self::get_text( $data, 'description' ) ),
					)
				)
			);
			update_post_meta( $series_id, self::SOURCE_META, $this->get_source( $source_id ) );
			if ( $cover ) {
				update_post_meta( $series_id, Fictop_Series::COVER_META, wp_slash( esc_url_raw( isset( $images[ $cover ] ) ? $images[ $cover ] : $cover ) ) );
			}
			self::import_cover_design( $series_id, $data, 'cover' );
		}

		foreach ( $story_ids as $story_id ) {
			$result = Fictop_Series::add_story( $series_id, $story_id, $this->user_id );
			if ( is_wp_error( $result ) && 'duplicate' !== $result->get_error_code() ) {
				$this->add_message( $title . ': ' . $result->get_error_message() );
				return;
			}
		}
	}

	/**
	 * Link stories as translations of each other
	 *
	 * @since 2.15.0
	 * @param array<int> $story_ids Stories.
	 * @return void
	 */
	private function import_translations( $story_ids ) {
		global $wpdb;

		if ( count( $story_ids ) < 2 ) {
			return;
		}

		if ( ! $this->is_content() ) {
			if ( Fictop_Translations::is_enabled() ) {
				foreach ( array_slice( $story_ids, 1 ) as $story_id ) {
					Fictop_Translations::add_to_group( $story_ids[0], $story_id );
				}
			}
			return;
		}

		$group_id = 0;
		foreach ( $story_ids as $story_id ) {
			$group_id = $group_id ? $group_id : (int) Fictop_Translations::get_group_id( $story_id );
		}
		$table    = $wpdb->prefix . 'fictop_story_translations';
		$group_id = $group_id ? $group_id : 1 + (int) $wpdb->get_var( "SELECT MAX(group_id) FROM {$wpdb->prefix}fictop_story_translations" );
		foreach ( $story_ids as $story_id ) {
			if ( ! Fictop_Translations::get_group_id( $story_id ) ) {
				$wpdb->insert(
					$table,
					array(
						'group_id' => $group_id,
						'story_id' => $story_id,
					)
				);
			}
		}
		do_action( 'fictop_translations_updated', $story_ids[0], $group_id );
	}

	/**
	 * Get the publication date of an item, never in the future
	 *
	 * An author who cannot change dates on this site gets the current one.
	 *
	 * @since 2.15.0
	 * @param mixed $data Item with "date".
	 * @return string Date in UTC.
	 */
	private function get_date( $data ) {
		$now = gmdate( 'Y-m-d H:i:s' );

		return $this->is_content() || fictop_can_edit_publish_date( $this->user_id ) ? self::get_past_date( self::get_text( $data, 'date' ), $now ) : $now;
	}

	/**
	 * Clean a date, and refuse one in the future
	 *
	 * @since 2.15.0
	 * @param string $date    Date in UTC.
	 * @param string $fallback Date to use when it is not valid.
	 * @return string Date in UTC.
	 */
	private static function get_past_date( $date, $fallback ) {
		$date = self::get_valid_date( $date, $fallback );

		return min( $date, gmdate( 'Y-m-d H:i:s' ) );
	}

	/**
	 * Clean a date
	 *
	 * @since 2.15.0
	 * @param string $date    Date.
	 * @param string $fallback Date to use when it is not valid.
	 * @return string
	 */
	private static function get_valid_date( $date, $fallback ) {
		$parsed = DateTime::createFromFormat( '!Y-m-d H:i:s', $date );

		return $parsed && $parsed->format( 'Y-m-d H:i:s' ) === $date && $date > '1970-01-02' ? $date : $fallback;
	}

	/**
	 * Clean a text with HTML and give its images their new address
	 *
	 * @since 2.15.0
	 * @param string               $html   Text.
	 * @param array<string,string> $images New addresses by old address.
	 * @return string
	 */
	private static function clean_html( $html, $images ) {
		// Cleaned after the change, so that the file cannot use the change to add code.
		return wp_kses_post( $images ? strtr( $html, $images ) : $html );
	}

	/**
	 * Get a text from untrusted data
	 *
	 * @since 2.15.0
	 * @param mixed  $data Data.
	 * @param string $key  Key.
	 * @return string Empty when it is missing or is not text.
	 */
	private static function get_text( $data, $key ) {
		return is_array( $data ) && isset( $data[ $key ] ) && is_string( $data[ $key ] ) ? wp_check_invalid_utf8( $data[ $key ] ) : '';
	}

	/**
	 * Get a whole number from untrusted data
	 *
	 * @since 2.15.0
	 * @param mixed  $data Data.
	 * @param string $key  Key.
	 * @return int 0 when it is missing or is not a number.
	 */
	private static function get_int( $data, $key ) {
		return is_array( $data ) && isset( $data[ $key ] ) && is_int( $data[ $key ] ) ? $data[ $key ] : 0;
	}

	/**
	 * Get a yes or no from untrusted data
	 *
	 * @since 2.15.0
	 * @param mixed  $data Data.
	 * @param string $key  Key.
	 * @return bool
	 */
	private static function is_on( $data, $key ) {
		return is_array( $data ) && isset( $data[ $key ] ) && true === $data[ $key ];
	}

	/**
	 * Get a list from untrusted data
	 *
	 * @since 2.15.0
	 * @param mixed  $data Data.
	 * @param string $key  Key.
	 * @return array Empty when it is missing or is not a list.
	 */
	private static function get_array( $data, $key ) {
		return is_array( $data ) && isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array();
	}
}
