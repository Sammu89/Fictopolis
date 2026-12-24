# Tests

PHPUnit tests that run the plugin inside a real WordPress. They cover follows and notifications, counters, visibility, export and import, and the privacy tools.

GitHub runs them on every pull request. To run them on your computer:

1. Create an empty database called `fictopolis_tests`. The tests **erase every table with the prefix `wptests_`** in it, so never use the database of a site.
2. Run `composer install`.
3. Set the connection, if it is not `root` without password on `127.0.0.1`: `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` (for Local, `127.0.0.1:10005`).
4. Run `composer test`.

Each file ends in `Test.php` and extends `Fictop_Test_Case`, which has helpers to create stories and chapters and to run the scheduled emails. Every test undoes its own database changes.
