<?php
/**
 * Loads WordPress with the plugin active.
 */

require dirname( __DIR__ ) . '/vendor/autoload.php';

$wp_phpunit_dir = getenv( 'WP_PHPUNIT__DIR' );

require_once $wp_phpunit_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__ ) . '/fanfiction-manager.php';
	}
);

// Before the first test, because each test undoes its own database changes.
// WordPress activates a plugin before the plugin loads its classes, so this runs before fanfic_init().
tests_add_filter(
	'init',
	function () {
		// Administrators activate it in the admin, where it also creates the default genres and statuses.
		$GLOBALS['current_screen'] = new class() {
			public function in_admin() {
				return true;
			}
		};
		Fanfic_Core::activate();
		unset( $GLOBALS['current_screen'] );
		// The tests have no setup wizard, so the classification tables are created now.
		delete_transient( 'fanfic_skip_classification' );
	},
	-1
);

require $wp_phpunit_dir . '/includes/bootstrap.php';

require __DIR__ . '/class-fanfic-test-case.php';
