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

require $wp_phpunit_dir . '/includes/bootstrap.php';

// Before the first test, because each test undoes its own database changes.
Fanfic_Core::activate();

require __DIR__ . '/class-fanfic-test-case.php';
