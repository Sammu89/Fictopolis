<?php
/**
 * Correction and new review of blocked stories and chapters
 *
 * The author of a blocked story corrects it, while readers still do not see it, and asks the moderators
 * for a new review. The moderators read what changed since the block, and unblock or ask for more corrections.
 *
 * @package Fictopolis
 * @since 1.0.84
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Block_Review
 *
 * @since 1.0.84
 */
class Fictop_Block_Review {

	/**
	 * Post meta: the content as it was when it was blocked, in JSON.
	 */
	const SNAPSHOT_META = '_fictop_block_snapshot';

	/**
	 * Post meta: when the author asked for a new review. Empty without a request.
	 */
	const REQUESTED_META = '_fictop_re_review_requested';

	/**
	 * Post meta: version for which the moderators asked for more corrections.
	 */
	const REFUSED_META = '_fictop_re_review_refused';

	/**
	 * Register hooks.
	 *
	 * @since 1.0.84
	 * @return void
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle_request' ) );
	}

	/**
	 * Get the story or chapter whose block applies to a story or chapter.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return int ID of the blocked story or chapter, or 0.
	 */
	public static function get_blocked_id( $post_id ) {
		$parent_id = 'fictopolis_chapter' === get_post_type( $post_id ) ? (int) wp_get_post_parent_id( $post_id ) : 0;
		if ( $parent_id && fictop_is_story_blocked( $parent_id ) ) {
			return $parent_id;
		}

		return fictop_is_post_blocked( $post_id ) ? absint( $post_id ) : 0;
	}

	/**
	 * Check whether the current user may correct a blocked story or chapter.
	 *
	 * Only its author may, and not when the block comes from the suspension of the account.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return bool
	 */
	public static function can_correct( $post_id ) {
		$blocked_id = self::get_blocked_id( $post_id );

		return $blocked_id
			&& 'ban' !== get_post_meta( $blocked_id, '_fictop_block_type', true )
			&& ! fictop_is_user_suspended()
			&& (int) get_post_field( 'post_author', $blocked_id ) === get_current_user_id();
	}

	/**
	 * Check whether the current user may ask for a new review.
	 *
	 * There must be something new to review.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return bool
	 */
	public static function can_request( $blocked_id ) {
		return self::can_correct( $blocked_id )
			&& ! self::is_requested( $blocked_id )
			&& ! fictop_is_mod_chat_closed( self::get_type( $blocked_id ), $blocked_id )
			&& ! Fictop_Blacklist::is_message_sender_blacklisted( get_current_user_id() )
			&& self::has_changes( $blocked_id )
			&& self::get_version( $blocked_id ) !== get_post_meta( $blocked_id, self::REFUSED_META, true );
	}

	/**
	 * Check whether the author is waiting for a new review.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Story or chapter ID.
	 * @return bool
	 */
	public static function is_requested( $blocked_id ) {
		return (bool) get_post_meta( $blocked_id, self::REQUESTED_META, true );
	}

	/**
	 * Get the type of a post, as the moderation messages name it.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return string 'story' or 'chapter'.
	 */
	private static function get_type( $post_id ) {
		return 'fictopolis_chapter' === get_post_type( $post_id ) ? 'chapter' : 'story';
	}

	/**
	 * Ask the moderators for a new review.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return true|WP_Error
	 */
	public static function request( $blocked_id ) {
		if ( ! self::can_request( $blocked_id ) ) {
			return new WP_Error( 'nothing_new', __( 'Save a correction before you ask for a new review.', 'fictopolis' ) );
		}

		$sent = Fictop_Moderation_Messages::send_author_message( get_current_user_id(), self::get_type( $blocked_id ), $blocked_id, __( 'I made corrections and ask for a new review.', 'fictopolis' ) );
		if ( is_wp_error( $sent ) ) {
			return $sent;
		}

		update_post_meta( $blocked_id, self::REQUESTED_META, time() );
		return true;
	}

	/**
	 * Answer the form that asks for a new review.
	 *
	 * @since 1.0.84
	 * @return void
	 */
	public static function handle_request() {
		if ( ! isset( $_POST['fictop_request_review'], $_POST['fictop_request_review_nonce'] ) ) {
			return;
		}

		$blocked_id = absint( $_POST['fictop_request_review'] );
		if ( ! wp_verify_nonce( sanitize_key( $_POST['fictop_request_review_nonce'] ), 'fictop_request_review_' . $blocked_id ) || ! self::can_correct( $blocked_id ) ) {
			return;
		}

		$result = self::request( $blocked_id );
		if ( is_wp_error( $result ) ) {
			Fictop_Flash_Messages::add_message( 'error', $result->get_error_message() );
		}

		$referer = wp_get_referer();
		wp_safe_redirect( $referer ? $referer : fictop_get_dashboard_url( 'write' ) );
		exit;
	}

	/**
	 * Keep a story or chapter blocked, and ask the author for more corrections.
	 *
	 * @since 1.0.84
	 * @param array  $thread       Conversation with the author.
	 * @param int    $moderator_id Moderator.
	 * @param string $reply        What is still missing.
	 * @return true|WP_Error
	 */
	public static function ask_for_corrections( $thread, $moderator_id, $reply ) {
		$blocked_id = absint( $thread['target_id'] );
		if ( ! in_array( $thread['target_type'], array( 'story', 'chapter' ), true ) || ! fictop_is_post_blocked( $blocked_id ) || ! self::is_requested( $blocked_id ) ) {
			return new WP_Error( 'not_requested', __( 'The author has not asked for a new review.', 'fictopolis' ) );
		}
		if ( '' === trim( $reply ) ) {
			return new WP_Error( 'empty_reply', __( 'Write to the author what is still missing.', 'fictopolis' ) );
		}

		$sent = Fictop_Moderation_Messages::send_moderator_message( $thread['id'], $moderator_id, $reply );
		if ( is_wp_error( $sent ) ) {
			return $sent;
		}

		update_post_meta( $blocked_id, self::REFUSED_META, self::get_version( $blocked_id ) );
		delete_post_meta( $blocked_id, self::REQUESTED_META );
		fictop_set_restriction_reply_message( $thread['target_type'], $blocked_id, $reply );

		Fictop_Notifications::create_notification(
			absint( $thread['author_id'] ),
			Fictop_Notifications::TYPE_MOD_MESSAGE_REPLY,
			sprintf(
				/* translators: 1: content title, 2: what the moderator wrote */
				__( 'The moderators ask for more corrections in "%1$s": %2$s', 'fictopolis' ),
				self::get_title( $blocked_id ),
				$reply
			)
		);

		return true;
	}

	/**
	 * Keep the content as it is at the moment of the block.
	 *
	 * The text of each chapter goes to a revision, so that it does not load with the post meta.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return void
	 */
	public static function save_snapshot( $post_id ) {
		$state     = self::get_state( $post_id );
		$revisions = array();
		foreach ( array_keys( $state['chapters'] ) as $chapter_id ) {
			$revisions[ $chapter_id ] = self::save_revision( $chapter_id );
		}

		$snapshot = array(
			'state'     => $state,
			'revisions' => $revisions,
		);
		update_post_meta( $post_id, self::SNAPSHOT_META, wp_slash( wp_json_encode( $snapshot, JSON_UNESCAPED_UNICODE ) ) );
	}

	/**
	 * Forget the snapshot and the requests when the block ends.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return void
	 */
	public static function forget( $post_id ) {
		$snapshot = self::get_snapshot( $post_id );
		foreach ( array_keys( $snapshot['revisions'] ) as $chapter_id ) {
			// The other block of the chapter still needs its text.
			if ( ! self::get_blocked_id( $chapter_id ) ) {
				foreach ( wp_get_post_revisions( $chapter_id, array( 'check_enabled' => false ) ) as $revision ) {
					wp_delete_post_revision( $revision );
				}
			}
		}

		delete_post_meta( $post_id, self::SNAPSHOT_META );
		delete_post_meta( $post_id, self::REQUESTED_META );
		delete_post_meta( $post_id, self::REFUSED_META );
	}

	/**
	 * Save the text of a chapter in a revision.
	 *
	 * @since 1.0.84
	 * @param int $chapter_id Chapter ID.
	 * @return int Revision ID.
	 */
	private static function save_revision( $chapter_id ) {
		$keep = static function () {
			return -1;
		};
		add_filter( 'wp_revisions_to_keep', $keep, 9999 );
		$revision_id = wp_save_post_revision( $chapter_id );
		remove_filter( 'wp_revisions_to_keep', $keep, 9999 );

		// WordPress saves nothing when the last revision already has this text.
		if ( ! $revision_id || is_wp_error( $revision_id ) ) {
			$latest      = wp_get_post_revisions(
				$chapter_id,
				array(
					'check_enabled'  => false,
					'posts_per_page' => 1,
				)
			);
			$revision_id = $latest ? reset( $latest )->ID : 0;
		}

		return absint( $revision_id );
	}

	/**
	 * Get the snapshot of a blocked story or chapter.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return array{state:array,revisions:array<int,int>}
	 */
	private static function get_snapshot( $post_id ) {
		$snapshot = json_decode( (string) get_post_meta( $post_id, self::SNAPSHOT_META, true ), true );

		return is_array( $snapshot ) ? $snapshot : array(
			'state'     => array(),
			'revisions' => array(),
		);
	}

	/**
	 * Get everything that the author can change in a story or chapter.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return array The key 'chapters' has the chapters by ID, and the others are in get_labels().
	 */
	private static function get_state( $post_id ) {
		clean_post_cache( $post_id );
		$post = get_post( $post_id );
		if ( 'fictopolis_chapter' === $post->post_type ) {
			return array( 'chapters' => array( $post->ID => self::get_chapter_state( $post ) ) );
		}

		$names = static function ( $terms ) {
			$names = is_array( $terms ) ? array_map( 'strval', $terms ) : array();
			sort( $names );
			return array_values( $names );
		};
		$cover = (string) get_post_meta( $post_id, '_fictop_featured_image', true );
		$state = array(
			'title'    => $post->post_title,
			'summary'  => $post->post_excerpt,
			'cover'    => '' !== $cover ? $cover : (string) get_the_post_thumbnail_url( $post_id, 'medium' ),
			'drawing'  => Fictop_Cover_Maker::get_design( $post_id ),
			'genres'   => $names( wp_get_object_terms( $post_id, 'fictopolis_genre', array( 'fields' => 'names' ) ) ),
			'status'   => $names( wp_get_object_terms( $post_id, 'fictopolis_status', array( 'fields' => 'names' ) ) ),
			'fandoms'  => $names( wp_list_pluck( Fictop_Fandoms::get_story_fandom_labels( $post_id ), 'label' ) ),
			'original' => (bool) get_post_meta( $post_id, '_fictop_is_original_work', true ),
			'warnings' => $names( wp_list_pluck( Fictop_Warnings::get_story_warnings( $post_id ), 'name' ) ),
			'language' => (string) Fictop_Languages::get_story_language_label( $post_id, true ),
			'licence'  => (string) get_post_meta( $post_id, '_fictop_licence', true ),
			'tags'     => $names( array_merge( fictop_get_visible_tags( $post_id ), fictop_get_invisible_tags( $post_id ) ) ),
			'notes'    => self::get_notes( $post_id ),
			'other'    => array(),
			'chapters' => array(),
		);

		foreach ( Fictop_Custom_Taxonomies::get_active_taxonomies() as $taxonomy ) {
			$state['other'] = array_merge( $state['other'], wp_list_pluck( Fictop_Custom_Taxonomies::get_story_terms( $post_id, $taxonomy['id'] ), 'name' ) );
		}
		$state['other'] = $names( $state['other'] );

		$chapters = get_posts(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => $post_id,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $chapters as $chapter ) {
			$state['chapters'][ $chapter->ID ] = self::get_chapter_state( $chapter );
		}

		return $state;
	}

	/**
	 * Get what the author can change in a chapter.
	 *
	 * @since 1.0.84
	 * @param WP_Post $chapter Chapter.
	 * @return array<string,string|array> The text is only a fingerprint, and the name has no language.
	 */
	private static function get_chapter_state( $chapter ) {
		return array(
			'type'    => (string) get_post_meta( $chapter->ID, '_fictop_chapter_type', true ),
			'number'  => (string) get_post_meta( $chapter->ID, '_fictop_chapter_number', true ),
			'title'   => $chapter->post_title,
			'text'    => md5( $chapter->post_content ),
			'notes'   => self::get_notes( $chapter->ID ),
			'image'   => (string) get_post_meta( $chapter->ID, '_fictop_chapter_image_url', true ),
			'drawing' => Fictop_Cover_Maker::get_design( $chapter->ID ),
		);
	}

	/**
	 * Get the name of a chapter from its state.
	 *
	 * @since 1.0.84
	 * @param array<string,string> $chapter State of the chapter.
	 * @return string
	 */
	private static function get_chapter_name( $chapter ) {
		return fictop_get_chapter_label( $chapter['type'], $chapter['number'], $chapter['title'] );
	}

	/**
	 * Get the title of a story, or the name of a chapter with the title of its story.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return string
	 */
	private static function get_title( $post_id ) {
		$post = get_post( $post_id );

		return 'fictopolis_chapter' === $post->post_type ? get_post_field( 'post_title', $post->post_parent ) . ' - ' . fictop_get_chapter_notification_label( $post ) : $post->post_title;
	}

	/**
	 * Get the notes of the author, when they are on.
	 *
	 * @since 1.0.84
	 * @param int $post_id Story or chapter ID.
	 * @return string
	 */
	private static function get_notes( $post_id ) {
		return '1' === get_post_meta( $post_id, '_fictop_author_notes_enabled', true ) ? (string) get_post_meta( $post_id, '_fictop_author_notes', true ) : '';
	}

	/**
	 * Check whether something changed since the block.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return bool
	 */
	public static function has_changes( $blocked_id ) {
		$old = self::get_snapshot( $blocked_id )['state'];

		return $old && self::get_state( $blocked_id ) !== $old;
	}

	/**
	 * Get the version of the content, to know whether it changed after someone read it.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Story or chapter ID.
	 * @return string
	 */
	public static function get_version( $blocked_id ) {
		return md5( wp_json_encode( self::get_state( $blocked_id ) ) );
	}

	/**
	 * Get what changed since the block, for the moderators.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return array<int,array{0:string,1:string}> Name and HTML of each change.
	 */
	public static function get_changes( $blocked_id ) {
		$snapshot = self::get_snapshot( $blocked_id );
		$old      = $snapshot['state'];
		if ( ! $old ) {
			return array();
		}

		$new     = self::get_state( $blocked_id );
		$labels  = array(
			'title'    => __( 'Title', 'fictopolis' ),
			'summary'  => __( 'Introduction', 'fictopolis' ),
			'cover'    => __( 'Cover Image', 'fictopolis' ),
			'drawing'  => __( 'Drawn cover', 'fictopolis' ),
			'genres'   => __( 'Genres', 'fictopolis' ),
			'status'   => __( 'Status', 'fictopolis' ),
			'fandoms'  => __( 'Fandoms', 'fictopolis' ),
			'original' => __( 'Original Work', 'fictopolis' ),
			'warnings' => __( 'Warnings', 'fictopolis' ),
			'language' => __( 'Language', 'fictopolis' ),
			'licence'  => __( 'Licence', 'fictopolis' ),
			'tags'     => __( 'Tags', 'fictopolis' ),
			'notes'    => __( 'Author Notes', 'fictopolis' ),
			'other'    => __( 'Other classifications', 'fictopolis' ),
		);
		$changes = array();
		foreach ( $labels as $key => $label ) {
			if ( isset( $old[ $key ], $new[ $key ] ) && $old[ $key ] !== $new[ $key ] ) {
				$changes[] = array( $label, self::compare( $key, $old[ $key ], $new[ $key ] ) );
			}
		}

		foreach ( $new['chapters'] as $chapter_id => $chapter ) {
			if ( ! isset( $old['chapters'][ $chapter_id ] ) ) {
				$changes[] = array( self::get_chapter_name( $chapter ), self::compare( 'text', '', get_post_field( 'post_content', $chapter_id ) ) );
				continue;
			}

			$before = $old['chapters'][ $chapter_id ];
			$html   = self::get_chapter_name( $before ) === self::get_chapter_name( $chapter ) ? '' : self::compare( 'title', self::get_chapter_name( $before ), self::get_chapter_name( $chapter ) );
			foreach ( array( 'text', 'image', 'drawing', 'notes' ) as $key ) {
				if ( $before[ $key ] === $chapter[ $key ] ) {
					continue;
				}
				if ( 'text' === $key ) {
					$revision_id = isset( $snapshot['revisions'][ $chapter_id ] ) ? $snapshot['revisions'][ $chapter_id ] : 0;
					$html       .= self::compare( $key, $revision_id ? get_post_field( 'post_content', $revision_id ) : '', get_post_field( 'post_content', $chapter_id ) );
				} else {
					$html .= self::compare( 'image' === $key ? 'cover' : $key, $before[ $key ], $chapter[ $key ] );
				}
			}
			if ( '' !== $html ) {
				$changes[] = array( self::get_chapter_name( $chapter ), $html );
			}
		}

		foreach ( array_diff_key( $old['chapters'], $new['chapters'] ) as $chapter ) {
			$changes[] = array( self::get_chapter_name( $chapter ), '<p><del>' . esc_html__( 'Deleted', 'fictopolis' ) . '</del></p>' );
		}

		return $changes;
	}

	/**
	 * Show the difference between two values.
	 *
	 * @since 1.0.84
	 * @param string            $key Name of the value.
	 * @param string|array|bool $old_value Value at the time of the block.
	 * @param string|array|bool $new_value Value now.
	 * @return string HTML.
	 */
	private static function compare( $key, $old_value, $new_value ) {
		if ( 'drawing' === $key ) {
			$html = '';
			foreach ( array(
				'del' => $old_value,
				'ins' => $new_value,
			) as $tag => $design ) {
				$html .= $design ? sprintf( '<%1$s class="fictop-review-drawing">%2$s</%1$s> ', $tag, Fictop_Auto_Cover::draw_design( $design, '' ) ) : '';
			}
			return '<p>' . $html . '</p>';
		}

		if ( is_array( $old_value ) ) {
			$parts = array_map( 'esc_html', array_intersect( $old_value, $new_value ) );
			foreach ( array_diff( $old_value, $new_value ) as $name ) {
				$parts[] = '<del>' . esc_html( $name ) . '</del>';
			}
			foreach ( array_diff( $new_value, $old_value ) as $name ) {
				$parts[] = '<ins>+ ' . esc_html( $name ) . '</ins>';
			}
			return '<p>' . implode( ', ', $parts ) . '</p>';
		}

		if ( 'cover' === $key ) {
			$html = '';
			foreach ( array(
				'del' => $old_value,
				'ins' => $new_value,
			) as $tag => $url ) {
				$html .= '' === $url ? '' : sprintf( '<%1$s><a href="%2$s" target="_blank" rel="noopener noreferrer"><img src="%2$s" alt="%3$s"></a></%1$s> ', $tag, esc_url( $url ), 'del' === $tag ? esc_attr__( 'Previous image', 'fictopolis' ) : esc_attr__( 'New image', 'fictopolis' ) );
			}
			return '<p>' . $html . '</p>';
		}

		if ( ! in_array( $key, array( 'summary', 'notes', 'text' ), true ) ) {
			if ( is_bool( $old_value ) ) {
				$old_value = $old_value ? __( 'Yes', 'fictopolis' ) : __( 'No', 'fictopolis' );
				$new_value = $new_value ? __( 'Yes', 'fictopolis' ) : __( 'No', 'fictopolis' );
			}
			if ( 'licence' === $key ) {
				$old_value = Fictop_Licence::get_label( $old_value );
				$new_value = Fictop_Licence::get_label( $new_value );
			}
			return '<p>' . ( '' === $old_value ? '' : '<del>' . esc_html( $old_value ) . '</del> ' ) . ( '' === $new_value ? '' : '<ins>' . esc_html( $new_value ) . '</ins>' ) . '</p>';
		}

		$old_value = self::get_plain_text( $old_value );
		$new_value = self::get_plain_text( $new_value );
		if ( $old_value === $new_value ) {
			return '<p>' . esc_html__( 'Only the formatting changed.', 'fictopolis' ) . '</p>';
		}

		require_once ABSPATH . WPINC . '/wp-diff.php';
		$renderer = new WP_Text_Diff_Renderer_inline(
			array(
				'leading_context_lines'  => 1,
				'trailing_context_lines' => 1,
			)
		);
		$html     = $renderer->render( new Text_Diff( 'auto', array( explode( "\n", $old_value ), explode( "\n", $new_value ) ) ) );

		return '<div class="fictop-review-text">' . nl2br(
			wp_kses(
				trim( $html ),
				array(
					'ins' => array(),
					'del' => array(),
				)
			)
		) . '</div>';
	}

	/**
	 * Turn HTML into text, one paragraph by line, that keeps the addresses of links and images.
	 *
	 * @since 1.0.84
	 * @param string $html HTML.
	 * @return string
	 */
	private static function get_plain_text( $html ) {
		$html = preg_replace( '#<a\b[^>]*\bhref\s*=\s*["\']([^"\']*)["\'][^>]*>(.*?)</a>#is', '$2 ($1)', $html );
		$html = preg_replace( '#<img\b[^>]*\bsrc\s*=\s*["\']([^"\']*)["\'][^>]*>#i', ' [$1] ', $html );
		$html = preg_replace( '#</(p|div|li|h[1-6]|blockquote)>|<br\s*/?>#i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return trim( preg_replace( array( '/[ \t\x{00A0}]+/u', '/ *\R\s*/u' ), array( ' ', "\n" ), $text ) );
	}

	/**
	 * Get what changed since the block as HTML, for the moderators.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return string
	 */
	public static function get_changes_html( $blocked_id ) {
		$changes = self::get_changes( $blocked_id );
		$html    = '<div class="fictop-review" data-version="' . esc_attr( self::get_version( $blocked_id ) ) . '"><h3>' . esc_html__( 'What the author changed since the block', 'fictopolis' ) . '</h3>';
		foreach ( $changes as $change ) {
			$html .= '<div class="fictop-review-change"><strong>' . esc_html( $change[0] ) . '</strong>' . $change[1] . '</div>';
		}

		$summary = $changes
			/* translators: %s: number of changes */
			? sprintf( _n( '%s change. The rest is the same.', '%s changes. The rest is the same.', count( $changes ), 'fictopolis' ), number_format_i18n( count( $changes ) ) )
			: __( 'Nothing changed.', 'fictopolis' );

		return $html . '<p class="description">' . esc_html( $summary ) . ' <a href="' . esc_url( get_permalink( $blocked_id ) ) . '" target="_blank" rel="noopener noreferrer">' . ( 'story' === self::get_type( $blocked_id ) ? esc_html__( 'Open the story', 'fictopolis' ) : esc_html__( 'Open the chapter', 'fictopolis' ) ) . '</a></p></div>';
	}

	/**
	 * Get the reason of a block, in the words of the moderators.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story or chapter ID.
	 * @return string
	 */
	public static function get_reason( $blocked_id ) {
		$reason = rtrim( fictop_get_block_reason_label( get_post_meta( $blocked_id, '_fictop_block_reason', true ) ), '.' );
		$text   = (string) get_post_meta( $blocked_id, '_fictop_block_reason_text', true );

		return trim( ( '' === $reason ? '' : $reason . '. ' ) . $text );
	}

	/**
	 * Get where the block stands in one line, for the list of the author's stories.
	 *
	 * @since 1.0.84
	 * @param int $blocked_id Blocked story ID.
	 * @return string
	 */
	public static function get_summary( $blocked_id ) {
		if ( ! self::can_correct( $blocked_id ) ) {
			return fictop_get_blocked_story_message( $blocked_id );
		}

		$text = self::is_requested( $blocked_id ) ? __( 'Waiting for the moderators', 'fictopolis' ) : self::get_reason( $blocked_id );

		return ( '' === $text ? '' : rtrim( $text, '.' ) . '. ' ) . __( 'Only you see it.', 'fictopolis' );
	}

	/**
	 * Get the notice that tells the author where the block stands and what to do.
	 *
	 * @since 1.0.84
	 * @param int    $blocked_id   Blocked story or chapter ID.
	 * @param string $page_context Page: view-story, view-chapter, edit-story or edit-chapter.
	 * @return string HTML.
	 */
	public static function get_notice( $blocked_id, $page_context ) {
		$type      = self::get_type( $blocked_id );
		$is_story  = 'story' === $type;
		$editing   = in_array( $page_context, array( 'edit-story', 'edit-chapter' ), true );
		$requested = (int) get_post_meta( $blocked_id, self::REQUESTED_META, true );
		$refused   = ! $requested && get_post_meta( $blocked_id, self::REFUSED_META, true );
		$can_ask   = self::can_request( $blocked_id );
		$lines     = array();

		if ( $requested ) {
			$title = __( 'Waiting for the moderators', 'fictopolis' );
			/* translators: %s: date and time */
			$lines[] = esc_html( sprintf( __( 'You asked for a new review on %s. You can keep correcting: the moderators always see the last version you saved.', 'fictopolis' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $requested ) ) );
		} else {
			$title  = $is_story ? __( 'This story is blocked', 'fictopolis' ) : __( 'This chapter is blocked', 'fictopolis' );
			$label  = __( 'Reason:', 'fictopolis' );
			$reason = self::get_reason( $blocked_id );
			if ( $refused ) {
				$title = __( 'There is still something to correct', 'fictopolis' );
				$reply = fictop_get_restriction_reply_message( $type, $blocked_id );
				if ( '' !== $reply ) {
					$label  = __( 'Answer from the moderators:', 'fictopolis' );
					$reason = $reply;
				}
			}
			if ( '' !== $reason ) {
				$lines[] = '<strong>' . esc_html( $label ) . '</strong> ' . nl2br( esc_html( $reason ) );
			}
			$lines[] = esc_html__( 'Readers cannot see it. Correct what is needed and ask for a new review or, if in doubt, write to the moderators.', 'fictopolis' );
		}

		$html = '<div id="fictop-block-notice" class="fictop-block-notice' . ( $requested ? ' is-waiting' : '' ) . '" role="status"><strong class="fictop-block-notice-title">' . esc_html( $title ) . '</strong>';
		foreach ( $lines as $line ) {
			$html .= '<p>' . $line . '</p>';
		}
		if ( $editing && ! $requested && ! $can_ask ) {
			$html .= '<p>' . esc_html__( 'You can ask for the review after you save a correction.', 'fictopolis' ) . '</p>';
		}

		$html .= '<div class="fictop-block-notice-actions">';
		if ( ! $requested && ( $editing || $can_ask ) ) {
			$html .= '<form method="post" class="fictop-request-review">' . wp_nonce_field( 'fictop_request_review_' . $blocked_id, 'fictop_request_review_nonce', true, false )
				. '<button type="submit" name="fictop_request_review" value="' . esc_attr( $blocked_id ) . '" class="fictop-button"' . ( $can_ask ? '' : ' disabled' ) . '>' . esc_html__( 'Ask for a new review', 'fictopolis' ) . '</button></form>';
		}
		if ( ! $editing ) {
			$html .= '<a class="fictop-button' . ( $can_ask || $requested ? ' secondary' : '' ) . '" href="' . esc_url( $is_story ? fictop_get_edit_story_url( $blocked_id ) : fictop_get_edit_chapter_url( $blocked_id ) ) . '">' . ( $is_story ? esc_html__( 'Correct the story', 'fictopolis' ) : esc_html__( 'Correct the chapter', 'fictopolis' ) ) . '</a>';
		}

		return $html . self::get_chat_button( $blocked_id ) . '</div></div>';
	}

	/**
	 * Get the button that opens the conversation with the moderators.
	 *
	 * @since 1.0.84
	 * @param int    $blocked_id Blocked story or chapter ID.
	 * @param string $classes    CSS classes.
	 * @return string HTML.
	 */
	public static function get_chat_button( $blocked_id, $classes = 'fictop-button secondary' ) {
		$type    = self::get_type( $blocked_id );
		$user_id = get_current_user_id();
		$thread  = Fictop_Moderation_Messages::get_active_message( $user_id, $type, $blocked_id );
		$unread  = ! empty( $thread['unread_for_author'] );

		if ( fictop_is_mod_chat_closed( $type, $blocked_id ) || ( ! $thread && Fictop_Blacklist::is_message_sender_blacklisted( $user_id ) ) ) {
			return '<button type="button" class="' . esc_attr( $classes ) . '" disabled>' . ( $thread ? esc_html__( 'Chat Closed', 'fictopolis' ) : esc_html__( 'Messaging Unavailable', 'fictopolis' ) ) . '</button>';
		}

		return sprintf(
			'<button type="button" class="%1$s fictop-message-mod-btn%2$s%3$s" data-target-type="%4$s" data-target-id="%5$d" data-thread-context="restriction" data-open-label="%6$s" data-has-unread="%7$d">%8$s</button>',
			esc_attr( $classes ),
			$thread ? ' fictop-message-chat-active' : '',
			$unread ? ' fictop-message-chat-has-unread' : '',
			esc_attr( $type ),
			absint( $blocked_id ),
			esc_attr__( 'Open the conversation', 'fictopolis' ),
			$unread ? 1 : 0,
			$thread ? esc_html__( 'Open the conversation', 'fictopolis' ) : esc_html__( 'Write to the moderators', 'fictopolis' )
		);
	}
}
