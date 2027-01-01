<?php
/**
 * Licence management for fanfiction stories.
 *
 * Provides hardcoded licence definitions, validation, and display helpers.
 * Licence is stored as a single post meta slug per story.
 *
 * @package Fanfiction
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Licence {

	/**
	 * Post meta key for storing the licence slug.
	 *
	 * @var string
	 */
	const META_KEY = '_fictop_licence';

	/**
	 * Default licence slug.
	 *
	 * @var string
	 */
	const DEFAULT_LICENCE = 'all-rights-reserved';

	/**
	 * All valid licence slugs.
	 *
	 * @var array
	 */
	const VALID_SLUGS = array(
		'all-rights-reserved',
		'cc-by',
		'cc-by-sa',
		'cc-by-nc',
		'cc-by-nc-sa',
		'cc-by-nd',
		'cc-by-nc-nd',
		'public-domain',
	);

	/**
	 * Check if the licence feature is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return class_exists( 'Fictop_Settings' )
			&& Fictop_Settings::get_setting( 'enable_licence', false );
	}

	/**
	 * Get all licence definitions with translatable labels and descriptions.
	 *
	 * @return array Associative array of slug => definition.
	 */
	public static function get_licence_definitions() {
		return array(
			'all-rights-reserved' => array(
				'label'       => __( 'All Rights Reserved', 'fictopolis' ),
				'description' => __( 'The author retains all rights. No reuse or modification allowed without permission.', 'fictopolis' ),
				'group'       => 'standalone',
			),
			'cc-by'               => array(
				'label'       => __( 'CC BY', 'fictopolis' ),
				'description' => __( 'Credit required. Reuse and modifications allowed. Commercial use allowed.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'cc-by-sa'            => array(
				'label'       => __( 'CC BY-SA', 'fictopolis' ),
				'description' => __( 'Credit required. Modifications allowed. Must keep same licence. Commercial use allowed.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'cc-by-nc'            => array(
				'label'       => __( 'CC BY-NC', 'fictopolis' ),
				'description' => __( 'Credit required. Modifications allowed. No commercial use.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'cc-by-nc-sa'         => array(
				'label'       => __( 'CC BY-NC-SA', 'fictopolis' ),
				'description' => __( 'Credit required. Modifications allowed. Must keep same licence. No commercial use.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'cc-by-nd'            => array(
				'label'       => __( 'CC BY-ND', 'fictopolis' ),
				'description' => __( 'Credit required. No modifications. Commercial use allowed.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'cc-by-nc-nd'         => array(
				'label'       => __( 'CC BY-NC-ND', 'fictopolis' ),
				'description' => __( 'Credit required. No modifications. No commercial use.', 'fictopolis' ),
				'group'       => 'creative-commons',
			),
			'public-domain'       => array(
				'label'       => __( 'Public Domain / CC0', 'fictopolis' ),
				'description' => __( 'No rights reserved. Anyone can use, modify, or distribute this work for any purpose.', 'fictopolis' ),
				'group'       => 'standalone',
			),
		);
	}

	/**
	 * Get the licence slug for a story.
	 *
	 * @param int $story_id Story post ID.
	 * @return string Licence slug.
	 */
	public static function get_story_licence( $story_id ) {
		$slug = get_post_meta( $story_id, self::META_KEY, true );
		if ( empty( $slug ) || ! in_array( $slug, self::VALID_SLUGS, true ) ) {
			return self::DEFAULT_LICENCE;
		}
		return $slug;
	}

	/**
	 * Save a licence slug for a story.
	 *
	 * @param int    $story_id Story post ID.
	 * @param string $slug     Licence slug.
	 */
	public static function save_story_licence( $story_id, $slug ) {
		if ( ! in_array( $slug, self::VALID_SLUGS, true ) ) {
			$slug = self::DEFAULT_LICENCE;
		}
		update_post_meta( $story_id, self::META_KEY, $slug );
	}

	/**
	 * Get the display label for a licence slug.
	 *
	 * @param string $slug Licence slug.
	 * @return string Translatable label.
	 */
	public static function get_label( $slug ) {
		$definitions = self::get_licence_definitions();
		return isset( $definitions[ $slug ] ) ? $definitions[ $slug ]['label'] : $slug;
	}

	/**
	 * Get the description/tooltip for a licence slug.
	 *
	 * @param string $slug Licence slug.
	 * @return string Translatable description.
	 */
	public static function get_description( $slug ) {
		$definitions = self::get_licence_definitions();
		return isset( $definitions[ $slug ] ) ? $definitions[ $slug ]['description'] : '';
	}
}
