<?php
/**
 * Emails that the site could not send
 *
 * @package Fictopolis
 * @since 1.0.63
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Emails_Admin {

	/**
	 * Show the emails that failed, in common words.
	 *
	 * @return void
	 */
	public static function render() {
		$failed = Fictop_Email_Sender::get_failed_emails();
		$types  = Fictop_Notifications::get_notification_types();
		?>
		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'Emails that did not go out', 'fictopolis' ); ?></h2>
				<?php if ( $failed ) : ?>
					<p><?php esc_html_e( 'The site could not send these emails in the last 7 days. If there are many, ask the company that hosts your site if it can send emails.', 'fictopolis' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'All the emails of the last 7 days went out.', 'fictopolis' ); ?></p>
				<?php endif; ?>
			</div>
			<?php foreach ( $failed as $email ) : ?>
				<?php $user = $email['user_id'] ? get_userdata( $email['user_id'] ) : false; ?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( isset( $types[ $email['notification_type'] ] ) ? $types[ $email['notification_type'] ] : $email['notification_type'] ); ?></strong>
						<p>
							<?php
							/* translators: %s: name of a person */
							echo esc_html( sprintf( __( 'To: %s', 'fictopolis' ), $user ? $user->display_name : __( 'a reader without an account', 'fictopolis' ) ) );
							?>
						</p>
					</div>
					<div class="fictop-option-control">
						<?php
						// The time is already the local time of the site.
						echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $email['timestamp'] ) );
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
