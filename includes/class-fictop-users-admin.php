<?php
/**
 * Users Management Admin Interface - WP_List_Table Implementation
 *
 * Provides a comprehensive admin UI for managing fanfiction users with advanced
 * features including role management, banning, promoting, demoting, and filtering.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load WP_List_Table if not loaded
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Fictop_Users_List_Table
 *
 * Extends WP_List_Table to display and manage fanfiction users.
 *
 * @since 1.0.0
 */
class Fictop_Users_List_Table extends WP_List_Table {

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'user',
				'plural'   => 'users',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Get a list of columns
	 *
	 * @since 1.0.0
	 * @return array Column names and labels
	 */
	public function get_columns() {
		return array(
			'cb'            => '<input type="checkbox" />',
			'username'      => __( 'Username', 'fictopolis' ),
			'display_name'  => __( 'Display Name', 'fictopolis' ),
			'email'         => __( 'Email', 'fictopolis' ),
			'role'          => __( 'Role', 'fictopolis' ),
			'story_count'   => __( 'Story Count', 'fictopolis' ),
			'registered'    => __( 'Registration Date', 'fictopolis' ),
			'last_login'    => __( 'Last Login', 'fictopolis' ),
			'actions'       => __( 'Actions', 'fictopolis' ),
		);
	}

	/**
	 * Get sortable columns
	 *
	 * @since 1.0.0
	 * @return array Sortable columns
	 */
	protected function get_sortable_columns() {
		return array(
			'username'      => array( 'user_login', false ),
			'display_name'  => array( 'display_name', false ),
			'role'          => array( 'role', false ),
			'story_count'   => array( 'story_count', false ),
			'registered'    => array( 'user_registered', true ), // Default sort
			'last_login'    => array( 'last_login', false ),
		);
	}

	/**
	 * Get bulk actions
	 *
	 * @since 1.0.0
	 * @return array Bulk actions
	 */
	protected function get_bulk_actions() {
		return array(
			'ban'                => __( 'Ban Selected Users', 'fictopolis' ),
			'unban'              => __( 'Unban Selected Users', 'fictopolis' ),
			'remove_fictop_roles' => __( 'Remove Fanfiction Roles', 'fictopolis' ),
		);
	}

	/**
	 * Render checkbox column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Checkbox HTML
	 */
	protected function column_cb( $item ) {
		// Prevent current user from being selectable
		if ( $item->ID === get_current_user_id() ) {
			return '';
		}

		return sprintf(
			'<input type="checkbox" name="user[]" value="%d" />',
			absint( $item->ID )
		);
	}

	/**
	 * Render username column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Username HTML with link
	 */
	protected function column_username( $item ) {
		$edit_url = get_edit_user_link( $item->ID );

		return sprintf(
			'<strong><a href="%s">%s</a></strong>',
			esc_url( $edit_url ),
			esc_html( $item->user_login )
		);
	}

	/**
	 * Render display name column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Display name HTML
	 */
	protected function column_display_name( $item ) {
		return esc_html( $item->display_name );
	}

	/**
	 * Render email column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Email HTML
	 */
	protected function column_email( $item ) {
		return sprintf(
			'<a href="mailto:%s">%s</a>',
			esc_attr( $item->user_email ),
			esc_html( $item->user_email )
		);
	}

	/**
	 * Render role column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Role badge HTML
	 */
	protected function column_role( $item ) {
		$roles = $item->roles;

		if ( empty( $roles ) ) {
			return '&mdash;';
		}

		// Roles to display (fanfiction custom roles + WordPress administrator)
		$displayable_roles = array(
			'fictopolis_admin',
			'fictopolis_moderator',
			'fictopolis_author',
			'fictopolis_reader',
			'fictopolis_banned_user',
			'administrator',
		);

		// Filter roles to only show fanfiction roles + WordPress administrator
		$filtered_roles = array_intersect( $roles, $displayable_roles );

		if ( empty( $filtered_roles ) ) {
			return '&mdash;';
		}

		// Map role slugs to pretty names
		$role_names = array(
			'fictopolis_admin'       => __( 'Administrator', 'fictopolis' ),
			'fictopolis_moderator'   => __( 'Moderator', 'fictopolis' ),
			'fictopolis_author'      => __( 'Author', 'fictopolis' ),
			'fictopolis_reader'      => __( 'Reader', 'fictopolis' ),
			'fictopolis_banned_user' => __( 'Banned', 'fictopolis' ),
			'administrator'          => __( 'WordPress Administrator', 'fictopolis' ),
		);

		// Convert roles to pretty names
		$pretty_roles = array();
		foreach ( $filtered_roles as $role ) {
			$pretty_roles[] = isset( $role_names[ $role ] ) ? $role_names[ $role ] : $role;
		}

		$role_display = implode( ', ', $pretty_roles );

		return sprintf(
			'<span class="fictop-badge is-info" data-badge-type="status" data-badge-scope="user-role">%s</span>',
			esc_html( $role_display )
		);
	}

	/**
	 * Render story count column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Story count HTML
	 */
	protected function column_story_count( $item ) {
		$count = $this->get_published_story_count( $item->ID );

		if ( $count > 0 ) {
			$stories_url = add_query_arg(
				array(
					'post_type' => 'fictopolis_story',
					'author'    => $item->ID,
				),
				admin_url( 'edit.php' )
			);

			return sprintf(
				'<a href="%s">%d</a>',
				esc_url( $stories_url ),
				absint( $count )
			);
		}

		return '0';
	}

	/**
	 * Render registration date column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Registration date HTML
	 */
	protected function column_registered( $item ) {
		$date = strtotime( $item->user_registered );
		$time_diff = human_time_diff( $date, current_time( 'timestamp' ) );

		return sprintf(
			'<abbr title="%s">%s</abbr>',
			esc_attr( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date ) ),
			/* translators: %s: time difference, such as "2 hours" */
			esc_html( sprintf( __( '%s ago', 'fictopolis' ), $time_diff ) )
		);
	}

	/**
	 * Render last login column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Last login HTML
	 */
	protected function column_last_login( $item ) {
		$last_login = $this->get_user_last_login( $item->ID );

		if ( ! $last_login ) {
			return '&mdash;';
		}

		$time_diff = human_time_diff( $last_login, current_time( 'timestamp' ) );

		return sprintf(
			'<abbr title="%s">%s</abbr>',
			esc_attr( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last_login ) ),
			/* translators: %s: time difference, such as "2 hours" */
			esc_html( sprintf( __( '%s ago', 'fictopolis' ), $time_diff ) )
		);
	}

	/**
	 * Render actions column
	 *
	 * @since 1.0.0
	 * @param WP_User $item User object
	 * @return string Actions dropdown HTML
	 */
	protected function column_actions( $item ) {
		$nonce = wp_create_nonce( 'fictop_user_action_' . $item->ID );
		$roles = $item->roles;
		$is_banned = in_array( 'fictopolis_banned_user', $roles, true );
		$is_author = in_array( 'fictopolis_author', $roles, true );

		$effective_target_roles = (array) $roles;
		if ( $is_banned ) {
			$original_role = get_user_meta( $item->ID, 'fictop_original_role', true );
			if ( is_array( $original_role ) ) {
				$effective_target_roles = array_merge( $effective_target_roles, $original_role );
			} elseif ( is_string( $original_role ) && '' !== $original_role ) {
				$effective_target_roles[] = $original_role;
			}
		}

		$is_wp_admin = in_array( 'administrator', $effective_target_roles, true );
		$is_fictop_admin = in_array( 'fictopolis_admin', $effective_target_roles, true );
		$is_moderator = in_array( 'fictopolis_moderator', $effective_target_roles, true );

		// Prevent actions on current user or super admins
		if ( $item->ID === get_current_user_id() || ( is_multisite() && is_super_admin( $item->ID ) ) ) {
			return '&mdash;';
		}

		// Check current user's permissions
		$current_user_is_wp_admin = current_user_can( 'manage_options' );
		$current_user_is_fictop_admin = in_array( 'fictopolis_admin', wp_get_current_user()->roles, true );
		$current_user_can_promote_admin = current_user_can( 'manage_options' ) || current_user_can( 'manage_fictopolis_settings' );

		// Determine if current user can take actions on target user
		$can_ban_target = true;
		$can_demote_target = true;

		// Only WordPress admins can ban/demote WordPress administrators.
		if ( $is_wp_admin && ! $current_user_is_wp_admin ) {
			$can_ban_target = false;
			$can_demote_target = false;
		}

		// Only WordPress admins can ban/demote fictopolis_admins
		if ( $is_fictop_admin && ! $current_user_is_wp_admin ) {
			$can_ban_target = false;
			$can_demote_target = false;
		}

		// Only fictopolis_admins or WordPress admins can ban/demote moderators
		if ( $is_moderator && ! $current_user_is_fictop_admin && ! $current_user_is_wp_admin ) {
			$can_ban_target = false;
			$can_demote_target = false;
		}

		ob_start();
		?>
		<div class="fictop-actions-dropdown">
			<button type="button" class="button button-small fictop-actions-toggle" data-user-id="<?php echo absint( $item->ID ); ?>">
				<?php esc_html_e( 'Actions', 'fictopolis' ); ?> <span class="dashicons dashicons-arrow-down-alt2"></span>
			</button>
			<ul class="fictop-actions-menu" style="display: none;">
				<?php if ( $is_banned ) : ?>
					<?php if ( $can_ban_target ) : ?>
						<li>
							<a href="#" class="fictop-action-unban" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
								<span class="dashicons dashicons-unlock"></span> <?php esc_html_e( 'Unban User', 'fictopolis' ); ?>
							</a>
						</li>
					<?php endif; ?>
				<?php else : ?>
					<?php if ( $can_ban_target ) : ?>
						<li>
							<a href="#" class="fictop-action-ban" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
								<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Ban User', 'fictopolis' ); ?>
							</a>
						</li>
					<?php endif; ?>
					<?php if ( $is_fictop_admin && $can_demote_target && $current_user_is_wp_admin ) : ?>
						<li>
							<a href="#" class="fictop-action-remove-admin" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
								<span class="dashicons dashicons-arrow-down"></span> <?php esc_html_e( 'Remove Administrator Role', 'fictopolis' ); ?>
							</a>
						</li>
					<?php endif; ?>
					<?php if ( $is_moderator && $can_demote_target ) : ?>
						<li>
							<a href="#" class="fictop-action-remove-moderator" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
								<span class="dashicons dashicons-arrow-down"></span> <?php esc_html_e( 'Remove Moderator Role', 'fictopolis' ); ?>
							</a>
						</li>
						<?php if ( $current_user_can_promote_admin ) : ?>
							<li>
								<a href="#" class="fictop-action-promote" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-target="fictopolis_admin">
									<span class="dashicons dashicons-arrow-up"></span> <?php esc_html_e( 'Promote to Administrator', 'fictopolis' ); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( $is_author ) : ?>
						<?php if ( $current_user_is_fictop_admin || $current_user_is_wp_admin ) : ?>
							<li>
								<a href="#" class="fictop-action-promote" data-user-id="<?php echo absint( $item->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-target="fictopolis_moderator">
									<span class="dashicons dashicons-arrow-up"></span> <?php esc_html_e( 'Promote to Moderator', 'fictopolis' ); ?>
								</a>
							</li>
						<?php endif; ?>
					<?php endif; ?>
				<?php endif; ?>
			</ul>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Default column output
	 *
	 * @since 1.0.0
	 * @param WP_User $item        User object
	 * @param string  $column_name Column name
	 * @return string Column content
	 */
	protected function column_default( $item, $column_name ) {
		return '';
	}

	/**
	 * Prepare items for display
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		// Register columns
		$columns               = $this->get_columns();
		$hidden                = array();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $columns, $hidden, $sortable );

		// Get filter parameters
		$role_filter       = isset( $_GET['role_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['role_filter'] ) ) : '';
		$story_count_filter = isset( $_GET['story_count_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['story_count_filter'] ) ) : '';
		$date_from         = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to           = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$search            = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		// Get sorting parameters
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'user_registered';
		$order   = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'DESC';

		// Items per page
		$per_page = 20;
		$paged    = $this->get_pagenum();
		$offset   = ( $paged - 1 ) * $per_page;

		// Build filters array
		$filters = array(
			'role'        => $role_filter,
			'story_count' => $story_count_filter,
			'date_from'   => $date_from,
			'date_to'     => $date_to,
			'search'      => $search,
		);

		// Get users
		$result = $this->get_users( $offset, $per_page, $filters, $orderby, $order );

		// Set items
		$this->items = $result['users'];

		// Set pagination
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => ceil( $result['total'] / $per_page ),
			)
		);
	}

	/**
	 * Get users with filters
	 *
	 * @since 1.0.0
	 * @param int    $offset  Offset for pagination
	 * @param int    $per_page Items per page
	 * @param array  $filters  Filter parameters
	 * @param string $orderby  Order by column
	 * @param string $order    Order direction (ASC/DESC)
	 * @return array Array with 'users' and 'total'
	 */
	protected function get_users( $offset, $per_page, $filters, $orderby, $order ) {
		global $wpdb;

		// Build WP_User_Query args
		$args = array(
			'number'  => $per_page,
			'offset'  => $offset,
			'orderby' => 'registered',
			'order'   => $order,
		);

		// Filter for fanfiction users - include users with ANY of these fanfiction roles or WordPress admin
		$args['role__in'] = array( 'fictopolis_author', 'fictopolis_reader', 'fictopolis_moderator', 'fictopolis_admin', 'fictopolis_banned_user', 'administrator' );

		// Additional role filter (if user selects a specific role)
		if ( ! empty( $filters['role'] ) ) {
			$args['role'] = $filters['role'];
			// Remove the role__in when a specific role is selected
			unset( $args['role__in'] );
		}

		// Search filter
		if ( ! empty( $filters['search'] ) ) {
			$args['search']         = '*' . $filters['search'] . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		// Date range filter
		if ( ! empty( $filters['date_from'] ) || ! empty( $filters['date_to'] ) ) {
			$args['date_query'] = array();

			if ( ! empty( $filters['date_from'] ) ) {
				$args['date_query']['after'] = $filters['date_from'];
			}

			if ( ! empty( $filters['date_to'] ) ) {
				$args['date_query']['before'] = $filters['date_to'];
			}

			$args['date_query']['inclusive'] = true;
		}

		// Handle sorting
		switch ( $orderby ) {
			case 'user_login':
				$args['orderby'] = 'login';
				break;
			case 'display_name':
				$args['orderby'] = 'display_name';
				break;
			case 'user_registered':
				$args['orderby'] = 'registered';
				break;
			case 'last_login':
				$args['orderby'] = 'meta_value_num';
				$args['meta_key'] = 'fictop_last_login';
				break;
			case 'story_count':
				// Custom sorting handled after query
				$args['orderby'] = 'ID';
				break;
			default:
				$args['orderby'] = 'registered';
				break;
		}

		// Execute query
		$user_query = new WP_User_Query( $args );
		$users = $user_query->get_results();

		// Filter out users who don't actually have fanfiction roles (cleanup for orphaned users)
		$fictop_roles = array( 'fictopolis_author', 'fictopolis_reader', 'fictopolis_moderator', 'fictopolis_admin', 'fictopolis_banned_user' );
		$users = array_filter(
			$users,
			function( $user ) use ( $fictop_roles ) {
				// Administrator can be shown without fanfiction roles
				if ( in_array( 'administrator', $user->roles, true ) ) {
					return true;
				}
				// Otherwise, user must have at least one fanfiction role
				foreach ( $fictop_roles as $fictop_role ) {
					if ( in_array( $fictop_role, $user->roles, true ) ) {
						return true;
					}
				}
				return false;
			}
		);

		// Apply story count filter
		if ( ! empty( $filters['story_count'] ) ) {
			$users = array_filter(
				$users,
				function( $user ) use ( $filters ) {
					$count = $this->get_published_story_count( $user->ID );
					switch ( $filters['story_count'] ) {
						case '0':
							return 0 === $count;
						case '1-5':
							return $count >= 1 && $count <= 5;
						case '6-10':
							return $count >= 6 && $count <= 10;
						case '11+':
							return $count >= 11;
						default:
							return true;
					}
				}
			);
		}

		// Custom sorting for story count
		if ( 'story_count' === $orderby ) {
			usort(
				$users,
				function( $a, $b ) use ( $order ) {
					$count_a = $this->get_published_story_count( $a->ID );
					$count_b = $this->get_published_story_count( $b->ID );

					if ( 'ASC' === $order ) {
						return $count_a - $count_b;
					} else {
						return $count_b - $count_a;
					}
				}
			);
		}

		return array(
			'users' => $users,
			'total' => $user_query->get_total(),
		);
	}

	/**
	 * Get published story count for a user
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID
	 * @return int Story count
	 */
	protected function get_published_story_count( $user_id ) {
		// Check cache first
		$cache_key = 'fictop_user_story_count_' . $user_id;
		$count = wp_cache_get( $cache_key, 'fictop_users' );

		if ( false === $count ) {
			$count = count_user_posts( $user_id, 'fictopolis_story', true );
			wp_cache_set( $cache_key, $count, 'fictop_users', HOUR_IN_SECONDS );
		}

		return (int) $count;
	}

	/**
	 * Get user last login timestamp
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID
	 * @return int|false Last login timestamp or false
	 */
	protected function get_user_last_login( $user_id ) {
		$last_login = get_user_meta( $user_id, 'fictop_last_login', true );

		if ( $last_login ) {
			return (int) $last_login;
		}

		// Fallback to last activity (comment or post modification)
		global $wpdb;

		$last_activity = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT UNIX_TIMESTAMP(MAX(post_modified))
				FROM {$wpdb->posts}
				WHERE post_author = %d
				AND post_type IN ('fictopolis_story', 'fictopolis_chapter')",
				$user_id
			)
		);

		return $last_activity ? (int) $last_activity : false;
	}

	/**
	 * Display extra table navigation
	 *
	 * @since 1.0.0
	 * @param string $which Top or bottom
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$role_filter        = isset( $_GET['role_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['role_filter'] ) ) : '';
		$story_count_filter = isset( $_GET['story_count_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['story_count_filter'] ) ) : '';
		$date_from          = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to            = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		?>
		<div class="alignleft actions">
			<!-- Role filter -->
			<select name="role_filter" id="role-filter">
				<option value=""><?php esc_html_e( 'All Roles', 'fictopolis' ); ?></option>
				<option value="subscriber" <?php selected( $role_filter, 'subscriber' ); ?>><?php esc_html_e( 'Reader', 'fictopolis' ); ?></option>
				<option value="fictopolis_author" <?php selected( $role_filter, 'fictopolis_author' ); ?>><?php esc_html_e( 'Author', 'fictopolis' ); ?></option>
				<option value="fictopolis_moderator" <?php selected( $role_filter, 'fictopolis_moderator' ); ?>><?php esc_html_e( 'Moderator', 'fictopolis' ); ?></option>
				<option value="administrator" <?php selected( $role_filter, 'administrator' ); ?>><?php esc_html_e( 'Admin', 'fictopolis' ); ?></option>
				<option value="fictopolis_banned_user" <?php selected( $role_filter, 'fictopolis_banned_user' ); ?>><?php esc_html_e( 'Banned', 'fictopolis' ); ?></option>
			</select>

			<!-- Story count filter -->
			<select name="story_count_filter" id="story-count-filter">
				<option value=""><?php esc_html_e( 'All Story Counts', 'fictopolis' ); ?></option>
				<option value="0" <?php selected( $story_count_filter, '0' ); ?>><?php esc_html_e( '0 Stories', 'fictopolis' ); ?></option>
				<option value="1-5" <?php selected( $story_count_filter, '1-5' ); ?>><?php esc_html_e( '1-5 Stories', 'fictopolis' ); ?></option>
				<option value="6-10" <?php selected( $story_count_filter, '6-10' ); ?>><?php esc_html_e( '6-10 Stories', 'fictopolis' ); ?></option>
				<option value="11+" <?php selected( $story_count_filter, '11+' ); ?>><?php esc_html_e( '11+ Stories', 'fictopolis' ); ?></option>
			</select>

			<!-- Date range filter -->
			<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" placeholder="<?php esc_attr_e( 'From Date', 'fictopolis' ); ?>" />
			<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" placeholder="<?php esc_attr_e( 'To Date', 'fictopolis' ); ?>" />

			<?php submit_button( __( 'Filter', 'fictopolis' ), 'button', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * Message to display when no items found
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No users found.', 'fictopolis' );
	}
}

/**
 * Class Fictop_Users_Admin
 *
 * Manages the users administration interface and actions.
 *
 * @since 1.0.0
 */
class Fictop_Users_Admin {

	/**
	 * Get hierarchy rank for a role.
	 *
	 * @since 1.0.0
	 * @param string $role Role slug.
	 * @return int
	 */
	private static function get_role_rank( $role ) {
		$ranks = array(
			'administrator'        => 300,
			'fictopolis_admin'     => 200,
			'fictopolis_moderator' => 100,
			'fictopolis_author'    => 20,
			'fictopolis_reader'    => 10,
			'fictopolis_banned_user' => 0,
		);

		return isset( $ranks[ $role ] ) ? (int) $ranks[ $role ] : -1;
	}

	/**
	 * Get highest ranked role from a role list.
	 *
	 * @since 1.0.0
	 * @param array $roles Role slugs.
	 * @return string
	 */
	private static function get_highest_ranked_role( $roles ) {
		if ( ! is_array( $roles ) || empty( $roles ) ) {
			return '';
		}

		$highest_role = '';
		$highest_rank = -1;

		foreach ( $roles as $role ) {
			$rank = self::get_role_rank( $role );
			if ( $rank > $highest_rank ) {
				$highest_rank = $rank;
				$highest_role = $role;
			}
		}

		if ( '' === $highest_role && ! empty( $roles[0] ) ) {
			return sanitize_key( $roles[0] );
		}

		return $highest_role;
	}

	/**
	 * Get effective hierarchy rank for a user.
	 *
	 * For banned users, original role is considered so rank checks are still enforced.
	 *
	 * @since 1.0.0
	 * @param WP_User $user User object.
	 * @return int
	 */
	private static function get_user_effective_rank( $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return -1;
		}

		$highest_role = self::get_highest_ranked_role( (array) $user->roles );
		$rank = self::get_role_rank( $highest_role );

		if ( in_array( 'fictopolis_banned_user', (array) $user->roles, true ) ) {
			$original_role = get_user_meta( $user->ID, 'fictop_original_role', true );
			if ( is_array( $original_role ) ) {
				$original_role = self::get_highest_ranked_role( $original_role );
			}

			if ( is_string( $original_role ) && '' !== $original_role ) {
				$rank = max( $rank, self::get_role_rank( $original_role ) );
			}
		}

		return $rank;
	}

	/**
	 * Check if current user can change target user's status.
	 *
	 * @since 1.0.0
	 * @param WP_User $target_user Target user.
	 * @return bool
	 */
	private static function can_current_user_change_target_status( $target_user ) {
		if ( ! ( $target_user instanceof WP_User ) ) {
			return false;
		}

		$current_user = wp_get_current_user();
		if ( ! ( $current_user instanceof WP_User ) ) {
			return false;
		}

		// Banned users cannot perform moderation/admin actions, regardless of past role.
		if ( in_array( 'fictopolis_banned_user', (array) $current_user->roles, true ) ) {
			return false;
		}

		return self::get_user_effective_rank( $current_user ) > self::get_user_effective_rank( $target_user );
	}

	/**
	 * Get role value stored before banning a user.
	 *
	 * @since 1.0.0
	 * @param WP_User $user User object.
	 * @return string
	 */
	private static function get_role_to_store_before_ban( $user ) {
		if ( ! ( $user instanceof WP_User ) ) {
			return '';
		}

		$role = self::get_highest_ranked_role( (array) $user->roles );
		if ( '' !== $role ) {
			return $role;
		}

		$roles = (array) $user->roles;
		return ! empty( $roles[0] ) ? sanitize_key( $roles[0] ) : '';
	}

	/**
	 * Determine role to restore during unban.
	 *
	 * @since 1.0.0
	 * @param int          $user_id User ID.
	 * @param string|array $original_role Original role value.
	 * @return string
	 */
	private static function get_role_to_restore_after_unban( $user_id, $original_role ) {
		if ( is_array( $original_role ) ) {
			$original_role = self::get_highest_ranked_role( $original_role );
		}

		$original_role = is_string( $original_role ) ? sanitize_key( $original_role ) : '';
		if ( in_array( $original_role, array( 'administrator', 'fictopolis_admin', 'fictopolis_moderator' ), true ) ) {
			return $original_role;
		}

		$story_count = count_user_posts( $user_id, 'fictopolis_story', true );
		return ( $story_count > 0 ) ? 'fictopolis_author' : 'fictopolis_reader';
	}

	/**
	 * Initialize the users admin class
	 *
	 * Sets up WordPress hooks for user management.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// AJAX handlers
		add_action( 'wp_ajax_fictop_ban_user', array( __CLASS__, 'ajax_ban_user' ) );
		add_action( 'wp_ajax_fictop_unban_user', array( __CLASS__, 'ajax_unban_user' ) );
		add_action( 'wp_ajax_fictop_promote_user', array( __CLASS__, 'ajax_promote_user' ) );
		add_action( 'wp_ajax_fictop_promote_global_user', array( __CLASS__, 'ajax_promote_global_user' ) );
		add_action( 'wp_ajax_fictop_remove_moderator_role', array( __CLASS__, 'ajax_remove_moderator_role' ) );
		add_action( 'wp_ajax_fictop_remove_admin_role', array( __CLASS__, 'ajax_remove_admin_role' ) );

		// Bulk actions
		add_action( 'admin_init', array( __CLASS__, 'process_bulk_actions' ) );

		// Remove legacy duplicate demotion cron from older versions.
		if ( wp_next_scheduled( 'fictop_daily_user_role_check' ) ) {
			wp_clear_scheduled_hook( 'fictop_daily_user_role_check' );
		}
	}

	/**
	 * Render users management page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		// Check user capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Get current tab
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'fictopolis-users';
		$allowed_tabs = array( 'fictopolis-users', 'global-users' );
		$active_tab = in_array( $active_tab, $allowed_tabs, true ) ? $active_tab : 'fictopolis-users';

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php self::display_notices(); ?>

			<!-- Tab Navigation -->
			<nav class="nav-tab-wrapper">
				<a href="?page=fictopolis-users&tab=fictopolis-users" class="nav-tab <?php echo 'fictopolis-users' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Fanfiction Users', 'fictopolis' ); ?>
				</a>
				<a href="?page=fictopolis-users&tab=global-users" class="nav-tab <?php echo 'global-users' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Global Users', 'fictopolis' ); ?>
				</a>
			</nav>

			<!-- Fanfiction Users Tab -->
			<?php if ( 'fictopolis-users' === $active_tab ) : ?>
				<div class="tab-content">
					<p><?php esc_html_e( 'Manage fanfiction users: authors, readers, moderators. You can ban, promote, or demote users.', 'fictopolis' ); ?></p>

					<?php
					// Create table instance for fanfiction users
					$table = new Fictop_Users_List_Table();
					$table->prepare_items();
					?>

					<form method="get" action="">
						<input type="hidden" name="page" value="<?php echo esc_attr( isset( $_REQUEST['page'] ) ? sanitize_key( wp_unslash( $_REQUEST['page'] ) ) : '' ); ?>" />
						<input type="hidden" name="tab" value="fictopolis-users" />
						<?php
						$table->search_box( __( 'Search Users', 'fictopolis' ), 'user' );
						$table->display();
						?>
					</form>

					<!-- User Management Guidelines -->
					<div class="notice notice-info inline">
						<h3><?php esc_html_e( 'User Roles', 'fictopolis' ); ?></h3>
						<ul>
							<li><strong><?php esc_html_e( 'Reader:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Default role for registered users. Can follow stories, rate chapters, comment, and manage their profile.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Author:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Automatically assigned when a user makes their first story visible (cannot be manually promoted). Can create, edit, and delete their own stories and chapters. Inherits all Reader permissions.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Moderator:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Can edit any story, access the moderation queue, suspend users, and manage the platform user list. Inherits all Author and Reader permissions.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Administrator:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Full access to plugin settings, custom taxonomies, notification templates, URL configuration, and custom CSS. Inherits all Moderator permissions.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Banned:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Suspended users can log in but cannot create/edit content. Their stories are marked as blocked and hidden from public view. A notice displays "Your account has been suspended."', 'fictopolis' ); ?></li>
						</ul>
						<h3><?php esc_html_e( 'User Management Guidelines', 'fictopolis' ); ?></h3>
						<ul>
							<li><strong><?php esc_html_e( 'Ban:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Banned users can still log in but cannot create/edit content. Their stories are marked as blocked and hidden from public view. Fanfiction admins cannot ban other admins; moderators cannot ban other moderators.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Unban:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Restores user role based on visible story count. Users with stories become Authors; users without stories become Readers.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Promote:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Reader → Author promotion is automatic when a user makes their first story visible. Only administrators can promote users to Moderator or Administrator roles.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Remove Role:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Remove Administrator or Moderator roles. Only WordPress administrators can remove Administrator roles. Only administrators can remove Moderator roles.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Auto-Demotion:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Authors with 0 visible stories are automatically demoted to Reader role daily via WP-Cron.', 'fictopolis' ); ?></li>
							<li><strong><?php esc_html_e( 'Content Preservation:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Banning preserves all user content - it just hides stories from public view. Stories remain in the database.', 'fictopolis' ); ?></li>
						</ul>
					</div>
				</div>
			<?php endif; ?>

			<!-- Global Users Tab -->
			<?php if ( 'global-users' === $active_tab ) : ?>
				<div class="tab-content">
					<p><?php esc_html_e( 'Search and manage WordPress users without fanfiction roles. Promote users to moderator or admin roles for fanfiction management.', 'fictopolis' ); ?></p>

					<?php self::render_global_users_table(); ?>
				</div>
			<?php endif; ?>

		</div>
		<?php
		fictop_enqueue_script( 'admin/users', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Render global users table
	 *
	 * Displays all WordPress users with at least one WordPress role, regardless of fanfiction roles.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_global_users_table() {
		global $wpdb;

		// Get search term
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		// Roles to exclude from global users table
		// Only exclude fictopolis_author and fictopolis_banned_user
		// Keep moderators and admins visible so they can be managed here too
		$exclude_roles = array( 'fictopolis_author', 'fictopolis_banned_user' );

		// Query all users
		$args = array(
			'number'   => 999,
			'offset'   => 0,
			'search'   => $search ? '*' . $search . '*' : '',
			'orderby'  => 'user_login',
			'order'    => 'ASC',
		);

		$users = get_users( $args );

		// Filter to only show users with at least one WordPress role
		// Include any user with a WordPress role, even if they have fanfiction roles
		// Exclude users with no WordPress roles (i.e., only fanfiction roles or no roles)
		$wordpress_roles = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
		$global_users = array();
		foreach ( $users as $user ) {
			$has_wp_role = false;
			foreach ( $wordpress_roles as $wp_role ) {
				if ( in_array( $wp_role, $user->roles, true ) ) {
					$has_wp_role = true;
					break;
				}
			}
			if ( $has_wp_role ) {
				$global_users[] = $user;
			}
		}

		?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Username', 'fictopolis' ); ?></th>
					<th><?php esc_html_e( 'Display Name', 'fictopolis' ); ?></th>
					<th><?php esc_html_e( 'Email', 'fictopolis' ); ?></th>
					<th><?php esc_html_e( 'Current Roles', 'fictopolis' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! empty( $global_users ) ) : ?>
					<?php foreach ( $global_users as $user ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $user->user_login ); ?></strong></td>
							<td><?php echo esc_html( $user->display_name ); ?></td>
							<td><a href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a></td>
							<td>
								<?php
								$roles = $user->roles;
								if ( empty( $roles ) ) {
									esc_html_e( 'No roles', 'fictopolis' );
								} else {
									echo esc_html( implode( ', ', $roles ) );
								}
								?>
							</td>
							<td>
								<button type="button" class="button button-small fictop-promote-global" data-user-id="<?php echo esc_attr( $user->ID ); ?>" data-role="fictopolis_moderator" data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_promote_' . $user->ID ) ); ?>">
									<?php esc_html_e( 'Moderator', 'fictopolis' ); ?>
								</button>
								<button type="button" class="button button-small fictop-promote-global" data-user-id="<?php echo esc_attr( $user->ID ); ?>" data-role="fictopolis_admin" data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_promote_' . $user->ID ) ); ?>">
									<?php esc_html_e( 'Admin', 'fictopolis' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="5">
							<?php esc_html_e( 'No users found without fanfiction roles.', 'fictopolis' ); ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- Search Form -->
		<form method="get" action="" style="margin-top: 20px;">
			<input type="hidden" name="page" value="fictopolis-users" />
			<input type="hidden" name="tab" value="global-users" />
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search users...', 'fictopolis' ); ?>" />
			<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'fictopolis' ); ?>" />
		</form>
		<?php
	}

	/**
	 * AJAX handler to ban a user
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_ban_user() {
		// Get user ID
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$suspension_reason = isset( $_POST['suspension_reason'] ) ? sanitize_text_field( wp_unslash( $_POST['suspension_reason'] ) ) : '';
		$suspension_reason_text = isset( $_POST['suspension_reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['suspension_reason_text'] ) ) : '';

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_user_action_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		// Prevent banning current user or super admin
		if ( $user_id === get_current_user_id() || ( is_multisite() && is_super_admin( $user_id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Cannot ban this user.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Store original role
		$original_role = self::get_role_to_store_before_ban( $user );
		if ( '' !== $original_role ) {
			update_user_meta( $user_id, 'fictop_original_role', $original_role );
		}

		// Change to banned role
		$user->set_role( 'fictopolis_banned_user' );

		// Track ban metadata
		update_user_meta( $user_id, 'fictop_banned', '1' );
		update_user_meta( $user_id, 'fictop_banned_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_banned_at', current_time( 'mysql' ) );

		$valid_reasons = function_exists( 'fictop_get_suspension_reason_labels' ) ? array_keys( fictop_get_suspension_reason_labels() ) : array();
		if ( $suspension_reason && in_array( $suspension_reason, $valid_reasons, true ) ) {
			update_user_meta( $user_id, 'fictop_suspension_reason', $suspension_reason );
		} else {
			delete_user_meta( $user_id, 'fictop_suspension_reason' );
		}

		if ( '' !== $suspension_reason_text ) {
			update_user_meta( $user_id, 'fictop_suspension_reason_text', $suspension_reason_text );
		} else {
			delete_user_meta( $user_id, 'fictop_suspension_reason_text' );
		}

		// Fire action hook
		do_action( 'fictop_user_banned', $user_id, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'User banned successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to unban a user
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_unban_user() {
		// Get user ID
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_user_action_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		if ( ! in_array( 'fictopolis_banned_user', $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This user is not banned.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Determine role to restore
		$original_role = get_user_meta( $user_id, 'fictop_original_role', true );
		$restored_role = self::get_role_to_restore_after_unban( $user_id, $original_role );

		// Restore role
		$user->set_role( $restored_role );

		// Clean up ban metadata
		delete_user_meta( $user_id, 'fictop_banned' );
		delete_user_meta( $user_id, 'fictop_original_role' );
		update_user_meta( $user_id, 'fictop_unbanned_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_unbanned_at', current_time( 'mysql' ) );

		// Fire action hook
		do_action( 'fictop_user_unbanned', $user_id, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'User unbanned successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to promote a user
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_promote_user() {
		// Get user ID and target role
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$target_role = isset( $_POST['target_role'] ) ? sanitize_text_field( wp_unslash( $_POST['target_role'] ) ) : '';

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_user_action_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Validate target role.
		$allowed_roles = array( 'fictopolis_moderator', 'fictopolis_admin' );
		if ( ! in_array( $target_role, $allowed_roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target role.', 'fictopolis' ) ) );
		}

		// Permission check: only fictopolis_admins or WordPress admins can promote.
		if ( 'fictopolis_moderator' === $target_role ) {
			if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_fictopolis_settings' ) ) {
				wp_send_json_error( array( 'message' => __( 'Only administrators can promote users to moderator role.', 'fictopolis' ) ) );
			}
		}
		if ( 'fictopolis_admin' === $target_role ) {
			if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_fictopolis_settings' ) ) {
				wp_send_json_error( array( 'message' => __( 'Only administrators can promote users to administrator role.', 'fictopolis' ) ) );
			}
		}

		// Store previous role
		$previous_role = self::get_role_to_store_before_ban( $user );
		if ( '' !== $previous_role ) {
			update_user_meta( $user_id, 'fictop_previous_role', $previous_role );
		}

		// Set new role
		$user->set_role( $target_role );

		// Track promotion
		update_user_meta( $user_id, 'fictop_promoted_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_promoted_at', current_time( 'mysql' ) );
		update_user_meta( $user_id, 'fictop_promoted_to', $target_role );

		// Fire action hook
		do_action( 'fictop_user_promoted', $user_id, $target_role, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'User promoted successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to promote a global user to moderator
	 *
	 * Promotes a WordPress user without fanfiction roles to the fictopolis_moderator role.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_promote_global_user() {
		// Get user ID and target role
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$target_role = isset( $_POST['target_role'] ) ? sanitize_text_field( wp_unslash( $_POST['target_role'] ) ) : 'fictopolis_moderator';

		// Validate target role
		$allowed_roles = array( 'fictopolis_moderator', 'fictopolis_admin' );
		if ( ! in_array( $target_role, $allowed_roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid target role.', 'fictopolis' ) ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_promote_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities based on target role
		if ( 'fictopolis_admin' === $target_role ) {
			// Only WordPress admin or fictopolis_admin can promote to admin
			if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_fictopolis_settings' ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to promote to Admin.', 'fictopolis' ) ) );
			}
		} else {
			// Moderator can promote to moderator
			if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
			}
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Check if user already has the target role
		if ( in_array( $target_role, $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This user already has that role.', 'fictopolis' ) ) );
		}

		// Also reject if user has fictopolis_author or fictopolis_banned_user roles
		// as these users should not appear in the global users table
		if ( in_array( 'fictopolis_author', $user->roles, true ) || in_array( 'fictopolis_banned_user', $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This user cannot be promoted from the global users table.', 'fictopolis' ) ) );
		}

		// Store previous roles (for reference/audit trail)
		$previous_roles = $user->roles;
		if ( ! empty( $previous_roles ) ) {
			update_user_meta( $user_id, 'fictop_previous_roles', $previous_roles );
		}

		// Add the target fanfiction role (WordPress roles are kept as-is, plugin only cares about fanfiction roles)
		$user->add_role( $target_role );

		// Verify role was added by reloading user
		$user = get_userdata( $user_id );
		if ( ! in_array( $target_role, $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to add role. Role may not exist in the database.', 'fictopolis' ) ) );
		}

		// Track promotion
		update_user_meta( $user_id, 'fictop_promoted_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_promoted_at', current_time( 'mysql' ) );
		update_user_meta( $user_id, 'fictop_promoted_to', $target_role );

		// Fire action hook
		do_action( 'fictop_global_user_promoted', $user_id, $target_role, get_current_user_id() );

		// Generate success message with role name
		$role_label = ( 'fictopolis_admin' === $target_role ) ? __( 'Admin', 'fictopolis' ) : __( 'Moderator', 'fictopolis' );
		/* translators: %s: role name */
		$message = sprintf( __( 'User promoted to %s successfully.', 'fictopolis' ), $role_label );

		wp_send_json_success( array( 'message' => $message ) );
	}

	/**
	 * AJAX handler to remove moderator role
	 *
	 * Removes the fictopolis_moderator role from a user.
	 * If user has published stories, they become author. Otherwise, they become reader.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_remove_moderator_role() {
		// Get user ID
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_user_action_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Check if user has moderator role
		if ( ! in_array( 'fictopolis_moderator', $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This user does not have the moderator role.', 'fictopolis' ) ) );
		}

		// Permission check: only fictopolis_admins or WordPress admins can remove moderator role
		$is_wp_admin = current_user_can( 'manage_options' );
		$is_fictop_admin = in_array( 'fictopolis_admin', wp_get_current_user()->roles, true );

		if ( ! $is_fictop_admin && ! $is_wp_admin ) {
			wp_send_json_error( array( 'message' => __( 'Only administrators can remove moderator roles.', 'fictopolis' ) ) );
		}

		// Remove moderator role
		$user->remove_role( 'fictopolis_moderator' );

		// Determine new role
		// Check if user has published stories
		$story_count = count_user_posts( $user_id, 'fictopolis_story', true );

		if ( $story_count > 0 ) {
			// User has published stories, make them author if not already
			if ( ! in_array( 'fictopolis_author', $user->roles, true ) ) {
				$user->add_role( 'fictopolis_author' );
			}
		} else {
			// No published stories, check for WordPress roles
			$wp_roles = array_diff( $user->roles, array( 'fictopolis_author' ) );

			if ( empty( $wp_roles ) ) {
				// No WordPress roles, make them author
				$user->add_role( 'fictopolis_author' );
			}
			// If they have WordPress roles, they stay with those
		}

		// Track removal
		update_user_meta( $user_id, 'fictop_moderator_removed_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_moderator_removed_at', current_time( 'mysql' ) );

		// Fire action hook
		do_action( 'fictop_moderator_role_removed', $user_id, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'Moderator role removed successfully.', 'fictopolis' ) ) );
	}

	/**
	 * AJAX handler to remove admin role
	 *
	 * Removes the fictopolis_admin role from a user.
	 * If user has no previous WordPress role, they become moderator. Otherwise, they revert to previous role.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_remove_admin_role() {
		// Get user ID
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;

		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_user_action_' . $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Validate user
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		// Enforce hierarchy: cannot change status for equal/higher rank.
		if ( ! self::can_current_user_change_target_status( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change status for users with equal or higher rank.', 'fictopolis' ) ) );
		}

		// Check if user has admin role
		if ( ! in_array( 'fictopolis_admin', $user->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'This user does not have the admin role.', 'fictopolis' ) ) );
		}

		// Remove admin role
		$user->remove_role( 'fictopolis_admin' );

		// Check for previous WordPress role stored during promotion
		$previous_roles = get_user_meta( $user_id, 'fictop_previous_roles', true );

		if ( ! empty( $previous_roles ) && is_array( $previous_roles ) ) {
			// Restore previous WordPress roles
			foreach ( $previous_roles as $role ) {
				if ( ! in_array( $role, $user->roles, true ) ) {
					$user->add_role( $role );
				}
			}
			// Remove the stored previous roles
			delete_user_meta( $user_id, 'fictop_previous_roles' );
		} else {
			// No previous role stored, make them moderator if not already
			if ( ! in_array( 'fictopolis_moderator', $user->roles, true ) ) {
				$user->add_role( 'fictopolis_moderator' );
			}
		}

		// Track removal
		update_user_meta( $user_id, 'fictop_admin_removed_by', get_current_user_id() );
		update_user_meta( $user_id, 'fictop_admin_removed_at', current_time( 'mysql' ) );

		// Fire action hook
		do_action( 'fictop_admin_role_removed', $user_id, get_current_user_id() );

		wp_send_json_success( array( 'message' => __( 'Admin role removed successfully.', 'fictopolis' ) ) );
	}

	/**
	 * Process bulk actions
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function process_bulk_actions() {
		// Check if we're on the users page
		if ( ! isset( $_GET['page'] ) || 'fictopolis-users' !== $_GET['page'] ) {
			return;
		}

		// Check if action is set
		if ( ! isset( $_GET['action'] ) && ! isset( $_GET['action2'] ) ) {
			return;
		}

		$action = ! empty( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : sanitize_text_field( wp_unslash( $_GET['action2'] ) );

		// Verify nonce
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'bulk-users' ) ) {
			return;
		}

		// Check capabilities
		if ( ! current_user_can( 'moderate_fictopolis' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Get selected users
		$user_ids = isset( $_GET['user'] ) ? array_map( 'absint', $_GET['user'] ) : array();

		if ( empty( $user_ids ) ) {
			return;
		}

		switch ( $action ) {
			case 'ban':
				$banned_count = 0;
				foreach ( $user_ids as $user_id ) {
					$user = get_userdata( $user_id );
					if ( $user && $user_id !== get_current_user_id() ) {
						if ( ! self::can_current_user_change_target_status( $user ) ) {
							continue; // Skip this user
						}

						// Store original role
						$original_role = self::get_role_to_store_before_ban( $user );
						if ( '' !== $original_role ) {
							update_user_meta( $user_id, 'fictop_original_role', $original_role );
						}

						// Ban user
						$user->set_role( 'fictopolis_banned_user' );
						update_user_meta( $user_id, 'fictop_banned', '1' );
						update_user_meta( $user_id, 'fictop_banned_by', get_current_user_id() );
						update_user_meta( $user_id, 'fictop_banned_at', current_time( 'mysql' ) );

						do_action( 'fictop_user_banned', $user_id, get_current_user_id() );
						$banned_count++;
					}
				}

				wp_safe_redirect(
					add_query_arg(
						array(
							'page'    => 'fictopolis-users',
							'success' => 'bulk_ban',
							'count'   => $banned_count,
						),
						admin_url( 'admin.php' )
					)
				);
				exit;

			case 'unban':
				$unbanned_count = 0;
				foreach ( $user_ids as $user_id ) {
					$user = get_userdata( $user_id );
					if ( $user && in_array( 'fictopolis_banned_user', $user->roles, true ) ) {
						if ( ! self::can_current_user_change_target_status( $user ) ) {
							continue; // Skip this user.
						}

						// Determine role to restore
						$original_role = get_user_meta( $user_id, 'fictop_original_role', true );
						$restored_role = self::get_role_to_restore_after_unban( $user_id, $original_role );

						$user->set_role( $restored_role );
						delete_user_meta( $user_id, 'fictop_banned' );
						delete_user_meta( $user_id, 'fictop_original_role' );
						update_user_meta( $user_id, 'fictop_unbanned_by', get_current_user_id() );
						update_user_meta( $user_id, 'fictop_unbanned_at', current_time( 'mysql' ) );

						do_action( 'fictop_user_unbanned', $user_id, get_current_user_id() );
						$unbanned_count++;
					}
				}

				wp_safe_redirect(
					add_query_arg(
						array(
							'page'    => 'fictopolis-users',
							'success' => 'bulk_unban',
							'count'   => $unbanned_count,
						),
						admin_url( 'admin.php' )
					)
				);
				exit;

			case 'remove_fictop_roles':
				$removed_count = 0;
				foreach ( $user_ids as $user_id ) {
					$user = get_userdata( $user_id );
					if ( $user && $user_id !== get_current_user_id() ) {
						if ( ! self::can_current_user_change_target_status( $user ) ) {
							continue;
						}

						// Check if user is banned - if so, skip them completely
						if ( in_array( 'fictopolis_banned_user', $user->roles, true ) ) {
							continue;
						}

						// List of fanfiction-specific roles to remove (excluding banned_user)
						$fictop_roles = array(
							'fictopolis_author',
							'fictopolis_reader',
							'fictopolis_moderator',
							'fictopolis_admin',
						);

						// Remove all fanfiction roles
						$had_fictop_role = false;
						foreach ( $fictop_roles as $role ) {
							if ( in_array( $role, $user->roles, true ) ) {
								$user->remove_role( $role );
								$had_fictop_role = true;
							}
						}

						// Only proceed if user had fanfiction roles to remove
						if ( $had_fictop_role ) {
							// Reload user data to get fresh roles after removal
							$user = get_userdata( $user_id );

							// Check if user has any WordPress roles left (admin, editor, subscriber, etc.)
							$has_wp_roles = false;
							$wp_roles = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
							foreach ( $wp_roles as $wp_role ) {
								if ( in_array( $wp_role, $user->roles, true ) ) {
									$has_wp_roles = true;
									break;
								}
							}

							// If user has no WordPress roles, assign fictopolis_reader as default
						if ( ! $has_wp_roles ) {
							// Remove any unrecognized roles (handles "Unknown" role case)
							foreach ( $user->roles as $role ) {
								$user->remove_role( $role );
							}
							$user->add_role( 'fictopolis_reader' );
						}

							// Track removal
							update_user_meta( $user_id, 'fictop_roles_removed_by', get_current_user_id() );
							update_user_meta( $user_id, 'fictop_roles_removed_at', current_time( 'mysql' ) );

							// Fire action hook
							do_action( 'fictop_user_fictop_roles_removed', $user_id, get_current_user_id() );

							$removed_count++;
						}
					}
				}

				wp_safe_redirect(
					add_query_arg(
						array(
							'page'    => 'fictopolis-users',
							'success' => 'bulk_remove_fictop_roles',
							'count'   => $removed_count,
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
		}
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function display_notices() {
		// Success notices
		if ( isset( $_GET['success'] ) ) {
			$success_code = sanitize_text_field( wp_unslash( $_GET['success'] ) );
			$count = isset( $_GET['count'] ) ? absint( $_GET['count'] ) : 0;

			$messages = array(
				'bulk_ban'   => sprintf(
					/* translators: %d: Number of users */
					_n( '%d user banned successfully.', '%d users banned successfully.', $count, 'fictopolis' ),
					$count
				),
				'bulk_unban' => sprintf(
					/* translators: %d: Number of users */
					_n( '%d user unbanned successfully.', '%d users unbanned successfully.', $count, 'fictopolis' ),
					$count
				),
			'bulk_remove_fictop_roles' => sprintf(
				/* translators: %d: Number of users */
				_n( 'Fanfiction roles removed from %d user.', 'Fanfiction roles removed from %d users.', $count, 'fictopolis' ),
				$count
			),
		);

			if ( isset( $messages[ $success_code ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $messages[ $success_code ] ); ?></p>
				</div>
				<?php
			}
		}
	}
}
