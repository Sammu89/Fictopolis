<?php
/**
 * Updates from the releases of the public repository on GitHub, in the normal screens of WordPress.
 *
 * Only in the version distributed on GitHub. The version of WordPress.org does not have this folder.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

( static function () {
	$checker = \YahnisElsts\PluginUpdateChecker\v6p0\PucFactory::buildUpdateChecker(
		'https://github.com/Sammu89/Fictopolis/',
		dirname( __DIR__ ) . '/fictopolis.php',
		'fictopolis'
	);
	$api     = $checker->getVcsApi();
	$checker->setBranch( 'main' );
	// Only the file made to be installed, never the source code.
	$api->enableReleaseAssets( '/^fictopolis\.zip$/', $api::REQUIRE_RELEASE_ASSETS );
	// Only published releases: never a tag, a branch or a pre-release.
	$checker->addFilter(
		'vcs_update_detection_strategies',
		static function ( $strategies ) use ( $api ) {
			return array_intersect_key( $strategies, array( $api::STRATEGY_LATEST_RELEASE => true ) );
		}
	);
} )();
