<?php
/**
 * Maintenance Page Template
 *
 * Shown in place of the pages of the plugin while the maintenance mode is on.
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_notice = '';
if ( Fictop_System_Pages::can_skip_maintenance() ) {
	$fictop_notice = Fictop_Settings::get_setting( 'maintenance_mode', false )
		? __( 'Maintenance mode is on. Visitors and members see this page instead of the fanfiction pages. Turn it off in the general settings.', 'fictopolis' )
		: __( 'Maintenance mode is off. Only administrators can see this page.', 'fictopolis' );
	$fictop_notice = '<p class="fictop-system-message-notice"><strong>' . esc_html__( 'Admin Notice:', 'fictopolis' ) . '</strong> ' . esc_html( $fictop_notice ) . '</p>';
}

echo Fictop_System_Pages::get_message_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
	'closed',
	__( 'We will be back soon', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
	__( 'The archive is closed for maintenance. The stories are safe and will be here when we open again.', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
	$fictop_notice // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
);
