<?php
/**
 * Dashboard, in the tab of what the member reads: all that they follow, and the last things they did on this device
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_follow_types = array(
	'story'   => __( 'Followed Stories', 'fictopolis' ),
	'series'  => __( 'Followed Series', 'fictopolis' ),
	'author'  => __( 'Followed Authors', 'fictopolis' ),
	'chapter' => __( 'Favorite Chapters', 'fictopolis' ),
);
if ( ! $fictop_series_enabled ) {
	unset( $fictop_follow_types['series'] );
}

$fictop_follow_lists = array();
foreach ( array_keys( $fictop_follow_types ) as $fictop_follow_type ) {
	$fictop_follow_lists[ $fictop_follow_type ] = Fictop_Follows::render_user_follows_dashboard( get_current_user_id(), $fictop_follow_type );
}
$fictop_follow_lists = array_filter( $fictop_follow_lists );
?>
<section id="what-i-follow" aria-labelledby="follows-heading">
	<h2 id="follows-heading"><?php esc_html_e( 'What I follow', 'fictopolis' ); ?></h2>
	<?php if ( ! $fictop_follow_lists ) : ?>
		<p class="description"><?php esc_html_e( 'No follows found.', 'fictopolis' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $fictop_follow_lists as $fictop_follow_type => $fictop_follow_list ) : ?>
		<h3><?php echo esc_html( $fictop_follow_types[ $fictop_follow_type ] ); ?></h3>
		<div class="fictop-user-follows<?php echo 'story' === $fictop_follow_type ? ' fictop-stories-page' : ''; ?>" data-follow-type="<?php echo esc_attr( $fictop_follow_type ); ?>">
			<div class="fictop-follows-list<?php echo 'story' === $fictop_follow_type ? ' fictop-story-grid fictop-followed-stories-grid' : ''; ?>">
				<?php echo $fictop_follow_list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
			</div>
			<?php if ( Fictop_Follows::get_follows_count( get_current_user_id(), $fictop_follow_type ) > 20 ) : ?>
				<button type="button" class="fictop-load-more-follows" data-offset="20"><?php esc_html_e( 'Show More', 'fictopolis' ); ?></button>
			<?php endif; ?>
			<div class="fictop-follows-loading" style="display: none;"><?php esc_html_e( 'Loading...', 'fictopolis' ); ?></div>
		</div>
	<?php endforeach; ?>
</section>

<!-- Recent Activity (localStorage-based, rendered by JS) -->
<section class="fictop-notifications-widget" aria-labelledby="activity-heading">
	<h2 id="activity-heading"><?php esc_html_e( 'Recent Activity', 'fictopolis' ); ?></h2>
	<div id="fictop-recent-activity-list" class="fictop-notifications-container">
		<div class="fictop-notifications-empty">
			<p><?php esc_html_e( 'No recent activity', 'fictopolis' ); ?></p>
		</div>
	</div>
</section>
