<?php
/**
 * Template Name: Author Dashboard
 * Description: Main dashboard hub for logged-in authors
 *
 * This template displays:
 * - Welcome message with avatar
 * - Statistics cards (stories, chapters, views, follows)
 * - Quick action buttons
 * - Recent stories management
 * - Notifications
 *
 * @package Fanfiction_Manager
 * @since 1.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if user is effectively logged in for fanfiction rendering.
if ( ! fanfic_effective_is_user_logged_in() ) {
	?>
	<div class="fanfic-message fanfic-message-error" role="alert" aria-live="assertive">
		<span class="fanfic-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fanfic-message-content">
			<?php esc_html_e( 'You must be logged in to view this page.', 'fanfiction-manager' ); ?>
			<a href="<?php echo esc_url( wp_login_url( fanfic_get_current_url() ) ); ?>" class="fanfic-button">
				<?php esc_html_e( 'Log In', 'fanfiction-manager' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

$current_user = wp_get_current_user();
$is_banned_user = fanfic_is_user_suspended( $current_user->ID );
$notification_settings_saved = false;

if ( isset( $_POST['fanfic_save_notification_settings'] ) &&
	isset( $_POST['fanfic_notification_settings_nonce'] ) &&
	wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fanfic_notification_settings_nonce'] ) ), 'fanfic_notification_settings_' . $current_user->ID )
) {
	Fanfic_Notification_Preferences::save_from_request( $current_user->ID );
	$notification_settings_saved = true;
}

$notification_settings = Fanfic_Notification_Preferences::get_settings( $current_user->ID );

// Check if user can access dashboard.
// Banned users keep read-only dashboard/profile access.
if ( ! fanfic_current_user_has_preview_cap( 'edit_fanfiction_stories' ) && ! $is_banned_user ) {
	?>
	<div class="fanfic-message fanfic-message-error" role="alert" aria-live="assertive">
		<span class="fanfic-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fanfic-message-content"><?php esc_html_e( 'Access Denied: You do not have permission to view the author dashboard.', 'fanfiction-manager' ); ?></span>
	</div>
	<?php
	return;
}

$user_id = fanfic_get_effective_current_user_id();

$coauthors_enabled = class_exists( 'Fanfic_Coauthors' ) && Fanfic_Coauthors::is_enabled();
$pending_invitations = $coauthors_enabled ? Fanfic_Coauthors::get_pending_invitations( $user_id ) : array();

$series_enabled     = Fanfic_Series::is_enabled();
$series_invitations = $series_enabled && $user_id && ! $is_banned_user ? Fanfic_Series::get_author_entries( $user_id, Fanfic_Series::STATUS_PENDING ) : array();
?>

<?php
// Inject flash messages and legacy URL errors into the dashboard alerts zone.
add_action( 'fanfic_page_alerts', function( $context ) {
	if ( 'dashboard' !== $context ) {
		return;
	}

	Fanfic_Flash_Messages::render_messages();

	if ( isset( $_GET['error'] ) ) {
		printf(
			"<div class='fanfic-message fanfic-message-error' role='alert'><span class='fanfic-message-icon' aria-hidden='true'>&#10007;</span><span class='fanfic-message-content'>%s</span><button class='fanfic-message-close' aria-label='%s'>&times;</button></div>",
			esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ),
			esc_attr__( 'Dismiss message', 'fanfiction-manager' )
		);
	}
} );

fanfic_render_page_header( 'dashboard' );
?>

<!-- Dashboard Header / Profile -->
<header class="fanfic-dashboard-header">
	<div class="fanfic-dashboard-hero">
		<div class="fanfic-dashboard-avatar">
			<?php echo get_avatar( $current_user->ID, 80, '', $current_user->display_name, array( 'class' => 'fanfic-avatar-image', 'loading' => 'lazy' ) ); ?>
		</div>
		<div class="fanfic-dashboard-welcome">
			<h2 class="fanfic-dashboard-title">
				<?php
				/* translators: %s: User display name */
				printf( esc_html__( 'Welcome back, %s!', 'fanfiction-manager' ), esc_html( $current_user->display_name ) );
				?>
			</h2>
			<?php if ( ! empty( $current_user->description ) ) : ?>
				<p class="fanfic-dashboard-bio"><?php echo nl2br( esc_html( $current_user->description ) ); ?></p>
			<?php endif; ?>
			<p class="fanfic-dashboard-meta">
				<?php
				/* translators: %s: registration date */
				printf( esc_html__( 'Joined %s', 'fanfiction-manager' ), esc_html( date_i18n( get_option( 'date_format' ), strtotime( $current_user->user_registered ) ) ) );
				?>
			</p>
			<div class="fanfic-dashboard-profile-links">
				<?php
				$fanfic_public_profile_url = function_exists( 'fanfic_get_user_profile_url' ) ? fanfic_get_user_profile_url( $current_user ) : '';
				$fanfic_edit_profile_url   = function_exists( 'fanfic_get_edit_profile_url' ) ? fanfic_get_edit_profile_url( $current_user->ID ) : '';
				?>
				<?php if ( $fanfic_public_profile_url ) : ?>
					<a href="<?php echo esc_url( $fanfic_public_profile_url ); ?>" class="fanfic-button secondary">
						<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'View Profile', 'fanfiction-manager' ), 'dashicons-admin-users' ) ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $fanfic_edit_profile_url ) : ?>
					<a href="<?php echo esc_url( $fanfic_edit_profile_url ); ?>" class="fanfic-button secondary">
						<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit Profile', 'fanfiction-manager' ), 'dashicons-edit' ) ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<!-- Statistics Cards -->
<section class="fanfic-dashboard-stats" aria-labelledby="stats-heading">
	<h2 id="stats-heading" class="screen-reader-text"><?php esc_html_e( 'Your Statistics', 'fanfiction-manager' ); ?></h2>

	<div class="fanfic-stats-grid">
		<!-- Total Stories -->
		<div class="fanfic-stat-card">
			<div class="fanfic-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-book"></span>
			</div>
			<div class="fanfic-stat-content">
				<h3 class="fanfic-stat-label"><?php esc_html_e( 'Total Stories', 'fanfiction-manager' ); ?></h3>
				<p class="fanfic-stat-value"><?php echo esc_html( Fanfic_Shortcodes_Author::get_story_count() ); ?></p>
			</div>
		</div>

		<!-- Total Chapters -->
		<div class="fanfic-stat-card">
			<div class="fanfic-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-media-document"></span>
			</div>
			<div class="fanfic-stat-content">
				<h3 class="fanfic-stat-label"><?php esc_html_e( 'Total Chapters', 'fanfiction-manager' ); ?></h3>
				<p class="fanfic-stat-value"><?php echo esc_html( Fanfic_Shortcodes_Author::get_total_chapters() ); ?></p>
			</div>
		</div>

		<!-- Total Views -->
		<div class="fanfic-stat-card">
			<div class="fanfic-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-visibility"></span>
			</div>
			<div class="fanfic-stat-content">
				<h3 class="fanfic-stat-label"><?php esc_html_e( 'Total Views', 'fanfiction-manager' ); ?></h3>
				<?php $total_views = (int) Fanfic_Shortcodes_Author::get_total_views(); ?>
				<p class="fanfic-stat-value" title="<?php echo esc_attr( Fanfic_Shortcodes::format_number( $total_views ) ); ?>" aria-label="<?php echo esc_attr( Fanfic_Shortcodes::format_number( $total_views ) ); ?>"><?php echo esc_html( Fanfic_Shortcodes::format_engagement_number( $total_views ) ); ?></p>
			</div>
		</div>

		<!-- Followed Stories -->
		<div class="fanfic-stat-card">
			<div class="fanfic-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-heart"></span>
			</div>
			<div class="fanfic-stat-content">
				<h3 class="fanfic-stat-label"><?php esc_html_e( 'Followed Stories', 'fanfiction-manager' ); ?></h3>
				<p class="fanfic-stat-value"><?php echo esc_html( Fanfic_Shortcodes_User::get_favorites_count() ); ?></p>
			</div>
		</div>
	</div>
</section>

<!-- Quick Actions -->
<section class="fanfic-dashboard-actions" aria-labelledby="actions-heading">
	<h2 id="actions-heading"><?php esc_html_e( 'Quick Actions', 'fanfiction-manager' ); ?></h2>

	<div class="fanfic-actions-grid">
		<?php if ( ! $is_banned_user ) : ?>
			<a href="<?php echo esc_url( fanfic_get_create_story_url() ); ?>" class="fanfic-button fanfic-action-primary">
				<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Create New Story', 'fanfiction-manager' ), 'dashicons-plus-alt' ) ); ?>
			</a>
		<?php endif; ?>

		<a href="<?php echo esc_url( fanfic_get_dashboard_url() . '#my-stories' ); ?>" class="fanfic-button fanfic-action-secondary">
			<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'View My Stories', 'fanfiction-manager' ), 'dashicons-portfolio' ) ); ?>
		</a>

		<a href="<?php echo esc_url( fanfic_get_edit_profile_url() ); ?>" class="fanfic-button fanfic-action-secondary">
			<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit Profile', 'fanfiction-manager' ), 'dashicons-admin-users' ) ); ?>
		</a>
	</div>
</section>

<!-- Main Dashboard Content -->
<div class="fanfic-dashboard-main">
	<div class="fanfic-dashboard-primary">
		<?php if ( $coauthors_enabled && ! empty( $pending_invitations ) ) : ?>
			<section class="fanfic-dashboard-invitations" aria-labelledby="coauthor-invitations-heading">
				<h2 id="coauthor-invitations-heading"><?php esc_html_e( 'Pending Co-Author Invitations', 'fanfiction-manager' ); ?></h2>
				<div class="fanfic-invitations-list">
					<?php foreach ( $pending_invitations as $invitation ) : ?>
						<?php
						$story_id = isset( $invitation->story_id ) ? absint( $invitation->story_id ) : 0;
						if ( ! $story_id ) {
							continue;
						}
						$story_link = get_permalink( $story_id );
						$story_title = isset( $invitation->story_title ) ? (string) $invitation->story_title : '';
						$inviter_name = isset( $invitation->inviter_name ) ? (string) $invitation->inviter_name : '';
						?>
						<div class="fanfic-invitation-item">
							<p class="fanfic-invitation-text">
								<?php
								printf(
									/* translators: 1: inviter display name, 2: story title with link. */
									esc_html__( '%1$s invited you to co-author %2$s.', 'fanfiction-manager' ),
									esc_html( $inviter_name ),
									'"' . esc_html( $story_title ) . '"'
								);
								?>
								<?php if ( $story_link ) : ?>
									<a href="<?php echo esc_url( $story_link ); ?>" class="fanfic-invitation-story-link"><?php esc_html_e( 'View Story', 'fanfiction-manager' ); ?></a>
								<?php endif; ?>
							</p>
							<div class="fanfic-invitation-actions">
								<button type="button" class="fanfic-button fanfic-accept-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Accept', 'fanfiction-manager' ), 'dashicons-yes' ) ); ?>
								</button>
								<button type="button" class="fanfic-button danger fanfic-refuse-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Refuse', 'fanfiction-manager' ), 'dashicons-no-alt' ) ); ?>
								</button>
								<button type="button" class="fanfic-button danger fanfic-block-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Refuse & Block', 'fanfiction-manager' ), 'dashicons-lock' ) ); ?>
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $series_invitations ) : ?>
			<section class="fanfic-dashboard-invitations" id="series-invitations" aria-labelledby="series-invitations-heading">
				<h2 id="series-invitations-heading"><?php esc_html_e( 'Pending Series Invitations', 'fanfiction-manager' ); ?></h2>
				<div class="fanfic-invitations-list">
					<?php foreach ( $series_invitations as $invitation ) : ?>
						<?php
						$inviter = get_userdata( $invitation->invited_by );
						?>
						<div class="fanfic-invitation-item">
							<p class="fanfic-invitation-text">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: user name, 2: story title, 3: series title */
										__( '%1$s is asking to add "%2$s" to the series "%3$s".', 'fanfiction-manager' ),
										$inviter ? $inviter->display_name : __( 'Someone', 'fanfiction-manager' ),
										get_post_field( 'post_title', $invitation->story_id ),
										get_post_field( 'post_title', $invitation->series_id )
									)
								);
								?>
								<?php if ( Fanfic_Series::get_visible_story_ids( $invitation->series_id ) ) : ?>
									<a href="<?php echo esc_url( get_permalink( $invitation->series_id ) ); ?>" class="fanfic-invitation-story-link"><?php esc_html_e( 'View Series', 'fanfiction-manager' ); ?></a>
								<?php endif; ?>
							</p>
							<form method="post" class="fanfic-invitation-actions">
								<?php
								Fanfic_Series::render_form_fields( $invitation->series_id, $invitation->story_id );
								Fanfic_Series::render_form_button( 'accept', __( 'Accept', 'fanfiction-manager' ), 'dashicons-yes' );
								Fanfic_Series::render_form_button( 'refuse', __( 'Refuse', 'fanfiction-manager' ), 'dashicons-no-alt', 'danger' );
								Fanfic_Series::render_form_button( 'block', __( 'Refuse & Block', 'fanfiction-manager' ), 'dashicons-lock', 'danger' );
								?>
							</form>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$dashboard_threads = class_exists( 'Fanfic_Moderation_Messages' )
			? Fanfic_Moderation_Messages::get_messages(
				array(
					'author_id' => $current_user->ID,
					'orderby'   => 'last_message_at',
					'order'     => 'DESC',
					'limit'     => 20,
				)
			)
			: array();
		$dashboard_unread_threads = 0;
		foreach ( $dashboard_threads as $dashboard_thread ) {
			if ( ! empty( $dashboard_thread['unread_for_author'] ) ) {
				$dashboard_unread_threads++;
			}
		}
		?>
		<section class="fanfic-dashboard-messages" id="moderation-messages" aria-labelledby="moderation-messages-heading">
			<h2 id="moderation-messages-heading">
				<?php esc_html_e( 'Moderation Messages', 'fanfiction-manager' ); ?>
				<?php if ( $dashboard_unread_threads > 0 ) : ?>
					<span class="fanfic-badge fanfic-badge--count" data-badge-type="count" data-badge-scope="moderation-messages-unread" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of conversations */ _n( '%d unread conversation', '%d unread conversations', $dashboard_unread_threads, 'fanfiction-manager' ), $dashboard_unread_threads ) ); ?>">
						<?php echo esc_html( $dashboard_unread_threads ); ?>
					</span>
				<?php endif; ?>
			</h2>

			<?php if ( ! empty( $dashboard_threads ) ) : ?>
				<div class="fanfic-stories-table-wrapper">
					<table class="fanfic-stories-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Context', 'fanfiction-manager' ); ?></th>
								<th><?php esc_html_e( 'Latest message', 'fanfiction-manager' ); ?></th>
								<th><?php esc_html_e( 'Status', 'fanfiction-manager' ); ?></th>
								<th><?php esc_html_e( 'Updated', 'fanfiction-manager' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $dashboard_threads as $thread ) : ?>
								<?php
								$thread_id      = isset( $thread['id'] ) ? absint( $thread['id'] ) : 0;
								$thread_status  = isset( $thread['status'] ) ? sanitize_key( $thread['status'] ) : '';
								$target_type    = isset( $thread['target_type'] ) ? sanitize_key( $thread['target_type'] ) : '';
								$target_id      = isset( $thread['target_id'] ) ? absint( $thread['target_id'] ) : 0;
								$thread_context = isset( $thread['thread_context'] ) ? sanitize_key( $thread['thread_context'] ) : 'restriction';
								$has_unread     = ! empty( $thread['unread_for_author'] );
								$is_open_thread = ( 'unread' === $thread_status );

								$context_label = __( 'Moderation conversation', 'fanfiction-manager' );
								$open_label    = __( 'Open Moderation Chat', 'fanfiction-manager' );
								if ( 'direct_profile' === $thread_context ) {
									$context_label = __( 'Direct message from moderation', 'fanfiction-manager' );
									$open_label    = __( 'Open Conversation', 'fanfiction-manager' );
								} elseif ( 'story' === $target_type || 'chapter' === $target_type ) {
									$target_post = get_post( $target_id );
									$type_label  = 'story' === $target_type ? __( 'Story', 'fanfiction-manager' ) : __( 'Chapter', 'fanfiction-manager' );
									$post_title  = $target_post ? $target_post->post_title : __( '(Deleted)', 'fanfiction-manager' );
									$context_label = sprintf( '%1$s: %2$s', $type_label, $post_title );
								} elseif ( 'user' === $target_type ) {
									$context_label = __( 'Account suspension', 'fanfiction-manager' );
								}

								$latest_message = isset( $thread['message'] ) ? wp_trim_words( wp_strip_all_tags( (string) $thread['message'] ), 16, '...' ) : '';
								$updated_raw    = ! empty( $thread['last_message_at'] ) ? $thread['last_message_at'] : ( isset( $thread['created_at'] ) ? $thread['created_at'] : '' );
								$updated_ts     = $updated_raw ? strtotime( $updated_raw ) : 0;
								$status_labels  = array(
									'unread'   => __( 'Open', 'fanfiction-manager' ),
									'ignored'  => __( 'Ignored', 'fanfiction-manager' ),
									'resolved' => __( 'Resolved', 'fanfiction-manager' ),
									'deleted'  => __( 'Deleted', 'fanfiction-manager' ),
								);
								$status_label = isset( $status_labels[ $thread_status ] ) ? $status_labels[ $thread_status ] : ucfirst( $thread_status );
								?>
								<tr>
									<td><?php echo esc_html( $context_label ); ?></td>
									<td><?php echo esc_html( $latest_message ); ?></td>
									<td>
										<?php echo esc_html( $status_label ); ?>
										<?php if ( $has_unread ) : ?>
											<span class="fanfic-badge is-info fanfic-badge-featured"><?php esc_html_e( 'New', 'fanfiction-manager' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<time datetime="<?php echo esc_attr( $updated_raw ? mysql2date( 'c', $updated_raw, false ) : '' ); ?>">
											<?php echo esc_html( $updated_ts ? wp_date( get_option( 'date_format' ), $updated_ts ) : '' ); ?>
										</time>
									</td>
									<td>
										<button
											type="button"
											class="fanfic-button small secondary fanfic-message-mod-btn<?php echo $is_open_thread ? ' fanfic-message-chat-active' : ''; ?><?php echo $has_unread ? ' fanfic-message-chat-has-unread' : ''; ?>"
											data-message-id="<?php echo esc_attr( $thread_id ); ?>"
											data-target-type="<?php echo esc_attr( $target_type ); ?>"
											data-target-id="<?php echo esc_attr( $target_id ); ?>"
											data-thread-context="<?php echo esc_attr( $thread_context ); ?>"
											data-open-label="<?php echo esc_attr( $open_label ); ?>"
											data-has-unread="<?php echo $has_unread ? '1' : '0'; ?>">
											<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'View Messages', 'fanfiction-manager' ), 'dashicons-email-alt' ) ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No moderation conversations yet.', 'fanfiction-manager' ); ?></p>
			<?php endif; ?>
		</section>

		<!-- Manage Stories Section -->
		<section class="fanfic-dashboard-stories" id="my-stories" aria-labelledby="stories-heading">
			<h2 id="stories-heading"><?php esc_html_e( 'Your Stories', 'fanfiction-manager' ); ?></h2>

			<?php
			$paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
			$posts_per_page = 10;

			$coauthored_ids = array();
			if ( $coauthors_enabled ) {
				$coauthored_ids = Fanfic_Coauthors::get_user_coauthored_stories( $user_id, 'accepted' );
			}

			$query_args = array(
				'post_type'      => 'fanfiction_story',
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				'posts_per_page' => $posts_per_page,
				'paged'          => $paged,
				'meta_key'       => '_fanfic_content_updated_date',
				'orderby'        => 'meta_value',
				'order'          => 'DESC',
				'author'         => $user_id,
			);
			if ( ! empty( $coauthored_ids ) ) {
				$query_args['fanfic_include_coauthored'] = $coauthored_ids;
			}

			// Query user's own + co-authored stories
			$query = new WP_Query( $query_args );

			// Pre-fetch chapter counts to avoid N+1 queries
			$chapter_counts = array();
			if ( $query->have_posts() ) {
				$story_ids = wp_list_pluck( $query->posts, 'ID' );

				global $wpdb;
				$story_ids_str = implode( ',', array_map( 'absint', $story_ids ) );
				$chapter_count_results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT post_parent, COUNT(*) as count
						FROM {$wpdb->posts}
						WHERE post_type = %s
						AND post_parent IN ({$story_ids_str})
						AND post_status IN ('publish', 'draft', 'pending', 'future')
						GROUP BY post_parent",
						'fanfiction_chapter'
					),
					OBJECT_K
				);

				foreach ( $chapter_count_results as $parent_id => $result ) {
					$chapter_counts[ $parent_id ] = (int) $result->count;
				}
			}

			?>

			<div class="fanfic-author-stories-manage">
				<?php if ( $query->have_posts() ) : ?>
					<?php $has_moderation_message_target = false; ?>
					<div class="fanfic-stories-table-wrapper">
						<table class="fanfic-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Status', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Chapters', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Views', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Updated', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php while ( $query->have_posts() ) : $query->the_post(); ?>
									<?php
									$story_id = get_the_ID();
									$is_blocked = (bool) get_post_meta( $story_id, '_fanfic_story_blocked', true );
									$is_original_author = ( (int) get_post_field( 'post_author', $story_id ) === (int) $user_id );
									$chapter_count = isset( $chapter_counts[ $story_id ] ) ? $chapter_counts[ $story_id ] : 0;
									$views = class_exists( 'Fanfic_Interactions' ) ? Fanfic_Interactions::get_story_views( $story_id ) : 0;
									$status_terms = wp_get_post_terms( $story_id, 'fanfiction_status' );
									$status_name = ! empty( $status_terms ) ? $status_terms[0]->name : esc_html__( 'Unknown', 'fanfiction-manager' );
									$post_status = get_post_status();
									$post_status_label = 'draft' === $post_status ? __( 'Hidden', 'fanfiction-manager' ) : ucfirst( $post_status );
									?>
									<tr>
										<td class="fanfic-story-title">
											<?php if ( $is_blocked ) : ?>
												<span><?php the_title(); ?></span>
												<span class="fanfic-badge is-danger fanfic-badge-blocked"><?php esc_html_e( 'Blocked', 'fanfiction-manager' ); ?></span>
											<?php else : ?>
												<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
											<?php endif; ?>
											<?php if ( 'publish' !== $post_status ) : ?>
												<span class="fanfic-badge is-warning fanfic-badge-draft"><?php echo esc_html( $post_status_label ); ?></span>
											<?php endif; ?>
											<?php if ( $coauthors_enabled && ! $is_original_author ) : ?>
												<span class="fanfic-badge is-info fanfic-badge-coauthor"><?php esc_html_e( 'Co-author', 'fanfiction-manager' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( $is_blocked ? __( 'Blocked', 'fanfiction-manager' ) : $status_name ); ?></td>
										<td><?php echo esc_html( $chapter_count ); ?></td>
										<td><span title="<?php echo esc_attr( Fanfic_Shortcodes::format_number( $views ) ); ?>" aria-label="<?php echo esc_attr( Fanfic_Shortcodes::format_number( $views ) ); ?>"><?php echo esc_html( Fanfic_Shortcodes::format_engagement_number( $views ) ); ?></span></td>
										<td>
											<?php
											$updated_datetime = fanfic_get_story_content_updated_date( $story_id );
											$updated_timestamp = $updated_datetime ? strtotime( $updated_datetime ) : false;
											?>
											<time datetime="<?php echo esc_attr( $updated_datetime ? mysql2date( 'c', $updated_datetime, false ) : '' ); ?>">
												<?php echo esc_html( $updated_timestamp ? wp_date( get_option( 'date_format' ), $updated_timestamp ) : '' ); ?>
											</time>
										</td>
										<td class="fanfic-story-actions">
											<?php if ( $is_banned_user ) : ?>
												<span class="fanfic-badge is-danger fanfic-badge-blocked">
													<?php esc_html_e( 'Suspended (read-only)', 'fanfiction-manager' ); ?>
												</span>
											<?php elseif ( $is_blocked ) : ?>
												<?php
												$has_moderation_message_target = true;
												$has_active_message = class_exists( 'Fanfic_Moderation_Messages' )
													? Fanfic_Moderation_Messages::has_active_message( $current_user->ID, 'story', $story_id )
													: false;
												$has_unread_reply = ( class_exists( 'Fanfic_Moderation_Messages' ) && method_exists( 'Fanfic_Moderation_Messages', 'active_thread_has_unread_for_author' ) )
													? Fanfic_Moderation_Messages::active_thread_has_unread_for_author( $current_user->ID, 'story', $story_id )
													: false;
												$message_blacklisted = class_exists( 'Fanfic_Blacklist' )
													? Fanfic_Blacklist::is_message_sender_blacklisted( $current_user->ID )
													: false;
												$is_story_chat_closed = function_exists( 'fanfic_is_mod_chat_closed' )
													? fanfic_is_mod_chat_closed( 'story', $story_id )
													: false;
												?>
												<span class="fanfic-button small disabled" data-tooltip="<?php echo esc_attr( fanfic_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit', 'fanfiction-manager' ), 'dashicons-edit' ) ); ?>
												</span>
												<span class="fanfic-button small disabled" data-tooltip="<?php echo esc_attr( fanfic_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Add Chapter', 'fanfiction-manager' ), 'dashicons-plus-alt' ) ); ?>
												</span>
												<span class="fanfic-button small danger disabled" data-tooltip="<?php echo esc_attr( fanfic_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Delete', 'fanfiction-manager' ), 'dashicons-trash' ) ); ?>
												</span>
												<?php if ( class_exists( 'Fanfic_Moderation_Messages' ) ) : ?>
													<?php if ( $is_story_chat_closed ) : ?>
														<button type="button" class="fanfic-button small secondary" disabled aria-disabled="true">
															<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Chat Closed', 'fanfiction-manager' ), 'dashicons-lock' ) ); ?>
														</button>
													<?php elseif ( $message_blacklisted && ! $has_active_message ) : ?>
														<button type="button" class="fanfic-button small secondary" disabled aria-disabled="true">
															<?php esc_html_e( 'Messaging Unavailable', 'fanfiction-manager' ); ?>
														</button>
													<?php else : ?>
														<button
															type="button"
															class="fanfic-button small secondary fanfic-message-mod-btn<?php echo $has_active_message ? ' fanfic-message-chat-active' : ''; ?><?php echo $has_unread_reply ? ' fanfic-message-chat-has-unread' : ''; ?>"
															data-target-type="story"
															data-target-id="<?php echo esc_attr( $story_id ); ?>"
															data-thread-context="restriction"
															data-open-label="<?php echo esc_attr( __( 'Open Moderation Chat', 'fanfiction-manager' ) ); ?>"
															data-has-unread="<?php echo $has_unread_reply ? '1' : '0'; ?>">
															<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Open Moderation Chat', 'fanfiction-manager' ), 'dashicons-email-alt' ) ); ?>
														</button>
													<?php endif; ?>
												<?php endif; ?>
											<?php else : ?>
												<a href="<?php echo esc_url( fanfic_get_edit_story_url( $story_id ) ); ?>" class="fanfic-button small">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit', 'fanfiction-manager' ), 'dashicons-edit' ) ); ?>
												</a>
												<a href="<?php echo esc_url( fanfic_get_edit_chapter_url( 0, $story_id ) ); ?>" class="fanfic-button small">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Add Chapter', 'fanfiction-manager' ), 'dashicons-plus-alt' ) ); ?>
												</a>
												<?php if ( $is_original_author && current_user_can( 'delete_fanfiction_story', $story_id ) ) : ?>
													<form method="post" style="display: inline;" onsubmit="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this story and all its chapters? This action cannot be undone.', 'fanfiction-manager' ); ?>');">
														<?php wp_nonce_field( 'fanfic_delete_story_' . $story_id, 'fanfic_delete_story_nonce' ); ?>
														<input type="hidden" name="fanfic_story_id" value="<?php echo esc_attr( $story_id ); ?>" />
														<input type="hidden" name="fanfic_delete_story_submit" value="1" />
														<button type="submit" class="fanfic-button small danger">
															<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Delete', 'fanfiction-manager' ), 'dashicons-trash' ) ); ?>
														</button>
													</form>
												<?php endif; ?>
											<?php endif; ?>
										</td>
									</tr>
								<?php endwhile; ?>
							</tbody>
						</table>
					</div>

					<?php
					// Pagination
					if ( $query->max_num_pages > 1 ) {
						echo '<div class="fanfic-pagination">';
						echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
							'total'   => $query->max_num_pages,
							'current' => $paged,
							'format'  => '?paged=%#%',
							'prev_text' => esc_html__( '&laquo; Previous', 'fanfiction-manager' ),
							'next_text' => esc_html__( 'Next &raquo;', 'fanfiction-manager' ),
						) );
						echo '</div>';
					}
					?>

				<?php else : ?>
					<div class="fanfic-empty-state">
						<p><?php esc_html_e( 'You have not created any stories yet.', 'fanfiction-manager' ); ?></p>
						<?php if ( ! $is_banned_user ) : ?>
							<a href="<?php echo esc_url( fanfic_get_create_story_url() ); ?>" class="fanfic-button">
								<?php esc_html_e( 'Create Your First Story', 'fanfiction-manager' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php wp_reset_postdata(); ?>
		</section>

		<?php if ( $series_enabled && $user_id ) : ?>
			<?php
			$own_series    = Fanfic_Series::get_user_series( $user_id );
			$other_entries = Fanfic_Series::get_author_entries( $user_id, Fanfic_Series::STATUS_ACCEPTED );
			?>
			<section class="fanfic-dashboard-series" id="my-series" aria-labelledby="series-heading">
				<h2 id="series-heading"><?php esc_html_e( 'Your Series', 'fanfiction-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Different stories that are read in order. For the universe, use the fandom.', 'fanfiction-manager' ); ?></p>

				<?php if ( $own_series ) : ?>
					<div class="fanfic-stories-table-wrapper">
						<table class="fanfic-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Stories', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $own_series as $series ) : ?>
									<tr>
										<td><a href="<?php echo esc_url( get_permalink( $series ) ); ?>"><?php echo esc_html( $series->post_title ); ?></a></td>
										<td><?php echo absint( count( Fanfic_Series::get_visible_story_ids( $series->ID ) ) ); ?></td>
										<td>
											<?php if ( ! $is_banned_user ) : ?>
												<a href="<?php echo esc_url( Fanfic_URL_Manager::get_instance()->get_edit_url( 'series', $series->ID ) ); ?>" class="fanfic-button small">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit', 'fanfiction-manager' ), 'dashicons-edit' ) ); ?>
												</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( Fanfic_Series::can_create( $user_id ) ) : ?>
					<form method="post" class="fanfic-form-field fanfic-inline-form">
						<?php Fanfic_Series::render_form_fields(); ?>
						<label for="fanfic_new_series_title"><?php esc_html_e( 'Title of the new series', 'fanfiction-manager' ); ?></label>
						<input type="text" id="fanfic_new_series_title" name="fanfic_series_title" class="fanfic-input" maxlength="200" required>
						<?php Fanfic_Series::render_form_button( 'create', __( 'Create Series', 'fanfiction-manager' ), 'dashicons-plus-alt' ); ?>
					</form>
				<?php endif; ?>

				<?php if ( $other_entries ) : ?>
					<h3><?php esc_html_e( 'Your stories in series of other people', 'fanfiction-manager' ); ?></h3>
					<div class="fanfic-stories-table-wrapper">
						<table class="fanfic-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Story', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Series', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $other_entries as $entry ) : ?>
									<tr>
										<td><?php echo esc_html( get_post_field( 'post_title', $entry->story_id ) ); ?></td>
										<td><?php echo esc_html( get_post_field( 'post_title', $entry->series_id ) ); ?></td>
										<td>
											<form method="post">
												<?php
												Fanfic_Series::render_form_fields( $entry->series_id, $entry->story_id );
												Fanfic_Series::render_form_button( 'withdraw', __( 'Withdraw Story', 'fanfiction-manager' ), 'dashicons-no-alt', 'small danger' );
												?>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( Fanfic_Collections::is_enabled() && $user_id ) : ?>
			<?php $own_collections = Fanfic_Collections::get_user_collections( $user_id ); ?>
			<section class="fanfic-dashboard-collections" id="my-collections" aria-labelledby="collections-heading">
				<h2 id="collections-heading"><?php esc_html_e( 'Your Collections', 'fanfiction-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Lists of stories you like, by any author.', 'fanfiction-manager' ); ?></p>

				<?php if ( $own_collections ) : ?>
					<div class="fanfic-stories-table-wrapper">
						<table class="fanfic-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Stories', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Visibility', 'fanfiction-manager' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fanfiction-manager' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $own_collections as $collection ) : ?>
									<tr>
										<td><a href="<?php echo esc_url( get_permalink( $collection ) ); ?>"><?php echo esc_html( $collection->post_title ); ?></a></td>
										<td><?php echo absint( count( Fanfic_Collections::get_visible_story_ids( $collection->ID ) ) ); ?></td>
										<td><?php echo esc_html( 'private' === $collection->post_status ? __( 'Private', 'fanfiction-manager' ) : __( 'Public', 'fanfiction-manager' ) ); ?></td>
										<td>
											<?php if ( ! $is_banned_user ) : ?>
												<a href="<?php echo esc_url( Fanfic_URL_Manager::get_instance()->get_edit_url( 'collection', $collection->ID ) ); ?>" class="fanfic-button small">
													<?php echo wp_kses_post( fanfic_get_button_content_markup( __( 'Edit', 'fanfiction-manager' ), 'dashicons-edit' ) ); ?>
												</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( Fanfic_Collections::can_create( $user_id ) ) : ?>
					<form method="post" class="fanfic-form-field fanfic-inline-form">
						<?php
						Fanfic_Collections::render_form_fields();
						Fanfic_Collections::render_create_fields();
						Fanfic_Collections::render_form_button( 'create', __( 'Create Collection', 'fanfiction-manager' ), 'dashicons-plus-alt' );
						?>
					</form>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php
		if ( $user_id ) {
			Fanfic_Author_Transfer::render_section( $user_id );
		}
		if ( function_exists( 'fanfic_render_moderation_message_modal' ) ) {
			fanfic_render_moderation_message_modal();
		}
		?>
	</div>

	<!-- Sidebar -->
	<aside class="fanfic-dashboard-sidebar" aria-labelledby="sidebar-heading">
		<h2 id="sidebar-heading" class="screen-reader-text"><?php esc_html_e( 'Dashboard Sidebar', 'fanfiction-manager' ); ?></h2>

		<!-- Notifications -->
		<?php
		$notif_per_page   = 30;
		$notif_all        = Fanfic_Notifications::get_user_notifications( $current_user->ID, false, $notif_per_page, 0 );
		$notif_unread     = Fanfic_Notifications::get_unread_count( $current_user->ID );
		$notif_total      = Fanfic_Notifications::get_total_count( $current_user->ID );
		$notif_has_more   = $notif_total > $notif_per_page;
		?>
		<section class="fanfic-dashboard-widget fanfic-notifications-widget" aria-labelledby="notifications-heading">
			<h3 id="notifications-heading">
				<?php esc_html_e( 'Notifications', 'fanfiction-manager' ); ?>
				<?php if ( $notif_unread > 0 ) : ?>
					<span class="fanfic-badge fanfic-badge--count" data-badge-type="count" data-badge-scope="notifications" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of notifications */ _n( '%d unread notification', '%d unread notifications', $notif_unread, 'fanfiction-manager' ), $notif_unread ) ); ?>">
						<?php echo esc_html( $notif_unread ); ?>
					</span>
				<?php endif; ?>
			</h3>
			<div class="fanfic-notifications-container" data-total="<?php echo esc_attr( $notif_total ); ?>">
				<?php if ( ! empty( $notif_all ) ) : ?>
					<div class="fanfic-notifications-list">
						<?php foreach ( $notif_all as $notification ) : ?>
							<?php
							$notif_data = json_decode( (string) $notification->data, true );
							$notif_url  = is_array( $notif_data ) && ! empty( $notif_data['post_url'] ) ? $notif_data['post_url'] : '';
							?>
							<div class="fanfic-notification-item fanfic-notification-<?php echo esc_attr( $notification->type ); ?>" data-notification-id="<?php echo esc_attr( $notification->id ); ?>">
								<div class="fanfic-notification-icon" aria-hidden="true">
									<?php
									switch ( $notification->type ) {
										case Fanfic_Notifications::TYPE_NEW_COMMENT:
										case Fanfic_Notifications::TYPE_COMMENT_REPLY:
											echo '<span class="dashicons dashicons-admin-comments"></span>';
											break;
										case Fanfic_Notifications::TYPE_NEW_CHAPTER:
										case Fanfic_Notifications::TYPE_NEW_STORY:
										case Fanfic_Notifications::TYPE_STORY_UPDATE:
										case Fanfic_Notifications::TYPE_CHAPTER_UPDATE:
										case Fanfic_Notifications::TYPE_STORY_STATUS_CHANGE:
											echo '<span class="dashicons dashicons-book-alt"></span>';
											break;
										case Fanfic_Notifications::TYPE_COAUTHOR_INVITE:
										case Fanfic_Notifications::TYPE_COAUTHOR_ACCEPTED:
										case Fanfic_Notifications::TYPE_COAUTHOR_REFUSED:
										case Fanfic_Notifications::TYPE_COAUTHOR_REMOVED:
										case Fanfic_Notifications::TYPE_COAUTHOR_DISABLED:
										case Fanfic_Notifications::TYPE_COAUTHOR_ENABLED:
											echo '<span class="dashicons dashicons-groups"></span>';
											break;
										case Fanfic_Notifications::TYPE_SERIES_INVITE:
										case Fanfic_Notifications::TYPE_SERIES_UPDATE:
										case Fanfic_Notifications::TYPE_SERIES_STORY:
											echo '<span class="dashicons dashicons-list-view"></span>';
											break;
										case Fanfic_Notifications::TYPE_USER_BANNED:
										case Fanfic_Notifications::TYPE_USER_UNBANNED:
											echo '<span class="dashicons dashicons-shield"></span>';
											break;
										default:
											echo '<span class="dashicons dashicons-bell"></span>';
											break;
									}
									?>
								</div>
								<div class="fanfic-notification-content">
									<p class="fanfic-notification-message">
										<?php if ( $notif_url ) : ?>
											<a href="<?php echo esc_url( $notif_url ); ?>"><?php echo esc_html( $notification->message ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $notification->message ); ?>
										<?php endif; ?>
									</p>
									<time class="fanfic-notification-timestamp" datetime="<?php echo esc_attr( $notification->created_at ); ?>">
										<?php echo esc_html( Fanfic_Notifications::get_relative_time( $notification->created_at ) ); ?>
									</time>
								</div>
								<div class="fanfic-notification-actions">
									<button type="button"
										class="fanfic-notification-dismiss"
										data-notification-id="<?php echo esc_attr( $notification->id ); ?>"
										aria-label="<?php esc_attr_e( 'Dismiss notification', 'fanfiction-manager' ); ?>"
										title="<?php esc_attr_e( 'Dismiss', 'fanfiction-manager' ); ?>">
										<span class="dashicons dashicons-no-alt"></span>
									</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="fanfic-notifications-footer">
						<?php if ( $notif_has_more ) : ?>
							<button type="button"
								class="fanfic-notification-show-more"
								data-offset="<?php echo esc_attr( $notif_per_page ); ?>"
								data-total="<?php echo esc_attr( $notif_total ); ?>">
								<?php esc_html_e( 'Show more', 'fanfiction-manager' ); ?>
							</button>
						<?php endif; ?>
						<button type="button" class="fanfic-notification-clear-all">
							<?php esc_html_e( 'Clear all', 'fanfiction-manager' ); ?>
						</button>
					</div>

				<?php else : ?>
					<div class="fanfic-notifications-empty">
						<p><?php esc_html_e( 'No notifications', 'fanfiction-manager' ); ?></p>
					</div>
				<?php endif; ?>

				<div class="fanfic-notifications-loading" style="display: none;">
					<span class="spinner is-active"></span>
					<p><?php esc_html_e( 'Loading...', 'fanfiction-manager' ); ?></p>
				</div>
			</div>
		</section>

		<!-- Notification Settings -->
		<section class="fanfic-dashboard-widget fanfic-dashboard-notification-settings" id="notification-settings" aria-labelledby="notification-settings-heading">
			<h3 id="notification-settings-heading"><?php esc_html_e( 'Notification Settings', 'fanfiction-manager' ); ?></h3>
			<div class="fanfic-notification-settings">
				<?php if ( $notification_settings_saved ) : ?>
					<div class="fanfic-notice fanfic-notice-success">
						<p><?php esc_html_e( 'Settings saved successfully!', 'fanfiction-manager' ); ?></p>
					</div>
				<?php endif; ?>

				<form method="post" class="fanfic-settings-form">
					<?php wp_nonce_field( 'fanfic_notification_settings_' . $current_user->ID, 'fanfic_notification_settings_nonce' ); ?>

					<h3><?php esc_html_e( 'Email Notifications', 'fanfiction-manager' ); ?></h3>
					<div class="fanfic-settings-group">
						<label>
							<input type="checkbox" name="email_followed_stories" value="1" <?php checked( $notification_settings['email_followed_stories'], true ); ?>>
							<?php esc_html_e( 'Followed stories: new chapters and status changes', 'fanfiction-manager' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="email_followed_chapters" value="1" <?php checked( $notification_settings['email_followed_chapters'], true ); ?>>
							<?php esc_html_e( 'Followed chapters: chapter content updates', 'fanfiction-manager' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="email_followed_authors" value="1" <?php checked( $notification_settings['email_followed_authors'], true ); ?>>
							<?php esc_html_e( 'Followed authors: new stories and chapter updates', 'fanfiction-manager' ); ?>
						</label><br>
						<?php // Hidden, not removed, when series are off: saving the form must keep the choice. ?>
						<label<?php echo $series_enabled ? '' : ' hidden'; ?>>
							<input type="checkbox" name="email_followed_series" value="1" <?php checked( $notification_settings['email_followed_series'], true ); ?>>
							<?php esc_html_e( 'Followed series: new stories', 'fanfiction-manager' ); ?>
							<br>
						</label>
						<label>
							<input type="checkbox" name="email_new_comment" value="1" <?php checked( $notification_settings['email_new_comment'], true ); ?>>
							<?php esc_html_e( 'New comments on my stories and replies to my comments', 'fanfiction-manager' ); ?>
						</label>
					</div>

					<h3><?php esc_html_e( 'Dashboard Notifications', 'fanfiction-manager' ); ?></h3>
					<div class="fanfic-settings-group">
						<label>
							<input type="checkbox" name="inapp_new_chapter" value="1" <?php checked( $notification_settings['inapp_new_chapter'], true ); ?>>
							<?php esc_html_e( 'New chapter updates', 'fanfiction-manager' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="inapp_new_comment" value="1" <?php checked( $notification_settings['inapp_new_comment'], true ); ?>>
							<?php esc_html_e( 'New comments on my stories and replies to my comments', 'fanfiction-manager' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="inapp_author_update" value="1" <?php checked( $notification_settings['inapp_author_update'], true ); ?>>
							<?php esc_html_e( 'Story update notifications', 'fanfiction-manager' ); ?>
						</label><br>
						<label<?php echo $series_enabled ? '' : ' hidden'; ?>>
							<input type="checkbox" name="inapp_series_story" value="1" <?php checked( $notification_settings['inapp_series_story'], true ); ?>>
							<?php esc_html_e( 'New stories in followed series', 'fanfiction-manager' ); ?>
						</label>
					</div>

					<p class="fanfic-submit-wrapper">
						<input type="submit" name="fanfic_save_notification_settings" class="fanfic-button" value="<?php esc_attr_e( 'Save Settings', 'fanfiction-manager' ); ?>">
					</p>
				</form>
			</div>
		</section>

		<!-- Recent Activity (localStorage-based, rendered by JS) -->
		<section class="fanfic-dashboard-widget fanfic-notifications-widget" aria-labelledby="activity-heading">
			<h3 id="activity-heading"><?php esc_html_e( 'Recent Activity', 'fanfiction-manager' ); ?></h3>
			<div id="fanfic-recent-activity-list" class="fanfic-notifications-container">
				<div class="fanfic-notifications-empty">
					<p><?php esc_html_e( 'No recent activity', 'fanfiction-manager' ); ?></p>
				</div>
			</div>
		</section>

		<!-- Followed Stories -->
		<section class="fanfic-dashboard-widget" aria-labelledby="follows-stories-heading">
			<h3 id="follows-stories-heading"><?php esc_html_e( 'Followed Stories', 'fanfiction-manager' ); ?></h3>
			<div class="fanfic-user-follows fanfic-stories-page" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="story" data-current-offset="0">
				<div class="fanfic-follows-list fanfic-story-grid fanfic-followed-stories-grid">
					<?php
					echo Fanfic_Follows::render_user_follows_dashboard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						get_current_user_id(),
						'story',
						20,
						0
					);
					?>
				</div>
				<?php
				$total_story_follows = Fanfic_Follows::get_follows_count( get_current_user_id(), 'story' );
				if ( $total_story_follows > 20 ) :
				?>
					<button class="fanfic-load-more-follows" data-offset="20" data-follow-type="story">
						<?php esc_html_e( 'Show More', 'fanfiction-manager' ); ?>
					</button>
				<?php endif; ?>
				<div class="fanfic-follows-loading" style="display: none;">
					<?php esc_html_e( 'Loading...', 'fanfiction-manager' ); ?>
				</div>
			</div>
		</section>

		<!-- Followed Series -->
		<?php if ( $series_enabled ) : ?>
			<section class="fanfic-dashboard-widget" aria-labelledby="follows-series-heading">
				<h3 id="follows-series-heading"><?php esc_html_e( 'Followed Series', 'fanfiction-manager' ); ?></h3>
				<div class="fanfic-user-follows" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="series" data-current-offset="0">
					<div class="fanfic-follows-list">
						<?php echo Fanfic_Follows::render_user_follows_dashboard( get_current_user_id(), 'series', 20, 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
					</div>
					<?php if ( Fanfic_Follows::get_follows_count( get_current_user_id(), 'series' ) > 20 ) : ?>
						<button class="fanfic-load-more-follows" data-offset="20" data-follow-type="series">
							<?php esc_html_e( 'Show More', 'fanfiction-manager' ); ?>
						</button>
					<?php endif; ?>
					<div class="fanfic-follows-loading" style="display: none;">
						<?php esc_html_e( 'Loading...', 'fanfiction-manager' ); ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<!-- Bookmarked Chapters -->
		<section class="fanfic-dashboard-widget" aria-labelledby="follows-chapters-heading">
			<h3 id="follows-chapters-heading"><?php esc_html_e( 'Bookmarked Chapters', 'fanfiction-manager' ); ?></h3>
			<div class="fanfic-user-follows" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="chapter" data-current-offset="0">
				<div class="fanfic-follows-list">
					<?php
					echo Fanfic_Follows::render_user_follows_dashboard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						get_current_user_id(),
						'chapter',
						20,
						0
					);
					?>
				</div>
				<?php
				$total_chapter_follows = Fanfic_Follows::get_follows_count( get_current_user_id(), 'chapter' );
				if ( $total_chapter_follows > 20 ) :
				?>
					<button class="fanfic-load-more-follows" data-offset="20" data-follow-type="chapter">
						<?php esc_html_e( 'Show More', 'fanfiction-manager' ); ?>
					</button>
				<?php endif; ?>
				<div class="fanfic-follows-loading" style="display: none;">
					<?php esc_html_e( 'Loading...', 'fanfiction-manager' ); ?>
				</div>
			</div>
		</section>
	</aside>
</div>

<!-- Breadcrumb Navigation (Bottom) -->
<?php fanfic_render_breadcrumb( 'dashboard', array( 'position' => 'bottom' ) ); ?>

<!-- Inline Script for Message Dismissal -->
<script>
(function() {
	// Close button functionality for messages
	document.addEventListener('DOMContentLoaded', function() {
		var closeButtons = document.querySelectorAll('.fanfic-message-close');
		closeButtons.forEach(function(button) {
			button.addEventListener('click', function() {
				var message = this.closest('.fanfic-message');
				if (message) {
					message.style.opacity = '0';
					message.style.transform = 'translateY(-10px)';
					setTimeout(function() {
						message.remove();
					}, 300);
				}
			});
		});
	});
})();
</script>
