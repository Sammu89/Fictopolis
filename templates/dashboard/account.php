<?php
/**
 * Dashboard: profile, emails, files and session of the member
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="fictop-dashboard-account">
	<?php if ( ! $fictop_is_banned_user ) : ?>
		<div class="fictop-row">
			<div class="fictop-row-text">
				<strong><?php esc_html_e( 'My profile', 'fictopolis' ); ?></strong>
				<p><?php esc_html_e( 'Name, picture and text about you.', 'fictopolis' ); ?></p>
			</div>
			<a href="<?php echo esc_url( fictop_get_edit_profile_url( $fictop_current_user->ID ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Edit', 'fictopolis' ); ?><span class="screen-reader-text">: <?php esc_html_e( 'My profile', 'fictopolis' ); ?></span></a>
		</div>
	<?php endif; ?>

	<details<?php echo $fictop_notification_settings_saved ? ' open' : ''; ?>>
		<summary class="fictop-row">
			<span class="fictop-row-text">
				<strong><?php esc_html_e( 'What I receive', 'fictopolis' ); ?></strong>
				<span><?php esc_html_e( 'Emails and notifications about new chapters, comments and replies.', 'fictopolis' ); ?></span>
			</span>
			<span class="fictop-button small secondary" aria-hidden="true"><?php esc_html_e( 'Choose', 'fictopolis' ); ?></span>
		</summary>
		<div class="fictop-dashboard-account-body" id="notification-settings">
			<form method="post" class="fictop-settings-form">
				<?php wp_nonce_field( 'fictop_notification_settings_' . $fictop_current_user->ID, 'fictop_notification_settings_nonce' ); ?>

				<?php
				// Hidden, not removed, when the site does not send them: saving the form must keep the choice.
				$fictop_email_settings = array(
					'email_followed_stories'  => __( 'Followed stories: new chapters and status changes', 'fictopolis' ),
					'email_followed_chapters' => __( 'Favorite chapters: chapter content updates', 'fictopolis' ),
					'email_followed_authors'  => __( 'Followed authors: new stories and chapter updates', 'fictopolis' ),
					'email_followed_series'   => __( 'Followed series: new stories', 'fictopolis' ),
					'email_new_comment'       => __( 'New comments on my stories and replies to my comments', 'fictopolis' ),
				);
				$fictop_offered_emails = array_filter( array_keys( $fictop_email_settings ), array( 'Fictop_Notification_Preferences', 'is_offered' ) );
				if ( ! $fictop_series_enabled ) {
					$fictop_offered_emails = array_diff( $fictop_offered_emails, array( 'email_followed_series' ) );
				}
				?>
				<h3<?php echo $fictop_offered_emails ? '' : ' hidden'; ?>><?php esc_html_e( 'Email Notifications', 'fictopolis' ); ?></h3>
				<div class="fictop-settings-group"<?php echo $fictop_offered_emails ? '' : ' hidden'; ?>>
					<?php foreach ( $fictop_email_settings as $fictop_key => $fictop_label ) : ?>
						<label<?php echo in_array( $fictop_key, $fictop_offered_emails, true ) ? '' : ' hidden'; ?>>
							<input type="checkbox" name="<?php echo esc_attr( $fictop_key ); ?>" value="1" <?php checked( $fictop_notification_settings[ $fictop_key ], true ); ?>>
							<?php echo esc_html( $fictop_label ); ?>
							<br>
						</label>
					<?php endforeach; ?>
				</div>

				<h3><?php esc_html_e( 'Dashboard Notifications', 'fictopolis' ); ?></h3>
				<div class="fictop-settings-group">
					<label>
						<input type="checkbox" name="inapp_new_chapter" value="1" <?php checked( $fictop_notification_settings['inapp_new_chapter'], true ); ?>>
						<?php esc_html_e( 'New chapter updates', 'fictopolis' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="inapp_new_comment" value="1" <?php checked( $fictop_notification_settings['inapp_new_comment'], true ); ?>>
						<?php esc_html_e( 'New comments on my stories and replies to my comments', 'fictopolis' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="inapp_author_update" value="1" <?php checked( $fictop_notification_settings['inapp_author_update'], true ); ?>>
						<?php esc_html_e( 'Story update notifications', 'fictopolis' ); ?>
					</label><br>
					<?php // Hidden, not removed, when series are off: saving the form must keep the choice. ?>
					<label<?php echo $fictop_series_enabled ? '' : ' hidden'; ?>>
						<input type="checkbox" name="inapp_series_story" value="1" <?php checked( $fictop_notification_settings['inapp_series_story'], true ); ?>>
						<?php esc_html_e( 'New stories in followed series', 'fictopolis' ); ?>
					</label>
				</div>

				<p class="fictop-submit-wrapper">
					<input type="submit" name="fictop_save_notification_settings" class="fictop-button" value="<?php esc_attr_e( 'Save Settings', 'fictopolis' ); ?>">
				</p>
			</form>
		</div>
	</details>

	<?php if ( $fictop_has_writing_tools ) : ?>
		<details>
			<summary class="fictop-row">
				<span class="fictop-row-text">
					<strong><?php esc_html_e( 'Take your stories with you', 'fictopolis' ); ?></strong>
					<span><?php esc_html_e( 'Export them, or import the ones that you have on another site.', 'fictopolis' ); ?></span>
				</span>
				<span class="fictop-button small secondary" aria-hidden="true"><?php esc_html_e( 'Open', 'fictopolis' ); ?></span>
			</summary>
			<div class="fictop-dashboard-account-body">
				<?php Fictop_Author_Transfer::render_section( $fictop_user_id ); ?>
			</div>
		</details>
	<?php endif; ?>

	<div class="fictop-row">
		<div class="fictop-row-text">
			<strong><?php esc_html_e( 'Log Out', 'fictopolis' ); ?></strong>
			<p><?php esc_html_e( 'Ends the session on this device.', 'fictopolis' ); ?></p>
		</div>
		<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Log Out', 'fictopolis' ); ?></a>
	</div>
</div>
