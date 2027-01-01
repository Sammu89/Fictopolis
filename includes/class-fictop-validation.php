<?php
/**
 * Fanfiction Validation Class
 *
 * Handles story validation logic to ensure stories meet publishing requirements.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Validation
 *
 * Validates stories against publishing requirements and automatically
 * manages post status based on validation state.
 *
 * @since 1.0.0
 */
class Fictop_Validation {

	/**
	 * Initialize the validation class.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		// Handle chapter deletion/hide to auto-draft story if it becomes invalid
		add_action( 'before_delete_post', array( __CLASS__, 'handle_chapter_deletion' ), 10, 1 );
		add_action( 'transition_post_status', array( __CLASS__, 'handle_chapter_status_change' ), 10, 3 );
	}

	/**
	 * Check if a story can be published.
	 *
	 * A story can be published when it has:
	 * 1. A title
	 * 2. An introduction (excerpt field is not empty)
	 * 3. At least one published chapter, prologue, or epilogue
	 * 4. At least one genre assigned
	 * 5. At least one status assigned
	 *
	 * @since 1.0.0
	 * @param int $story_id The story post ID.
	 * @return array Array with 'can_publish' (bool) and 'missing_fields' (array of field => message pairs).
	 */
	public static function can_publish_story( $story_id ) {
		$missing_fields = array();

		// Verify this is a fanfiction story
		if ( get_post_type( $story_id ) !== 'fictopolis_story' ) {
			return array(
				'can_publish'    => false,
				'missing_fields' => array(
					'invalid_post_type' => __( 'Invalid content type.', 'fictopolis' ),
				),
			);
		}

		$story = get_post( $story_id );

		// Check title
		if ( ! $story || empty( trim( $story->post_title ) ) ) {
			$missing_fields['title'] = __( 'Your story must have a title.', 'fictopolis' );
		}

		// Check excerpt
		if ( ! self::check_story_excerpt( $story_id ) ) {
			$missing_fields['excerpt'] = __( 'Your story must have an introduction.', 'fictopolis' );
		}

		// Check published chapters
		if ( ! self::check_story_published_chapters( $story_id ) ) {
			$missing_fields['published_chapters'] = __( 'Your story must have at least one visible chapter, prologue, or epilogue.', 'fictopolis' );
		}

		// Check genre
		$genres = wp_get_post_terms( $story_id, 'fictopolis_genre', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $genres ) || empty( $genres ) ) {
			$missing_fields['genre'] = __( 'Your story must be classified in at least one genre.', 'fictopolis' );
		}

		// Check status
		$statuses = wp_get_post_terms( $story_id, 'fictopolis_status', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $statuses ) || empty( $statuses ) ) {
			$missing_fields['status'] = __( 'Your story must have a status set (Ongoing, Completed, etc.).', 'fictopolis' );
		}

		return array(
			'can_publish'    => empty( $missing_fields ),
			'missing_fields' => $missing_fields,
		);
	}

	/**
	 * Check if a chapter can be published.
	 *
	 * A chapter can be published when it has:
	 * 1. A title
	 * 2. Content
	 * 3. A parent story
	 * 4. A type (prologue, chapter, or epilogue)
	 * 5. If type is chapter: a number that's not equal to other chapters of the same story
	 *
	 * @since 1.0.0
	 * @param int $chapter_id The chapter post ID.
	 * @return array Array with 'can_publish' (bool) and 'missing_fields' (array of field => message pairs).
	 */
	public static function can_publish_chapter( $chapter_id ) {
		$missing_fields = array();

		// Verify this is a fanfiction chapter
		if ( get_post_type( $chapter_id ) !== 'fictopolis_chapter' ) {
			return array(
				'can_publish'    => false,
				'missing_fields' => array(
					'invalid_post_type' => __( 'Invalid content type.', 'fictopolis' ),
				),
			);
		}

		$chapter = get_post( $chapter_id );

		// A chapter may have no title, but it needs content
		if ( ! $chapter || ! self::has_text( $chapter->post_content ) ) {
			$missing_fields['content'] = __( 'Your chapter must have content.', 'fictopolis' );
		}

		// Check parent story
		if ( ! $chapter || empty( $chapter->post_parent ) ) {
			$missing_fields['parent_story'] = __( 'This chapter must be attached to a story.', 'fictopolis' );
		}

		// Check chapter type
		$chapter_type = get_post_meta( $chapter_id, '_fictop_chapter_type', true );
		if ( empty( $chapter_type ) ) {
			$missing_fields['chapter_type'] = __( 'Your chapter must be classified as a Chapter, Prologue, or Epilogue.', 'fictopolis' );
		} elseif ( 'chapter' === $chapter_type ) {
			// For regular chapters, check chapter number
			$chapter_number = get_post_meta( $chapter_id, '_fictop_chapter_number', true );
			if ( empty( $chapter_number ) || $chapter_number < 1 ) {
				$missing_fields['chapter_number'] = __( 'Your chapter must have a number assigned.', 'fictopolis' );
			} elseif ( self::is_chapter_number_taken( $chapter->post_parent, $chapter_number, $chapter_id ) ) {
				// Check if another chapter has the same number
				$missing_fields['duplicate_chapter_number'] = __( 'Another chapter in this story already has this number.', 'fictopolis' );
			}
		}

		return array(
			'can_publish'    => empty( $missing_fields ),
			'missing_fields' => $missing_fields,
		);
	}

	/**
	 * Check if another chapter of the story has a number.
	 *
	 * Hidden chapters count too, because the number is part of the address.
	 *
	 * @since 2.8.1
	 * @param int $story_id   Story ID.
	 * @param int $number     Chapter number.
	 * @param int $exclude_id Optional. Chapter ID to ignore.
	 * @return bool
	 */
	public static function is_chapter_number_taken( $story_id, $number, $exclude_id = 0 ) {
		return (bool) get_posts(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => $story_id,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post__not_in'   => array_filter( array( $exclude_id ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- It only leaves out one chapter of the story.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the chapters of one story.
					array(
						'key'   => '_fictop_chapter_number',
						'value' => $number,
					),
				),
			)
		);
	}

	/**
	 * Check if content has text, and not only tags or blank spaces.
	 *
	 * @since 2.8.1
	 * @param string $content HTML content.
	 * @return bool
	 */
	public static function has_text( $content ) {
		$text = html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' );

		return '' !== preg_replace( '/[\s\x{00A0}]+/u', '', $text );
	}

	/**
	 * Check if story has an introduction (excerpt).
	 *
	 * @since 1.0.0
	 * @param int $story_id The story post ID.
	 * @return bool True if excerpt exists and is not empty, false otherwise.
	 */
	public static function check_story_excerpt( $story_id ) {
		$story = get_post( $story_id );
		if ( ! $story ) {
			return false;
		}

		$excerpt = trim( $story->post_excerpt );
		return ! empty( $excerpt );
	}

	/**
	 * Check if story has at least one published chapter, prologue, or epilogue.
	 *
	 * @since 1.0.0
	 * @param int $story_id The story post ID.
	 * @return bool True if at least one published chapter/prologue/epilogue exists, false otherwise.
	 */
	public static function check_story_published_chapters( $story_id ) {
		return ! empty( self::get_published_story_children( $story_id ) );
	}

	/**
	 * Get published child chapters for a story.
	 *
	 * @since 1.0.0
	 * @param int $story_id The story post ID.
	 * @param int $exclude_post_id Optional. Child post ID to exclude from the result.
	 * @return array Published child post IDs.
	 */
	public static function get_published_story_children( $story_id, $exclude_post_id = 0 ) {
		$args = array(
			'post_parent'    => $story_id,
			'post_type'      => 'fictopolis_chapter',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);

		if ( $exclude_post_id ) {
			$args['post__not_in'] = array( $exclude_post_id ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- It only leaves out one chapter of the story.
		}

		return get_posts( $args );
	}

	/**
	 * Handle chapter deletion and auto-draft story if it becomes invalid.
	 *
	 * When the last published chapter, prologue, or epilogue is deleted, automatically
	 * set the story to draft if it becomes invalid (no published children remaining).
	 *
	 * @since 1.0.0
	 * @param int $post_id The post ID being deleted.
	 */
	public static function handle_chapter_deletion( $post_id ) {
		// Check if this is a chapter
		if ( get_post_type( $post_id ) !== 'fictopolis_chapter' ) {
			return;
		}

		$chapter = get_post( $post_id );
		if ( ! $chapter || empty( $chapter->post_parent ) ) {
			return;
		}

		if ( 'publish' !== $chapter->post_status ) {
			return;
		}

		$story_id = $chapter->post_parent;
		$story    = get_post( $story_id );

		if ( ! $story || 'publish' !== $story->post_status ) {
			return;
		}

		// If no published children will remain, auto-draft the story.
		$remaining_published_children = self::get_published_story_children( $story_id, $post_id );
		if ( empty( $remaining_published_children ) ) {
			wp_update_post(
				array(
					'ID'          => $story_id,
					'post_status' => 'draft',
				)
			);

			/**
			 * Fires when a story is auto-drafted due to chapter deletion.
			 *
			 * @since 1.0.0
			 * @param int $story_id The story post ID.
			 * @param int $chapter_id The chapter post ID being deleted.
			 */
			do_action( 'fictop_story_auto_drafted_on_chapter_delete', $story_id, $post_id );
		}
	}

	/**
	 * Handle chapter status changes (e.g., hiding a chapter).
	 *
	 * When a chapter is hidden, check if the story becomes invalid and auto-draft it.
	 *
	 * @since 1.0.0
	 * @param string  $new_status The new post status.
	 * @param string  $old_status The old post status.
	 * @param WP_Post $post       The post object.
	 */
	public static function handle_chapter_status_change( $new_status, $old_status, $post ) {
		// Only care about chapters
		if ( 'fictopolis_chapter' !== $post->post_type ) {
			return;
		}

		// Only care if a chapter is being hidden
		if ( 'publish' === $old_status && 'publish' !== $new_status ) {
			$story_id = $post->post_parent;
			$story    = get_post( $story_id );

			if ( ! $story || 'publish' !== $story->post_status ) {
				return;
			}

			// Check if story still has any published children
			$published_chapters = self::get_published_story_children( $story_id );

			// If no published children remain, auto-draft the story
			if ( empty( $published_chapters ) ) {
				wp_update_post(
					array(
						'ID'          => $story_id,
						'post_status' => 'draft',
					)
				);

				/**
				 * Fires when a story is auto-drafted due to chapter hiding.
				 *
				 * @since 1.0.0
				 * @param int $story_id The story post ID.
				 * @param int $chapter_id The chapter post ID being hidden.
				 */
				do_action( 'fictop_story_auto_drafted_on_chapter_hide', $story_id, $post->ID );
			}
		}
	}

	/**
	 * Check if removing a specific chapter will cause the story to auto-draft.
	 *
	 * This centralizes the logic for determining whether deleting or hiding
	 * a chapter will trigger auto-drafting of its parent story.
	 *
	 * @since 1.0.8
	 * @param int $chapter_id The chapter post ID to check.
	 * @return bool True if removing this chapter will auto-draft the story, false otherwise.
	 */
	public static function will_story_auto_draft_if_chapter_removed( $chapter_id ) {
		$chapter = get_post( $chapter_id );

		if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
			return false;
		}

		$story = get_post( $chapter->post_parent );

		if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
			return false;
		}

		// If story is already draft, no change will occur
		if ( 'draft' === $story->post_status ) {
			return false;
		}

		// If chapter is not visible, removing it won't change story status
		if ( 'publish' !== $chapter->post_status ) {
			return false;
		}

		// Count OTHER published children (excluding this one).
		$other_published_chapters = self::get_published_story_children( $story->ID, $chapter_id );

		// If no other published chapters/prologues exist, story will auto-draft
		return empty( $other_published_chapters );
	}

	/**
	 * Check if a hidden story becomes visible with its first chapter.
	 *
	 * @since 1.0.92
	 * @param int $story_id   Story ID.
	 * @param int $chapter_id The first chapter, not yet visible.
	 * @return bool
	 */
	public static function will_story_show_with_chapter( $story_id, $chapter_id ) {
		$missing_fields = self::can_publish_story( $story_id )['missing_fields'];
		unset( $missing_fields['published_chapters'] );

		return 'draft' === get_post_status( $story_id )
			&& ! fictop_is_story_blocked( $story_id )
			&& ! self::get_published_story_children( $story_id, $chapter_id )
			&& ! $missing_fields;
	}

	/**
	 * Show a hidden story when its first chapter becomes visible.
	 *
	 * A story that already has other visible chapters was hidden on purpose, so it stays hidden.
	 *
	 * @since 1.0.91
	 * @param int $chapter_id Chapter that has just become visible.
	 * @return bool Whether the story became visible.
	 */
	public static function show_story_with_first_chapter( $chapter_id ) {
		$story_id = (int) wp_get_post_parent_id( $chapter_id );

		if (
			'publish' !== get_post_status( $chapter_id )
			|| ! self::will_story_show_with_chapter( $story_id, $chapter_id )
		) {
			return false;
		}

		wp_update_post(
			array(
				'ID'          => $story_id,
				'post_status' => 'publish',
			)
		);
		Fictop_Search_Index::update_index( $story_id );

		return true;
	}
}
