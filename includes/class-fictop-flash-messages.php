<?php
/**
 * Answers to what the person did: saved, failed, sent...
 *
 * They all show in the same place, at the top of the window, over the page. The ones of the server come
 * from here, and the ones of the browser from window.FictopMessages, in fictopolis-frontend.js.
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
	 * Messages for the page that is being built.
	 *
	 * @var array[]
	 */
	private static $now = array();

	/**
	 * Register the hooks.
	 *
	 * @since 1.0.88
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_footer', array( __CLASS__, 'render_messages' ) );
	}

	/**
	 * Add a message for the page that is being built.
	 *
	 * @since 1.0.88
	 * @param string   $type    Message type (success, error, warning, info).
	 * @param string   $message The message content.
	 * @param string[] $items   List below the message, such as the fields to correct.
	 * @return void
	 */
	public static function show_now( $type, $message, $items = array() ) {
		self::$now[] = array(
			'type'    => $type,
			'message' => $message,
			'items'   => $items,
		);
	}

	/**
	 * Add a message for the next page.
	 *
	 * @param string $type    Message type (success, error, warning, info).
	 * @param string $message The message content.
	 * @return void
	 */
	public static function add_message( $type, $message ) {
		if ( ! is_user_logged_in() && empty( $_COOKIE[ self::COOKIE ] ) && ! headers_sent() ) {
			$visitor                  = wp_generate_password( 32, false );
			$_COOKIE[ self::COOKIE ] = $visitor;
			setcookie( self::COOKIE, $visitor, 0, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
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
	 * Print the place of the messages, with the ones that wait, and forget them.
	 *
	 * @return void
	 */
	public static function render_messages() {
		// Only the pages with the style of the plugin can show them. The others leave them for later.
		if ( ! wp_style_is( 'fictopolis-frontend' ) ) {
			return;
		}

		echo '<div id="fictop-messages" class="fictop-messages" role="region" aria-label="' . esc_attr__( 'System Messages', 'fictopolis' ) . '" aria-live="polite">';
		foreach ( array_merge( self::get_messages(), self::$now ) as $message ) {
			?>
			<div class="fictop-message fictop-message-<?php echo esc_attr( $message['type'] ); ?>" role="<?php echo 'error' === $message['type'] ? 'alert' : 'status'; ?>">
				<div class="fictop-message-content">
					<?php if ( '' !== $message['message'] ) : ?>
						<p><?php echo esc_html( $message['message'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $message['items'] ) ) : ?>
						<ul>
							<?php foreach ( $message['items'] as $item ) : ?>
								<li><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
				<button type="button" class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
			</div>
			<?php
		}
		echo '</div>';
		self::$now = array();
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
