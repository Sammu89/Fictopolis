<?php
/**
 * Story List Base Class
 *
 * What series and collections have in common: a post with a title and a
 * description, and a table with its stories and their order.
 *
 * @package FanfictionManager
 * @since 2.9.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Story_List
 *
 * A child class defines these constants:
 * - TABLE: table with the stories, without the database prefix.
 * - LIST_COLUMN: column of that table with the ID of the list.
 * - FORM_PREFIX: start of the names of the form fields.
 *
 * It also defines get_entries(), with the stories in order.
 *
 * @since 2.9.0
 */
abstract class Fanfic_Story_List {

	/**
	 * Get the stories table name.
	 *
	 * @since 2.9.0
	 * @return string
	 */
	protected static function get_table_name() {
		global $wpdb;

		return $wpdb->prefix . static::TABLE;
	}

	/**
	 * Find a story by the address of its page or of one of its chapters.
	 *
	 * @since 2.9.0
	 * @param string $url Story URL.
	 * @return int Story ID, 0 when there is none.
	 */
	public static function find_story_by_url( $url ) {
		$manager = Fanfic_URL_Manager::get_instance();
		$base    = wp_parse_url( $manager->build_url( array( $manager->get_base_slug(), $manager->get_story_path() ) ) );
		$url     = wp_parse_url( trim( $url ) );

		if ( empty( $url['host'] ) || empty( $url['path'] ) ) {
			return 0;
		}

		$same_host = preg_replace( '/^www\./i', '', strtolower( $url['host'] ) ) === preg_replace( '/^www\./i', '', strtolower( $base['host'] ) );
		if ( ! $same_host || 0 !== strpos( $url['path'], $base['path'] ) ) {
			return 0;
		}

		$slug  = strtok( substr( $url['path'], strlen( $base['path'] ) ), '/' );
		$story = $slug ? get_page_by_path( $slug, OBJECT, 'fanfiction_story' ) : null;

		return $story ? (int) $story->ID : 0;
	}

	/**
	 * Move a story one place up or down.
	 *
	 * @since 2.9.0
	 * @param int $list_id  List ID.
	 * @param int $story_id Story ID.
	 * @param int $offset   -1 for up, 1 for down.
	 * @return void
	 */
	public static function move_story( $list_id, $story_id, $offset ) {
		global $wpdb;

		$story_ids = array_map( 'intval', wp_list_pluck( static::get_entries( $list_id ), 'story_id' ) );
		$from      = array_search( (int) $story_id, $story_ids, true );
		if ( false === $from || ! isset( $story_ids[ $from + $offset ] ) ) {
			return;
		}

		$story_ids[ $from ]           = $story_ids[ $from + $offset ];
		$story_ids[ $from + $offset ] = (int) $story_id;

		foreach ( $story_ids as $index => $id ) {
			$wpdb->update(
				static::get_table_name(),
				array( 'position' => $index + 1 ),
				array(
					static::LIST_COLUMN => $list_id,
					'story_id'          => $id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
		}
	}

	/**
	 * Print the hidden fields that identify the form of a list.
	 *
	 * The button that sends the form names the action.
	 *
	 * @since 2.9.0
	 * @param int $list_id  List ID, 0 for a new list.
	 * @param int $story_id Story ID, 0 when the form is not about one story.
	 * @return void
	 */
	public static function render_form_fields( $list_id = 0, $story_id = 0 ) {
		// The same nonce appears in many forms of a page, so the field has no ID.
		printf( '<input type="hidden" name="%1$s_nonce" value="%2$s">', esc_attr( static::FORM_PREFIX ), esc_attr( wp_create_nonce( static::FORM_PREFIX . '_' . $list_id ) ) );
		printf( '<input type="hidden" name="%1$s_id" value="%2$d">', esc_attr( static::FORM_PREFIX ), absint( $list_id ) );
		if ( $story_id ) {
			printf( '<input type="hidden" name="%1$s_story_id" value="%2$d">', esc_attr( static::FORM_PREFIX ), absint( $story_id ) );
		}
	}

	/**
	 * Print a button that sends the form of a list.
	 *
	 * @since 2.9.0
	 * @param string $action   Action name.
	 * @param string $label    Label.
	 * @param string $icon     Dashicon class.
	 * @param string $classes  Extra button classes.
	 * @param bool   $disabled Whether the button does nothing.
	 * @return void
	 */
	public static function render_form_button( $action, $label, $icon, $classes = '', $disabled = false ) {
		printf(
			'<button type="submit" name="%5$s_action" value="%1$s" class="fanfic-button %2$s"%3$s>%4$s</button>',
			esc_attr( $action ),
			esc_attr( $classes ),
			disabled( $disabled, true, false ),
			fanfic_get_button_content_markup( $label, $icon ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_attr( static::FORM_PREFIX )
		);
	}

	/**
	 * Show the outcome of a form on the next page.
	 *
	 * @since 2.9.0
	 * @param mixed  $result  WP_Error on failure.
	 * @param string $success Message for success.
	 * @return void
	 */
	protected static function add_result_message( $result, $success ) {
		if ( is_wp_error( $result ) ) {
			Fanfic_Flash_Messages::add_message( 'error', $result->get_error_message() );
		} else {
			Fanfic_Flash_Messages::add_message( 'success', $success );
		}
	}

	/**
	 * Get a title as plain text.
	 *
	 * @since 2.9.0
	 * @param int $post_id Story or list ID.
	 * @return string
	 */
	protected static function get_plain_title( $post_id ) {
		return wp_specialchars_decode( get_post_field( 'post_title', $post_id ), ENT_QUOTES );
	}

	/**
	 * Show the 404 page of the theme, and stop.
	 *
	 * @since 2.9.0
	 * @return void
	 */
	protected static function show_not_found() {
		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		include get_404_template();
		exit;
	}
}
