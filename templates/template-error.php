<?php
/**
 * Error Page Template
 *
 * Displays the message of the error that Fanfic_System_Pages found.
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$error_message = fanfic_get_error_message_by_code( get_query_var( 'fanfic_error' ) );
if ( '' === $error_message ) {
	$error_message = __( 'Something went wrong. Please try again.', 'fanfiction-manager' );
}

$main_page_url = fanfic_get_main_url();
if ( empty( $main_page_url ) ) {
	$main_page_url = home_url( '/' );
}
?>
<section class="fanfic-content-section fanfic-fullpage-message">
	<div class="fanfic-message fanfic-message-error fanfic-message-fullpage">
		<span class="fanfic-message-icon" aria-hidden="true">&#9888;</span>
		<div class="fanfic-message-content">
			<h1 class="fanfic-message-title"><?php esc_html_e( 'Error', 'fanfiction-manager' ); ?></h1>
			<p class="fanfic-message-text"><?php echo esc_html( $error_message ); ?></p>
			<div class="fanfic-message-actions">
				<a href="<?php echo esc_url( $main_page_url ); ?>" class="fanfic-button">
					<?php esc_html_e( 'Go to Main Page', 'fanfiction-manager' ); ?>
				</a>
			</div>
		</div>
	</div>
</section>
