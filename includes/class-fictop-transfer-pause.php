<?php
/**
 * Transfer Pause Class
 *
 * @package Fictopolis
 * @since 1.0.49
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Transfer_Pause
 *
 * Thrown when the time of a request is over. What is done was already saved.
 *
 * @since 1.0.49
 */
class Fictop_Transfer_Pause extends Exception {}
