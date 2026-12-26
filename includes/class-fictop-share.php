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
	 * Say which sharing plugin was found, for the settings.
	 *
	 * @return string
	 */
	public static function get_status() {
		$shortcode = self::find_shortcode();
		if ( '' !== $shortcode ) {
			/* translators: %s: name of a plugin */
			return sprintf( __( 'Sharing plugin found: %s.', 'fictopolis' ), self::PLUGINS[ $shortcode ][0] );
		}

		/* translators: %s: names of plugins */
		return sprintf( __( 'No known sharing plugin is active. Fictopolis finds these by itself: %s.', 'fictopolis' ), implode( ', ', wp_list_pluck( self::PLUGINS, 0 ) ) );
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

		$code = Fictop_Settings::get_setting( 'share_code', '' );
		if ( '' === $code ) {
			$code = self::build_code();
		}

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
