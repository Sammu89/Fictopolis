<?php
/**
 * Handles flash messages stored in the session.
 *
 * @package Fanfiction_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fanfic_Flash_Messages {

    /**
     * The key used to store messages in the session.
     */
    private static $session_key = 'fanfic_flash_messages';

    /**
     * Messages of the previous page, read before the output starts.
     */
    private static $loaded = [];

    /**
     * Register hooks.
     */
    public static function init() {
        // Last, so that a page that redirects leaves the messages for the next one.
        add_action( 'template_redirect', [ __CLASS__, 'load_messages' ], PHP_INT_MAX );
    }

    /**
     * Read the messages while a session can still start.
     *
     * The template shows them after the start of the page was sent, and then it is too late.
     */
    public static function load_messages() {
        if ( isset( $_COOKIE[ session_name() ] ) && ! is_404() && ! is_feed() ) {
            self::$loaded = self::get_messages();
            session_write_close();
        }
    }

    /**
     * Start the session if it's not already started.
     */
    private static function maybe_start_session() {
        if ( PHP_SESSION_ACTIVE !== session_status() && ! headers_sent() ) {
            session_start();
        }
    }

    /**
     * Add a message to the session queue.
     *
     * @param string $type    Message type (success, error, warning, info).
     * @param string $message The message content.
     */
    public static function add_message( $type, $message ) {
        self::maybe_start_session();

        if ( ! isset( $_SESSION[ self::$session_key ] ) || ! is_array( $_SESSION[ self::$session_key ] ) ) {
            $_SESSION[ self::$session_key ] = [];
        }

        $_SESSION[ self::$session_key ][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Retrieve all messages and clear them from the session.
     *
     * @return array The array of messages.
     */
    public static function get_messages() {
        self::maybe_start_session();
        
        $messages     = self::$loaded;
        self::$loaded = [];
        if ( isset( $_SESSION[ self::$session_key ] ) && is_array( $_SESSION[ self::$session_key ] ) ) {
            $messages = array_merge( $messages, $_SESSION[ self::$session_key ] );
            unset( $_SESSION[ self::$session_key ] );
        }
        
        return $messages;
    }

    /**
     * Print all messages and clear them from the session.
     */
    public static function render_messages() {
        foreach ( self::get_messages() as $msg ) {
            $type    = sanitize_key( $msg['type'] ?? 'info' );
            $message = esc_html( $msg['message'] ?? '' );
            if ( '' === $message ) {
                continue;
            }
            $icon = ( 'success' === $type || 'info' === $type ) ? '&#10003;' : ( 'warning' === $type ? '&#9888;' : '&#10007;' );
            $role = ( 'error' === $type ) ? 'alert' : 'status';
            printf(
                "<div class='fanfic-message fanfic-message-%1\$s' role='%2\$s'><span class='fanfic-message-icon' aria-hidden='true'>%3\$s</span><span class='fanfic-message-content'>%4\$s</span><button class='fanfic-message-close' aria-label='%5\$s'>&times;</button></div>",
                esc_attr( $type ),
                esc_attr( $role ),
                $icon,
                $message,
                esc_attr__( 'Dismiss message', 'fanfiction-manager' )
            );
        }
    }
}
