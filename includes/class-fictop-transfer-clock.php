<?php
/**
 * Transfer Clock Class
 *
 * Stops a long export or import before the server does, so that another request
 * can continue it.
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

/**
 * Class Fictop_Transfer_Clock
 *
 * @since 1.0.49
 */
class Fictop_Transfer_Clock {

	/**
	 * Seconds of work in one request. Many web servers stop a request after 30 or 60.
	 */
	const SECONDS = 20;

	/**
	 * Time when the work must stop, null for no limit.
	 *
	 * @var float|null
	 */
	private $end = null;

	/**
	 * Whether some work was done.
	 *
	 * @var bool
	 */
	private $has_worked = false;

	/**
	 * Start the clock
	 *
	 * @since 1.0.49
	 * @param float|null $seconds Seconds of work, null for no limit.
	 */
	public function __construct( $seconds = null ) {
		self::remove_limit();
		if ( null !== $seconds ) {
			$this->end = microtime( true ) + $seconds;
		}
	}

	/**
	 * Ask PHP not to stop this request
	 *
	 * @since 1.0.49
	 * @return bool False when the host does not allow it.
	 */
	public static function remove_limit() {
		// A function that the host turned off does not exist since PHP 8.
		// Large imports and exports take longer than one normal request. Only those call this.
		// phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions.Discouraged -- The result is checked.
		return function_exists( 'set_time_limit' ) && @set_time_limit( 0 );
	}

	/**
	 * Get the seconds of work that fit in one request of this server
	 *
	 * @since 1.0.49
	 * @return float
	 */
	public static function get_seconds() {
		$limit = self::remove_limit() ? 0 : (int) ini_get( 'max_execution_time' );

		/**
		 * Filters the seconds after which an export or import continues in another request.
		 *
		 * @since 1.0.49
		 * @param float $seconds Seconds.
		 */
		return (float) apply_filters( 'fictop_transfer_seconds', $limit > 0 ? min( self::SECONDS, $limit / 2 ) : self::SECONDS );
	}

	/**
	 * Ask for time to do one more piece of work
	 *
	 * The first piece always gets it. Otherwise a piece that is slower than the limit
	 * would never be done.
	 *
	 * @since 1.0.49
	 * @return void
	 * @throws Fictop_Transfer_Pause When there is no time.
	 */
	public function next() {
		if ( $this->has_worked && null !== $this->end && microtime( true ) >= $this->end ) {
			throw new Fictop_Transfer_Pause();
		}
		$this->has_worked = true;
	}
}
