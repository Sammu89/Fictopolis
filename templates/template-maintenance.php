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

$notice = '';
if ( Fanfic_System_Pages::can_skip_maintenance() ) {
	$notice = Fanfic_Settings::get_setting( 'maintenance_mode', false )
		? __( 'Maintenance mode is on. Visitors and members see this page instead of the fanfiction pages. Turn it off in the general settings.', 'fanfiction-manager' )
		: __( 'Maintenance mode is off. Only administrators can see this page.', 'fanfiction-manager' );
	$notice = '<p class="fanfic-system-message-notice"><strong>' . esc_html__( 'Admin Notice:', 'fanfiction-manager' ) . '</strong> ' . esc_html( $notice ) . '</p>';
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above and by the method.
echo Fanfic_System_Pages::get_message_html(
	'closed',
	__( 'We will be back soon', 'fanfiction-manager' ),
	__( 'The archive is closed for maintenance. The stories are safe and will be here when we open again.', 'fanfiction-manager' ),
	$notice
);
