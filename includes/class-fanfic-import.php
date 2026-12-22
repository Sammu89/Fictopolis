<?php
/**
 * Import Functionality Class
 *
 * Handles CSV import of stories, chapters, and taxonomies.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Import
 *
 * Provides CSV import functionality for fanfiction data.
 *
 * @since 1.0.0
 */
class Fanfic_Import {

	/**
	 * Post meta with the ID an imported story had in the exported file.
	 */
	const SOURCE_ID_META = '_fanfic_import_source_id';

	/**
	 * Import stories from CSV file
	 *
	 * @since 1.0.0
	 * @param string $file_path Path to CSV file.
	 * @param bool   $dry_run   Whether to perform a dry run (validation only).
	 * @return array|WP_Error Result array or error.
	 */
	public static function import_stories( $file_path, $dry_run = true ) {
		return self::process_csv( $file_path, array( 'Title', 'Author ID', 'Introduction', 'Genres', 'Status' ), $dry_run, array( __CLASS__, 'import_story' ) );
	}


	/**
	 * Import single story from CSV data
	 *
	 * @since 1.0.0
	 * @param array $data    Story data from CSV row.
	 * @param bool  $dry_run Whether this is a dry run.
	 * @return int|WP_Error Story ID on success, WP_Error on failure.
	 */
	private static function import_story( $data, $dry_run ) {
		// Validate required fields
		if ( empty( $data['Title'] ) ) {
			return new WP_Error( 'missing_title', __( 'Story title is required.', 'fanfiction-manager' ) );
		}

		if ( empty( $data['Author ID'] ) ) {
			return new WP_Error( 'missing_author', __( 'Author ID is required.', 'fanfiction-manager' ) );
		}

		if ( empty( $data['Introduction'] ) ) {
			return new WP_Error( 'missing_introduction', __( 'Story introduction is required.', 'fanfiction-manager' ) );
		}

		if ( empty( $data['Genres'] ) ) {
			return new WP_Error( 'missing_genres', __( 'At least one genre is required.', 'fanfiction-manager' ) );
		}

		if ( empty( $data['Status'] ) ) {
			return new WP_Error( 'missing_status', __( 'Story status is required.', 'fanfiction-manager' ) );
		}

		// Validate author exists
		$author_id = absint( $data['Author ID'] );
		$author = get_userdata( $author_id );
		if ( ! $author ) {
			return new WP_Error( 'invalid_author', sprintf(
				/* translators: %d: author ID */
				__( 'Author with ID %d not found.', 'fanfiction-manager' ),
				$author_id
			) );
		}

		// Check for duplicate title
		$existing_title = self::make_unique_title( sanitize_text_field( $data['Title'] ) );

		// If dry run, return success without creating
		if ( $dry_run ) {
			return 1; // Return success indicator
		}

		// Prepare post data
		$post_data = array(
			'post_type'    => 'fanfiction_story',
			'post_title'   => $existing_title,
			'post_excerpt' => wp_kses_post( $data['Introduction'] ),
			'post_status'  => 'draft', // Always import as draft initially
			'post_author'  => $author_id,
		);

		// Set publication date if provided
		if ( ! empty( $data['Publication Date'] ) ) {
			$post_data['post_date'] = sanitize_text_field( $data['Publication Date'] );
		}

		// Insert story
		$story_id = wp_insert_post( wp_slash( $post_data ), true );

		if ( is_wp_error( $story_id ) ) {
			return $story_id;
		}

		// Process genres (pipe-separated)
		$genres = explode( '|', $data['Genres'] );
		$genre_ids = array();
		foreach ( $genres as $genre_name ) {
			$genre_name = trim( $genre_name );
			if ( empty( $genre_name ) ) {
				continue;
			}

			$term = get_term_by( 'name', $genre_name, 'fanfiction_genre' );
			if ( ! $term ) {
				// Create term if it doesn't exist
				$new_term = wp_insert_term( $genre_name, 'fanfiction_genre' );
				if ( ! is_wp_error( $new_term ) ) {
					$genre_ids[] = $new_term['term_id'];
				}
			} else {
				$genre_ids[] = $term->term_id;
			}
		}

		// Assign genres
		if ( ! empty( $genre_ids ) ) {
			wp_set_post_terms( $story_id, $genre_ids, 'fanfiction_genre', false );
		}

		// Process status
		$status_name = trim( $data['Status'] );
		$status_term = get_term_by( 'name', $status_name, 'fanfiction_status' );
		if ( $status_term ) {
			wp_set_post_terms( $story_id, array( $status_term->term_id ), 'fanfiction_status', false );
		}

		// Lets the chapters file find this story by its ID on the original site
		if ( ! empty( $data['ID'] ) ) {
			update_post_meta( $story_id, self::SOURCE_ID_META, absint( $data['ID'] ) );
		}

		// Set featured flag if provided
		if ( isset( $data['Featured'] ) && 'Yes' === $data['Featured'] ) {
			update_post_meta( $story_id, 'fanfic_is_featured', 1 );
			update_post_meta( $story_id, 'fanfic_featured_type', 'manual' );
			update_post_meta( $story_id, 'fanfic_featured_at', current_time( 'mysql' ) );
		}

		// Note: Story will remain draft until chapters are added and validation passes

		return $story_id;
	}

	/**
	 * Import chapters from CSV file
	 *
	 * @since 1.0.0
	 * @param string $file_path Path to CSV file.
	 * @param bool   $dry_run   Whether to perform a dry run (validation only).
	 * @return array|WP_Error Result array or error.
	 */
	public static function import_chapters( $file_path, $dry_run = true ) {
		return self::process_csv( $file_path, array( 'Story ID', 'Title', 'Content' ), $dry_run, array( __CLASS__, 'import_chapter' ) );
	}


	/**
	 * Import single chapter from CSV data
	 *
	 * @since 1.0.0
	 * @param array $data    Chapter data from CSV row.
	 * @param bool  $dry_run Whether this is a dry run.
	 * @return int|WP_Error Chapter ID on success, WP_Error on failure.
	 */
	private static function import_chapter( $data, $dry_run ) {
		// Validate required fields
		if ( empty( $data['Story ID'] ) ) {
			return new WP_Error( 'missing_story_id', __( 'Story ID is required.', 'fanfiction-manager' ) );
		}

		if ( empty( $data['Content'] ) ) {
			return new WP_Error( 'missing_content', __( 'Chapter content is required.', 'fanfiction-manager' ) );
		}

		// Validate parent story exists
		$story_id = self::find_story_id( absint( $data['Story ID'] ) );
		$story = get_post( $story_id );
		if ( ! $story || 'fanfiction_story' !== $story->post_type ) {
			return new WP_Error( 'invalid_story', sprintf(
				/* translators: %d: story ID */
				__( 'Parent story with ID %d not found.', 'fanfiction-manager' ),
				absint( $data['Story ID'] )
			) );
		}

		$chapter_type = sanitize_key( $data['Chapter Type'] ?? '' );
		if ( ! in_array( $chapter_type, array( 'prologue', 'chapter', 'epilogue' ), true ) ) {
			$chapter_type = 'chapter';
		}

		// Same numbers as the chapter form gives
		$fixed_numbers  = array( 'prologue' => 0, 'epilogue' => 1000 );
		$used_numbers   = self::get_chapter_numbers( $story_id );
		$chapter_number = $fixed_numbers[ $chapter_type ] ?? absint( $data['Chapter Number'] ?? 0 );
		if ( 'chapter' === $chapter_type && ! $chapter_number ) {
			$chapter_number = 1 + max( array_merge( array( 0 ), array_diff( $used_numbers, $fixed_numbers ) ) );
		}
		if ( in_array( $chapter_number, $used_numbers, true ) ) {
			/* translators: %d: chapter number (0 is the prologue, 1000 the epilogue) */
			return new WP_Error( 'chapter_exists', sprintf( __( 'The story already has a chapter with number %d.', 'fanfiction-manager' ), $chapter_number ) );
		}

		// If dry run, return success without creating
		if ( $dry_run ) {
			return 1;
		}

		// Prepare post data
		$post_data = array(
			'post_type'    => 'fanfiction_chapter',
			'post_title'   => sanitize_text_field( $data['Title'] ),
			'post_content' => wp_kses_post( $data['Content'] ),
			'post_status'  => 'draft',
			'post_parent'  => $story_id,
			'post_author'  => $story->post_author,
		);

		// Set publication date if provided
		if ( ! empty( $data['Publication Date'] ) ) {
			$post_data['post_date'] = sanitize_text_field( $data['Publication Date'] );
		}

		// Insert chapter
		$chapter_id = wp_insert_post( wp_slash( $post_data ), true );

		if ( is_wp_error( $chapter_id ) ) {
			return $chapter_id;
		}

		// Published only once its address, which uses the number, is known
		update_post_meta( $chapter_id, '_fanfic_chapter_number', $chapter_number );
		update_post_meta( $chapter_id, '_fanfic_chapter_type', $chapter_type );
		wp_update_post(
			array(
				'ID'          => $chapter_id,
				'post_status' => 'publish',
			)
		);

		return $chapter_id;
	}

	/**
	 * Import taxonomies from CSV file
	 *
	 * @since 1.0.0
	 * @param string $file_path Path to CSV file.
	 * @param bool   $dry_run   Whether to perform a dry run (validation only).
	 * @return array|WP_Error Result array or error.
	 */
	public static function import_taxonomies( $file_path, $dry_run = true ) {
		return self::process_csv( $file_path, array( 'Taxonomy', 'Term Name', 'Slug' ), $dry_run, array( __CLASS__, 'import_term' ) );
	}

	/**
	 * Import single term from CSV data
	 *
	 * A term that already exists is left as it is.
	 *
	 * @since 1.0.0
	 * @param array $data    Term data from CSV row.
	 * @param bool  $dry_run Whether this is a dry run.
	 * @return true|WP_Error
	 */
	private static function import_term( $data, $dry_run ) {
		$taxonomy = sanitize_key( $data['Taxonomy'] );
		if ( 0 !== strpos( $taxonomy, 'fanfiction_' ) || ! taxonomy_exists( $taxonomy ) ) {
			/* translators: %s: taxonomy name */
			return new WP_Error( 'invalid_taxonomy', sprintf( __( 'Taxonomy "%s" does not exist.', 'fanfiction-manager' ), $taxonomy ) );
		}

		$name = sanitize_text_field( $data['Term Name'] );
		if ( '' === $name ) {
			return new WP_Error( 'missing_term_name', __( 'Term name is required.', 'fanfiction-manager' ) );
		}

		$slug = sanitize_title( $data['Slug'] );
		if ( $dry_run || term_exists( $slug, $taxonomy ) ) {
			return true;
		}

		$args = array(
			'slug'        => $slug,
			'description' => sanitize_textarea_field( $data['Description'] ?? '' ),
		);

		// Term IDs differ between sites, so the parent is found by name.
		$parent_name = sanitize_text_field( $data['Parent Name'] ?? '' );
		if ( '' !== $parent_name ) {
			$parent = get_term_by( 'name', $parent_name, $taxonomy );
			if ( $parent ) {
				$args['parent'] = $parent->term_id;
			}
		}

		$result = wp_insert_term( wp_slash( $name ), $taxonomy, wp_slash( $args ) );

		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Read a CSV file and import each row
	 *
	 * @since 2.7.0
	 * @param string   $file_path        Path to CSV file.
	 * @param array    $required_headers Required columns.
	 * @param bool     $dry_run          Whether to perform a dry run (validation only).
	 * @param callable $import_row       Receives the row, by column name, and $dry_run.
	 * @return array|WP_Error Result array or error.
	 */
	private static function process_csv( $file_path, $required_headers, $dry_run, $import_row ) {
		$handle = file_exists( $file_path ) ? fopen( $file_path, 'r' ) : false;
		if ( false === $handle ) {
			return new WP_Error( 'file_read_error', __( 'Failed to read CSV file.', 'fanfiction-manager' ) );
		}

		// Skip the UTF-8 BOM
		if ( chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) !== fread( $handle, 3 ) ) {
			rewind( $handle );
		}

		// The export writes backslashes as plain text, so no escape character.
		$headers = fgetcsv( $handle, 0, ',', '"', '' );
		$valid   = $headers
			? self::validate_csv_headers( $headers, $required_headers )
			: new WP_Error( 'invalid_csv', __( 'Failed to read CSV headers.', 'fanfiction-manager' ) );
		if ( is_wp_error( $valid ) ) {
			fclose( $handle );
			return $valid;
		}

		$success_count = 0;
		$errors        = array();
		$row_number    = 1;

		while ( ( $row = fgetcsv( $handle, 0, ',', '"', '' ) ) !== false ) {
			$row_number++;

			// Blank line
			if ( array( null ) === $row ) {
				continue;
			}

			if ( count( $row ) !== count( $headers ) ) {
				$result = new WP_Error( 'invalid_row', __( 'The number of columns does not match the header.', 'fanfiction-manager' ) );
			} else {
				$data   = array_combine( $headers, array_map( array( __CLASS__, 'unprotect_cell' ), $row ) );
				$result = call_user_func( $import_row, $data, $dry_run );
			}

			if ( is_wp_error( $result ) ) {
				/* translators: 1: row number, 2: error message */
				$errors[] = sprintf( __( 'Row %1$d: %2$s', 'fanfiction-manager' ), $row_number, $result->get_error_message() );
			} else {
				$success_count++;
			}
		}

		fclose( $handle );

		return array(
			'success_count' => $success_count,
			'error_count'   => count( $errors ),
			'errors'        => $errors,
		);
	}

	/**
	 * Remove the quote that the export adds before formula characters
	 *
	 * @since 2.7.0
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function unprotect_cell( $value ) {
		return preg_replace( "/^'(?=[=+\\-@\t\r])/", '', $value );
	}


	/**
	 * Validate CSV headers
	 *
	 * @since 1.0.0
	 * @param array $headers          Actual headers from CSV.
	 * @param array $required_headers Required headers.
	 * @return bool|WP_Error True on success, WP_Error on failure.
	 */
	private static function validate_csv_headers( $headers, $required_headers ) {
		$missing = array();

		foreach ( $required_headers as $required ) {
			if ( ! in_array( $required, $headers, true ) ) {
				$missing[] = $required;
			}
		}

		if ( ! empty( $missing ) ) {
			return new WP_Error( 'missing_headers', sprintf(
				/* translators: %s: comma-separated list of missing headers */
				__( 'Missing required columns: %s', 'fanfiction-manager' ),
				implode( ', ', $missing )
			) );
		}

		return true;
	}

	/**
	 * Find the story a chapter belongs to
	 *
	 * The newest story imported from that ID comes first, then the story of this site.
	 *
	 * @since 2.7.0
	 * @param int $source_id Story ID in the CSV file.
	 * @return int Story ID on this site.
	 */
	private static function find_story_id( $source_id ) {
		$imported = get_posts(
			array(
				'post_type'      => 'fanfiction_story',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'meta_key'       => self::SOURCE_ID_META,
				'meta_value'     => $source_id,
			)
		);

		return $imported ? (int) $imported[0] : $source_id;
	}

	/**
	 * Get the chapter numbers a story already uses
	 *
	 * @since 2.7.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	private static function get_chapter_numbers( $story_id ) {
		$chapter_ids = get_posts(
			array(
				'post_type'      => 'fanfiction_chapter',
				'post_parent'    => $story_id,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$numbers = array();
		foreach ( $chapter_ids as $chapter_id ) {
			$numbers[] = absint( get_post_meta( $chapter_id, '_fanfic_chapter_number', true ) );
		}

		return $numbers;
	}

	/**
	 * Make a story title unique by appending Roman numerals
	 *
	 * @since 1.0.0
	 * @param string $title Original title.
	 * @return string Unique title.
	 */
	private static function make_unique_title( $title ) {
		$numerals  = array( 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X' );
		$new_title = $title;

		for ( $i = 0; self::title_exists( $new_title ); $i++ ) {
			$new_title = $title . ' ' . ( $numerals[ $i ] ?? $i + 1 );
		}

		return $new_title;
	}

	/**
	 * Check whether a story has a title
	 *
	 * @since 2.7.0
	 * @param string $title Title.
	 * @return bool
	 */
	private static function title_exists( $title ) {
		return (bool) get_posts(
			array(
				'post_type'      => 'fanfiction_story',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'title'          => $title,
			)
		);
	}


	/**
	 * Validate uploaded file
	 *
	 * @since 1.0.0
	 * @param array $file Uploaded file array from $_FILES.
	 * @return string|WP_Error File path on success, WP_Error on failure.
	 */
	public static function validate_uploaded_file( $file ) {
		// Check for upload errors
		if ( ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'upload_error', __( 'File upload failed.', 'fanfiction-manager' ) );
		}

		// Validate file extension
		$file_extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( 'csv' !== $file_extension ) {
			return new WP_Error( 'invalid_extension', __( 'Only CSV files are allowed.', 'fanfiction-manager' ) );
		}

		// Validate MIME type
		$allowed_mimes = array( 'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel' );
		$file_type = wp_check_filetype( $file['name'], $allowed_mimes );

		if ( ! in_array( $file['type'], $allowed_mimes, true ) && ! $file_type['ext'] ) {
			return new WP_Error( 'invalid_mime', __( 'Invalid file type. Please upload a CSV file.', 'fanfiction-manager' ) );
		}

		// Validate file size (10MB max)
		$max_size = 10 * 1024 * 1024; // 10MB in bytes
		if ( $file['size'] > $max_size ) {
			return new WP_Error( 'file_too_large', __( 'File size exceeds 10MB limit.', 'fanfiction-manager' ) );
		}

		return $file['tmp_name'];
	}
}
