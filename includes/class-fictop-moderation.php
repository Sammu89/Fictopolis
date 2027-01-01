<?php
/**
 * Moderation Queue Interface
 *
 * Handles the admin interface for content moderation and reports management.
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
 * Class Fictop_Moderation
 *
 * Manages the moderation queue interface.
 *
 * @since 1.0.0
 */
class Fictop_Moderation {

	/**
	 * Expand a log action filter into one or more stored action names.
	 *
	 * @since 2.3.0
	 * @param string $action_filter Filter value from the UI.
	 * @return string|string[]|null
	 */
	private static function normalize_log_action_filter( $action_filter ) {
		switch ( $action_filter ) {
			case 'block':
				return array(
					'block_manual',
					'block_ban',
					'block_rule',
					'chapter_block_manual',
					'chapter_block_ban',
					'chapter_block_rule',
					'comment_blocked',
				);
			case 'unblock':
				return array(
					'unblock',
					'chapter_unblock',
					'comment_unblocked',
				);
			case 'message':
				return array(
					'message_ignored',
					'message_deleted',
					'corrections_requested',
				);
			case 'blacklist':
				return array(
					'reporter_blacklisted',
					'message_sender_blacklisted',
					'reporter_unblacklisted',
					'message_sender_unblacklisted',
				);
			case '':
				return null;
			default:
				return sanitize_key( $action_filter );
		}
	}


	/**
	 * Render moderation queue page
	 *
	 * Uses WP_List_Table implementation for enhanced table functionality.
	 * Now includes reports, author messages, and log tabs.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Added Log tab for viewing moderation history.
	 * @return void
	 */
	public static function render() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		// Get current main tab
		$allowed_tabs = array( 'queue', 'comments', 'messages', 'log', 'blocks' );
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'queue'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$current_tab  = in_array( $current_tab, $allowed_tabs, true ) ? $current_tab : 'queue';

		// Display admin notices
		Fictop_Moderation_Table::display_notices();
		self::display_notices();

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<!-- Main Tabs -->
			<nav class="nav-tab-wrapper">
				<a href="?page=fictopolis-moderation&tab=queue" class="nav-tab <?php echo 'queue' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Reports', 'fictopolis' ); ?>
				</a>
				<?php
				$held_count = Fictop_Held_Comments_Table::count();
				?>
				<a href="?page=fictopolis-moderation&tab=comments" class="nav-tab <?php echo 'comments' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Comments', 'fictopolis' ); ?>
					<?php if ( $held_count > 0 ) : ?>
						<span class="fictop-badge fictop-badge--count"><?php echo esc_html( number_format_i18n( $held_count ) ); ?></span>
					<?php endif; ?>
				</a>
				<?php
				$unread_msg_count = 0;
				if ( class_exists( 'Fictop_Moderation_Messages' ) ) {
					$unread_msg_count = method_exists( 'Fictop_Moderation_Messages', 'count_needing_moderator' )
						? Fictop_Moderation_Messages::count_needing_moderator()
						: Fictop_Moderation_Messages::count_messages( array( 'status' => 'unread' ) );
				}
				?>
				<a href="?page=fictopolis-moderation&tab=messages" class="nav-tab <?php echo 'messages' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Author Messages', 'fictopolis' ); ?>
					<?php if ( $unread_msg_count > 0 ) : ?>
						<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="moderation-tab-unread"><?php echo absint( $unread_msg_count ); ?></span>
					<?php endif; ?>
				</a>
				<a href="?page=fictopolis-moderation&tab=log" class="nav-tab <?php echo 'log' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Log', 'fictopolis' ); ?>
				</a>
				<a href="?page=fictopolis-moderation&tab=blocks" class="nav-tab <?php echo 'blocks' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Blocks', 'fictopolis' ); ?>
				</a>
			</nav>

			<div class="tab-content">
				<?php
				switch ( $current_tab ) {
					case 'log':
						self::render_log_tab();
						break;
					case 'blocks':
						self::render_blocks_tab();
						break;
					case 'comments':
						self::render_comments_tab();
						break;
					case 'messages':
						self::render_messages_tab();
						break;
					case 'queue':
					default:
						self::render_queue_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Queue tab content
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_queue_tab() {
		$table = new Fictop_Moderation_Table();
		$table->prepare_items();
		$table->views();
		?>
		<form method="get" id="fictop-reports-form">
			<input type="hidden" name="page" value="fictopolis-moderation" />
			<input type="hidden" name="status" value="<?php echo esc_attr( $table->get_status() ); ?>" />
			<?php
			$table->search_box( __( 'Search', 'fictopolis' ), 'reports' );
			$table->display();
			?>
		</form>

		<details class="fictop-panel">
			<summary class="fictop-panel-title"><h2><?php esc_html_e( 'What does each action do?', 'fictopolis' ); ?></h2></summary>
			<?php
			$actions = array(
				__( 'Block', 'fictopolis' )               => __( 'Readers stop seeing it. The author gets the reason, can correct it and ask for it to come back.', 'fictopolis' ),
				__( 'Ignore', 'fictopolis' )              => __( 'The reports close and the content stays as it is.', 'fictopolis' ),
				__( 'Write to the author', 'fictopolis' ) => __( 'To ask for a change without blocking anything.', 'fictopolis' ),
				__( 'Delete reports', 'fictopolis' )      => __( 'The reports leave the list. The content does not change.', 'fictopolis' ),
			);
			foreach ( $actions as $action => $text ) :
				?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( $action ); ?></strong>
						<p><?php echo esc_html( $text ); ?></p>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="fictop-option"><p><?php esc_html_e( 'The author never knows who sent the report. What moderators do stays in the Log.', 'fictopolis' ); ?></p></div>
		</details>
		<?php
		fictop_enqueue_script( 'admin/reports', array( 'jquery', 'wp-i18n', 'fictopolis-admin' ) );
	}

	/**
	 * Render Log tab content
	 *
	 * Displays moderation log entries with filtering.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_log_tab() {
		// Get filter parameters
		$action_filter = isset( $_GET['action_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['action_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$target_filter = isset( $_GET['target_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['target_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$per_page      = 25;
		$paged         = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$offset        = ( $paged - 1 ) * $per_page;

		// Build query args
		$args = array(
			'limit'  => $per_page,
			'offset' => $offset,
		);

		$normalized_action_filter = self::normalize_log_action_filter( $action_filter );
		if ( ! empty( $normalized_action_filter ) ) {
			$args['action'] = $normalized_action_filter;
		}

		if ( '' !== $target_filter ) {
			$args['target_type'] = $target_filter;
		}

		// Get log entries
		$logs        = Fictop_Moderation_Log::get_logs( $args );
		$total_logs  = Fictop_Moderation_Log::count( $args );
		$total_pages = ceil( $total_logs / $per_page );

		?>
		<p><?php esc_html_e( 'View the history of moderation actions including bans, unbans, story/chapter restrictions, blacklist changes, and author-message decisions.', 'fictopolis' ); ?></p>

		<!-- Filters -->
		<div class="fictop-log-filters" style="margin: 15px 0;">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
				<input type="hidden" name="page" value="fictopolis-moderation">
				<input type="hidden" name="tab" value="log">

				<select name="action_filter">
					<option value=""><?php esc_html_e( 'All Actions', 'fictopolis' ); ?></option>
					<option value="ban" <?php selected( $action_filter, 'ban' ); ?>><?php esc_html_e( 'Ban', 'fictopolis' ); ?></option>
					<option value="unban" <?php selected( $action_filter, 'unban' ); ?>><?php esc_html_e( 'Unban', 'fictopolis' ); ?></option>
					<option value="block" <?php selected( $action_filter, 'block' ); ?>><?php esc_html_e( 'Block', 'fictopolis' ); ?></option>
					<option value="unblock" <?php selected( $action_filter, 'unblock' ); ?>><?php esc_html_e( 'Unblock', 'fictopolis' ); ?></option>
					<option value="blacklist" <?php selected( $action_filter, 'blacklist' ); ?>><?php esc_html_e( 'Blacklist Actions', 'fictopolis' ); ?></option>
					<option value="message" <?php selected( $action_filter, 'message' ); ?>><?php esc_html_e( 'Message Actions', 'fictopolis' ); ?></option>
				</select>

				<select name="target_filter">
					<option value=""><?php esc_html_e( 'All Targets', 'fictopolis' ); ?></option>
					<option value="user" <?php selected( $target_filter, 'user' ); ?>><?php esc_html_e( 'Users', 'fictopolis' ); ?></option>
					<option value="story" <?php selected( $target_filter, 'story' ); ?>><?php esc_html_e( 'Stories', 'fictopolis' ); ?></option>
					<option value="chapter" <?php selected( $target_filter, 'chapter' ); ?>><?php esc_html_e( 'Chapters', 'fictopolis' ); ?></option>
					<option value="collection" <?php selected( $target_filter, 'collection' ); ?>><?php esc_html_e( 'Collections', 'fictopolis' ); ?></option>
					<option value="comment" <?php selected( $target_filter, 'comment' ); ?>><?php esc_html_e( 'Comments', 'fictopolis' ); ?></option>
				</select>

				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'fictopolis' ); ?></button>
				<?php if ( $action_filter || $target_filter ) : ?>
					<a href="?page=fictopolis-moderation&tab=log" class="button"><?php esc_html_e( 'Clear', 'fictopolis' ); ?></a>
				<?php endif; ?>
			</form>
		</div>

		<!-- Log Table -->
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="manage-column column-date" style="width: 150px;"><?php esc_html_e( 'Date', 'fictopolis' ); ?></th>
					<th scope="col" class="manage-column column-actor" style="width: 150px;"><?php esc_html_e( 'Moderator', 'fictopolis' ); ?></th>
					<th scope="col" class="manage-column column-action" style="width: 100px;"><?php esc_html_e( 'Action', 'fictopolis' ); ?></th>
					<th scope="col" class="manage-column column-target"><?php esc_html_e( 'Target', 'fictopolis' ); ?></th>
					<th scope="col" class="manage-column column-reason"><?php esc_html_e( 'Reason', 'fictopolis' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="5"><?php esc_html_e( 'No moderation log entries found.', 'fictopolis' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<?php
						// Get moderator info
						$actor      = get_userdata( $log['actor_id'] );
						$actor_name = $actor ? $actor->display_name : __( 'Unknown', 'fictopolis' );

						// Get target info
						$target_name = '';
						$target_link = '';
						if ( 'user' === $log['target_type'] ) {
							$target_user = get_userdata( $log['target_id'] );
							$target_name = $target_user ? $target_user->display_name : __( 'Unknown User', 'fictopolis' );
							if ( $target_user ) {
								$target_link = fictop_get_user_profile_url( $target_user );
							}
						} elseif ( 'story' === $log['target_type'] ) {
							$story       = get_post( $log['target_id'] );
							$target_name = $story ? $story->post_title : __( 'Unknown Story', 'fictopolis' );
							if ( $story ) {
								$target_link = fictop_get_edit_story_url( $story->ID );
							}
						} elseif ( 'chapter' === $log['target_type'] ) {
							$chapter     = get_post( $log['target_id'] );
							$target_name = $chapter ? $chapter->post_title : __( 'Unknown Chapter', 'fictopolis' );
							if ( $chapter ) {
								$target_link = fictop_get_edit_chapter_url( $chapter->ID );
							}
						} elseif ( 'collection' === $log['target_type'] ) {
							$collection  = get_post( $log['target_id'] );
							$target_name = $collection ? $collection->post_title : __( 'Unknown Collection', 'fictopolis' );
							if ( $collection ) {
								$target_link = get_permalink( $collection );
							}
						} elseif ( 'comment' === $log['target_type'] ) {
							$comment     = get_comment( $log['target_id'] );
							$target_name = __( 'Unknown Comment', 'fictopolis' );
							if ( $comment ) {
								$post        = get_post( $comment->comment_post_ID );
								$target_name = $post ? $post->post_title : __( 'Unknown Comment Context', 'fictopolis' );
								$target_link = get_comment_link( $comment );
							}
						}

						// Format action badge
						$action_badges = array(
							'ban'                          => array(
								'label' => __( 'Ban', 'fictopolis' ),
								'class' => 'fictop-log-action-ban',
							),
							'unban'                        => array(
								'label' => __( 'Unban', 'fictopolis' ),
								'class' => 'fictop-log-action-unban',
							),
							'block_manual'                 => array(
								'label' => __( 'Story Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'block_ban'                    => array(
								'label' => __( 'Story Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'block_rule'                   => array(
								'label' => __( 'Story Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'unblock'                      => array(
								'label' => __( 'Story Unblock', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'chapter_block_manual'         => array(
								'label' => __( 'Chapter Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'chapter_block_ban'            => array(
								'label' => __( 'Chapter Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'chapter_block_rule'           => array(
								'label' => __( 'Chapter Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'chapter_unblock'              => array(
								'label' => __( 'Chapter Unblock', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'comment_blocked'              => array(
								'label' => __( 'Comment Block', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'reporter_blacklisted'         => array(
								'label' => __( 'Reporter Blacklisted', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'message_sender_blacklisted'   => array(
								'label' => __( 'Author Blacklisted', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'reporter_unblacklisted'       => array(
								'label' => __( 'Reporter Unblacklisted', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'message_sender_unblacklisted' => array(
								'label' => __( 'Author Unblacklisted', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'report_dismissed'             => array(
								'label' => __( 'Report Dismissed', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'report_deleted'               => array(
								'label' => __( 'Report Deleted', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'message_ignored'              => array(
								'label' => __( 'Message Ignored', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'message_deleted'              => array(
								'label' => __( 'Message Deleted', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'corrections_requested'        => array(
								'label' => __( 'Corrections Requested', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'comment_unblocked'            => array(
								'label' => __( 'Unblock', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'comment_approved'             => array(
								'label' => __( 'Comment Approved', 'fictopolis' ),
								'class' => 'fictop-log-action-unblock',
							),
							'comment_refused'              => array(
								'label' => __( 'Comment Refused', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'chat_closed'                  => array(
								'label' => __( 'End Chat', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'chat_opened'                  => array(
								'label' => __( 'Enable Chat', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'author_changed'               => array(
								'label' => __( 'Change Author', 'fictopolis' ),
								'class' => 'fictop-log-action-message',
							),
							'story_deleted'                => array(
								'label' => __( 'Delete Story', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
							'chapter_deleted'              => array(
								'label' => __( 'Delete Chapter', 'fictopolis' ),
								'class' => 'fictop-log-action-block',
							),
						);
						$badge         = isset( $action_badges[ $log['action'] ] ) ? $action_badges[ $log['action'] ] : array(
							'label' => ucfirst( str_replace( '_', ' ', $log['action'] ) ),
							'class' => '',
						);
						?>
						<tr>
							<td class="column-date">
								<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $log['created_at'] ) ) ); ?>
							</td>
							<td class="column-actor">
								<?php echo esc_html( $actor_name ); ?>
							</td>
							<td class="column-action">
								<span class="fictop-log-action <?php echo esc_attr( $badge['class'] ); ?>">
									<?php echo esc_html( $badge['label'] ); ?>
								</span>
							</td>
							<td class="column-target">
								<strong><?php echo esc_html( ucfirst( $log['target_type'] ) ); ?>:</strong>
								<?php if ( $target_link ) : ?>
									<a href="<?php echo esc_url( $target_link ); ?>"><?php echo esc_html( $target_name ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $target_name ); ?>
								<?php endif; ?>
							</td>
							<td class="column-reason">
								<?php echo esc_html( $log['reason'] ? $log['reason'] : '-' ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- Pagination -->
		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<span class="displaying-num">
						<?php
						printf(
							/* translators: %s: Number of items */
							esc_html( _n( '%s item', '%s items', $total_logs, 'fictopolis' ) ),
							esc_html( number_format_i18n( $total_logs ) )
						);
						?>
					</span>
					<span class="pagination-links">
						<?php
						$base_url = add_query_arg(
							array(
								'page'          => 'fictopolis-moderation',
								'tab'           => 'log',
								'action_filter' => $action_filter,
								'target_filter' => $target_filter,
							),
							admin_url( 'admin.php' )
						);

						if ( $paged > 1 ) :
							?>
							<a class="first-page button" href="<?php echo esc_url( add_query_arg( 'paged', 1, $base_url ) ); ?>">
								<span aria-hidden="true">&laquo;</span>
							</a>
							<a class="prev-page button" href="<?php echo esc_url( add_query_arg( 'paged', $paged - 1, $base_url ) ); ?>">
								<span aria-hidden="true">&lsaquo;</span>
							</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
						<?php endif; ?>

						<span class="paging-input">
							<?php echo esc_html( $paged ); ?> / <?php echo esc_html( $total_pages ); ?>
						</span>

						<?php if ( $paged < $total_pages ) : ?>
							<a class="next-page button" href="<?php echo esc_url( add_query_arg( 'paged', $paged + 1, $base_url ) ); ?>">
								<span aria-hidden="true">&rsaquo;</span>
							</a>
							<a class="last-page button" href="<?php echo esc_url( add_query_arg( 'paged', $total_pages, $base_url ) ); ?>">
								<span aria-hidden="true">&raquo;</span>
							</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>
						<?php endif; ?>
					</span>
				</div>
			</div>
		<?php endif; ?>

		<?php
	}

	/**
	 * Render Messages tab content
	 *
	 * @since 2.3.0
	 * @return void
	 */
	private static function render_messages_tab() {
		if ( ! class_exists( 'Fictop_Moderation_Messages' ) || ! class_exists( 'Fictop_Messages_Table' ) ) {
			echo '<p>' . esc_html__( 'Messages system is not available.', 'fictopolis' ) . '</p>';
			return;
		}

		$counts = Fictop_Moderation_Messages::get_status_counts();

		// Get current sub-tab
		$allowed_sub = array( 'unread', 'ignored', 'resolved', 'all' );
		$sub_tab     = isset( $_GET['sub'] ) ? sanitize_text_field( wp_unslash( $_GET['sub'] ) ) : 'unread'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$sub_tab     = in_array( $sub_tab, $allowed_sub, true ) ? $sub_tab : 'unread';

		?>
		<p><?php esc_html_e( 'Author conversations about blocked content, account suspensions, and direct profile outreach from moderation. Take action to resolve restrictions or archive messages.', 'fictopolis' ); ?></p>

		<ul class="subsubsub">
			<?php
			$sub_tabs = array(
				'unread'   => __( 'Pending', 'fictopolis' ),
				'ignored'  => __( 'Ignored', 'fictopolis' ),
				'resolved' => __( 'Resolved', 'fictopolis' ),
				'all'      => __( 'All', 'fictopolis' ),
			);
			$last_key = array_key_last( $sub_tabs );
			foreach ( $sub_tabs as $key => $label ) :
				$count = isset( $counts[ $key ] ) ? absint( $counts[ $key ] ) : 0;
				?>
			<li>
				<a href="?page=fictopolis-moderation&tab=messages&sub=<?php echo esc_attr( $key ); ?>"
					<?php echo $key === $sub_tab ? 'class="current"' : ''; ?>>
					<?php printf( '%s (%d)', esc_html( $label ), absint( $count ) ); ?>
				</a><?php echo $key !== $last_key ? ' |' : ''; ?>
			</li>
			<?php endforeach; ?>
		</ul>

		<div style="margin-top: 20px; clear: both;">
			<?php
			$table = new Fictop_Messages_Table();
			$table->prepare_items( $sub_tab );
			?>
			<form method="get">
				<input type="hidden" name="page" value="fictopolis-moderation">
				<input type="hidden" name="tab" value="messages">
				<input type="hidden" name="sub" value="<?php echo esc_attr( $sub_tab ); ?>">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render Blocks tab content.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	private static function render_blocks_tab() {
		if ( ! class_exists( 'Fictop_Blocks_Table' ) ) {
			echo '<p>' . esc_html__( 'Blocks table is not available.', 'fictopolis' ) . '</p>';
			return;
		}

		$allowed_sub_tabs = array( 'reporters', 'authors', 'stories', 'chapters', 'comments' );
		$sub_tab          = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'reporters'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$sub_tab          = in_array( $sub_tab, $allowed_sub_tabs, true ) ? $sub_tab : 'reporters';

		$sub_tabs = array(
			'reporters' => __( 'Blacklisted Reporters', 'fictopolis' ),
			'authors'   => __( 'Blacklisted Authors', 'fictopolis' ),
			'stories'   => __( 'Blocked Stories', 'fictopolis' ),
			'chapters'  => __( 'Blocked Chapters', 'fictopolis' ),
			'comments'  => __( 'Blocked Comments', 'fictopolis' ),
		);
		$last_key = array_key_last( $sub_tabs );

		?>
		<p><?php esc_html_e( 'Central hub for blacklist and block management. Use this page to unblacklist reporters/authors or unblock stories, chapters, and comments.', 'fictopolis' ); ?></p>

		<ul class="subsubsub">
			<?php foreach ( $sub_tabs as $key => $label ) : ?>
				<?php $count = Fictop_Blocks_Table::count_for_type( $key ); ?>
				<li>
					<a href="?page=fictopolis-moderation&tab=blocks&sub=<?php echo esc_attr( $key ); ?>" <?php echo $key === $sub_tab ? 'class="current"' : ''; ?>>
						<?php echo esc_html( sprintf( '%s (%d)', $label, $count ) ); ?>
					</a><?php echo $key !== $last_key ? ' |' : ''; ?>
				</li>
			<?php endforeach; ?>
		</ul>

		<div style="margin-top:20px; clear:both;">
			<?php
			$table = new Fictop_Blocks_Table( $sub_tab );
			$table->prepare_items();
			?>
			<form method="get">
				<input type="hidden" name="page" value="fictopolis-moderation">
				<input type="hidden" name="tab" value="blocks">
				<input type="hidden" name="sub" value="<?php echo esc_attr( $sub_tab ); ?>">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}


	/**
	 * Show the comments that wait for approval.
	 *
	 * @since 1.0.86
	 * @return void
	 */
	private static function render_comments_tab() {
		$table = new Fictop_Held_Comments_Table();
		$table->prepare_items();
		?>
		<p>
			<?php esc_html_e( 'WordPress held these comments, and readers do not see them until you approve them. A comment that you refuse goes to the trash of WordPress.', 'fictopolis' ); ?>
			<?php Fictop_Comments::render_words_notice(); ?>
		</p>
		<form method="get">
			<input type="hidden" name="page" value="fictopolis-moderation">
			<input type="hidden" name="tab" value="comments">
			<?php $table->display(); ?>
		</form>
		<?php
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function display_notices() {
		// Success notices (using standardized status values)
		if ( isset( $_GET['success'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$success_code = sanitize_text_field( wp_unslash( $_GET['success'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$messages     = array(
				'blocked'          => __( 'Report blocked successfully.', 'fictopolis' ),
				'dismissed'        => __( 'Report dismissed successfully.', 'fictopolis' ),
				'comment_approved' => __( 'Comment approved successfully.', 'fictopolis' ),
				'comment_rejected' => __( 'Comment rejected successfully.', 'fictopolis' ),
				'comment_spam'     => __( 'Comment marked as spam.', 'fictopolis' ),
				'comment_deleted'  => __( 'Comment deleted successfully.', 'fictopolis' ),
			);

			if ( isset( $messages[ $success_code ] ) ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html( $messages[ $success_code ] ); ?></p>
				</div>
				<?php
			}
		}

		// Error notices
		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$error_code = sanitize_text_field( wp_unslash( $_GET['error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			$messages   = array(
				'update_failed'     => __( 'Error: Failed to update report status.', 'fictopolis' ),
				'comment_not_found' => __( 'Error: Comment not found.', 'fictopolis' ),
			);

			if ( isset( $messages[ $error_code ] ) ) {
				?>
				<div class="notice error-message is-dismissible">
					<p><?php echo esc_html( $messages[ $error_code ] ); ?></p>
				</div>
				<?php
			}
		}
	}
}
