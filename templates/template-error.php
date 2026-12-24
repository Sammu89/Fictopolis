<?php
/**
 * Error Page Template
 *
 * Displays error messages passed via URL parameters or session.
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Use generic message if no specific error provided
if ( empty( $error_message ) ) {
	$error_message = __( 'Something went wrong. Please try again.', 'fanfiction-manager' );
}

// Get main page URL for back link
$main_page_url = fanfic_get_main_url();
if ( empty( $main_page_url ) ) {
	$main_page_url = home_url( '/' );
}
?>
<section class="fanfic-content-section fanfic-fullpage-message" role="alert" aria-live="assertive">
	<div class="fanfic-message fanfic-message-error fanfic-message-fullpage">
		<span class="fanfic-message-icon" aria-hidden="true">&#9888;</span>
		<span class="fanfic-message-content">
			<strong class="fanfic-message-title"><?php esc_html_e( 'Error', 'fanfiction-manager' ); ?></strong>
			<span class="fanfic-message-text"><?php echo esc_html( $error_message ); ?></span>
			<span class="fanfic-message-actions">
				<a href="<?php echo esc_url( $main_page_url ); ?>" class="fanfic-button">
					<?php esc_html_e( 'Go to Main Page', 'fanfiction-manager' ); ?>
				</a>
			</span>
		</span>
	</div>
</section>
