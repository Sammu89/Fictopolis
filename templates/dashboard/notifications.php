<?php
/**
 * Dashboard: notifications, and conversations with the moderators
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$notif_per_page = 30;
$notif_all      = Fictop_Notifications::get_user_notifications( $current_user->ID, false, $notif_per_page, 0 );
$notif_total    = Fictop_Notifications::get_total_count( $current_user->ID );
$notif_has_more = $notif_total > $notif_per_page;
?>
<?php if ( $dashboard_threads ) : ?>
	<section id="moderation-messages" aria-labelledby="moderation-messages-heading">
		<h2 id="moderation-messages-heading"><?php esc_html_e( 'Conversations with the moderators', 'fictopolis' ); ?></h2>
		<ul class="fictop-rows">
			<?php foreach ( $dashboard_threads as $thread ) : ?>
				<?php
				$thread_id      = isset( $thread['id'] ) ? absint( $thread['id'] ) : 0;
				$thread_status  = isset( $thread['status'] ) ? sanitize_key( $thread['status'] ) : '';
				$target_type    = isset( $thread['target_type'] ) ? sanitize_key( $thread['target_type'] ) : '';
				$target_id      = isset( $thread['target_id'] ) ? absint( $thread['target_id'] ) : 0;
				$thread_context = isset( $thread['thread_context'] ) ? sanitize_key( $thread['thread_context'] ) : 'restriction';
				$has_unread     = ! empty( $thread['unread_for_author'] );
				$is_open_thread = ( 'unread' === $thread_status );

				$context_label = __( 'Moderation conversation', 'fictopolis' );
				$open_label    = __( 'Open Moderation Chat', 'fictopolis' );
				if ( 'direct_profile' === $thread_context ) {
					$context_label = __( 'Direct message from moderation', 'fictopolis' );
					$open_label    = __( 'Open Conversation', 'fictopolis' );
				} elseif ( 'story' === $target_type || 'chapter' === $target_type ) {
					$target_post = get_post( $target_id );
					$type_label  = 'story' === $target_type ? __( 'Story', 'fictopolis' ) : __( 'Chapter', 'fictopolis' );
					$post_title  = $target_post ? $target_post->post_title : __( '(Deleted)', 'fictopolis' );
					$context_label = sprintf( '%1$s: %2$s', $type_label, $post_title );
				} elseif ( 'user' === $target_type ) {
					$context_label = __( 'Account suspension', 'fictopolis' );
				}

				$latest_message = isset( $thread['message'] ) ? wp_trim_words( wp_strip_all_tags( (string) $thread['message'] ), 16, '...' ) : '';
				$updated_raw    = ! empty( $thread['last_message_at'] ) ? $thread['last_message_at'] : ( isset( $thread['created_at'] ) ? $thread['created_at'] : '' );
				$updated_ts     = $updated_raw ? strtotime( $updated_raw ) : 0;
				$status_labels  = array(
					'unread'   => __( 'Open', 'fictopolis' ),
					'ignored'  => __( 'Ignored', 'fictopolis' ),
					'resolved' => __( 'Resolved', 'fictopolis' ),
					'deleted'  => __( 'Deleted', 'fictopolis' ),
				);
				$status_label = isset( $status_labels[ $thread_status ] ) ? $status_labels[ $thread_status ] : ucfirst( $thread_status );
				?>
				<li class="fictop-row">
					<div class="fictop-row-text">
						<strong><?php echo esc_html( $context_label ); ?></strong>
						<?php if ( $has_unread ) : ?>
							<span class="fictop-badge is-info fictop-badge-featured"><?php esc_html_e( 'New', 'fictopolis' ); ?></span>
						<?php endif; ?>
						<p><?php echo esc_html( $latest_message ); ?></p>
						<p><?php echo esc_html( implode( ' · ', array_filter( array( $status_label, $updated_ts ? wp_date( get_option( 'date_format' ), $updated_ts ) : '' ) ) ) ); ?></p>
					</div>
					<button
						type="button"
						class="fictop-button small secondary fictop-message-mod-btn<?php echo $is_open_thread ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread ? ' fictop-message-chat-has-unread' : ''; ?>"
						data-message-id="<?php echo esc_attr( $thread_id ); ?>"
						data-target-type="<?php echo esc_attr( $target_type ); ?>"
						data-target-id="<?php echo esc_attr( $target_id ); ?>"
						data-thread-context="<?php echo esc_attr( $thread_context ); ?>"
						data-open-label="<?php echo esc_attr( $open_label ); ?>"
						data-has-unread="<?php echo $has_unread ? '1' : '0'; ?>">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View Messages', 'fictopolis' ), 'dashicons-email-alt' ) ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<section class="fictop-notifications-widget" aria-labelledby="notifications-heading">
	<div class="fictop-dashboard-heading">
		<h2 id="notifications-heading"><?php esc_html_e( 'Notifications', 'fictopolis' ); ?></h2>
		<a href="<?php echo esc_url( fictop_get_dashboard_url( 'account' ) . '#notification-settings' ); ?>"><?php esc_html_e( 'Choose what I receive', 'fictopolis' ); ?></a>
	</div>
	<div class="fictop-notifications-container" data-total="<?php echo esc_attr( $notif_total ); ?>">
		<?php if ( ! empty( $notif_all ) ) : ?>
			<div class="fictop-notifications-list">
				<?php foreach ( $notif_all as $notification ) : ?>
					<?php
					$notif_data = json_decode( (string) $notification->data, true );
					$notif_url  = is_array( $notif_data ) && ! empty( $notif_data['post_url'] ) ? $notif_data['post_url'] : '';
					?>
					<div class="fictop-notification-item fictop-notification-<?php echo esc_attr( $notification->type ); ?>" data-notification-id="<?php echo esc_attr( $notification->id ); ?>">
						<div class="fictop-notification-icon" aria-hidden="true">
							<?php
							switch ( $notification->type ) {
								case Fictop_Notifications::TYPE_NEW_COMMENT:
								case Fictop_Notifications::TYPE_COMMENT_REPLY:
									echo '<span class="dashicons dashicons-admin-comments"></span>';
									break;
								case Fictop_Notifications::TYPE_NEW_CHAPTER:
								case Fictop_Notifications::TYPE_NEW_STORY:
								case Fictop_Notifications::TYPE_STORY_UPDATE:
								case Fictop_Notifications::TYPE_CHAPTER_UPDATE:
								case Fictop_Notifications::TYPE_STORY_STATUS_CHANGE:
									echo '<span class="dashicons dashicons-book-alt"></span>';
									break;
								case Fictop_Notifications::TYPE_COAUTHOR_INVITE:
								case Fictop_Notifications::TYPE_COAUTHOR_ACCEPTED:
								case Fictop_Notifications::TYPE_COAUTHOR_REFUSED:
								case Fictop_Notifications::TYPE_COAUTHOR_REMOVED:
								case Fictop_Notifications::TYPE_COAUTHOR_DISABLED:
								case Fictop_Notifications::TYPE_COAUTHOR_ENABLED:
									echo '<span class="dashicons dashicons-groups"></span>';
									break;
								case Fictop_Notifications::TYPE_SERIES_INVITE:
								case Fictop_Notifications::TYPE_SERIES_UPDATE:
								case Fictop_Notifications::TYPE_SERIES_STORY:
									echo '<span class="dashicons dashicons-list-view"></span>';
									break;
								case Fictop_Notifications::TYPE_USER_BANNED:
								case Fictop_Notifications::TYPE_USER_UNBANNED:
									echo '<span class="dashicons dashicons-shield"></span>';
									break;
								default:
									echo '<span class="dashicons dashicons-bell"></span>';
									break;
							}
							?>
						</div>
						<div class="fictop-notification-content">
							<p class="fictop-notification-message">
								<?php if ( $notif_url ) : ?>
									<a href="<?php echo esc_url( $notif_url ); ?>"><?php echo esc_html( $notification->message ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $notification->message ); ?>
								<?php endif; ?>
							</p>
							<time class="fictop-notification-timestamp" datetime="<?php echo esc_attr( $notification->created_at ); ?>">
								<?php echo esc_html( Fictop_Notifications::get_relative_time( $notification->created_at ) ); ?>
							</time>
						</div>
						<div class="fictop-notification-actions">
							<button type="button"
								class="fictop-notification-dismiss"
								data-notification-id="<?php echo esc_attr( $notification->id ); ?>"
								aria-label="<?php esc_attr_e( 'Dismiss notification', 'fictopolis' ); ?>"
								title="<?php esc_attr_e( 'Dismiss', 'fictopolis' ); ?>">
								<span class="dashicons dashicons-no-alt"></span>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="fictop-notifications-footer">
				<?php if ( $notif_has_more ) : ?>
					<button type="button"
						class="fictop-notification-show-more"
						data-offset="<?php echo esc_attr( $notif_per_page ); ?>"
						data-total="<?php echo esc_attr( $notif_total ); ?>">
						<?php esc_html_e( 'Show more', 'fictopolis' ); ?>
					</button>
				<?php endif; ?>
				<button type="button" class="fictop-notification-clear-all">
					<?php esc_html_e( 'Clear all', 'fictopolis' ); ?>
				</button>
			</div>

		<?php else : ?>
			<div class="fictop-notifications-empty">
				<p><?php esc_html_e( 'No notifications', 'fictopolis' ); ?></p>
			</div>
		<?php endif; ?>

		<div class="fictop-notifications-loading" style="display: none;">
			<span class="spinner is-active"></span>
			<p><?php esc_html_e( 'Loading...', 'fictopolis' ); ?></p>
		</div>
	</div>
</section>
