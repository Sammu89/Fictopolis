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

$messages = array(
	'invalid_story'   => array(
		__( 'We could not find this story', 'fanfiction-manager' ),
		__( 'The author may have removed it, or the address may have changed.', 'fanfiction-manager' ),
	),
	'invalid_chapter' => array(
		__( 'We could not find this chapter', 'fanfiction-manager' ),
		__( 'The author may have removed it, or it may have a new number.', 'fanfiction-manager' ),
	),
	'invalid_user'    => array(
		__( 'We could not find this member', 'fanfiction-manager' ),
		__( 'The account may have been closed, or the name may have changed.', 'fanfiction-manager' ),
	),
);

$error = get_query_var( 'fanfic_error' );
list( $message_title, $message_text ) = isset( $messages[ $error ] ) ? $messages[ $error ] : array(
	__( 'There is nothing to read here', 'fanfiction-manager' ),
	__( 'This address does not lead to a story. Try a search instead.', 'fanfiction-manager' ),
);

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the methods.
echo Fanfic_System_Pages::get_message_html( 'missing', $message_title, $message_text, Fanfic_Home::render_search() );
echo Fanfic_Home::render_updated_row();
// phpcs:enable
