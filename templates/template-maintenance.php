<?php
/**
 * Maintenance Page Template
 *
 * Shown in place of the pages of the plugin while the maintenance mode is on.
 *
 * @package FanfictionManager
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="fanfic-content-section fanfic-fullpage-message">
	<div class="fanfic-message fanfic-message-warning fanfic-message-fullpage">
		<span class="fanfic-message-icon" aria-hidden="true">&#128736;</span>
		<div class="fanfic-message-content">
			<h1 class="fanfic-message-title"><?php esc_html_e( 'Maintenance', 'fanfiction-manager' ); ?></h1>
			<p class="fanfic-message-text"><?php esc_html_e( 'We are currently performing scheduled maintenance. Please check back soon.', 'fanfiction-manager' ); ?></p>
			<?php if ( Fanfic_System_Pages::can_skip_maintenance() ) : ?>
				<p class="fanfic-message-admin-notice">
					<strong><?php esc_html_e( 'Admin Notice:', 'fanfiction-manager' ); ?></strong>
					<?php
					if ( Fanfic_Settings::get_setting( 'maintenance_mode', false ) ) {
						esc_html_e( 'Maintenance mode is on. Visitors and members see this page instead of the fanfiction pages. Turn it off in the general settings.', 'fanfiction-manager' );
					} else {
						esc_html_e( 'Maintenance mode is off. Only administrators can see this page.', 'fanfiction-manager' );
					}
					?>
				</p>
			<?php endif; ?>
		</div>
	</div>
</section>
