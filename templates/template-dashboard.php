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
 * @package Fictopolis
 * @since 1.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if user is effectively logged in for fanfiction rendering.
if ( ! fictop_effective_is_user_logged_in() ) {
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the method.
	echo Fictop_System_Pages::get_message_html(
		'private',
		__( 'Log in to continue', 'fictopolis' ),
		__( 'Your dashboard has your stories, your notifications and what you are reading.', 'fictopolis' ),
		'<div class="fictop-buttons"><a href="' . esc_url( wp_login_url( fictop_get_current_url() ) ) . '" class="fictop-button">' . esc_html__( 'Log In', 'fictopolis' ) . '</a></div>'
	);
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$current_user = wp_get_current_user();
$is_banned_user = fictop_is_user_suspended( $current_user->ID );
$notification_settings_saved = false;

if ( isset( $_POST['fictop_save_notification_settings'] ) &&
	isset( $_POST['fictop_notification_settings_nonce'] ) &&
	wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_notification_settings_nonce'] ) ), 'fictop_notification_settings_' . $current_user->ID )
) {
	Fictop_Notification_Preferences::save_from_request( $current_user->ID );
	$notification_settings_saved = true;
}

$notification_settings = Fictop_Notification_Preferences::get_settings( $current_user->ID );

// Check if user can access dashboard.
// Banned users keep read-only dashboard/profile access.
if ( ! fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' ) && ! $is_banned_user ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content"><?php esc_html_e( 'Access Denied: You do not have permission to view the author dashboard.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

$user_id = fictop_get_effective_current_user_id();

$coauthors_enabled = class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled();
$pending_invitations = $coauthors_enabled ? Fictop_Coauthors::get_pending_invitations( $user_id ) : array();

$series_enabled     = Fictop_Series::is_enabled();
$series_invitations = $series_enabled && $user_id && ! $is_banned_user ? Fictop_Series::get_author_entries( $user_id, Fictop_Series::STATUS_PENDING ) : array();
?>

<?php
// Inject flash messages and legacy URL errors into the dashboard alerts zone.
add_action( 'fictop_page_alerts', function( $context ) {
	if ( 'dashboard' !== $context ) {
		return;
	}

	Fictop_Flash_Messages::render_messages();

	if ( isset( $_GET['error'] ) ) {
		printf(
			"<div class='fictop-message fictop-message-error' role='alert'><span class='fictop-message-icon' aria-hidden='true'>&#10007;</span><span class='fictop-message-content'>%s</span><button class='fictop-message-close' aria-label='%s'>&times;</button></div>",
			esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ),
			esc_attr__( 'Dismiss message', 'fictopolis' )
		);
	}
} );

fictop_render_page_header( 'dashboard' );
?>

<!-- Dashboard Header / Profile -->
<header class="fictop-dashboard-header">
	<div class="fictop-dashboard-hero">
		<div class="fictop-dashboard-avatar">
			<?php echo get_avatar( $current_user->ID, 80, '', $current_user->display_name, array( 'class' => 'fictop-avatar-image', 'loading' => 'lazy' ) ); ?>
		</div>
		<div class="fictop-dashboard-welcome">
			<h2 class="fictop-dashboard-title">
				<?php
				/* translators: %s: User display name */
				printf( esc_html__( 'Welcome back, %s!', 'fictopolis' ), esc_html( $current_user->display_name ) );
				?>
			</h2>
			<?php if ( ! empty( $current_user->description ) ) : ?>
				<p class="fictop-dashboard-bio"><?php echo nl2br( esc_html( $current_user->description ) ); ?></p>
			<?php endif; ?>
			<p class="fictop-dashboard-meta">
				<?php
				/* translators: %s: registration date */
				printf( esc_html__( 'Joined %s', 'fictopolis' ), esc_html( date_i18n( get_option( 'date_format' ), strtotime( $current_user->user_registered ) ) ) );
				?>
			</p>
			<div class="fictop-dashboard-profile-links">
				<?php
				$fictop_public_profile_url = function_exists( 'fictop_get_user_profile_url' ) ? fictop_get_user_profile_url( $current_user ) : '';
				$fictop_edit_profile_url   = function_exists( 'fictop_get_edit_profile_url' ) ? fictop_get_edit_profile_url( $current_user->ID ) : '';
				?>
				<?php if ( $fictop_public_profile_url ) : ?>
					<a href="<?php echo esc_url( $fictop_public_profile_url ); ?>" class="fictop-button secondary">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View Profile', 'fictopolis' ), 'dashicons-admin-users' ) ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $fictop_edit_profile_url ) : ?>
					<a href="<?php echo esc_url( $fictop_edit_profile_url ); ?>" class="fictop-button secondary">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit Profile', 'fictopolis' ), 'dashicons-edit' ) ); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="fictop-button secondary">
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Log Out', 'fictopolis' ), 'dashicons-exit' ) ); ?>
				</a>
			</div>
		</div>
	</div>
</header>

<!-- Statistics Cards -->
<section class="fictop-dashboard-stats" aria-labelledby="stats-heading">
	<h2 id="stats-heading" class="screen-reader-text"><?php esc_html_e( 'Your Statistics', 'fictopolis' ); ?></h2>

	<div class="fictop-stats-grid">
		<!-- Total Stories -->
		<div class="fictop-stat-card">
			<div class="fictop-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-book"></span>
			</div>
			<div class="fictop-stat-content">
				<h3 class="fictop-stat-label"><?php esc_html_e( 'Total Stories', 'fictopolis' ); ?></h3>
				<p class="fictop-stat-value"><?php echo esc_html( Fictop_Shortcodes_Author::get_story_count() ); ?></p>
			</div>
		</div>

		<!-- Total Chapters -->
		<div class="fictop-stat-card">
			<div class="fictop-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-media-document"></span>
			</div>
			<div class="fictop-stat-content">
				<h3 class="fictop-stat-label"><?php esc_html_e( 'Total Chapters', 'fictopolis' ); ?></h3>
				<p class="fictop-stat-value"><?php echo esc_html( Fictop_Shortcodes_Author::get_total_chapters() ); ?></p>
			</div>
		</div>

		<!-- Total Views -->
		<div class="fictop-stat-card">
			<div class="fictop-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-visibility"></span>
			</div>
			<div class="fictop-stat-content">
				<h3 class="fictop-stat-label"><?php esc_html_e( 'Total Views', 'fictopolis' ); ?></h3>
				<?php $total_views = (int) Fictop_Shortcodes_Author::get_total_views(); ?>
				<p class="fictop-stat-value" title="<?php echo esc_attr( Fictop_Shortcodes::format_number( $total_views ) ); ?>" aria-label="<?php echo esc_attr( Fictop_Shortcodes::format_number( $total_views ) ); ?>"><?php echo esc_html( Fictop_Shortcodes::format_engagement_number( $total_views ) ); ?></p>
			</div>
		</div>

		<!-- Followed Stories -->
		<div class="fictop-stat-card">
			<div class="fictop-stat-icon" aria-hidden="true">
				<span class="dashicons dashicons-heart"></span>
			</div>
			<div class="fictop-stat-content">
				<h3 class="fictop-stat-label"><?php esc_html_e( 'Followed Stories', 'fictopolis' ); ?></h3>
				<p class="fictop-stat-value"><?php echo esc_html( Fictop_Shortcodes_User::get_favorites_count() ); ?></p>
			</div>
		</div>
	</div>
</section>

<!-- Quick Actions -->
<section class="fictop-dashboard-actions" aria-labelledby="actions-heading">
	<h2 id="actions-heading"><?php esc_html_e( 'Quick Actions', 'fictopolis' ); ?></h2>

	<div class="fictop-actions-grid">
		<?php if ( ! $is_banned_user ) : ?>
			<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="fictop-button fictop-action-primary">
				<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Create New Story', 'fictopolis' ), 'dashicons-plus-alt' ) ); ?>
			</a>
		<?php endif; ?>

		<a href="<?php echo esc_url( fictop_get_dashboard_url() . '#my-stories' ); ?>" class="fictop-button fictop-action-secondary">
			<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View My Stories', 'fictopolis' ), 'dashicons-portfolio' ) ); ?>
		</a>

		<a href="<?php echo esc_url( fictop_get_edit_profile_url() ); ?>" class="fictop-button fictop-action-secondary">
			<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit Profile', 'fictopolis' ), 'dashicons-admin-users' ) ); ?>
		</a>
	</div>
</section>

<!-- Main Dashboard Content -->
<div class="fictop-dashboard-main">
	<div class="fictop-dashboard-primary">
		<?php if ( $coauthors_enabled && ! empty( $pending_invitations ) ) : ?>
			<section class="fictop-dashboard-invitations" aria-labelledby="coauthor-invitations-heading">
				<h2 id="coauthor-invitations-heading"><?php esc_html_e( 'Pending Co-Author Invitations', 'fictopolis' ); ?></h2>
				<div class="fictop-invitations-list">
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
						<div class="fictop-invitation-item">
							<p class="fictop-invitation-text">
								<?php
								printf(
									/* translators: 1: inviter display name, 2: story title with link. */
									esc_html__( '%1$s invited you to co-author %2$s.', 'fictopolis' ),
									esc_html( $inviter_name ),
									'"' . esc_html( $story_title ) . '"'
								);
								?>
								<?php if ( $story_link ) : ?>
									<a href="<?php echo esc_url( $story_link ); ?>" class="fictop-invitation-story-link"><?php esc_html_e( 'View Story', 'fictopolis' ); ?></a>
								<?php endif; ?>
							</p>
							<div class="fictop-invitation-actions">
								<button type="button" class="fictop-button fictop-accept-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Accept', 'fictopolis' ), 'dashicons-yes' ) ); ?>
								</button>
								<button type="button" class="fictop-button danger fictop-refuse-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Refuse', 'fictopolis' ), 'dashicons-no-alt' ) ); ?>
								</button>
								<button type="button" class="fictop-button danger fictop-block-invitation" data-story-id="<?php echo esc_attr( $story_id ); ?>">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Refuse & Block', 'fictopolis' ), 'dashicons-lock' ) ); ?>
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $series_invitations ) : ?>
			<section class="fictop-dashboard-invitations" id="series-invitations" aria-labelledby="series-invitations-heading">
				<h2 id="series-invitations-heading"><?php esc_html_e( 'Pending Series Invitations', 'fictopolis' ); ?></h2>
				<div class="fictop-invitations-list">
					<?php foreach ( $series_invitations as $invitation ) : ?>
						<?php
						$inviter = get_userdata( $invitation->invited_by );
						?>
						<div class="fictop-invitation-item">
							<p class="fictop-invitation-text">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: user name, 2: story title, 3: series title */
										__( '%1$s is asking to add "%2$s" to the series "%3$s".', 'fictopolis' ),
										$inviter ? $inviter->display_name : __( 'Someone', 'fictopolis' ),
										get_post_field( 'post_title', $invitation->story_id ),
										get_post_field( 'post_title', $invitation->series_id )
									)
								);
								?>
								<?php if ( Fictop_Series::get_visible_story_ids( $invitation->series_id ) ) : ?>
									<a href="<?php echo esc_url( get_permalink( $invitation->series_id ) ); ?>" class="fictop-invitation-story-link"><?php esc_html_e( 'View Series', 'fictopolis' ); ?></a>
								<?php endif; ?>
							</p>
							<form method="post" class="fictop-invitation-actions">
								<?php
								Fictop_Series::render_form_fields( $invitation->series_id, $invitation->story_id );
								Fictop_Series::render_form_button( 'accept', __( 'Accept', 'fictopolis' ), 'dashicons-yes' );
								Fictop_Series::render_form_button( 'refuse', __( 'Refuse', 'fictopolis' ), 'dashicons-no-alt', 'danger' );
								Fictop_Series::render_form_button( 'block', __( 'Refuse & Block', 'fictopolis' ), 'dashicons-lock', 'danger' );
								?>
							</form>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$dashboard_threads = class_exists( 'Fictop_Moderation_Messages' )
			? Fictop_Moderation_Messages::get_messages(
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
		<?php if ( $dashboard_threads || ! Fictop_Individual_Mode::is_active() ) : ?>
		<section class="fictop-dashboard-messages" id="moderation-messages" aria-labelledby="moderation-messages-heading">
			<h2 id="moderation-messages-heading">
				<?php esc_html_e( 'Moderation Messages', 'fictopolis' ); ?>
				<?php if ( $dashboard_unread_threads > 0 ) : ?>
					<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="moderation-messages-unread" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of conversations */ _n( '%d unread conversation', '%d unread conversations', $dashboard_unread_threads, 'fictopolis' ), $dashboard_unread_threads ) ); ?>">
						<?php echo esc_html( $dashboard_unread_threads ); ?>
					</span>
				<?php endif; ?>
			</h2>

			<?php if ( ! empty( $dashboard_threads ) ) : ?>
				<div class="fictop-stories-table-wrapper">
					<table class="fictop-stories-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Context', 'fictopolis' ); ?></th>
								<th><?php esc_html_e( 'Latest message', 'fictopolis' ); ?></th>
								<th><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
								<th><?php esc_html_e( 'Updated', 'fictopolis' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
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
								<tr>
									<td><?php echo esc_html( $context_label ); ?></td>
									<td><?php echo esc_html( $latest_message ); ?></td>
									<td>
										<?php echo esc_html( $status_label ); ?>
										<?php if ( $has_unread ) : ?>
											<span class="fictop-badge is-info fictop-badge-featured"><?php esc_html_e( 'New', 'fictopolis' ); ?></span>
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
											class="fictop-button small secondary fictop-message-mod-btn<?php echo $is_open_thread ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread ? ' fictop-message-chat-has-unread' : ''; ?>"
											data-message-id="<?php echo esc_attr( $thread_id ); ?>"
											data-target-type="<?php echo esc_attr( $target_type ); ?>"
											data-target-id="<?php echo esc_attr( $target_id ); ?>"
											data-thread-context="<?php echo esc_attr( $thread_context ); ?>"
											data-open-label="<?php echo esc_attr( $open_label ); ?>"
											data-has-unread="<?php echo $has_unread ? '1' : '0'; ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View Messages', 'fictopolis' ), 'dashicons-email-alt' ) ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No moderation conversations yet.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</section>
		<?php endif; ?>

		<!-- Manage Stories Section -->
		<section class="fictop-dashboard-stories" id="my-stories" aria-labelledby="stories-heading">
			<h2 id="stories-heading"><?php esc_html_e( 'Your Stories', 'fictopolis' ); ?></h2>

			<?php
			$paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
			$posts_per_page = 10;

			$coauthored_ids = array();
			if ( $coauthors_enabled ) {
				$coauthored_ids = Fictop_Coauthors::get_user_coauthored_stories( $user_id, 'accepted' );
			}

			$query_args = array(
				'post_type'      => 'fictopolis_story',
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				'posts_per_page' => $posts_per_page,
				'paged'          => $paged,
				'meta_key'       => '_fictop_content_updated_date',
				'orderby'        => 'meta_value',
				'order'          => 'DESC',
				'author'         => $user_id,
			);
			if ( ! empty( $coauthored_ids ) ) {
				$query_args['fictop_include_coauthored'] = $coauthored_ids;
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
						'fictopolis_chapter'
					),
					OBJECT_K
				);

				foreach ( $chapter_count_results as $parent_id => $result ) {
					$chapter_counts[ $parent_id ] = (int) $result->count;
				}
			}

			?>

			<div class="fictop-author-stories-manage">
				<?php if ( $query->have_posts() ) : ?>
					<?php $has_moderation_message_target = false; ?>
					<div class="fictop-stories-table-wrapper">
						<table class="fictop-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Status', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Chapters', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Views', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Updated', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php while ( $query->have_posts() ) : $query->the_post(); ?>
									<?php
									$story_id = get_the_ID();
									$is_blocked = (bool) get_post_meta( $story_id, '_fictop_story_blocked', true );
									$is_original_author = ( (int) get_post_field( 'post_author', $story_id ) === (int) $user_id );
									$chapter_count = isset( $chapter_counts[ $story_id ] ) ? $chapter_counts[ $story_id ] : 0;
									$views = class_exists( 'Fictop_Interactions' ) ? Fictop_Interactions::get_story_views( $story_id ) : 0;
									$status_terms = wp_get_post_terms( $story_id, 'fictopolis_status' );
									$status_name = ! empty( $status_terms ) ? $status_terms[0]->name : esc_html__( 'Unknown', 'fictopolis' );
									$post_status = get_post_status();
									$post_status_label = 'draft' === $post_status ? __( 'Hidden', 'fictopolis' ) : ucfirst( $post_status );
									?>
									<tr>
										<td class="fictop-story-title">
											<?php if ( $is_blocked ) : ?>
												<span><?php the_title(); ?></span>
												<span class="fictop-badge is-danger fictop-badge-blocked"><?php esc_html_e( 'Blocked', 'fictopolis' ); ?></span>
											<?php else : ?>
												<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
											<?php endif; ?>
											<?php if ( 'publish' !== $post_status ) : ?>
												<span class="fictop-badge is-warning fictop-badge-draft"><?php echo esc_html( $post_status_label ); ?></span>
											<?php endif; ?>
											<?php if ( $coauthors_enabled && ! $is_original_author ) : ?>
												<span class="fictop-badge is-info fictop-badge-coauthor"><?php esc_html_e( 'Co-author', 'fictopolis' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( $is_blocked ? __( 'Blocked', 'fictopolis' ) : $status_name ); ?></td>
										<td><?php echo esc_html( $chapter_count ); ?></td>
										<td><span title="<?php echo esc_attr( Fictop_Shortcodes::format_number( $views ) ); ?>" aria-label="<?php echo esc_attr( Fictop_Shortcodes::format_number( $views ) ); ?>"><?php echo esc_html( Fictop_Shortcodes::format_engagement_number( $views ) ); ?></span></td>
										<td>
											<?php
											$updated_datetime = fictop_get_story_content_updated_date( $story_id );
											$updated_timestamp = $updated_datetime ? strtotime( $updated_datetime ) : false;
											?>
											<time datetime="<?php echo esc_attr( $updated_datetime ? mysql2date( 'c', $updated_datetime, false ) : '' ); ?>">
												<?php echo esc_html( $updated_timestamp ? wp_date( get_option( 'date_format' ), $updated_timestamp ) : '' ); ?>
											</time>
										</td>
										<td class="fictop-story-actions">
											<?php if ( $is_banned_user ) : ?>
												<span class="fictop-badge is-danger fictop-badge-blocked">
													<?php esc_html_e( 'Suspended (read-only)', 'fictopolis' ); ?>
												</span>
											<?php elseif ( $is_blocked ) : ?>
												<?php
												$has_moderation_message_target = true;
												$has_active_message = class_exists( 'Fictop_Moderation_Messages' )
													? Fictop_Moderation_Messages::has_active_message( $current_user->ID, 'story', $story_id )
													: false;
												$has_unread_reply = ( class_exists( 'Fictop_Moderation_Messages' ) && method_exists( 'Fictop_Moderation_Messages', 'active_thread_has_unread_for_author' ) )
													? Fictop_Moderation_Messages::active_thread_has_unread_for_author( $current_user->ID, 'story', $story_id )
													: false;
												$message_blacklisted = class_exists( 'Fictop_Blacklist' )
													? Fictop_Blacklist::is_message_sender_blacklisted( $current_user->ID )
													: false;
												$is_story_chat_closed = function_exists( 'fictop_is_mod_chat_closed' )
													? fictop_is_mod_chat_closed( 'story', $story_id )
													: false;
												?>
												<span class="fictop-button small disabled" data-tooltip="<?php echo esc_attr( fictop_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
												</span>
												<span class="fictop-button small disabled" data-tooltip="<?php echo esc_attr( fictop_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt' ) ); ?>
												</span>
												<span class="fictop-button small danger disabled" data-tooltip="<?php echo esc_attr( fictop_get_blocked_story_message( $story_id ) ); ?>">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
												</span>
												<?php if ( class_exists( 'Fictop_Moderation_Messages' ) ) : ?>
													<?php if ( $is_story_chat_closed ) : ?>
														<button type="button" class="fictop-button small secondary" disabled aria-disabled="true">
															<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Chat Closed', 'fictopolis' ), 'dashicons-lock' ) ); ?>
														</button>
													<?php elseif ( $message_blacklisted && ! $has_active_message ) : ?>
														<button type="button" class="fictop-button small secondary" disabled aria-disabled="true">
															<?php esc_html_e( 'Messaging Unavailable', 'fictopolis' ); ?>
														</button>
													<?php else : ?>
														<button
															type="button"
															class="fictop-button small secondary fictop-message-mod-btn<?php echo $has_active_message ? ' fictop-message-chat-active' : ''; ?><?php echo $has_unread_reply ? ' fictop-message-chat-has-unread' : ''; ?>"
															data-target-type="story"
															data-target-id="<?php echo esc_attr( $story_id ); ?>"
															data-thread-context="restriction"
															data-open-label="<?php echo esc_attr( __( 'Open Moderation Chat', 'fictopolis' ) ); ?>"
															data-has-unread="<?php echo $has_unread_reply ? '1' : '0'; ?>">
															<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Open Moderation Chat', 'fictopolis' ), 'dashicons-email-alt' ) ); ?>
														</button>
													<?php endif; ?>
												<?php endif; ?>
											<?php else : ?>
												<a href="<?php echo esc_url( fictop_get_edit_story_url( $story_id ) ); ?>" class="fictop-button small">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
												</a>
												<a href="<?php echo esc_url( fictop_get_edit_chapter_url( 0, $story_id ) ); ?>" class="fictop-button small">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt' ) ); ?>
												</a>
												<?php if ( $is_original_author && current_user_can( 'delete_fictopolis_story', $story_id ) ) : ?>
													<form method="post" style="display: inline;" onsubmit="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this story and all its chapters? This action cannot be undone.', 'fictopolis' ); ?>');">
														<?php wp_nonce_field( 'fictop_delete_story_' . $story_id, 'fictop_delete_story_nonce' ); ?>
														<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $story_id ); ?>" />
														<input type="hidden" name="fictop_delete_story_submit" value="1" />
														<button type="submit" class="fictop-button small danger">
															<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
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
						echo '<div class="fictop-pagination">';
						echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
							'total'   => $query->max_num_pages,
							'current' => $paged,
							'format'  => '?paged=%#%',
							'prev_text' => esc_html__( '&laquo; Previous', 'fictopolis' ),
							'next_text' => esc_html__( 'Next &raquo;', 'fictopolis' ),
						) );
						echo '</div>';
					}
					?>

				<?php else : ?>
					<div class="fictop-empty-state">
						<p><?php esc_html_e( 'You have not created any stories yet.', 'fictopolis' ); ?></p>
						<?php if ( ! $is_banned_user ) : ?>
							<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="fictop-button">
								<?php esc_html_e( 'Create Your First Story', 'fictopolis' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php wp_reset_postdata(); ?>
		</section>

		<?php if ( $series_enabled && $user_id ) : ?>
			<?php
			$own_series    = Fictop_Series::get_user_series( $user_id );
			$other_entries = Fictop_Series::get_author_entries( $user_id, Fictop_Series::STATUS_ACCEPTED );
			?>
			<section class="fictop-dashboard-series" id="my-series" aria-labelledby="series-heading">
				<h2 id="series-heading"><?php esc_html_e( 'Your Series', 'fictopolis' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Different stories that are read in order. For the universe, use the fandom.', 'fictopolis' ); ?></p>

				<?php if ( $own_series ) : ?>
					<div class="fictop-stories-table-wrapper">
						<table class="fictop-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Stories', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $own_series as $series ) : ?>
									<tr>
										<td><a href="<?php echo esc_url( get_permalink( $series ) ); ?>"><?php echo esc_html( $series->post_title ); ?></a></td>
										<td><?php echo absint( count( Fictop_Series::get_visible_story_ids( $series->ID ) ) ); ?></td>
										<td>
											<?php if ( ! $is_banned_user ) : ?>
												<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $series->ID ) ); ?>" class="fictop-button small">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
												</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( Fictop_Series::can_create( $user_id ) ) : ?>
					<form method="post" class="fictop-form-field fictop-inline-form">
						<?php Fictop_Series::render_form_fields(); ?>
						<label for="fictop_new_series_title"><?php esc_html_e( 'Title of the new series', 'fictopolis' ); ?></label>
						<input type="text" id="fictop_new_series_title" name="fictop_series_title" class="fictop-input" maxlength="200" required>
						<?php Fictop_Series::render_form_button( 'create', __( 'Create Series', 'fictopolis' ), 'dashicons-plus-alt' ); ?>
					</form>
				<?php endif; ?>

				<?php if ( $other_entries ) : ?>
					<h3><?php esc_html_e( 'Your stories in series of other people', 'fictopolis' ); ?></h3>
					<div class="fictop-stories-table-wrapper">
						<table class="fictop-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Story', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Series', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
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
												Fictop_Series::render_form_fields( $entry->series_id, $entry->story_id );
												Fictop_Series::render_form_button( 'withdraw', __( 'Withdraw Story', 'fictopolis' ), 'dashicons-no-alt', 'small danger' );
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

		<?php if ( Fictop_Collections::is_enabled() && $user_id ) : ?>
			<?php $own_collections = Fictop_Collections::get_user_collections( $user_id ); ?>
			<section class="fictop-dashboard-collections" id="my-collections" aria-labelledby="collections-heading">
				<h2 id="collections-heading"><?php esc_html_e( 'Your Collections', 'fictopolis' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Lists of stories you like, by any author.', 'fictopolis' ); ?></p>

				<?php if ( $own_collections ) : ?>
					<div class="fictop-stories-table-wrapper">
						<table class="fictop-stories-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Title', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Stories', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Visibility', 'fictopolis' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $own_collections as $collection ) : ?>
									<tr>
										<td><a href="<?php echo esc_url( get_permalink( $collection ) ); ?>"><?php echo esc_html( $collection->post_title ); ?></a></td>
										<td><?php echo absint( count( Fictop_Collections::get_visible_story_ids( $collection->ID ) ) ); ?></td>
										<td><?php echo esc_html( 'private' === $collection->post_status ? __( 'Private', 'fictopolis' ) : __( 'Public', 'fictopolis' ) ); ?></td>
										<td>
											<?php if ( ! $is_banned_user ) : ?>
												<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $collection->ID ) ); ?>" class="fictop-button small">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
												</a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<?php if ( Fictop_Collections::can_create( $user_id ) ) : ?>
					<form method="post" class="fictop-form-field fictop-inline-form">
						<?php
						Fictop_Collections::render_form_fields();
						Fictop_Collections::render_create_fields();
						Fictop_Collections::render_form_button( 'create', __( 'Create Collection', 'fictopolis' ), 'dashicons-plus-alt' );
						?>
					</form>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php
		if ( $user_id ) {
			Fictop_Author_Transfer::render_section( $user_id );
		}
		if ( function_exists( 'fictop_render_moderation_message_modal' ) ) {
			fictop_render_moderation_message_modal();
		}
		?>
	</div>

	<!-- Sidebar -->
	<aside class="fictop-dashboard-sidebar" aria-labelledby="sidebar-heading">
		<h2 id="sidebar-heading" class="screen-reader-text"><?php esc_html_e( 'Dashboard Sidebar', 'fictopolis' ); ?></h2>

		<!-- Notifications -->
		<?php
		$notif_per_page   = 30;
		$notif_all        = Fictop_Notifications::get_user_notifications( $current_user->ID, false, $notif_per_page, 0 );
		$notif_unread     = Fictop_Notifications::get_unread_count( $current_user->ID );
		$notif_total      = Fictop_Notifications::get_total_count( $current_user->ID );
		$notif_has_more   = $notif_total > $notif_per_page;
		?>
		<section class="fictop-dashboard-widget fictop-notifications-widget" aria-labelledby="notifications-heading">
			<h3 id="notifications-heading">
				<?php esc_html_e( 'Notifications', 'fictopolis' ); ?>
				<?php if ( $notif_unread > 0 ) : ?>
					<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="notifications" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: number of notifications */ _n( '%d unread notification', '%d unread notifications', $notif_unread, 'fictopolis' ), $notif_unread ) ); ?>">
						<?php echo esc_html( $notif_unread ); ?>
					</span>
				<?php endif; ?>
			</h3>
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

		<!-- Notification Settings -->
		<section class="fictop-dashboard-widget fictop-dashboard-notification-settings" id="notification-settings" aria-labelledby="notification-settings-heading">
			<h3 id="notification-settings-heading"><?php esc_html_e( 'Notification Settings', 'fictopolis' ); ?></h3>
			<div class="fictop-notification-settings">
				<?php if ( $notification_settings_saved ) : ?>
					<div class="fictop-notice fictop-notice-success">
						<p><?php esc_html_e( 'Settings saved successfully!', 'fictopolis' ); ?></p>
					</div>
				<?php endif; ?>

				<form method="post" class="fictop-settings-form">
					<?php wp_nonce_field( 'fictop_notification_settings_' . $current_user->ID, 'fictop_notification_settings_nonce' ); ?>

					<?php
					// Hidden, not removed, when the site does not send them: saving the form must keep the choice.
					$email_settings = array(
						'email_followed_stories'  => __( 'Followed stories: new chapters and status changes', 'fictopolis' ),
						'email_followed_chapters' => __( 'Followed chapters: chapter content updates', 'fictopolis' ),
						'email_followed_authors'  => __( 'Followed authors: new stories and chapter updates', 'fictopolis' ),
						'email_followed_series'   => __( 'Followed series: new stories', 'fictopolis' ),
						'email_new_comment'       => __( 'New comments on my stories and replies to my comments', 'fictopolis' ),
					);
					$offered_emails = array_filter( array_keys( $email_settings ), array( 'Fictop_Notification_Preferences', 'is_offered' ) );
					if ( ! $series_enabled ) {
						$offered_emails = array_diff( $offered_emails, array( 'email_followed_series' ) );
					}
					?>
					<h3<?php echo $offered_emails ? '' : ' hidden'; ?>><?php esc_html_e( 'Email Notifications', 'fictopolis' ); ?></h3>
					<div class="fictop-settings-group"<?php echo $offered_emails ? '' : ' hidden'; ?>>
						<?php foreach ( $email_settings as $key => $label ) : ?>
							<label<?php echo in_array( $key, $offered_emails, true ) ? '' : ' hidden'; ?>>
								<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( $notification_settings[ $key ], true ); ?>>
								<?php echo esc_html( $label ); ?>
								<br>
							</label>
						<?php endforeach; ?>
					</div>

					<h3><?php esc_html_e( 'Dashboard Notifications', 'fictopolis' ); ?></h3>
					<div class="fictop-settings-group">
						<label>
							<input type="checkbox" name="inapp_new_chapter" value="1" <?php checked( $notification_settings['inapp_new_chapter'], true ); ?>>
							<?php esc_html_e( 'New chapter updates', 'fictopolis' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="inapp_new_comment" value="1" <?php checked( $notification_settings['inapp_new_comment'], true ); ?>>
							<?php esc_html_e( 'New comments on my stories and replies to my comments', 'fictopolis' ); ?>
						</label><br>
						<label>
							<input type="checkbox" name="inapp_author_update" value="1" <?php checked( $notification_settings['inapp_author_update'], true ); ?>>
							<?php esc_html_e( 'Story update notifications', 'fictopolis' ); ?>
						</label><br>
						<?php // Hidden, not removed, when series are off: saving the form must keep the choice. ?>
						<label<?php echo $series_enabled ? '' : ' hidden'; ?>>
							<input type="checkbox" name="inapp_series_story" value="1" <?php checked( $notification_settings['inapp_series_story'], true ); ?>>
							<?php esc_html_e( 'New stories in followed series', 'fictopolis' ); ?>
						</label>
					</div>

					<p class="fictop-submit-wrapper">
						<input type="submit" name="fictop_save_notification_settings" class="fictop-button" value="<?php esc_attr_e( 'Save Settings', 'fictopolis' ); ?>">
					</p>
				</form>
			</div>
		</section>

		<!-- Recent Activity (localStorage-based, rendered by JS) -->
		<section class="fictop-dashboard-widget fictop-notifications-widget" aria-labelledby="activity-heading">
			<h3 id="activity-heading"><?php esc_html_e( 'Recent Activity', 'fictopolis' ); ?></h3>
			<div id="fictop-recent-activity-list" class="fictop-notifications-container">
				<div class="fictop-notifications-empty">
					<p><?php esc_html_e( 'No recent activity', 'fictopolis' ); ?></p>
				</div>
			</div>
		</section>

		<!-- Followed Stories -->
		<section class="fictop-dashboard-widget" aria-labelledby="follows-stories-heading">
			<h3 id="follows-stories-heading"><?php esc_html_e( 'Followed Stories', 'fictopolis' ); ?></h3>
			<div class="fictop-user-follows fictop-stories-page" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="story" data-current-offset="0">
				<div class="fictop-follows-list fictop-story-grid fictop-followed-stories-grid">
					<?php
					echo Fictop_Follows::render_user_follows_dashboard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						get_current_user_id(),
						'story',
						20,
						0
					);
					?>
				</div>
				<?php
				$total_story_follows = Fictop_Follows::get_follows_count( get_current_user_id(), 'story' );
				if ( $total_story_follows > 20 ) :
				?>
					<button class="fictop-load-more-follows" data-offset="20" data-follow-type="story">
						<?php esc_html_e( 'Show More', 'fictopolis' ); ?>
					</button>
				<?php endif; ?>
				<div class="fictop-follows-loading" style="display: none;">
					<?php esc_html_e( 'Loading...', 'fictopolis' ); ?>
				</div>
			</div>
		</section>

		<!-- Followed Series -->
		<?php if ( $series_enabled ) : ?>
			<section class="fictop-dashboard-widget" aria-labelledby="follows-series-heading">
				<h3 id="follows-series-heading"><?php esc_html_e( 'Followed Series', 'fictopolis' ); ?></h3>
				<div class="fictop-user-follows" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="series" data-current-offset="0">
					<div class="fictop-follows-list">
						<?php echo Fictop_Follows::render_user_follows_dashboard( get_current_user_id(), 'series', 20, 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
					</div>
					<?php if ( Fictop_Follows::get_follows_count( get_current_user_id(), 'series' ) > 20 ) : ?>
						<button class="fictop-load-more-follows" data-offset="20" data-follow-type="series">
							<?php esc_html_e( 'Show More', 'fictopolis' ); ?>
						</button>
					<?php endif; ?>
					<div class="fictop-follows-loading" style="display: none;">
						<?php esc_html_e( 'Loading...', 'fictopolis' ); ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<!-- Bookmarked Chapters -->
		<section class="fictop-dashboard-widget" aria-labelledby="follows-chapters-heading">
			<h3 id="follows-chapters-heading"><?php esc_html_e( 'Bookmarked Chapters', 'fictopolis' ); ?></h3>
			<div class="fictop-user-follows" data-user-id="<?php echo absint( get_current_user_id() ); ?>" data-follow-type="chapter" data-current-offset="0">
				<div class="fictop-follows-list">
					<?php
					echo Fictop_Follows::render_user_follows_dashboard( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						get_current_user_id(),
						'chapter',
						20,
						0
					);
					?>
				</div>
				<?php
				$total_chapter_follows = Fictop_Follows::get_follows_count( get_current_user_id(), 'chapter' );
				if ( $total_chapter_follows > 20 ) :
				?>
					<button class="fictop-load-more-follows" data-offset="20" data-follow-type="chapter">
						<?php esc_html_e( 'Show More', 'fictopolis' ); ?>
					</button>
				<?php endif; ?>
				<div class="fictop-follows-loading" style="display: none;">
					<?php esc_html_e( 'Loading...', 'fictopolis' ); ?>
				</div>
			</div>
		</section>
	</aside>
</div>

<!-- Breadcrumb Navigation (Bottom) -->
<?php fictop_render_breadcrumb( 'dashboard', array( 'position' => 'bottom' ) ); ?>
