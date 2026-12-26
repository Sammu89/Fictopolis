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
	<?php if ( ! $is_banned_user ) : ?>
		<div class="fictop-row">
			<div class="fictop-row-text">
				<strong><?php esc_html_e( 'My profile', 'fictopolis' ); ?></strong>
				<p><?php esc_html_e( 'Name, picture and text about you.', 'fictopolis' ); ?></p>
			</div>
			<a href="<?php echo esc_url( fictop_get_edit_profile_url( $current_user->ID ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Edit', 'fictopolis' ); ?><span class="screen-reader-text">: <?php esc_html_e( 'My profile', 'fictopolis' ); ?></span></a>
		</div>
	<?php endif; ?>

	<details<?php echo $notification_settings_saved ? ' open' : ''; ?>>
		<summary class="fictop-row">
			<span class="fictop-row-text">
				<strong><?php esc_html_e( 'What I receive', 'fictopolis' ); ?></strong>
				<span><?php esc_html_e( 'Emails and notifications about new chapters, comments and replies.', 'fictopolis' ); ?></span>
			</span>
			<span class="fictop-button small secondary" aria-hidden="true"><?php esc_html_e( 'Choose', 'fictopolis' ); ?></span>
		</summary>
		<div class="fictop-dashboard-account-body" id="notification-settings">
			<?php if ( $notification_settings_saved ) : ?>
				<div class="fictop-notice fictop-notice-success" role="status">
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
	</details>

	<details>
		<summary class="fictop-row">
			<span class="fictop-row-text">
				<strong><?php esc_html_e( 'Take your stories with you', 'fictopolis' ); ?></strong>
				<span><?php esc_html_e( 'Export them, or import the ones that you have on another site.', 'fictopolis' ); ?></span>
			</span>
			<span class="fictop-button small secondary" aria-hidden="true"><?php esc_html_e( 'Open', 'fictopolis' ); ?></span>
		</summary>
		<div class="fictop-dashboard-account-body">
			<?php Fictop_Author_Transfer::render_section( $user_id ); ?>
		</div>
	</details>

	<div class="fictop-row">
		<div class="fictop-row-text">
			<strong><?php esc_html_e( 'Log Out', 'fictopolis' ); ?></strong>
			<p><?php esc_html_e( 'Ends the session on this device.', 'fictopolis' ); ?></p>
		</div>
		<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Log Out', 'fictopolis' ); ?></a>
	</div>
</div>
