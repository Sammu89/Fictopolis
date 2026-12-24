<?php
/**
 * Ready-made layouts of the story page, the chapter page and the story lists
 *
 * @package FanfictionManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Layouts
 *
 * The story and chapter layouts are templates with shortcodes. An administrator can
 * write a template of their own, which is the 'custom' layout of that page.
 * The list layouts are style sheets, one for computers and one for phones.
 *
 * @since 1.0.39
 */
class Fanfic_Layouts {

	/**
	 * Option that stores the layout of each page.
	 */
	const OPTION_NAME = 'fanfic_layouts';

	/**
	 * Default layouts.
	 */
	const DEFAULTS = array(
		'story'      => 'cover',
		'chapter'    => 'centred',
		'list'       => 'cards',
		'list_phone' => 'rows',
	);

	/**
	 * Option that stores the template of the administrator, by page.
	 */
	const TEMPLATE_OPTIONS = array(
		'story'   => 'fanfic_shortcode_story_view',
		'chapter' => 'fanfic_shortcode_chapter_view',
	);

	/**
	 * Get the pages and the ready-made layouts of each one.
	 *
	 * @return array<string,array{label:string,description:string,layouts:array<string,array{label:string,description:string}>}>
	 */
	public static function get_pages() {
		$list_layouts = array(
			'cards'  => array(
				'label'       => __( 'Cards', 'fanfiction-manager' ),
				'description' => __( 'Covers side by side, with the main information below.', 'fanfiction-manager' ),
			),
			'rows'   => array(
				'label'       => __( 'Rows', 'fanfiction-manager' ),
				'description' => __( 'One story per row, with a small cover and the summary.', 'fanfiction-manager' ),
			),
			'covers' => array(
				'label'       => __( 'Covers', 'fanfiction-manager' ),
				'description' => __( 'Large covers with little text. The fandoms and the words move to Details.', 'fanfiction-manager' ),
			),
		);

		return array(
			'story'      => array(
				'label'       => __( 'Story page', 'fanfiction-manager' ),
				'description' => '',
				'layouts'     => array(
					'cover' => array(
						'label'       => __( 'Cover in the background', 'fanfiction-manager' ),
						'description' => __( 'The blurred cover fills the top of the page.', 'fanfiction-manager' ),
					),
					'light' => array(
						'label'       => __( 'Light', 'fanfiction-manager' ),
						'description' => __( 'A small cover next to the title, without a coloured band.', 'fanfiction-manager' ),
					),
				),
			),
			'chapter'    => array(
				'label'       => __( 'Chapter page', 'fanfiction-manager' ),
				'description' => '',
				'layouts'     => array(
					'centred' => array(
						'label'       => __( 'Centred', 'fanfiction-manager' ),
						'description' => __( 'The title in the middle and the whole picture, not too large.', 'fanfiction-manager' ),
					),
					'strip'   => array(
						'label'       => __( 'Picture strip', 'fanfiction-manager' ),
						'description' => __( 'The title on the left and a low picture, cut at the top and bottom.', 'fanfiction-manager' ),
					),
				),
			),
			'list'       => array(
				'label'       => __( 'Story lists on computers', 'fanfiction-manager' ),
				'description' => __( 'Also for the stories in profiles, series and collections.', 'fanfiction-manager' ),
				'layouts'     => $list_layouts,
			),
			'list_phone' => array(
				'label'       => __( 'Story lists on phones', 'fanfiction-manager' ),
				'description' => '',
				'layouts'     => $list_layouts,
			),
		);
	}

	/**
	 * Get the layout of a page.
	 *
	 * @param string $page Page: 'story', 'chapter', 'list' or 'list_phone'.
	 * @return string
	 */
	public static function get( $page ) {
		$layouts = self::sanitize( get_option( self::OPTION_NAME, array() ) );

		return $layouts[ $page ];
	}

	/**
	 * Keep only known layouts, with the default ones where a layout is missing.
	 *
	 * @param mixed $input Layout of each page.
	 * @return array<string,string>
	 */
	public static function sanitize( $input ) {
		$layouts = self::DEFAULTS;
		foreach ( self::get_pages() as $page => $settings ) {
			$layout = is_array( $input ) && isset( $input[ $page ] ) ? $input[ $page ] : '';
			if ( is_string( $layout ) && ( isset( $settings['layouts'][ $layout ] ) || ( 'custom' === $layout && self::has_custom_template( $page ) ) ) ) {
				$layouts[ $page ] = $layout;
			}
		}

		return $layouts;
	}

	/**
	 * Check whether the administrator has a template of their own for a page.
	 *
	 * @param string $page Page.
	 * @return bool
	 */
	public static function has_custom_template( $page ) {
		return isset( self::TEMPLATE_OPTIONS[ $page ] ) && '' !== trim( (string) get_option( self::TEMPLATE_OPTIONS[ $page ], '' ) );
	}

	/**
	 * Get the template that a page uses.
	 *
	 * @param string $page Page: 'story' or 'chapter'.
	 * @return string Template with shortcodes.
	 */
	public static function get_template( $page ) {
		$layout = self::get( $page );

		return 'custom' === $layout ? (string) get_option( self::TEMPLATE_OPTIONS[ $page ] ) : self::get_layout_template( $page, $layout );
	}

	/**
	 * Get the template to edit: the one of the administrator, in use or not, or the one of the layout.
	 *
	 * @param string $page Page: 'story' or 'chapter'.
	 * @return string Template with shortcodes.
	 */
	public static function get_template_to_edit( $page ) {
		return self::has_custom_template( $page ) ? (string) get_option( self::TEMPLATE_OPTIONS[ $page ] ) : self::get_template( $page );
	}

	/**
	 * Save the template that the administrator edited.
	 *
	 * A layout that nobody changed stays a layout, so that it keeps receiving updates.
	 *
	 * @param string $page     Page: 'story' or 'chapter'.
	 * @param string $template Template, after wp_kses_post().
	 * @return void
	 */
	public static function save_template( $page, $template ) {
		if ( '' === trim( $template ) ) {
			delete_option( self::TEMPLATE_OPTIONS[ $page ] );
			return;
		}

		$has_custom_template = self::has_custom_template( $page );
		if ( ! $has_custom_template && self::normalize( $template ) === self::normalize( wp_kses_post( self::get_template( $page ) ) ) ) {
			return;
		}

		update_option( self::TEMPLATE_OPTIONS[ $page ], $template );
		if ( ! $has_custom_template ) {
			self::set( $page, 'custom' );
		}
	}

	/**
	 * Choose the layout of a page.
	 *
	 * @param string $page   Page.
	 * @param string $layout Layout.
	 * @return void
	 */
	public static function set( $page, $layout ) {
		$layouts          = self::sanitize( get_option( self::OPTION_NAME, array() ) );
		$layouts[ $page ] = $layout;
		update_option( self::OPTION_NAME, self::sanitize( $layouts ) );
	}

	/**
	 * Load the style sheets of the list layouts.
	 *
	 * @return void
	 */
	public static function enqueue_list_styles() {
		$media = array(
			'list'       => '(min-width: 700px)',
			'list_phone' => '(max-width: 699.98px)',
		);
		foreach ( $media as $page => $query ) {
			$layout = self::get( $page );
			if ( 'cards' !== $layout ) {
				$file = 'assets/css/list-' . $layout . '.css';
				wp_enqueue_style( 'fanfic-' . str_replace( '_', '-', $page ), FANFIC_PLUGIN_URL . $file, array( 'fanfiction-frontend' ), (string) filemtime( FANFIC_PLUGIN_DIR . $file ), $query );
			}
		}
	}

	/**
	 * Check whether story lists use a layout, on computers or on phones.
	 *
	 * @param string $layout Layout.
	 * @return bool
	 */
	public static function lists_use( $layout ) {
		return in_array( $layout, array( self::get( 'list' ), self::get( 'list_phone' ) ), true );
	}

	/**
	 * Get the template of a ready-made layout.
	 *
	 * @param string $page   Page: 'story' or 'chapter'.
	 * @param string $layout Layout.
	 * @return string
	 */
	private static function get_layout_template( $page, $layout ) {
		require_once FANFIC_PLUGIN_DIR . 'templates/template-' . $page . '-view.php';

		return 'story' === $page ? fanfic_get_default_story_view_template( $layout ) : fanfic_get_default_chapter_view_template( $layout );
	}

	/**
	 * Remove what a form changes in a text: the line breaks and the spaces around it.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	private static function normalize( $template ) {
		return trim( preg_replace( '/\s+/', ' ', $template ) );
	}
}
