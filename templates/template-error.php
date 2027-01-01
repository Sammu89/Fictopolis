<?php
/**
 * Error Page Template
 *
 * Displays the message of the error that Fictop_System_Pages found.
 *
 * @package Fictopolis
 * @subpackage Templates
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_messages = array(
	'invalid_story'   => array(
		__( 'We could not find this story', 'fictopolis' ),
		__( 'The author may have removed it, or the address may have changed.', 'fictopolis' ),
	),
	'invalid_chapter' => array(
		__( 'We could not find this chapter', 'fictopolis' ),
		__( 'The author may have removed it, or it may have a new number.', 'fictopolis' ),
	),
	'invalid_user'    => array(
		__( 'We could not find this member', 'fictopolis' ),
		__( 'The account may have been closed, or the name may have changed.', 'fictopolis' ),
	),
);

$fictop_error                                       = get_query_var( 'fictop_error' );
list( $fictop_message_title, $fictop_message_text ) = isset( $fictop_messages[ $fictop_error ] ) ? $fictop_messages[ $fictop_error ] : array(
	__( 'There is nothing to read here', 'fictopolis' ),
	__( 'This address does not lead to a story. Try a search instead.', 'fictopolis' ),
);

echo Fictop_System_Pages::get_message_html( 'missing', $fictop_message_title, $fictop_message_text, Fictop_Home::render_search() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
echo Fictop_Home::render_updated_row(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
