<?php
/**
 * Dashboard: all that the member follows, and the last things they did on this device
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p><a href="<?php echo esc_url( fictop_get_dashboard_url( 'read' ) ); ?>"><?php esc_html_e( 'Back to Reading', 'fictopolis' ); ?></a></p>

<!-- Followed Stories -->
<section class="fictop-dashboard-widget" aria-labelledby="follows-stories-heading">
	<h2 id="follows-stories-heading"><?php esc_html_e( 'Followed Stories', 'fictopolis' ); ?></h2>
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
		<h2 id="follows-series-heading"><?php esc_html_e( 'Followed Series', 'fictopolis' ); ?></h2>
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
	<h2 id="follows-chapters-heading"><?php esc_html_e( 'Bookmarked Chapters', 'fictopolis' ); ?></h2>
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

<!-- Recent Activity (localStorage-based, rendered by JS) -->
<section class="fictop-dashboard-widget fictop-notifications-widget" aria-labelledby="activity-heading">
	<h2 id="activity-heading"><?php esc_html_e( 'Recent Activity', 'fictopolis' ); ?></h2>
	<div id="fictop-recent-activity-list" class="fictop-notifications-container">
		<div class="fictop-notifications-empty">
			<p><?php esc_html_e( 'No recent activity', 'fictopolis' ); ?></p>
		</div>
	</div>
</section>
