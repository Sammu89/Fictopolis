<?php
/**
 * What a member read and wrote: where they stopped, what is new, and the totals
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Member_Stats {

	/**
	 * Find where a reader stopped, in each story that they have not finished: the first chapter not read after the last one read.
	 *
	 * @param int $user_id User ID.
	 * @param int $limit   Number of stories.
	 * @return array[] Each one has story_id, chapter_id, read and total. The last story read goes first.
	 */
	public static function get_unfinished( $user_id, $limit = 1 ) {
		global $wpdb;

		if ( ! $user_id ) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.post_parent AS story_id, MAX(i.updated_at) AS last_read
				FROM {$wpdb->prefix}fictop_interactions i
				INNER JOIN {$wpdb->posts} p ON p.ID = i.chapter_id
				WHERE i.user_id = %d AND i.interaction_type = 'read' AND p.post_type = 'fictopolis_chapter'
				GROUP BY p.post_parent
				ORDER BY MAX(i.updated_at) DESC, p.post_parent DESC
				LIMIT %d",
				$user_id,
				10 * $limit
			)
		);

		// A story also counts when the reader stopped in the middle of a chapter.
		$times = array();
		foreach ( $rows as $row ) {
			$times[ (int) $row->story_id ] = $row->last_read;
		}
		$positions = Fictop_Reading_Position::get_all( $user_id );
		foreach ( $positions as $story_id => $position ) {
			$times[ $story_id ] = isset( $times[ $story_id ] ) ? max( $times[ $story_id ], $position['time'] ) : $position['time'];
		}
		arsort( $times );
		$story_ids = array_keys( $times );

		$unfinished = array();
		foreach ( array_map( 'absint', $story_ids ) as $story_id ) {
			if ( ! fictop_current_user_can_view_post( $story_id ) ) {
				continue;
			}

			$chapter_ids = wp_list_pluck( Fictop_Shortcodes_Navigation::get_story_chapters( $story_id ), 'ID' );
			if ( empty( $chapter_ids ) ) {
				continue;
			}

			$placeholders = implode( ',', array_fill( 0, count( $chapter_ids ), '%d' ) );
			$read_ids     = array_map(
				'absint',
				$wpdb->get_col(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						"SELECT chapter_id FROM {$wpdb->prefix}fictop_interactions WHERE user_id = %d AND interaction_type = 'read' AND chapter_id IN ({$placeholders}) ORDER BY updated_at DESC, id DESC",
						array_merge( array( $user_id ), $chapter_ids )
					)
				)
			);
			$chapter_id = isset( $positions[ $story_id ] ) ? $positions[ $story_id ]['chapter'] : 0;
			if ( ! in_array( $chapter_id, array_map( 'absint', $chapter_ids ), true ) ) {
				if ( empty( $read_ids ) ) {
					continue;
				}
				$later      = array_slice( $chapter_ids, array_search( $read_ids[0], $chapter_ids, true ) + 1 );
				$not_yet    = array_values( array_diff( $later, $read_ids ) );
				$chapter_id = $not_yet ? $not_yet[0] : 0;
			}
			if ( ! $chapter_id ) {
				continue;
			}

			$unfinished[] = array(
				'story_id'   => $story_id,
				'chapter_id' => $chapter_id,
				'read'       => count( $read_ids ),
				'total'      => count( $chapter_ids ),
			);
			if ( count( $unfinished ) >= $limit ) {
				break;
			}
		}

		return $unfinished;
	}

	/**
	 * Get the chapters that came out after the reader followed the story or its author, and that they have not read.
	 *
	 * @param int $user_id User ID.
	 * @return int[] Chapter IDs, the newest first, at most 50.
	 */
	public static function get_new_chapters( $user_id ) {
		global $wpdb;

		// The clock of the database and the time of the posts can be in different time zones, so the ages are compared.
		$chapter_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT c.ID, c.post_date_gmt
				FROM {$wpdb->prefix}fictop_interactions f
				INNER JOIN {$wpdb->posts} s ON s.post_type = 'fictopolis_story' AND s.post_status = 'publish'
					AND ( ( f.interaction_type = 'follow' AND s.ID = f.chapter_id ) OR ( f.interaction_type = 'follow_author' AND s.post_author = f.chapter_id ) )
				INNER JOIN {$wpdb->posts} c ON c.post_parent = s.ID AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish'
				LEFT JOIN {$wpdb->prefix}fictop_interactions r ON r.user_id = f.user_id AND r.interaction_type = 'read' AND r.chapter_id = c.ID
				WHERE f.user_id = %d AND f.interaction_type IN ( 'follow', 'follow_author' ) AND r.id IS NULL
				AND TIMESTAMPDIFF( SECOND, c.post_date_gmt, UTC_TIMESTAMP() ) < TIMESTAMPDIFF( SECOND, f.created_at, NOW() )
				ORDER BY c.post_date_gmt DESC, c.ID DESC
				LIMIT 50",
				$user_id
			)
		);

		return array_values( array_filter( array_map( 'absint', $chapter_ids ), 'fictop_current_user_can_view_post' ) );
	}

	/**
	 * Get how much a reader read. Only the chapters and stories that still show count.
	 *
	 * @param int $user_id User ID.
	 * @return array{chapters:int,stories:int,words:int} Stories are the ones finished by the author and read to the end.
	 */
	public static function get_reading_totals( $user_id ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.story_id, s.chapter_count, COUNT(*) AS chapters, SUM( CAST( w.meta_value AS UNSIGNED ) ) AS words
				FROM {$wpdb->prefix}fictop_interactions i
				INNER JOIN {$wpdb->posts} c ON c.ID = i.chapter_id AND c.post_type = 'fictopolis_chapter' AND c.post_status = 'publish'
				INNER JOIN {$wpdb->prefix}fictop_story_search_index s ON s.story_id = c.post_parent AND s.story_status = 'publish'
				LEFT JOIN {$wpdb->postmeta} w ON w.post_id = c.ID AND w.meta_key = '_fictop_word_count'
				WHERE i.user_id = %d AND i.interaction_type = 'read'
				GROUP BY s.story_id, s.chapter_count",
				$user_id
			)
		);

		$finished = 0;
		update_object_term_cache( wp_list_pluck( $rows, 'story_id' ), 'fictopolis_story' );
		foreach ( $rows as $row ) {
			if ( has_term( 'finished', 'fictopolis_status', (int) $row->story_id ) && (int) $row->chapters >= (int) $row->chapter_count ) {
				$finished++;
			}
		}

		return array(
			'chapters' => (int) array_sum( wp_list_pluck( $rows, 'chapters' ) ),
			'stories'  => $finished,
			'words'    => (int) array_sum( wp_list_pluck( $rows, 'words' ) ),
		);
	}

	/**
	 * Get the totals of the visible stories of an author.
	 *
	 * @param int $user_id User ID.
	 * @return array{stories:int,chapters:int,views:int,comments:int,rating:float}
	 */
	public static function get_writing_totals( $user_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS stories, SUM( chapter_count ) AS chapters, SUM( view_count ) AS views, SUM( comment_count ) AS comments,
					SUM( rating_sum_total ) AS rating_sum, SUM( rating_count_total ) AS rating_count
				FROM {$wpdb->prefix}fictop_story_search_index
				WHERE author_id = %d AND story_status = 'publish'",
				$user_id
			)
		);

		return array(
			'stories'  => (int) $row->stories,
			'chapters' => (int) $row->chapters,
			'views'    => (int) $row->views,
			'comments' => (int) $row->comments,
			'rating'   => $row->rating_count ? $row->rating_sum / $row->rating_count : 0.0,
		);
	}
}
