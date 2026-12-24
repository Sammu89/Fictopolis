<?php
/**
 * Export Class
 *
 * Writes stories, and what belongs to them, to a ZIP file that another site
 * with this plugin can import.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Export
 *
 * The ZIP file has:
 * - manifest.json: what the file is and which site it comes from.
 * - stories/ID.json: a story with its chapters.
 * - images/: the images that are on this site.
 * - relations.json: series and translations, and collections in a content file.
 * - lists.json and users.json: only in a content file, which the owner of the site makes.
 *
 * Passwords, IP addresses, reports and moderation data are never written.
 *
 * @since 1.0.0
 */
class Fanfic_Export {

	/**
	 * Name of the file format, in the manifest.
	 */
	const FORMAT = 'fanfiction-manager';

	/**
	 * Version of the file format. A site refuses files with a later version.
	 */
	const FORMAT_VERSION = 1;

	/**
	 * File with all data of the stories, for the owner of the site.
	 */
	const KIND_CONTENT = 'content';

	/**
	 * File with the stories of one author, for that author.
	 */
	const KIND_AUTHOR = 'author';

	/**
	 * Stories written before the ZIP file goes to the disk, to save memory.
	 */
	const STORIES_PER_WRITE = 50;

	/**
	 * Post meta with yes or no, by its name in the file.
	 */
	const NOTES_META = array(
		'enabled'  => '_fanfic_author_notes_enabled',
		'position' => '_fanfic_author_notes_position',
		'text'     => '_fanfic_author_notes',
	);

	/**
	 * ZIP file being written.
	 *
	 * @var ZipArchive
	 */
	private $zip;

	/**
	 * Path of the ZIP file.
	 *
	 * @var string
	 */
	private $path;

	/**
	 * Kind of file.
	 *
	 * @var string
	 */
	private $kind;

	/**
	 * Images already written: paths in the ZIP file by path on the disk.
	 *
	 * @var array<string,string>
	 */
	private $images = array();

	/**
	 * IDs of the exported accounts, as keys.
	 *
	 * @var array<int,bool>
	 */
	private $user_ids = array();

	/**
	 * Whether accounts of readers are exported.
	 *
	 * @var bool
	 */
	private $with_readers = false;

	/**
	 * Export stories with all their data
	 *
	 * @since 2.15.0
	 * @param string     $path         Path of the file to write.
	 * @param array<int> $story_ids    Stories, empty for all.
	 * @param bool       $with_readers Whether to export the accounts of readers.
	 * @return true|WP_Error
	 */
	public static function export_content( $path, $story_ids = array(), $with_readers = false ) {
		$export = new self( $path, self::KIND_CONTENT );
		$all    = empty( $story_ids );

		$export->with_readers = $with_readers;

		return $export->write(
			self::get_story_ids( $all ? array() : array( 'post__in' => array_map( 'absint', $story_ids ) ) ),
			$all
		);
	}

	/**
	 * Export the stories of an author, without data of other people
	 *
	 * @since 2.15.0
	 * @param string $path    Path of the file to write.
	 * @param int    $user_id Author.
	 * @return true|WP_Error
	 */
	public static function export_author( $path, $user_id ) {
		$export = new self( $path, self::KIND_AUTHOR );

		return $export->write( self::get_story_ids( array( 'author' => absint( $user_id ) ) ), false );
	}

	/**
	 * Get the stories to export, the oldest first
	 *
	 * @since 2.15.0
	 * @param array $args Query arguments.
	 * @return array<int>
	 */
	public static function get_story_ids( $args = array() ) {
		return get_posts(
			$args + array(
				'post_type'        => 'fanfiction_story',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
	}

	/**
	 * Send a file to the browser, delete it, and stop
	 *
	 * @since 2.15.0
	 * @param string $path File.
	 * @param string $name Name for the person who downloads it.
	 * @return void
	 */
	public static function send_file( $path, $name ) {
		// Anything printed before would damage the file.
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: ' . ( '.zip' === substr( $name, -4 ) ? 'application/zip' : 'application/json' ) );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $path );
		exit;
	}

	/**
	 * Get a name for the downloaded file
	 *
	 * @since 2.15.0
	 * @param string $what      What the file has.
	 * @param string $extension Extension.
	 * @return string
	 */
	public static function get_file_name( $what, $extension ) {
		return sprintf( 'fanfiction-%1$s-%2$s-%3$s.%4$s', $what, wp_parse_url( home_url(), PHP_URL_HOST ), wp_date( 'Y-m-d' ), $extension );
	}

	/**
	 * Get the start of every exported file
	 *
	 * @since 2.15.0
	 * @param string $kind Kind of file.
	 * @return array
	 */
	public static function get_manifest( $kind ) {
		return array(
			'format'      => self::FORMAT,
			'version'     => self::FORMAT_VERSION,
			'kind'        => $kind,
			'site'        => home_url(),
			'exported_at' => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Start an export
	 *
	 * @since 2.15.0
	 * @param string $path Path of the file to write.
	 * @param string $kind Kind of file.
	 */
	private function __construct( $path, $kind ) {
		$this->path = $path;
		$this->kind = $kind;
	}

	/**
	 * Write the file
	 *
	 * @since 2.15.0
	 * @param array<int> $story_ids Stories.
	 * @param bool       $all       Whether these are all the stories of the site.
	 * @return true|WP_Error
	 */
	private function write( $story_ids, $all ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'no_zip', __( 'This server cannot make ZIP files. Ask your host to turn on the PHP extension "zip".', 'fanfiction-manager' ) );
		}
		if ( empty( $story_ids ) ) {
			return new WP_Error( 'no_stories', __( 'There are no stories to export.', 'fanfiction-manager' ) );
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors -- Some hosts do not allow it.
		@set_time_limit( 0 );
		wp_raise_memory_limit( 'admin' );

		$this->zip = new ZipArchive();
		if ( true !== $this->zip->open( $this->path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return $this->get_write_error();
		}

		$is_content = self::KIND_CONTENT === $this->kind;
		if ( $is_content && $this->with_readers && $all ) {
			$this->user_ids = array_fill_keys( array_map( 'intval', get_users( array( 'fields' => 'ID' ) ) ), true );
		}
		if ( $is_content ) {
			// Before the stories, because their comments and votes refer to these accounts.
			$this->add_author_ids( $story_ids );
		}

		$this->add_json( 'manifest.json', self::get_manifest( $this->kind ) + array( 'stories' => count( $story_ids ) ) );

		foreach ( array_chunk( $story_ids, self::STORIES_PER_WRITE ) as $chunk ) {
			foreach ( $chunk as $story_id ) {
				$this->add_json( 'stories/' . $story_id . '.json', $this->get_story( $story_id ) );
			}
			if ( ! $this->zip->close() || true !== $this->zip->open( $this->path ) ) {
				return $this->get_write_error();
			}
			wp_cache_flush_runtime();
		}

		$this->add_json( 'relations.json', $this->get_relations( $story_ids ) );
		if ( $is_content ) {
			$this->add_json( 'lists.json', Fanfic_Settings_Transfer::get_lists( $story_ids ) );
			$this->add_json( 'users.json', $this->get_users() );
		}

		return $this->zip->close() ? true : $this->get_write_error();
	}

	/**
	 * Get the error for a file that cannot be written
	 *
	 * @since 2.15.0
	 * @return WP_Error
	 */
	private function get_write_error() {
		return new WP_Error( 'write_error', __( 'The file could not be written. Check the free disk space of the server.', 'fanfiction-manager' ) );
	}

	/**
	 * Add data to the ZIP file
	 *
	 * @since 2.15.0
	 * @param string $name Path in the ZIP file.
	 * @param mixed  $data Data.
	 * @return void
	 */
	private function add_json( $name, $data ) {
		$this->zip->addFromString( $name, wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) );
	}

	/**
	 * Get a story with its chapters
	 *
	 * @since 2.15.0
	 * @param int $story_id Story ID.
	 * @return array
	 */
	private function get_story( $story_id ) {
		$story  = get_post( $story_id );
		$images = array();
		$cover  = (string) get_post_meta( $story_id, '_fanfic_featured_image', true );
		if ( '' === $cover && has_post_thumbnail( $story_id ) ) {
			$cover = (string) wp_get_attachment_url( get_post_thumbnail_id( $story_id ) );
		}

		$data = array(
			'id'             => (int) $story_id,
			'title'          => $story->post_title,
			'slug'           => $story->post_name,
			'introduction'   => $story->post_excerpt,
			// Blocks do not leave this site, so a blocked story arrives hidden.
			'status'         => get_post_meta( $story_id, '_fanfic_story_blocked', true ) ? 'draft' : $story->post_status,
			'date'           => self::get_gmt_date( $story ),
			'updated'        => self::to_gmt( get_post_meta( $story_id, '_fanfic_content_updated_date', true ) ),
			'cover'          => $cover,
			'classification' => $this->get_classification( $story_id ),
			'licence'        => (string) get_post_meta( $story_id, Fanfic_Licence::META_KEY, true ),
			'notes'          => self::get_notes( $story_id ),
			'comments_open'  => '0' !== get_post_meta( $story_id, '_fanfic_comments_enabled', true ),
			'chapters'       => array(),
		);
		$this->collect_image( $cover, $images );
		$this->collect_images( $data['introduction'] . $data['notes']['text'], $images );

		if ( self::KIND_CONTENT === $this->kind ) {
			$data['author']       = (int) $story->post_author;
			$data['coauthors']    = $this->get_coauthor_ids( $story_id );
			$data['featured']     = (bool) get_post_meta( $story_id, Fanfic_Featured_Stories::META_IS_FEATURED, true );
			$data['announced']    = (bool) get_post_meta( $story_id, Fanfic_Notifications::ANNOUNCED_META, true );
			$data['stats']        = $this->get_stats( 'fanfic_story_search_index', 'story_id', 'view_count', $story_id );
			$data['interactions'] = $this->get_interactions( $story_id );
			$data['comments']     = $this->get_comments( $story_id );
		}

		$chapters = get_posts(
			array(
				'post_type'        => 'fanfiction_chapter',
				'post_parent'      => $story_id,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		foreach ( $chapters as $chapter ) {
			$data['chapters'][] = $this->get_chapter( $chapter, $images );
		}

		$data['images'] = (object) $images;

		return $data;
	}

	/**
	 * Get a chapter
	 *
	 * @since 2.15.0
	 * @param WP_Post              $chapter Chapter.
	 * @param array<string,string> $images  Images of the story. Adds those of the chapter.
	 * @return array
	 */
	private function get_chapter( $chapter, &$images ) {
		$data = array(
			'id'            => $chapter->ID,
			'type'          => (string) get_post_meta( $chapter->ID, '_fanfic_chapter_type', true ),
			'number'        => (int) get_post_meta( $chapter->ID, '_fanfic_chapter_number', true ),
			'title'         => $chapter->post_title,
			'content'       => $chapter->post_content,
			'status'        => fanfic_is_chapter_blocked( $chapter->ID ) ? 'draft' : $chapter->post_status,
			'date'          => self::get_gmt_date( $chapter ),
			'updated'       => self::to_gmt( get_post_meta( $chapter->ID, '_fanfic_chapter_content_updated_date', true ) ),
			'image'         => (string) get_post_meta( $chapter->ID, '_fanfic_chapter_image_url', true ),
			'notes'         => self::get_notes( $chapter->ID ),
			'comments_open' => '0' !== get_post_meta( $chapter->ID, '_fanfic_chapter_comments_enabled', true ),
		);
		$this->collect_image( $data['image'], $images );
		$this->collect_images( $data['content'] . $data['notes']['text'], $images );

		if ( self::KIND_CONTENT === $this->kind ) {
			$data['author']       = (int) $chapter->post_author;
			$data['announced']    = (bool) get_post_meta( $chapter->ID, Fanfic_Notifications::ANNOUNCED_META, true );
			$data['stats']        = $this->get_stats( 'fanfic_chapter_search_index', 'chapter_id', 'views_total', $chapter->ID );
			$data['interactions'] = $this->get_interactions( $chapter->ID );
			$data['comments']     = $this->get_comments( $chapter->ID );
		}

		return $data;
	}

	/**
	 * Get the author's notes of a story or chapter
	 *
	 * @since 2.15.0
	 * @param int $post_id Story or chapter ID.
	 * @return array{enabled:bool,position:string,text:string}
	 */
	private static function get_notes( $post_id ) {
		return array(
			'enabled'  => '1' === get_post_meta( $post_id, self::NOTES_META['enabled'], true ),
			'position' => 'above' === get_post_meta( $post_id, self::NOTES_META['position'], true ) ? 'above' : 'below',
			'text'     => (string) get_post_meta( $post_id, self::NOTES_META['text'], true ),
		);
	}

	/**
	 * Get the genres, warnings, tags and so on of a story
	 *
	 * IDs differ between sites, so each term has its slug and its name.
	 *
	 * @since 2.15.0
	 * @param int $story_id Story ID.
	 * @return array
	 */
	private function get_classification( $story_id ) {
		global $wpdb;

		$prefix = $wpdb->prefix . 'fanfic_';
		$terms  = array();
		foreach ( array( 'fanfiction_genre', 'fanfiction_status' ) as $taxonomy ) {
			$terms[ $taxonomy ] = array();
			foreach ( wp_get_post_terms( $story_id, $taxonomy ) as $term ) {
				$terms[ $taxonomy ][] = array(
					'slug' => $term->slug,
					'name' => wp_specialchars_decode( $term->name, ENT_QUOTES ),
					'key'  => Fanfic_Settings_Transfer::get_status_key( $term->term_id ),
				);
			}
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$custom = array();
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT x.slug AS taxonomy, t.slug, t.name FROM {$prefix}story_custom_terms r JOIN {$prefix}custom_terms t ON t.id = r.term_id JOIN {$prefix}custom_taxonomies x ON x.id = t.taxonomy_id WHERE r.story_id = %d ORDER BY t.id", $story_id ), ARRAY_A );
		foreach ( $rows as $row ) {
			$custom[ $row['taxonomy'] ][] = array(
				'slug' => $row['slug'],
				'name' => $row['name'],
			);
		}

		$data = array(
			'genres'         => $terms['fanfiction_genre'],
			'status'         => $terms['fanfiction_status'] ? $terms['fanfiction_status'][0] : null,
			'original'       => (bool) get_post_meta( $story_id, Fanfic_Fandoms::META_ORIGINAL, true ),
			'fandoms'        => $wpdb->get_results( $wpdb->prepare( "SELECT t.slug, t.name FROM {$prefix}story_fandoms r JOIN {$prefix}fandoms t ON t.id = r.fandom_id WHERE r.story_id = %d ORDER BY t.id", $story_id ), ARRAY_A ),
			'warnings'       => $wpdb->get_results( $wpdb->prepare( "SELECT t.slug, t.name FROM {$prefix}story_warnings r JOIN {$prefix}warnings t ON t.id = r.warning_id WHERE r.story_id = %d ORDER BY t.id", $story_id ), ARRAY_A ),
			'language'       => $wpdb->get_row( $wpdb->prepare( "SELECT t.slug, t.name FROM {$prefix}story_languages r JOIN {$prefix}languages t ON t.id = r.language_id WHERE r.story_id = %d", $story_id ), ARRAY_A ),
			'custom'         => (object) $custom,
			'visible_tags'   => array_values( array_filter( (array) get_post_meta( $story_id, FANFIC_META_VISIBLE_TAGS, true ) ) ),
			'invisible_tags' => array_values( array_filter( (array) get_post_meta( $story_id, FANFIC_META_INVISIBLE_TAGS, true ) ) ),
			'age'            => (string) get_post_meta( $story_id, '_fanfic_age_rating', true ),
		);
		// phpcs:enable

		return $data;
	}

	/**
	 * Get the accepted co-authors of a story
	 *
	 * @since 2.15.0
	 * @param int $story_id Story ID.
	 * @return array<int>
	 */
	private function get_coauthor_ids( $story_id ) {
		global $wpdb;

		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}fanfic_coauthors WHERE story_id = %d AND status = 'accepted' ORDER BY id", $story_id ) ) );
	}

	/**
	 * Get the totals of a story or chapter
	 *
	 * They include the votes and views of anonymous readers, whose rows are deleted after a while.
	 *
	 * @since 2.15.0
	 * @param string $table       Index table, without the database prefix.
	 * @param string $id_column   Column with the ID.
	 * @param string $view_column Column with the views.
	 * @param int    $post_id     Story or chapter ID.
	 * @return array{views:int,likes:int,dislikes:int,rating_sum:float,rating_count:int}
	 */
	private function get_stats( $table, $id_column, $view_column, $post_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT {$view_column} AS views, likes_total, dislikes_total, rating_sum_total, rating_count_total FROM {$wpdb->prefix}{$table} WHERE {$id_column} = %d", $post_id ) );

		return array(
			'views'        => $row ? (int) $row->views : 0,
			'likes'        => $row ? (int) $row->likes_total : 0,
			'dislikes'     => $row ? (int) $row->dislikes_total : 0,
			'rating_sum'   => $row ? (float) $row->rating_sum_total : 0.0,
			'rating_count' => $row ? (int) $row->rating_count_total : 0,
		);
	}

	/**
	 * Get the likes, ratings, reads and follows of the exported accounts
	 *
	 * @since 2.15.0
	 * @param int $post_id Story, chapter or series ID.
	 * @return array<array{user:int,type:string,value:?float,date:string}>
	 */
	private function get_interactions( $post_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, interaction_type, value, updated_at FROM {$wpdb->prefix}fanfic_interactions WHERE chapter_id = %d AND user_id > 0 AND interaction_type <> 'follow_author' ORDER BY id", $post_id ) );
		$data = array();
		foreach ( $rows as $row ) {
			if ( $this->exports_user( $row->user_id ) ) {
				$data[] = array(
					'user'  => (int) $row->user_id,
					'type'  => $row->interaction_type,
					'value' => null === $row->value ? null : (float) $row->value,
					'date'  => $row->updated_at,
				);
			}
		}

		return $data;
	}

	/**
	 * Get the comments of a story or chapter
	 *
	 * A person without an exported account keeps only the name.
	 *
	 * @since 2.15.0
	 * @param int $post_id Story or chapter ID.
	 * @return array
	 */
	private function get_comments( $post_id ) {
		$data     = array();
		$comments = get_comments(
			array(
				'post_id' => $post_id,
				'status'  => 'all',
				'type'    => 'comment',
				'orderby' => 'comment_ID',
				'order'   => 'ASC',
			)
		);
		foreach ( $comments as $comment ) {
			$data[] = array(
				'id'       => (int) $comment->comment_ID,
				'parent'   => (int) $comment->comment_parent,
				'user'     => $this->exports_user( $comment->user_id ) ? (int) $comment->user_id : 0,
				'name'     => $comment->comment_author,
				'content'  => $comment->comment_content,
				'date'     => $comment->comment_date_gmt,
				'approved' => '1' === (string) $comment->comment_approved,
			);
		}

		return $data;
	}

	/**
	 * Check whether an account is in the file. With readers, adds it.
	 *
	 * @since 2.15.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private function exports_user( $user_id ) {
		$user_id = (int) $user_id;
		if ( $this->with_readers && $user_id ) {
			$this->user_ids[ $user_id ] = true;
		}

		return isset( $this->user_ids[ $user_id ] );
	}

	/**
	 * Add the accounts of the people who wrote the stories
	 *
	 * @since 2.15.0
	 * @param array<int> $story_ids Stories.
	 * @return void
	 */
	private function add_author_ids( $story_ids ) {
		global $wpdb;

		foreach ( array_chunk( array_map( 'absint', $story_ids ), 500 ) as $chunk ) {
			$ids = implode( ',', $chunk );
			// phpcs:ignore WordPress.DB.PreparedSQL -- The IDs are integers.
			$user_ids = $wpdb->get_col( "SELECT post_author FROM {$wpdb->posts} WHERE ID IN ({$ids}) OR ( post_parent IN ({$ids}) AND post_type = 'fanfiction_chapter' ) UNION SELECT user_id FROM {$wpdb->prefix}fanfic_coauthors WHERE status = 'accepted' AND story_id IN ({$ids})" );
			$this->user_ids += array_fill_keys( array_filter( array_map( 'intval', $user_ids ) ), true );
		}
	}

	/**
	 * Get the exported accounts
	 *
	 * @since 2.15.0
	 * @return array
	 */
	private function get_users() {
		global $wpdb;

		$data = array();
		foreach ( array_keys( $this->user_ids ) as $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}

			$avatar = (string) get_user_meta( $user_id, '_fanfic_avatar_url', true );
			$images = array();
			$this->collect_image( $avatar, $images );

			$data[] = array(
				'id'             => $user_id,
				'login'          => $user->user_login,
				'email'          => $user->user_email,
				'name'           => $user->display_name,
				'url'            => $user->user_url,
				'bio'            => $user->description,
				'registered'     => $user->user_registered,
				// Rights on this site do not leave it: everyone arrives as author or reader.
				'is_author'      => (bool) array_diff( $user->roles, array( 'fanfiction_reader', 'subscriber' ) ),
				'suspended'      => in_array( 'fanfiction_banned_user', $user->roles, true ),
				'avatar'         => $avatar,
				'images'         => (object) $images,
				'notifications'  => Fanfic_Notification_Preferences::get_settings( $user_id ),
				'no_collections' => (bool) get_user_meta( $user_id, Fanfic_Collections::OPT_OUT_META, true ),
				'follows'        => array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT chapter_id FROM {$wpdb->prefix}fanfic_interactions WHERE user_id = %d AND interaction_type = 'follow_author'", $user_id ) ) ),
			);
		}

		return $data;
	}

	/**
	 * Get what links the exported stories to each other
	 *
	 * An author's file has only the series of that author.
	 *
	 * @since 2.15.0
	 * @param array<int> $story_ids Stories.
	 * @return array{series:array,collections:array,translations:array}
	 */
	private function get_relations( $story_ids ) {
		global $wpdb;

		$is_content = self::KIND_CONTENT === $this->kind;
		$exported   = array_fill_keys( array_map( 'intval', $story_ids ), true );
		$author_id  = $is_content ? 0 : (int) get_post_field( 'post_author', $story_ids[0] );

		$groups = array();
		foreach ( $wpdb->get_results( "SELECT group_id, story_id FROM {$wpdb->prefix}fanfic_story_translations ORDER BY id" ) as $row ) {
			if ( isset( $exported[ (int) $row->story_id ] ) ) {
				$groups[ $row->group_id ][] = (int) $row->story_id;
			}
		}

		return array(
			'series'       => $this->get_story_lists( Fanfic_Series::class, Fanfic_Series::STATUS_ACCEPTED, $exported, $author_id ),
			'collections'  => $is_content ? $this->get_story_lists( Fanfic_Collections::class, Fanfic_Collections::STATUS_LISTED, $exported, 0 ) : array(),
			'translations' => array_values(
				array_filter(
					$groups,
					function ( $group ) {
						return count( $group ) > 1;
					}
				)
			),
		);
	}

	/**
	 * Get the series or collections with exported stories
	 *
	 * @since 2.15.0
	 * @param string          $class     Fanfic_Series or Fanfic_Collections.
	 * @param string          $status    Status of the stories that are in the list.
	 * @param array<int,bool> $exported  Exported stories, as keys.
	 * @param int             $author_id Only the lists of this user, 0 for all.
	 * @return array
	 */
	private function get_story_lists( $class, $status, $exported, $author_id ) {
		global $wpdb;

		$table   = $wpdb->prefix . $class::TABLE;
		$column  = $class::LIST_COLUMN;
		$stories = array();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT {$column} AS list_id, story_id FROM {$table} WHERE status = %s ORDER BY {$column}, position, id", $status ) ) as $row ) {
			if ( isset( $exported[ (int) $row->story_id ] ) ) {
				$stories[ (int) $row->list_id ][] = (int) $row->story_id;
			}
		}

		$data = array();
		foreach ( $stories as $list_id => $story_ids ) {
			$post = get_post( $list_id );
			if ( ! $post || $class::POST_TYPE !== $post->post_type || ! in_array( $post->post_status, array( 'publish', 'private' ), true ) ) {
				continue;
			}
			if ( $author_id && $author_id !== (int) $post->post_author ) {
				continue;
			}
			// A collection is personal, so it only goes with the account of its owner.
			if ( Fanfic_Collections::class === $class && ! $this->exports_user( $post->post_author ) ) {
				continue;
			}

			$images = array();
			$cover  = (string) get_post_meta( $list_id, Fanfic_Series::COVER_META, true );
			$this->collect_image( $cover, $images );

			$item = array(
				'id'          => $list_id,
				'title'       => $post->post_title,
				'slug'        => $post->post_name,
				'description' => $post->post_content,
				'date'        => self::get_gmt_date( $post ),
				'cover'       => $cover,
				'images'      => (object) $images,
				'stories'     => $story_ids,
			);
			if ( self::KIND_CONTENT === $this->kind ) {
				$this->user_ids[ (int) $post->post_author ] = true;

				$item['author']       = (int) $post->post_author;
				$item['private']      = 'private' === $post->post_status;
				$item['ordered']      = (bool) get_post_meta( $list_id, Fanfic_Collections::ORDERED_META, true );
				$item['interactions'] = $this->get_interactions( $list_id );
			}
			$data[] = $item;
		}

		return $data;
	}

	/**
	 * Copy the images of a text that are on this site
	 *
	 * @since 2.15.0
	 * @param string               $html   Text.
	 * @param array<string,string> $images Adds paths in the ZIP file by address.
	 * @return void
	 */
	private function collect_images( $html, &$images ) {
		if ( false === stripos( $html, '<img' ) || ! preg_match_all( '/<img\b[^>]*?\bsrc\s*=\s*(["\'])(.*?)\1/is', $html, $matches ) ) {
			return;
		}

		foreach ( array_unique( $matches[2] ) as $url ) {
			$this->collect_image( $url, $images );
		}
	}

	/**
	 * Copy an image that is on this site
	 *
	 * Images of other sites keep their address.
	 *
	 * @since 2.15.0
	 * @param string               $url    Address, as it is in the text.
	 * @param array<string,string> $images Adds the path in the ZIP file by address.
	 * @return void
	 */
	private function collect_image( $url, &$images ) {
		if ( '' === $url || isset( $images[ $url ] ) ) {
			return;
		}

		$file = self::get_local_image( $url );
		if ( '' === $file ) {
			return;
		}

		if ( ! isset( $this->images[ $file ] ) ) {
			$name = 'images/' . md5( $file ) . '.' . strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			if ( ! $this->zip->addFile( $file, $name ) ) {
				return;
			}
			$this->images[ $file ] = $name;
		}

		$images[ $url ] = $this->images[ $file ];
	}

	/**
	 * Get the file of an image in the uploads folder
	 *
	 * Authors write these addresses, so nothing outside the folder and nothing
	 * that is not an image may be found.
	 *
	 * @since 2.15.0
	 * @param string $url Address.
	 * @return string Path, empty when there is none.
	 */
	private static function get_local_image( $url ) {
		$uploads = wp_get_upload_dir();
		$base    = preg_replace( '#^https?:#i', '', $uploads['baseurl'] ) . '/';
		$url     = preg_replace( '#^https?:#i', '', html_entity_decode( $url, ENT_QUOTES ) );
		if ( 0 !== strpos( $url, $base ) ) {
			return '';
		}

		$root = realpath( $uploads['basedir'] );
		$file = realpath( $uploads['basedir'] . '/' . rawurldecode( strtok( substr( $url, strlen( $base ) ), '?#' ) ) );
		if ( ! $root || ! $file || 0 !== strpos( $file, $root . DIRECTORY_SEPARATOR ) || ! is_file( $file ) ) {
			return '';
		}

		$type = wp_check_filetype( $file, FANFIC_IMAGE_MIMES );

		return $type['type'] && in_array( wp_get_image_mime( $file ), FANFIC_IMAGE_MIMES, true ) ? $file : '';
	}

	/**
	 * Get the publication date of a post, in UTC
	 *
	 * @since 2.15.0
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function get_gmt_date( $post ) {
		return '0000-00-00 00:00:00' === $post->post_date_gmt ? self::to_gmt( $post->post_date ) : $post->post_date_gmt;
	}

	/**
	 * Turn a date of this site into UTC
	 *
	 * @since 2.15.0
	 * @param string $date Date, may be empty.
	 * @return string
	 */
	private static function to_gmt( $date ) {
		return $date ? get_gmt_from_date( $date ) : '';
	}
}
