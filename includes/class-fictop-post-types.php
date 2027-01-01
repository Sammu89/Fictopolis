<?php
/**
 * Register Custom Post Types for Fictopolis
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Post_Types
 *
 * Handles registration of custom post types for stories, chapters, series and collections.
 */
class Fictop_Post_Types {

	/**
	 * Register custom post types.
	 *
	 * @since 1.0.0
	 */
	public static function register() {
		self::register_image_sizes();
		self::register_story_post_type();
		self::register_chapter_post_type();
		self::register_series_post_type();
		self::register_collection_post_type();
	}

	/**
	 * Register plugin image sizes.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	private static function register_image_sizes() {
		// Story-card cover image constrained to 220px width.
		add_image_size( 'fictop_story_card_220', 220, 0, false );
		// Author avatar thumbnail: 80×80 hard-cropped (4× retina-ready for 20 px display).
		add_image_size( 'fictop_avatar_thumb', 80, 80, true );
	}

	/**
	 * Register the Story post type.
	 *
	 * @since 1.0.0
	 */
	private static function register_story_post_type() {
		$labels = array(
			'name'                  => __( 'Stories', 'fictopolis' ),
			'singular_name'         => __( 'Story', 'fictopolis' ),
			'menu_name'             => __( 'Fanfiction', 'fictopolis' ),
			'name_admin_bar'        => __( 'Story', 'fictopolis' ),
			'add_new'               => __( 'Add New', 'fictopolis' ),
			'add_new_item'          => __( 'Add New Story', 'fictopolis' ),
			'new_item'              => __( 'New Story', 'fictopolis' ),
			'edit_item'             => __( 'Edit Story', 'fictopolis' ),
			'view_item'             => __( 'View Story', 'fictopolis' ),
			'all_items'             => __( 'All Stories', 'fictopolis' ),
			'search_items'          => __( 'Search Stories', 'fictopolis' ),
			'parent_item_colon'     => __( 'Parent Stories:', 'fictopolis' ),
			'not_found'             => __( 'No stories found.', 'fictopolis' ),
			'not_found_in_trash'    => __( 'No stories found in Trash.', 'fictopolis' ),
			'featured_image'        => __( 'Story Cover Image', 'fictopolis' ),
			'set_featured_image'    => __( 'Set cover image', 'fictopolis' ),
			'remove_featured_image' => __( 'Remove cover image', 'fictopolis' ),
			'use_featured_image'    => __( 'Use as cover image', 'fictopolis' ),
			'archives'              => __( 'Story Archives', 'fictopolis' ),
			'insert_into_item'      => __( 'Insert into story', 'fictopolis' ),
			'uploaded_to_this_item' => __( 'Uploaded to this story', 'fictopolis' ),
			'filter_items_list'     => __( 'Filter stories list', 'fictopolis' ),
			'items_list_navigation' => __( 'Stories list navigation', 'fictopolis' ),
			'items_list'            => __( 'Stories list', 'fictopolis' ),
		);

		// Get dynamic story path
		$base_slug  = get_option( 'fictop_base_slug', 'fanfiction' );
		$story_path = get_option( 'fictop_story_path', 'stories' );

		$args = array(
			'labels'              => $labels,
			'description'         => __( 'Fanfiction stories', 'fictopolis' ),
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'query_var'           => true,
			'rewrite'             => array(
				'slug'       => $base_slug . '/' . $story_path,
				'with_front' => false,
				'feeds'      => true,
				'pages'      => true,
			),
			'capability_type'     => array( 'fictopolis_story', 'fictopolis_stories' ),
			'map_meta_cap'        => true,
			'has_archive'         => false,
			'hierarchical'        => true,
			'menu_position'       => 5,
			'menu_icon'           => 'dashicons-book',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'comments', 'revisions' ),
			'exclude_from_search' => true,
			// Core REST routes ignore blocks and hidden parent stories.
			'show_in_rest'        => false,
		);

		register_post_type( 'fictopolis_story', $args );
	}

	/**
	 * Register the Chapter post type.
	 *
	 * @since 1.0.0
	 */
	private static function register_chapter_post_type() {
		$labels = array(
			'name'                  => __( 'Chapters', 'fictopolis' ),
			'singular_name'         => __( 'Chapter', 'fictopolis' ),
			'menu_name'             => __( 'Chapters', 'fictopolis' ),
			'name_admin_bar'        => __( 'Chapter', 'fictopolis' ),
			'add_new'               => __( 'Add New', 'fictopolis' ),
			'add_new_item'          => __( 'Add New Chapter', 'fictopolis' ),
			'new_item'              => __( 'New Chapter', 'fictopolis' ),
			'edit_item'             => __( 'Edit Chapter', 'fictopolis' ),
			'view_item'             => __( 'View Chapter', 'fictopolis' ),
			'all_items'             => __( 'All Chapters', 'fictopolis' ),
			'search_items'          => __( 'Search Chapters', 'fictopolis' ),
			'parent_item_colon'     => __( 'Parent Story:', 'fictopolis' ),
			'not_found'             => __( 'No chapters found.', 'fictopolis' ),
			'not_found_in_trash'    => __( 'No chapters found in Trash.', 'fictopolis' ),
			'archives'              => __( 'Chapter Archives', 'fictopolis' ),
			'insert_into_item'      => __( 'Insert into chapter', 'fictopolis' ),
			'uploaded_to_this_item' => __( 'Uploaded to this chapter', 'fictopolis' ),
			'filter_items_list'     => __( 'Filter chapters list', 'fictopolis' ),
			'items_list_navigation' => __( 'Chapters list navigation', 'fictopolis' ),
			'items_list'            => __( 'Chapters list', 'fictopolis' ),
		);

		// Get dynamic story path
		$base_slug  = get_option( 'fictop_base_slug', 'fanfiction' );
		$story_path = get_option( 'fictop_story_path', 'stories' );

		$args = array(
			'labels'              => $labels,
			'description'         => __( 'Fanfiction story chapters', 'fictopolis' ),
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'query_var'           => true,
			'rewrite'             => array(
				'slug'       => $base_slug . '/' . $story_path . '/%fictopolis_story%',
				'with_front' => false,
				'feeds'      => false,
				'pages'      => false,
			),
			'capability_type'     => array( 'fictopolis_chapter', 'fictopolis_chapters' ),
			'map_meta_cap'        => true,
			'has_archive'         => false,
			'hierarchical'        => true,
			'menu_position'       => null,
			'menu_icon'           => 'dashicons-media-document',
			'supports'            => array( 'title', 'editor', 'custom-fields', 'page-attributes', 'comments', 'revisions' ),
			'exclude_from_search' => true,
			// Core REST routes ignore blocks and hidden parent stories.
			'show_in_rest'        => false,
		);

		register_post_type( 'fictopolis_chapter', $args );
	}

	/**
	 * Register the Series post type.
	 *
	 * Fictop_URL_Manager owns the URLs and Fictop_Series the permissions.
	 *
	 * @since 2.8.0
	 */
	private static function register_series_post_type() {
		register_post_type(
			'fictopolis_series',
			array(
				'labels'              => array(
					'name'          => __( 'Series', 'fictopolis' ),
					'singular_name' => _x( 'Series', 'singular', 'fictopolis' ),
				),
				'description'         => __( 'Different stories that are read in order', 'fictopolis' ),
				'public'              => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'query_var'           => true,
				'rewrite'             => false,
				'capability_type'     => array( 'fictopolis_story', 'fictopolis_stories' ),
				'map_meta_cap'        => true,
				'has_archive'         => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor' ),
				'exclude_from_search' => true,
				'show_in_rest'        => false,
				// A series stays without an owner when its creator's account is deleted.
				'delete_with_user'    => false,
			)
		);
	}

	/**
	 * Register the Collection post type.
	 *
	 * Fictop_URL_Manager owns the URLs and Fictop_Collections the permissions.
	 *
	 * @since 2.9.0
	 */
	private static function register_collection_post_type() {
		register_post_type(
			'fictop_collection',
			array(
				'labels'              => array(
					'name'          => __( 'Collections', 'fictopolis' ),
					'singular_name' => __( 'Collection', 'fictopolis' ),
				),
				'description'         => __( 'Stories that a reader recommends or keeps', 'fictopolis' ),
				'public'              => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'query_var'           => true,
				'rewrite'             => false,
				'capability_type'     => array( 'fictopolis_story', 'fictopolis_stories' ),
				// Moderators can open the private collections of other people.
				'capabilities'        => array( 'read_private_posts' => 'moderate_fictopolis' ),
				'map_meta_cap'        => true,
				'has_archive'         => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor' ),
				'exclude_from_search' => true,
				'show_in_rest'        => false,
				'delete_with_user'    => true,
			)
		);
	}
}
