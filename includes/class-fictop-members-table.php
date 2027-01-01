<?php
/**
 * The list of members, in the table of WordPress
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.88
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load WP_List_Table if not already loaded
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Fictop_Members_Table
 *
 * What each person can do comes from Fictop_Users_Admin. The actions run in assets/js/admin/users.js.
 *
 * @since 1.0.88
 */
class Fictop_Members_Table extends WP_List_Table {

	const PER_PAGE = 20;

	/**
	 * Role on the screen, a key of Fictop_Users_Admin::ROLES, or empty for everyone.
	 *
	 * @var string
	 */
	private $role;

	/**
	 * Searched text.
	 *
	 * @var string
	 */
	private $search;

	/**
	 * Number of published stories of each person on the page, by user ID.
	 *
	 * @var array<int,string>
	 */
	private $stories = array();

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'member',
				'plural'   => 'members',
				'ajax'     => false,
			)
		);

		$role         = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		$this->role   = isset( Fictop_Users_Admin::ROLES[ $role ] ) ? $role : '';
		$this->search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
	}

	/**
	 * Get the role on the screen.
	 *
	 * @return string
	 */
	public function get_role() {
		return $this->role;
	}

	public function get_columns() {
		return array(
			'cb'      => '<input type="checkbox" />',
			'name'    => __( 'Name', 'fictopolis' ),
			'email'   => __( 'Email', 'fictopolis' ),
			'role'    => __( 'Role', 'fictopolis' ),
			'stories' => __( 'Stories', 'fictopolis' ),
			'joined'  => _x( 'Joined', 'column with a date', 'fictopolis' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'name'   => array( 'name', false ),
			'email'  => array( 'email', false ),
			'joined' => array( 'joined', true ),
		);
	}

	protected function get_default_primary_column_name() {
		return 'name';
	}

	protected function get_views() {
		$labels = array(
			''          => _x( 'All', 'members', 'fictopolis' ),
			'reader'    => __( 'Readers', 'fictopolis' ),
			'author'    => __( 'Authors', 'fictopolis' ),
			'moderator' => __( 'Moderators', 'fictopolis' ),
			'admin'     => __( 'Administrators', 'fictopolis' ),
			'suspended' => __( 'Suspended people', 'fictopolis' ),
		);
		$url    = admin_url( 'admin.php?page=fictopolis-users' );
		$url    = '' === $this->search ? $url : add_query_arg( 's', rawurlencode( $this->search ), $url );
		$views  = array();
		foreach ( $labels as $role => $label ) {
			$views[ '' === $role ? 'all' : $role ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( '' === $role ? $url : add_query_arg( 'role', $role, $url ) ),
				$role === $this->role ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( Fictop_Users_Admin::get_members( $role, $this->search )->get_total() ) )
			);
		}

		return $views;
	}

	protected function get_bulk_actions() {
		$names   = wp_list_pluck( Fictop_Users_Admin::get_action_texts(), 0 );
		$allowed = current_user_can( 'manage_fictopolis_settings' ) ? array( 'author', 'moderator', 'remove', 'ban', 'unban' ) : array( 'ban', 'unban' );

		return array_intersect_key( $names, array_flip( $allowed ) );
	}

	public function prepare_items() {
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'joined'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		$order   = isset( $_GET['order'] ) && 'asc' === $_GET['order'] ? 'ASC' : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.

		$members       = Fictop_Users_Admin::get_members( $this->role, $this->search, $this->get_pagenum(), $orderby, $order );
		$this->items   = $members->get_results();
		$this->stories = $this->items ? count_many_users_posts( wp_list_pluck( $this->items, 'ID' ), 'fictopolis_story', true ) : array();

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'name' );
		$this->set_pagination_args(
			array(
				'total_items' => $members->get_total(),
				'per_page'    => self::PER_PAGE,
			)
		);
	}

	public function no_items() {
		esc_html_e( 'Nobody was found.', 'fictopolis' );
	}

	/**
	 * Show a person. The script reads what it needs from the row.
	 *
	 * @param WP_User $user User object.
	 * @return void
	 */
	public function single_row( $user ) {
		printf(
			'<tr class="fictop-member" data-user-id="%1$d" data-name="%2$s" data-actions="%3$s" data-nonce="%4$s">',
			absint( $user->ID ),
			esc_attr( $user->display_name ),
			esc_attr( implode( ' ', Fictop_Users_Admin::get_actions( $user ) ) ),
			esc_attr( wp_create_nonce( 'fictop_user_action_' . $user->ID ) )
		);
		$this->single_row_columns( $user );
		echo '</tr>';
	}

	protected function column_cb( $user ) {
		if ( ! Fictop_Users_Admin::get_actions( $user ) ) {
			return '';
		}

		return sprintf(
			'<input type="checkbox" name="members[]" value="%1$d" aria-label="%2$s" />',
			absint( $user->ID ),
			/* translators: %s: name of a member */
			esc_attr( sprintf( __( 'Choose %s', 'fictopolis' ), $user->display_name ) )
		);
	}

	/**
	 * Show the picture, the name and the username. The actions of the row come from handle_row_actions().
	 *
	 * @param WP_User $user User object.
	 * @return string
	 */
	protected function column_name( $user ) {
		$name = $user->display_name;
		if ( get_current_user_id() === $user->ID ) {
			/* translators: %s: name of the current user */
			$name = sprintf( __( '%s (me)', 'fictopolis' ), $name );
		}

		return sprintf(
			'%1$s <strong><a href="%2$s">%3$s</a></strong><br>%4$s',
			get_avatar( $user->ID, 32 ),
			esc_url( fictop_get_user_profile_url( $user ) ),
			esc_html( $name ),
			esc_html( $user->user_login )
		);
	}

	protected function handle_row_actions( $user, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}

		$links = array( 'view' => sprintf( '<a href="%1$s">%2$s</a>', esc_url( fictop_get_user_profile_url( $user ) ), esc_html__( 'See the profile', 'fictopolis' ) ) );
		$texts = Fictop_Users_Admin::get_action_texts();
		foreach ( Fictop_Users_Admin::get_actions( $user ) as $action ) {
			// WordPress shows the actions with the class "delete" in red.
			$links[ 'ban' === $action ? 'delete' : $action ] = sprintf(
				'<button type="button" class="button-link%1$s" data-fictop-action="%2$s" title="%3$s">%4$s</button>',
				'ban' === $action ? ' button-link-delete' : '',
				esc_attr( $action ),
				esc_attr( $texts[ $action ][1] ),
				esc_html( $texts[ $action ][0] )
			);
		}

		return $this->row_actions( $links );
	}

	protected function column_email( $user ) {
		return sprintf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $user->user_email ), esc_html( $user->user_email ) );
	}

	protected function column_role( $user ) {
		$names = array(
			'reader'    => __( 'Reader', 'fictopolis' ),
			'author'    => __( 'Author', 'fictopolis' ),
			'moderator' => __( 'Moderator', 'fictopolis' ),
			'admin'     => __( 'Administrator', 'fictopolis' ),
			'suspended' => _x( 'Suspended', 'member', 'fictopolis' ),
		);
		$role  = Fictop_Users_Admin::get_role( $user );
		$name  = esc_html( $names[ $role ] );

		return 'suspended' === $role ? "<strong>$name</strong>" : $name;
	}

	protected function column_stories( $user ) {
		$stories = (int) $this->stories[ $user->ID ];
		if ( ! $stories ) {
			return '0';
		}

		return sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=fictopolis-stories&author_filter=' . $user->ID ) ),
			esc_html( number_format_i18n( $stories ) )
		);
	}

	protected function column_joined( $user ) {
		return esc_html( wp_date( get_option( 'date_format' ), strtotime( $user->user_registered . ' UTC' ) ) );
	}
}
