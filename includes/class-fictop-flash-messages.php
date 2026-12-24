<?php
/**
 * Messages that show on the next page, after a redirect.
 *
 * @package Fictopolis
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Flash_Messages {

	/**
	 * Cookie that identifies a visitor who has no account.
	 */
	const COOKIE = 'fictop_visitor';

	/**
	 * Add a message for the next page.
	 *
	 * @param string $type    Message type (success, error, warning, info).
	 * @param string $message The message content.
	 * @return void
	 */
	public static function add_message( $type, $message ) {
		if ( ! is_user_logged_in() && empty( $_COOKIE[ self::COOKIE ] ) && ! headers_sent() ) {
			$_COOKIE[ self::COOKIE ] = wp_generate_password( 32, false );
			setcookie( self::COOKIE, $_COOKIE[ self::COOKIE ], 0, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}

		$key = self::get_key();
		if ( ! $key ) {
			return;
		}

		$messages   = get_transient( $key );
		$messages   = is_array( $messages ) ? $messages : array();
		$messages[] = array(
			'type'    => $type,
			'message' => $message,
		);
		set_transient( $key, $messages, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Get all messages and forget them.
	 *
	 * @return array Messages.
	 */
	public static function get_messages() {
		$key      = self::get_key();
		$messages = $key ? get_transient( $key ) : false;
		if ( ! is_array( $messages ) ) {
			return array();
		}

		delete_transient( $key );
		return $messages;
	}

	/**
	 * Print all messages and forget them.
	 *
	 * @return void
	 */
	public static function render_messages() {
		$icons = array(
			'success' => '&#10003;',
			'info'    => '&#10003;',
			'warning' => '&#9888;',
			'error'   => '&#10007;',
		);

		foreach ( self::get_messages() as $message ) {
			printf(
				"<div class='fictop-message fictop-message-%1\$s' role='%2\$s'><span class='fictop-message-icon' aria-hidden='true'>%3\$s</span><span class='fictop-message-content'>%4\$s</span><button class='fictop-message-close' aria-label='%5\$s'>&times;</button></div>",
				esc_attr( $message['type'] ),
				'error' === $message['type'] ? 'alert' : 'status',
				esc_html( $icons[ $message['type'] ] ),
				esc_html( $message['message'] ),
				esc_attr__( 'Dismiss message', 'fictopolis' )
			);
		}
	}

	/**
	 * Get the transient of the current user or visitor.
	 *
	 * @return string Transient name, or an empty string for an unknown visitor.
	 */
	private static function get_key() {
		if ( is_user_logged_in() ) {
			return 'fictop_messages_' . get_current_user_id();
		}

		$visitor = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		return $visitor ? 'fictop_messages_' . md5( $visitor ) : '';
	}
}
