<?php
/**
 * Members screen: everyone with an account on the site, and what each one can do.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Users_Admin
 *
 * @since 1.0.0
 */
class Fictop_Users_Admin {

	/**
	 * The roles behind each filter. The first one that a person has is the one that counts.
	 */
	const ROLES = array(
		'suspended' => array( 'fictopolis_banned_user' ),
		'admin'     => array( 'administrator', 'fictopolis_admin' ),
		'moderator' => array( 'fictopolis_moderator' ),
		'author'    => array( 'fictopolis_author' ),
		'reader'    => array( 'fictopolis_reader' ),
	);

	const PER_PAGE = 20;

	/**
	 * Initialize the users admin class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_fictop_ban_user', array( __CLASS__, 'ajax_ban_user' ) );
		add_action( 'wp_ajax_fictop_unban_user', array( __CLASS__, 'ajax_unban_user' ) );
		add_action( 'wp_ajax_fictop_change_role', array( __CLASS__, 'ajax_change_role' ) );
	}

	/**
	 * Get the role that counts for a person.
	 *
	 * @since 1.0.67
	 * @param WP_User $user User object.
	 * @return string Key of ROLES, or an empty string for someone who only has a role of the site.
	 */
	private static function get_role( $user ) {
		foreach ( self::ROLES as $key => $roles ) {
			if ( array_intersect( $roles, $user->roles ) ) {
				return $key;
			}
		}

		return '';
	}

	/**
	 * Get what the current user can do to a person.
	 *
	 * @since 1.0.67
	 * @param WP_User $user User object.
	 * @return string[] Keys of get_action_texts().
	 */
	public static function get_actions( $user ) {
		if (
			! current_user_can( 'moderate_fictopolis' )
			|| get_current_user_id() === $user->ID
			|| ( is_multisite() && is_super_admin( $user->ID ) )
			|| ! Fictop_Roles_Caps::can_current_user_change_target_status( $user )
		) {
			return array();
		}

		$role = self::get_role( $user );
		if ( 'suspended' === $role ) {
			return array( 'unban' );
		}

		$actions = array();
		// Moderators cannot appoint other moderators.
		if ( current_user_can( 'manage_fictopolis_settings' ) ) {
			$actions = array_values( array_diff( array( 'moderator', 'admin' ), array( $role ) ) );
			if ( in_array( $role, array( 'moderator', 'admin' ), true ) ) {
				$actions[] = 'remove';
			}
		}
		$actions[] = 'ban';

		return $actions;
	}

	/**
	 * Get the name and the explanation of each action.
	 *
	 * @since 1.0.67
	 * @return array
	 */
	private static function get_action_texts() {
		return array(
			'moderator' => array( __( 'Make moderator', 'fictopolis' ), __( 'Can edit stories, see reports and suspend people', 'fictopolis' ) ),
			'admin'     => array( __( 'Make administrator', 'fictopolis' ), __( 'Can change everything in Fictopolis', 'fictopolis' ) ),
			'remove'    => array( __( 'Take the role away', 'fictopolis' ), __( 'Goes back to being a reader or an author', 'fictopolis' ) ),
			'ban'       => array( __( 'Suspend', 'fictopolis' ), __( 'Can log in, but not publish. The stories are hidden, not deleted', 'fictopolis' ) ),
			'unban'     => array( __( 'Lift the suspension', 'fictopolis' ), __( 'Can publish again, and the stories hidden by the suspension come back', 'fictopolis' ) ),
		);
	}

	/**
	 * Get the role that the published stories of a person give.
	 *
	 * @since 1.0.67
	 * @param int $user_id User ID.
	 * @return string
	 */
	private static function get_role_by_stories( $user_id ) {
		return count_user_posts( $user_id, 'fictopolis_story', true ) > 0 ? 'fictopolis_author' : 'fictopolis_reader';
	}

	/**
	 * Suspend a user.
	 *
	 * @since 1.0.51
	 * @param WP_User $user        User object.
	 * @param string  $reason      Optional suspension reason code.
	 * @param string  $reason_text Optional details.
	 * @return void
	 */
	private static function ban_user( $user, $reason = '', $reason_text = '' ) {
		if ( ! in_array( 'fictopolis_banned_user', $user->roles, true ) ) {
			update_user_meta( $user->ID, 'fictop_original_role', array_values( $user->roles ) );
		}

		$user->set_role( 'fictopolis_banned_user' );

		update_user_meta( $user->ID, 'fictop_banned', '1' );
		update_user_meta( $user->ID, 'fictop_banned_by', get_current_user_id() );
		update_user_meta( $user->ID, 'fictop_banned_at', current_time( 'mysql' ) );

		if ( $reason && array_key_exists( $reason, fictop_get_suspension_reason_labels() ) ) {
			update_user_meta( $user->ID, 'fictop_suspension_reason', $reason );
		} else {
			delete_user_meta( $user->ID, 'fictop_suspension_reason' );
		}

		if ( '' !== $reason_text ) {
			update_user_meta( $user->ID, 'fictop_suspension_reason_text', $reason_text );
		} else {
			delete_user_meta( $user->ID, 'fictop_suspension_reason_text' );
		}

		do_action( 'fictop_user_banned', $user->ID, get_current_user_id() );
	}

	/**
	 * End the suspension of a user and restore the roles.
	 *
	 * The caller checks can_current_user_change_target_status() first.
	 *
	 * @since 1.0.51
	 * @param WP_User $user User object.
	 * @return void
	 */
	public static function unban_user( $user ) {
		$roles = array_diff(
			array_filter( (array) get_user_meta( $user->ID, 'fictop_original_role', true ) ),
			array( 'fictopolis_author', 'fictopolis_reader', 'fictopolis_banned_user' )
		);

		// Author or Reader depends on the stories that the user has now.
		if ( ! array_intersect( $roles, array( 'administrator', 'fictopolis_admin', 'fictopolis_moderator' ) ) ) {
			$roles[] = self::get_role_by_stories( $user->ID );
		}

		$user->set_role( array_shift( $roles ) );
		foreach ( $roles as $role ) {
			$user->add_role( $role );
		}

		foreach ( array( 'banned', 'banned_by', 'banned_at', 'original_role', 'suspension_reason', 'suspension_reason_text' ) as $key ) {
			delete_user_meta( $user->ID, 'fictop_' . $key );
		}
		update_user_meta( $user->ID, 'fictop_unbanned_by', get_current_user_id() );
		update_user_meta( $user->ID, 'fictop_unbanned_at', current_time( 'mysql' ) );

		do_action( 'fictop_user_unbanned', $user->ID, get_current_user_id() );
	}

	/**
	 * Get the members of a filter.
	 *
	 * @since 1.0.67
	 * @param string $filter Key of ROLES, or an empty string for everyone.
	 * @param string $search Part of a name or email.
	 * @param int    $page   Page of the list.
	 * @return WP_User_Query
	 */
	public static function get_members( $filter = '', $search = '', $page = 1 ) {
		$args = array(
			'number'  => self::PER_PAGE,
			'paged'   => $page,
			'orderby' => array(
				'registered' => 'DESC',
				'ID'         => 'DESC',
			),
		);

		if ( $filter ) {
			$position             = array_search( $filter, array_keys( self::ROLES ), true );
			$args['role__in']     = self::ROLES[ $filter ];
			$args['role__not_in'] = array_merge( array(), ...array_values( array_slice( self::ROLES, 0, $position ) ) );
		}

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		return new WP_User_Query( $args );
	}

	/**
	 * Render the Members screen.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what the list shows.
		$filter = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$filter = isset( self::ROLES[ $filter ] ) ? $filter : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable

		$url     = admin_url( 'admin.php?page=fictopolis-users' );
		$url     = '' === $search ? $url : add_query_arg( 's', rawurlencode( $search ), $url );
		$members = self::get_members( $filter, $search, $page );
		$users   = $members->get_results();
		$stories = $users ? count_many_users_posts( wp_list_pluck( $users, 'ID' ), 'fictopolis_story', true ) : array();
		$pages   = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%', $filter ? add_query_arg( 'role', $filter, $url ) : $url ),
				'format'  => '',
				'current' => $page,
				'total'   => (int) ceil( $members->get_total() / self::PER_PAGE ),
			)
		);
		$filters = array(
			''          => _x( 'All', 'members', 'fictopolis' ),
			'reader'    => __( 'Readers', 'fictopolis' ),
			'author'    => __( 'Authors', 'fictopolis' ),
			'moderator' => __( 'Moderators', 'fictopolis' ),
			'admin'     => __( 'Administrators', 'fictopolis' ),
			'suspended' => __( 'Suspended people', 'fictopolis' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Members', 'fictopolis' ); ?></h1>
			<p><?php esc_html_e( 'Everyone with an account on the site.', 'fictopolis' ); ?></p>

			<form method="get" class="fictop-members-search" role="search">
				<input type="hidden" name="page" value="fictopolis-users" />
				<input type="hidden" name="role" value="<?php echo esc_attr( $filter ); ?>" />
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name or email', 'fictopolis' ); ?>" aria-label="<?php esc_attr_e( 'Search by name or email', 'fictopolis' ); ?>" />
			</form>

			<nav class="fictop-members-filters" aria-label="<?php esc_attr_e( 'Filter the members', 'fictopolis' ); ?>">
				<?php foreach ( $filters as $key => $label ) : ?>
					<a href="<?php echo esc_url( $key ? add_query_arg( 'role', $key, $url ) : $url ); ?>"<?php echo $key === $filter ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $label . ' ' . number_format_i18n( $key === $filter ? $members->get_total() : self::get_members( $key, $search )->get_total() ) ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="fictop-panel fictop-members">
				<?php
				foreach ( $users as $user ) {
					self::render_member( $user, (int) $stories[ $user->ID ] );
				}
				?>
				<?php if ( ! $users ) : ?>
					<div class="fictop-option"><?php esc_html_e( 'Nobody was found.', 'fictopolis' ); ?></div>
				<?php endif; ?>
			</div>

			<?php if ( $pages ) : ?>
				<nav class="fictop-members-pages" aria-label="<?php esc_attr_e( 'Pages of members', 'fictopolis' ); ?>"><?php echo wp_kses_post( $pages ); ?></nav>
			<?php endif; ?>

			<?php self::render_several(); ?>
			<?php self::render_help(); ?>
		</div>
		<?php
		fictop_enqueue_script( 'admin/users', array( 'jquery', 'wp-i18n', 'fictopolis-admin' ) );
	}

	/**
	 * Render a member of the list.
	 *
	 * @since 1.0.67
	 * @param WP_User $user    User object.
	 * @param int     $stories Number of published stories.
	 * @return void
	 */
	private static function render_member( $user, $stories ) {
		$badges  = array(
			''          => __( 'WordPress only', 'fictopolis' ),
			'reader'    => __( 'Reader', 'fictopolis' ),
			'author'    => __( 'Author', 'fictopolis' ),
			'moderator' => __( 'Moderator', 'fictopolis' ),
			'admin'     => __( 'Administrator', 'fictopolis' ),
			'suspended' => _x( 'Suspended', 'member', 'fictopolis' ),
		);
		$role    = self::get_role( $user );
		$actions = self::get_actions( $user );
		$name    = $user->display_name;
		if ( get_current_user_id() === $user->ID ) {
			/* translators: %s: name of the current user */
			$name = sprintf( __( '%s (me)', 'fictopolis' ), $name );
		}
		?>
		<div class="fictop-option fictop-member" data-user-id="<?php echo absint( $user->ID ); ?>" data-name="<?php echo esc_attr( $user->display_name ); ?>" data-actions="<?php echo esc_attr( implode( ' ', $actions ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_user_action_' . $user->ID ) ); ?>">
			<?php if ( $actions ) : ?>
				<?php /* translators: %s: name of a member */ ?>
				<input type="checkbox" class="fictop-member-choose" aria-label="<?php echo esc_attr( sprintf( __( 'Choose %s', 'fictopolis' ), $user->display_name ) ); ?>" hidden />
			<?php endif; ?>
			<div class="fictop-option-text">
				<strong><a href="<?php echo esc_url( fictop_get_user_profile_url( $user ) ); ?>"><?php echo esc_html( $name ); ?></a></strong>
				<span class="fictop-badge fictop-member-role" data-role="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $badges[ $role ] ); ?></span>
				<p>
					<?php
					if ( $stories ) {
						$text = 'suspended' === $role
							/* translators: %s: number of stories */
							? _n( '%s hidden story', '%s hidden stories', $stories, 'fictopolis' )
							/* translators: %s: number of stories */
							: _n( '%s story', '%s stories', $stories, 'fictopolis' );
						printf(
							'<a href="%s">%s</a> · ',
							esc_url( admin_url( 'admin.php?page=fictopolis-stories&author_filter=' . $user->ID ) ),
							esc_html( sprintf( $text, number_format_i18n( $stories ) ) )
						);
					}
					echo esc_html( $role ? self::get_joined_text( $user ) : __( 'Has not used Fictopolis yet', 'fictopolis' ) );
					?>
				</p>
			</div>
			<?php if ( $actions ) : ?>
				<button type="button" class="button fictop-member-manage" aria-expanded="false" aria-controls="fictop-member-<?php echo absint( $user->ID ); ?>"><?php esc_html_e( 'Manage', 'fictopolis' ); ?></button>
				<div class="fictop-member-actions" id="fictop-member-<?php echo absint( $user->ID ); ?>" hidden>
					<p><?php echo esc_html( $user->user_login . ' · ' . $user->user_email ); ?></p>
					<?php foreach ( $actions as $action ) : ?>
						<?php list( $label, $text ) = self::get_action_texts()[ $action ]; ?>
						<button type="button" data-fictop-action="<?php echo esc_attr( $action ); ?>">
							<strong><?php echo esc_html( $label ); ?></strong>
							<span><?php echo esc_html( $text ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Say when a person joined the site.
	 *
	 * @since 1.0.67
	 * @param WP_User $user User object.
	 * @return string
	 */
	private static function get_joined_text( $user ) {
		$time = strtotime( $user->user_registered . ' UTC' );
		$day  = wp_date( 'Y-m-d', $time );

		if ( wp_date( 'Y-m-d' ) === $day ) {
			return __( 'Joined today', 'fictopolis' );
		}
		if ( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) === $day ) {
			return __( 'Joined yesterday', 'fictopolis' );
		}

		/* translators: %s: time, such as "3 days" */
		return sprintf( __( 'Joined %s ago', 'fictopolis' ), human_time_diff( $time ) );
	}

	/**
	 * Render the actions for several people at once.
	 *
	 * @since 1.0.67
	 * @return void
	 */
	private static function render_several() {
		$actions = current_user_can( 'manage_fictopolis_settings' ) ? array( 'ban', 'unban', 'remove' ) : array( 'ban', 'unban' );
		?>
		<p><button type="button" class="button-link fictop-members-several"><?php esc_html_e( 'Choose several people', 'fictopolis' ); ?></button></p>
		<div class="fictop-members-chosen" hidden>
			<strong aria-live="polite"></strong>
			<?php foreach ( $actions as $action ) : ?>
				<button type="button" class="button" data-fictop-several="<?php echo esc_attr( $action ); ?>" disabled><?php echo esc_html( self::get_action_texts()[ $action ][0] ); ?></button>
			<?php endforeach; ?>
			<button type="button" class="button-link fictop-members-several"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render what each role can do.
	 *
	 * @since 1.0.67
	 * @return void
	 */
	private static function render_help() {
		$roles = array(
			__( 'Reader', 'fictopolis' )        => __( 'Follows stories, rates them and comments.', 'fictopolis' ),
			__( 'Author', 'fictopolis' )        => __( 'Also publishes stories. Readers become authors by themselves when they publish the first one.', 'fictopolis' ),
			__( 'Moderator', 'fictopolis' )     => __( 'Also edits the stories of others, sees reports and suspends people.', 'fictopolis' ),
			__( 'Administrator', 'fictopolis' ) => __( 'Also changes the settings of Fictopolis.', 'fictopolis' ),
			_x( 'Suspended', 'member', 'fictopolis' ) => __( 'Can log in, but not publish. The stories are hidden.', 'fictopolis' ),
		);
		?>
		<details class="fictop-panel">
			<summary class="fictop-panel-title"><h2><?php esc_html_e( 'What can each one do?', 'fictopolis' ); ?></h2></summary>
			<?php foreach ( $roles as $role => $text ) : ?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( $role ); ?></strong>
						<p><?php echo esc_html( $text ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
		</details>
		<?php
	}

	/**
	 * Get the person of an AJAX request, if the current user can do the action.
	 *
	 * @since 1.0.67
	 * @param string $action Key of get_action_texts().
	 * @return WP_User
	 */
	private static function get_target( $action ) {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;

		if ( ! check_ajax_referer( 'fictop_user_action_' . $user_id, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( $action, self::get_actions( $user ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		return $user;
	}

	/**
	 * AJAX handler to suspend a person
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_ban_user() {
		$user = self::get_target( 'ban' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in get_target().
		$reason = isset( $_POST['suspension_reason'] ) ? sanitize_text_field( wp_unslash( $_POST['suspension_reason'] ) ) : '';
		$text   = isset( $_POST['suspension_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['suspension_reason_text'] ) ) : '';
		// phpcs:enable

		self::ban_user( $user, $reason, $text );

		wp_send_json_success( array( 'message' => __( 'User banned successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to lift a suspension
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_unban_user() {
		self::unban_user( self::get_target( 'unban' ) );

		wp_send_json_success( array( 'message' => __( 'User unbanned successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to give or take away the Moderator and Admin roles
	 *
	 * @since 1.0.67
	 * @return void
	 */
	public static function ajax_change_role() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in get_target().
		$change = isset( $_POST['change'] ) ? sanitize_key( wp_unslash( $_POST['change'] ) ) : '';
		$change = in_array( $change, array( 'moderator', 'admin', 'remove' ), true ) ? $change : '';
		$user   = self::get_target( $change );
		$role   = 'remove' === $change ? self::get_role_by_stories( $user->ID ) : "fictopolis_$change";

		// The roles of the site and of other plugins stay.
		foreach ( array( 'fictopolis_admin', 'fictopolis_moderator', 'fictopolis_author', 'fictopolis_reader' ) as $old_role ) {
			if ( in_array( $old_role, $user->roles, true ) ) {
				$user->remove_role( $old_role );
			}
		}
		$user->add_role( $role );

		do_action( 'fictop_user_role_changed', $user->ID, $role, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'The role was changed.', 'fictopolis' ) ) );
	}
}
