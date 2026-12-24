<?php
/**
 * User and Interaction Cache Functions
 *
 * Provides caching functions for user-specific operations including profiles,
 * follows, and notifications. Uses WordPress transients API with
 * appropriate TTL values optimized for different data types.
 *
 * @package FanfictionManager
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache TTL Constants (imported from story-cache.php for consistency)
 */
if ( ! defined( 'FANFIC_CACHE_1_MINUTE' ) ) {
	define( 'FANFIC_CACHE_1_MINUTE', 1 * MINUTE_IN_SECONDS );
}
if ( ! defined( 'FANFIC_CACHE_2_MINUTES' ) ) {
	define( 'FANFIC_CACHE_2_MINUTES', 2 * MINUTE_IN_SECONDS );
}
if ( ! defined( 'FANFIC_CACHE_5_MINUTES' ) ) {
	define( 'FANFIC_CACHE_5_MINUTES', 5 * MINUTE_IN_SECONDS );
}
if ( ! defined( 'FANFIC_CACHE_10_MINUTES' ) ) {
	define( 'FANFIC_CACHE_10_MINUTES', 10 * MINUTE_IN_SECONDS );
}
if ( ! defined( 'FANFIC_CACHE_30_MINUTES' ) ) {
	define( 'FANFIC_CACHE_30_MINUTES', 30 * MINUTE_IN_SECONDS );
}

/* ============================================================================
 * USER DATA FUNCTIONS
 * ========================================================================= */



/* ============================================================================
 * NOTIFICATION FUNCTIONS
 * ========================================================================= */




/* ============================================================================
 * CACHE CLEARING FUNCTIONS
 * ========================================================================= */





