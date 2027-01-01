<?php
/**
 * Buttons of sharing plugins, in the place of the share button of Fictopolis
 *
 * @package Fictopolis
 * @since 1.0.85
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Share
 */
class Fictop_Share {

	/**
	 * Sharing plugins that have a shortcode: name, and attributes for the address and the title.
	 *
	 * A plugin without an attribute for the address only shares the page where it is.
	 */
	const PLUGINS = array(
		'addtoany'                 => array( 'AddToAny', 'url', 'title' ),
		'Sassy_Social_Share'       => array( 'Sassy Social Share', 'url', '' ),
		'TheChamp-Sharing'         => array( 'Super Socializer', 'url', '' ),
		'sharethis-inline-buttons' => array( 'ShareThis', 'url', '' ),
		'ssba-buttons'             => array( 'Simple Share Buttons Adder', '', '' ),
		'hubbub_share'             => array( 'Hubbub', '', '' ),
		'social_warfare'           => array( 'Social Warfare', '', '' ),
		'shared_counts'            => array( 'Shared Counts', '', '' ),
		'SSB'                      => array( 'Simple Social Buttons', '', '' ),
	);

	/**
	 * Get the shortcode of the first known plugin that is active.
	 *
	 * @return string Empty when there is none.
	 */
	private static function find_shortcode() {
		foreach ( array_keys( self::PLUGINS ) as $shortcode ) {
			if ( shortcode_exists( $shortcode ) ) {
				return $shortcode;
			}
		}

		return '';
	}

	/**
	 * Get the name of the sharing plugin that was found, for the settings.
	 *
	 * @return string Empty when there is none.
	 */
	public static function get_plugin_name() {
		$shortcode = self::find_shortcode();

		return '' === $shortcode ? '' : self::PLUGINS[ $shortcode ][0];
	}

	/**
	 * Tell if the buttons of Jetpack are on in the chapters, in the settings of Jetpack.
	 *
	 * Jetpack puts them after the text of the chapters by itself.
	 *
	 * @since 1.0.96
	 * @return bool
	 */
	public static function has_jetpack_buttons() {
		if ( ! function_exists( 'sharing_display' ) || ! class_exists( 'Sharing_Service' ) ) {
			return false;
		}

		$sharer   = new Sharing_Service();
		$options  = $sharer->get_global_options();
		$services = $sharer->get_blog_services();

		return in_array( 'fictopolis_chapter', (array) ( $options['show'] ?? array() ), true ) && ! empty( $services['all'] );
	}

	/**
	 * Load the styles and the scripts of Jetpack on the page of a story too.
	 *
	 * @since 1.0.96
	 * @param bool $enqueue If Jetpack loads them on this page.
	 * @return bool
	 */
	public static function load_jetpack_files( $enqueue ) {
		return $enqueue || ( is_singular( 'fictopolis_story' ) && Fictop_Settings::get_setting( 'enable_share', true ) && self::has_jetpack_buttons() );
	}

	/**
	 * Get the buttons of Jetpack for the story or the chapter of the page.
	 *
	 * @since 1.0.96
	 * @param int $post_id Story or chapter.
	 * @return string Empty when Jetpack does not share this page.
	 */
	public static function get_jetpack_buttons( $post_id ) {
		if ( ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter' ) ) || get_queried_object_id() !== (int) $post_id || ! self::has_jetpack_buttons() ) {
			return '';
		}

		// Jetpack reads the post of the page, and only knows about the chapters.
		$previous        = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Jetpack reads the post from here. It is put back below.
		add_filter( 'sharing_show', '__return_true' );
		$html = trim( (string) sharing_display() );
		remove_filter( 'sharing_show', '__return_true' );
		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Puts back the post of the page.

		return $html;
	}

	/**
	 * Get the buttons of the sharing plugin.
	 *
	 * @param string $url   Address to share.
	 * @param string $title Title to share.
	 * @return string HTML output. Empty when the button of Fictopolis should show.
	 */
	public static function get_buttons( $url, $title ) {
		if ( 'plugin' !== Fictop_Settings::get_setting( 'share_buttons', 'fictopolis' ) ) {
			return '';
		}

		// The settings only ask for a shortcode when no plugin is found.
		$code = '' === self::find_shortcode() ? Fictop_Settings::get_setting( 'share_code', '' ) : self::build_code();

		// A quotation mark or a bracket would end the attribute or the shortcode.
		$title = str_replace( array( '"', '[', ']' ), array( '”', '(', ')' ), $title );
		$html  = '' === $code ? '' : do_shortcode( str_replace( array( '{url}', '{title}' ), array( esc_url_raw( $url ), $title ), $code ) );

		/**
		 * Filters the buttons that take the place of the share button.
		 *
		 * @since 1.0.85
		 * @param string $html  HTML of the buttons. When it is empty, the button of Fictopolis shows.
		 * @param string $url   Address to share.
		 * @param string $title Title to share.
		 */
		$html = trim( (string) apply_filters( 'fictop_share_buttons', $html, $url, $title ) );

		return '' === $html ? '' : '<div class="fictop-share-buttons">' . $html . '</div>';
	}

	/**
	 * Write the shortcode of the plugin that is active.
	 *
	 * @return string Empty when no plugin can share this page.
	 */
	private static function build_code() {
		$shortcode = self::find_shortcode();
		if ( '' === $shortcode ) {
			return '';
		}

		list( , $url_attribute, $title_attribute ) = self::PLUGINS[ $shortcode ];
		if ( '' === $url_attribute && ! is_singular( array( 'fictopolis_story', 'fictopolis_chapter', Fictop_Series::POST_TYPE, Fictop_Collections::POST_TYPE ) ) ) {
			return '';
		}

		return '[' . $shortcode
			. ( '' !== $url_attribute ? ' ' . $url_attribute . '="{url}"' : '' )
			. ( '' !== $title_attribute ? ' ' . $title_attribute . '="{title}"' : '' )
			. ']';
	}
}

add_filter( 'sharing_enqueue_scripts', array( 'Fictop_Share', 'load_jetpack_files' ) );
