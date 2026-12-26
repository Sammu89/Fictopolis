<?php
/**
 * Column next to the text, with the widgets that the administrator chooses
 *
 * @package Fictopolis
 * @since 1.0.69
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Columns
 *
 * There are three widget areas: one for all the pages, one for stories and one for chapters.
 * The last two only take the place of the first when they have widgets.
 */
class Fictop_Columns {

	/**
	 * Option that stores the choice of each page.
	 */
	const OPTION_NAME = 'fictop_columns';

	/**
	 * Option that stores the side of the column.
	 */
	const SIDE_OPTION = 'fictop_column_side';

	/**
	 * Default choices: 'site' follows the settings.
	 */
	const DEFAULTS = array(
		'list'    => 'site',
		'story'   => 'site',
		'chapter' => 'none',
		'profile' => 'site',
	);

	/**
	 * Widget areas of all the pages, of stories and of chapters.
	 */
	const AREAS = array(
		'general' => 'fictopolis-sidebar',
		'story'   => 'fictopolis-story',
		'chapter' => 'fictopolis-chapter',
	);

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'widgets_init', array( __CLASS__, 'register_areas' ) );
	}

	/**
	 * Register the widget areas.
	 *
	 * @return void
	 */
	public static function register_areas() {
		$areas = array(
			'general' => array( __( 'Fictopolis: general sidebar', 'fictopolis' ), __( 'Next to the text, on the pages of the plugin.', 'fictopolis' ) ),
			'story'   => array( __( 'Fictopolis: story sidebar', 'fictopolis' ), __( 'On the page of each story. When it is empty, the general sidebar shows.', 'fictopolis' ) ),
			'chapter' => array( __( 'Fictopolis: chapter sidebar', 'fictopolis' ), __( 'On the page of each chapter. When it is empty, the general sidebar shows.', 'fictopolis' ) ),
		);
		foreach ( $areas as $key => $texts ) {
			register_sidebar(
				array(
					'id'            => self::AREAS[ $key ],
					'name'          => $texts[0],
					'description'   => $texts[1],
					'before_widget' => '<section id="%1$s" class="widget %2$s">',
					'after_widget'  => '</section>',
					'before_title'  => '<h2 class="widget-title">',
					'after_title'   => '</h2>',
				)
			);
		}
	}

	/**
	 * Get the choices of a page.
	 *
	 * @param string $page Page: 'list', 'story', 'chapter' or 'profile'.
	 * @return array<string,string> Names by choice.
	 */
	public static function get_choices( $page ) {
		$choices = array(
			'site'    => __( 'As in Settings > General', 'fictopolis' ),
			'none'    => __( 'No sidebar', 'fictopolis' ),
			'general' => __( 'General sidebar', 'fictopolis' ),
		);
		if ( 'story' === $page ) {
			$choices['own'] = __( 'Story sidebar', 'fictopolis' );
		} elseif ( 'chapter' === $page ) {
			$choices['own'] = __( 'Chapter sidebar', 'fictopolis' );
		}

		return $choices;
	}

	/**
	 * Keep only known choices, with the default ones where a choice is missing.
	 *
	 * @param mixed $input Choice of each page.
	 * @return array<string,string>
	 */
	public static function sanitize( $input ) {
		$choices = self::DEFAULTS;
		foreach ( array_keys( $choices ) as $page ) {
			$choice = is_array( $input ) && isset( $input[ $page ] ) ? $input[ $page ] : '';
			if ( is_string( $choice ) && isset( self::get_choices( $page )[ $choice ] ) ) {
				$choices[ $page ] = $choice;
			}
		}

		return $choices;
	}

	/**
	 * Get the side of the column.
	 *
	 * @return string 'left' or 'right'.
	 */
	public static function get_side() {
		return 'left' === get_option( self::SIDE_OPTION, 'right' ) ? 'left' : 'right';
	}

	/**
	 * Get the widget area that a page shows.
	 *
	 * @param string $page Page: 'list', 'story', 'chapter', 'profile', or an empty string for the others.
	 * @return string ID of the widget area, or an empty string when there is no column or it has no widgets.
	 */
	public static function get_area( $page ) {
		$choices = self::sanitize( get_option( self::OPTION_NAME, array() ) );
		$choice  = isset( $choices[ $page ] ) ? $choices[ $page ] : 'site';
		if ( 'none' === $choice || ( 'site' === $choice && '1' !== get_option( 'fictop_show_sidebar', '1' ) ) ) {
			return '';
		}

		if ( 'general' !== $choice && isset( self::AREAS[ $page ] ) && is_active_sidebar( self::AREAS[ $page ] ) ) {
			return self::AREAS[ $page ];
		}

		return is_active_sidebar( self::AREAS['general'] ) ? self::AREAS['general'] : '';
	}

	/**
	 * Get the widget area of the page that is open. Forms, the home page and the pages of the account have none.
	 *
	 * @param string $content_template Template with the content of the page.
	 * @return string ID of the widget area, or an empty string.
	 */
	public static function get_current_area( $content_template ) {
		if ( '-form.php' === substr( $content_template, -9 ) ) {
			return '';
		}

		$pages = array(
			'template-story-index.php'  => 'list',
			'template-story-view.php'   => 'story',
			'template-chapter-view.php' => 'chapter',
		);
		if ( isset( $pages[ $content_template ] ) ) {
			return self::get_area( $pages[ $content_template ] );
		}
		if ( 'member_profile' === get_query_var( 'fictop_page' ) ) {
			$is_form = isset( $_GET['action'] ) && 'edit' === $_GET['action']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only hides the column.

			return $is_form ? '' : self::get_area( 'profile' );
		}

		return get_query_var( 'fictop_page' ) || is_singular( array( 'fictopolis_series', 'fictop_collection' ) ) ? self::get_area( '' ) : '';
	}
}
