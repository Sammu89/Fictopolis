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

$fictop_notif_per_page = 30;
$fictop_notif_all      = Fictop_Notifications::get_user_notifications( $fictop_current_user->ID, false, $fictop_notif_per_page, 0 );
$fictop_notif_total    = Fictop_Notifications::get_total_count( $fictop_current_user->ID );
$fictop_notif_has_more = $fictop_notif_total > $fictop_notif_per_page;
?>
<?php if ( $fictop_dashboard_threads ) : ?>
	<section id="moderation-messages" aria-labelledby="moderation-messages-heading">
		<h2 id="moderation-messages-heading"><?php esc_html_e( 'Conversations with the moderators', 'fictopolis' ); ?></h2>
		<ul class="fictop-rows">
			<?php foreach ( $fictop_dashboard_threads as $fictop_thread ) : ?>
				<?php
				$fictop_thread_id      = isset( $fictop_thread['id'] ) ? absint( $fictop_thread['id'] ) : 0;
				$fictop_thread_status  = isset( $fictop_thread['status'] ) ? sanitize_key( $fictop_thread['status'] ) : '';
				$fictop_target_type    = isset( $fictop_thread['target_type'] ) ? sanitize_key( $fictop_thread['target_type'] ) : '';
				$fictop_target_id      = isset( $fictop_thread['target_id'] ) ? absint( $fictop_thread['target_id'] ) : 0;
				$fictop_thread_context = isset( $fictop_thread['thread_context'] ) ? sanitize_key( $fictop_thread['thread_context'] ) : 'restriction';
				$fictop_has_unread     = ! empty( $fictop_thread['unread_for_author'] );
				$fictop_is_open_thread = ( 'unread' === $fictop_thread_status );

				$fictop_context_label = __( 'Moderation conversation', 'fictopolis' );
				$fictop_open_label    = __( 'Open Moderation Chat', 'fictopolis' );
				if ( 'direct_profile' === $fictop_thread_context ) {
					$fictop_context_label = __( 'Direct message from moderation', 'fictopolis' );
					$fictop_open_label    = __( 'Open Conversation', 'fictopolis' );
				} elseif ( 'story' === $fictop_target_type || 'chapter' === $fictop_target_type ) {
					$fictop_target_post   = get_post( $fictop_target_id );
					$fictop_type_label    = 'story' === $fictop_target_type ? __( 'Story', 'fictopolis' ) : __( 'Chapter', 'fictopolis' );
					$fictop_post_title    = $fictop_target_post ? $fictop_target_post->post_title : __( '(Deleted)', 'fictopolis' );
					$fictop_context_label = sprintf( '%1$s: %2$s', $fictop_type_label, $fictop_post_title );
				} elseif ( 'user' === $fictop_target_type ) {
					$fictop_context_label = __( 'Account suspension', 'fictopolis' );
				}

				$fictop_latest_message = isset( $fictop_thread['message'] ) ? wp_trim_words( wp_strip_all_tags( (string) $fictop_thread['message'] ), 16, '...' ) : '';
				$fictop_updated_raw    = ! empty( $fictop_thread['last_message_at'] ) ? $fictop_thread['last_message_at'] : ( isset( $fictop_thread['created_at'] ) ? $fictop_thread['created_at'] : '' );
				$fictop_updated_ts     = $fictop_updated_raw ? strtotime( $fictop_updated_raw ) : 0;
				$fictop_status_labels  = array(
					'unread'   => __( 'Open', 'fictopolis' ),
					'ignored'  => __( 'Ignored', 'fictopolis' ),
					'resolved' => __( 'Resolved', 'fictopolis' ),
					'deleted'  => __( 'Deleted', 'fictopolis' ),
				);
				$fictop_status_label   = isset( $fictop_status_labels[ $fictop_thread_status ] ) ? $fictop_status_labels[ $fictop_thread_status ] : ucfirst( $fictop_thread_status );
				?>
				<li class="fictop-row">
					<div class="fictop-row-text">
						<strong><?php echo esc_html( $fictop_context_label ); ?></strong>
						<?php if ( $fictop_has_unread ) : ?>
							<span class="fictop-badge is-info fictop-badge-featured"><?php esc_html_e( 'New', 'fictopolis' ); ?></span>
						<?php endif; ?>
						<p><?php echo esc_html( $fictop_latest_message ); ?></p>
						<p><?php echo esc_html( implode( ' · ', array_filter( array( $fictop_status_label, $fictop_updated_ts ? wp_date( get_option( 'date_format' ), $fictop_updated_ts ) : '' ) ) ) ); ?></p>
					</div>
					<button
						type="button"
						class="fictop-button small secondary fictop-message-mod-btn<?php echo $fictop_is_open_thread ? ' fictop-message-chat-active' : ''; ?><?php echo $fictop_has_unread ? ' fictop-message-chat-has-unread' : ''; ?>"
						data-message-id="<?php echo esc_attr( $fictop_thread_id ); ?>"
						data-target-type="<?php echo esc_attr( $fictop_target_type ); ?>"
						data-target-id="<?php echo esc_attr( $fictop_target_id ); ?>"
						data-thread-context="<?php echo esc_attr( $fictop_thread_context ); ?>"
						data-open-label="<?php echo esc_attr( $fictop_open_label ); ?>"
						data-has-unread="<?php echo $fictop_has_unread ? '1' : '0'; ?>">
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
	<div class="fictop-notifications-container" data-total="<?php echo esc_attr( $fictop_notif_total ); ?>">
		<?php if ( ! empty( $fictop_notif_all ) ) : ?>
			<div class="fictop-notifications-list">
				<?php foreach ( $fictop_notif_all as $fictop_notification ) : ?>
					<?php
					$fictop_notif_data = json_decode( (string) $fictop_notification->data, true );
					$fictop_notif_url  = is_array( $fictop_notif_data ) && ! empty( $fictop_notif_data['post_url'] ) ? $fictop_notif_data['post_url'] : '';
					?>
					<div class="fictop-notification-item fictop-notification-<?php echo esc_attr( $fictop_notification->type ); ?>" data-notification-id="<?php echo esc_attr( $fictop_notification->id ); ?>">
						<div class="fictop-notification-icon" aria-hidden="true">
							<?php
							switch ( $fictop_notification->type ) {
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
								<?php if ( $fictop_notif_url ) : ?>
									<a href="<?php echo esc_url( $fictop_notif_url ); ?>"><?php echo esc_html( $fictop_notification->message ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $fictop_notification->message ); ?>
								<?php endif; ?>
							</p>
							<time class="fictop-notification-timestamp" datetime="<?php echo esc_attr( $fictop_notification->created_at ); ?>">
								<?php echo esc_html( Fictop_Notifications::get_relative_time( $fictop_notification->created_at ) ); ?>
							</time>
						</div>
						<div class="fictop-notification-actions">
							<button type="button"
								class="fictop-notification-dismiss"
								data-notification-id="<?php echo esc_attr( $fictop_notification->id ); ?>"
								aria-label="<?php esc_attr_e( 'Dismiss notification', 'fictopolis' ); ?>"
								title="<?php esc_attr_e( 'Dismiss', 'fictopolis' ); ?>">
								<span class="dashicons dashicons-no-alt"></span>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="fictop-notifications-footer">
				<?php if ( $fictop_notif_has_more ) : ?>
					<button type="button"
						class="fictop-notification-show-more"
						data-offset="<?php echo esc_attr( $fictop_notif_per_page ); ?>"
						data-total="<?php echo esc_attr( $fictop_notif_total ); ?>">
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
