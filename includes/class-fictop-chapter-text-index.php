<?php
/**
 * Search in the text of the chapters.
 *
 * @package Fictopolis
 * @since 2.14.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Chapter_Text_Index
 *
 * Keeps a copy of the plain text of the visible chapters in a table with a
 * full-text index, so that a search never reads the chapters themselves.
 * Off by default, because the copy takes space in the database.
 *
 * @since 2.14.0
 */
class Fictop_Chapter_Text_Index {

	const TABLE      = 'fictop_chapter_text';
	const BUILD_HOOK = 'fictop_build_chapter_text_index';
	const BATCH_SIZE = 100;

	/**
	 * Shortest word that InnoDB stores by default.
	 */
	const MIN_WORD_LENGTH = 3;

	/**
	 * Words that InnoDB does not store by default. Asking for one would find nothing.
	 */
	const STOPWORDS = array( 'about', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www' );

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'save_post_fictopolis_chapter', array( __CLASS__, 'sync_chapter' ) );
		add_action( 'deleted_post', array( __CLASS__, 'delete_chapter' ) );
		add_action( self::BUILD_HOOK, array( __CLASS__, 'build_batch' ) );
		add_action( 'update_option_fictop_settings', array( __CLASS__, 'on_settings_change' ), 10, 2 );
		add_action(
			'add_option_fictop_settings',
			function ( $option, $settings ) {
				self::on_settings_change( array(), $settings );
			},
			10,
			2
		);
	}

	/**
	 * Whether the site searches in the text of the chapters.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) Fictop_Settings::get_setting( 'enable_chapter_text_search', false );
	}

	/**
	 * Get the full table name.
	 *
	 * @return string
	 */
	private static function get_table() {
		global $wpdb;

		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Copy the text of a chapter, or remove it when the chapter is not visible.
	 *
	 * @param int $chapter_id Chapter ID.
	 * @return void
	 */
	public static function sync_chapter( $chapter_id ) {
		global $wpdb;

		if ( ! self::is_enabled() ) {
			return;
		}

		$chapter = get_post( $chapter_id );
		if ( ! $chapter || 'publish' !== $chapter->post_status || ! $chapter->post_parent ) {
			self::delete_chapter( $chapter_id );
			return;
		}

		// MySQL leaves the row and its index alone when the text did not change.
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}fictop_chapter_text (chapter_id, story_id, content) VALUES (%d, %d, %s)
				ON DUPLICATE KEY UPDATE story_id = VALUES(story_id), content = VALUES(content)",
				$chapter->ID,
				$chapter->post_parent,
				self::get_plain_text( $chapter->post_content )
			)
		);
	}

	/**
	 * Remove the text of a chapter.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function delete_chapter( $post_id ) {
		global $wpdb;

		if ( self::is_enabled() ) {
			$wpdb->delete( self::get_table(), array( 'chapter_id' => $post_id ), array( '%d' ) );
		}
	}

	/**
	 * Get the text of a chapter as separate words.
	 *
	 * An apostrophe becomes a space, so that "amour" finds "l'amour".
	 *
	 * @param string $content HTML content.
	 * @return string
	 */
	private static function get_plain_text( $content ) {
		// Words of two paragraphs must not become one.
		$text = str_replace( '<', ' <', strip_shortcodes( $content ) );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( preg_replace( '/[\s\'’]+/u', ' ', $text ) );
	}

	/**
	 * Find the stories with a chapter that has all the words.
	 *
	 * @param string $search Text from the reader.
	 * @param int    $limit  Maximum number of stories.
	 * @return int[] Story IDs, best first.
	 */
	public static function search( $search, $limit = 100 ) {
		global $wpdb;

		$words = array();
		$words = preg_split( '/[^\p{L}\p{M}\p{N}_]+/u', mb_strtolower( $search ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( $words ? $words : array() as $word ) {
			if ( mb_strlen( $word ) >= self::MIN_WORD_LENGTH && ! in_array( $word, self::STOPWORDS, true ) ) {
				$words[] = '+' . $word;
			}
		}
		if ( ! $words ) {
			return array();
		}

		$terms = implode( ' ', array_unique( $words ) );

		return array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT t.story_id
					FROM {$wpdb->prefix}fictop_chapter_text t
					LEFT JOIN {$wpdb->postmeta} blocked ON blocked.post_id = t.chapter_id AND blocked.meta_key = '_fictop_chapter_blocked'
					WHERE MATCH(t.content) AGAINST(%s IN BOOLEAN MODE)
					AND blocked.meta_id IS NULL
					GROUP BY t.story_id
					ORDER BY MAX(MATCH(t.content) AGAINST(%s IN BOOLEAN MODE)) DESC
					LIMIT %d",
					$terms,
					$terms,
					max( 1, absint( $limit ) )
				)
			)
		);
	}

	/**
	 * Build the index when the setting is turned on, and free the space when it is turned off.
	 *
	 * @param array $old_settings Settings before.
	 * @param array $new_settings Settings now.
	 * @return void
	 */
	public static function on_settings_change( $old_settings, $new_settings ) {
		global $wpdb;

		$was_enabled = ! empty( $old_settings['enable_chapter_text_search'] );
		$is_enabled  = ! empty( $new_settings['enable_chapter_text_search'] );
		if ( $was_enabled === $is_enabled ) {
			return;
		}

		wp_unschedule_hook( self::BUILD_HOOK );
		if ( $is_enabled ) {
			wp_schedule_single_event( time(), self::BUILD_HOOK, array( 0 ) );
		} else {
			$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}fictop_chapter_text" );
		}
	}

	/**
	 * Copy the next chapters, and schedule the ones after them.
	 *
	 * WP-Cron action handler.
	 *
	 * @param int $after_id Last chapter ID already copied.
	 * @return void
	 */
	public static function build_batch( $after_id = 0 ) {
		global $wpdb;

		if ( ! self::is_enabled() ) {
			return;
		}

		$chapter_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_type = 'fictopolis_chapter' AND post_status = 'publish' AND ID > %d
				ORDER BY ID LIMIT %d",
				$after_id,
				self::BATCH_SIZE
			)
		);
		foreach ( $chapter_ids as $chapter_id ) {
			self::sync_chapter( (int) $chapter_id );
		}

		if ( count( $chapter_ids ) === self::BATCH_SIZE ) {
			wp_schedule_single_event( time(), self::BUILD_HOOK, array( (int) end( $chapter_ids ) ) );
		}
	}

	/**
	 * Get how much of the index is ready.
	 *
	 * @return array{indexed:int,total:int}
	 */
	public static function get_progress() {
		global $wpdb;

		return array(
			'indexed' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_chapter_text" ),
			'total'   => (int) wp_count_posts( 'fictopolis_chapter' )->publish,
		);
	}
}
