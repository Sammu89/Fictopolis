<?php
/**
 * Comments of stories and chapters that WordPress holds until somebody approves them
 *
 * Moderators cannot open the Comments screen of WordPress, which has those of the whole site.
 *
 * @package Fictopolis
 * @since 1.0.86
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Fictop_Held_Comments_Table
 */
class Fictop_Held_Comments_Table extends WP_List_Table {

	/**
	 * Comments on each page.
	 */
	const PER_PAGE = 20;

	/**
	 * Action of the nonce. WP_List_Table makes it from the plural name.
	 */
	const NONCE = 'bulk-fictop-held-comments';

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'handle_request' ) );
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'fictop-held-comment',
				'plural'   => 'fictop-held-comments',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Get the held comments of stories and chapters.
	 *
	 * @param array $args Other arguments of get_comments().
	 * @return WP_Comment[]|int
	 */
	private static function query( $args ) {
		return get_comments(
			$args + array(
				'status'    => 'hold',
				'post_type' => array( 'fictopolis_story', 'fictopolis_chapter' ),
				'orderby'   => 'comment_date_gmt',
				'order'     => 'ASC',
			)
		);
	}

	/**
	 * Count the comments that wait.
	 *
	 * @return int
	 */
	public static function count() {
		return (int) self::query( array( 'count' => true ) );
	}

	/**
	 * Get the address of the list.
	 *
	 * @return string
	 */
	public static function get_url() {
		return admin_url( 'admin.php?page=fictopolis-moderation&tab=comments' );
	}

	/**
	 * Approve or refuse the comments that the moderator chose, and go back to the list.
	 *
	 * @return void
	 */
	public static function handle_request() {
		$get = static function ( $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is checked below, before anything changes.
			return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
		};
		if ( 'fictopolis-moderation' !== $get( 'page' ) || 'comments' !== $get( 'tab' ) ) {
			return;
		}
		// The list has one menu of actions above and another below.
		$decision = in_array( $get( 'action' ), array( 'approve', 'refuse' ), true ) ? $get( 'action' ) : $get( 'action2' );
		if ( ! in_array( $decision, array( 'approve', 'refuse' ), true ) ) {
			return;
		}

		check_admin_referer( self::NONCE );
		if ( ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		$comment_ids = isset( $_GET['comments'] ) ? array_unique( array_map( 'absint', (array) wp_unslash( $_GET['comments'] ) ) ) : array();
		$count       = count( array_filter( $comment_ids, static fn( $comment_id ) => self::decide( $comment_id, $decision ) ) );
		if ( $count ) {
			$text = 'approve' === $decision
				/* translators: %s: number of comments */
				? _n( '%s comment approved.', '%s comments approved.', $count, 'fictopolis' )
				/* translators: %s: number of comments */
				: _n( '%s comment refused.', '%s comments refused.', $count, 'fictopolis' );
			Fictop_Moderation_Table::add_admin_notice( 'success', sprintf( $text, number_format_i18n( $count ) ) );
		}

		wp_safe_redirect( self::get_url() );
		exit;
	}

	/**
	 * Approve or refuse a comment. It has to be held, and of a story or a chapter.
	 *
	 * @param int    $comment_id Comment ID.
	 * @param string $decision   'approve' or 'refuse'.
	 * @return bool Whether it changed.
	 */
	public static function decide( $comment_id, $decision ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || '0' !== $comment->comment_approved || ! in_array( get_post_type( (int) $comment->comment_post_ID ), array( 'fictopolis_story', 'fictopolis_chapter' ), true ) ) {
			return false;
		}

		$changed = 'approve' === $decision ? wp_set_comment_status( $comment_id, 'approve' ) : wp_trash_comment( $comment_id );
		if ( $changed ) {
			Fictop_Moderation_Log::insert( get_current_user_id(), 'approve' === $decision ? 'comment_approved' : 'comment_refused', 'comment', $comment_id );
		}

		return (bool) $changed;
	}

	/**
	 * Get the columns.
	 *
	 * @return array<string,string>
	 */
	public function get_columns() {
		return array(
			'cb'      => '<input type="checkbox">',
			'comment' => __( 'Comment', 'fictopolis' ),
			'author'  => __( 'Author', 'fictopolis' ),
			'on'      => _x( 'On', 'story or chapter of the comment', 'fictopolis' ),
			'date'    => __( 'Date', 'fictopolis' ),
		);
	}

	/**
	 * Get the actions for several comments.
	 *
	 * @return array<string,string>
	 */
	protected function get_bulk_actions() {
		return array(
			'approve' => __( 'Approve', 'fictopolis' ),
			'refuse'  => __( 'Refuse', 'fictopolis' ),
		);
	}

	/**
	 * Say that nothing waits.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No comments are waiting for approval.', 'fictopolis' );
	}

	/**
	 * Get the comments of the page.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array(), 'comment' );

		$total = self::count();
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
			)
		);
		$this->items = self::query(
			array(
				'number' => self::PER_PAGE,
				'offset' => ( $this->get_pagenum() - 1 ) * self::PER_PAGE,
			)
		);
	}

	/**
	 * Show the box that chooses a comment.
	 *
	 * @param WP_Comment $item Comment.
	 * @return string
	 */
	protected function column_cb( $item ) {
		/* translators: %s: name of the person who wrote the comment */
		$label = sprintf( __( 'Choose the comment of %s', 'fictopolis' ), $item->comment_author );

		return sprintf( '<input type="checkbox" name="comments[]" value="%1$d" aria-label="%2$s">', $item->comment_ID, esc_attr( $label ) );
	}

	/**
	 * Show the whole text, because the moderator decides by it.
	 *
	 * @param WP_Comment $item Comment.
	 * @return string
	 */
	protected function column_comment( $item ) {
		return wpautop( esc_html( wp_strip_all_tags( $item->comment_content ) ) );
	}

	/**
	 * Show who wrote it.
	 *
	 * @param WP_Comment $item Comment.
	 * @return string
	 */
	protected function column_author( $item ) {
		return esc_html( $item->comment_author ) . ( $item->user_id ? '' : '<br><span class="description">' . esc_html__( 'Without an account', 'fictopolis' ) . '</span>' );
	}

	/**
	 * Show the story or the chapter.
	 *
	 * @param WP_Comment $item Comment.
	 * @return string
	 */
	protected function column_on( $item ) {
		$post = get_post( (int) $item->comment_post_ID );

		return sprintf( '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', esc_url( get_permalink( $post ) ), esc_html( '' !== $post->post_title ? $post->post_title : __( '(No Title)', 'fictopolis' ) ) );
	}

	/**
	 * Show the date.
	 *
	 * @param WP_Comment $item Comment.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( get_comment_date( '', $item ) );
	}

	/**
	 * Show the actions of a comment.
	 *
	 * @param WP_Comment $item        Comment.
	 * @param string     $column_name Column.
	 * @param string     $primary     Main column.
	 * @return string
	 */
	protected function handle_row_actions( $item, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}

		$links = array();
		foreach ( $this->get_bulk_actions() as $action => $label ) {
			$url              = wp_nonce_url( self::get_url() . '&action=' . $action . '&comments[]=' . $item->comment_ID, self::NONCE );
			$links[ $action ] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $label ) );
		}

		return $this->row_actions( $links, true );
	}
}

Fictop_Held_Comments_Table::init();
