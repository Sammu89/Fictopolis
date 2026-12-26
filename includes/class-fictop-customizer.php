<?php
/**
 * Appearance in the WordPress Customizer, with the page in sight while it changes
 *
 * @package Fictopolis
 * @since 1.0.69
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Customizer
 *
 * One panel with the colors, the width, the home page, and one section for each page
 * that the plugin draws. Opening a section opens its page in the preview.
 */
class Fictop_Customizer {

	/**
	 * Panel of the plugin.
	 */
	const PANEL = 'fictopolis';

	/**
	 * Width of the pages when nobody chose one.
	 */
	const DEFAULT_WIDTH = '1200px';

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'customize_register', array( __CLASS__, 'register' ) );
		add_action( 'customize_controls_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Let the administrators of the plugin open the Customizer. They only see the panel of the plugin.
	 *
	 * @param string[] $caps    Capabilities that the user needs.
	 * @param string   $cap     Capability that WordPress checks.
	 * @param int      $user_id User ID.
	 * @return string[]
	 */
	public static function let_fictopolis_admins_in( $caps, $cap, $user_id ) {
		if ( 'customize' === $cap && ! user_can( $user_id, 'edit_theme_options' ) && user_can( $user_id, 'manage_fictopolis_settings' ) ) {
			return array( 'manage_fictopolis_settings' );
		}

		return $caps;
	}

	/**
	 * Get the address of the panel, or of one of its sections.
	 *
	 * @param string $section Section: 'colors', 'width', 'list', 'story', 'chapter', 'profile' or 'home'.
	 * @return string
	 */
	public static function get_url( $section = '' ) {
		$focus = '' === $section ? 'autofocus[panel]=' . self::PANEL : 'autofocus[section]=fictop_' . $section;

		return admin_url( 'customize.php?' . $focus );
	}

	/**
	 * Register the panel, the sections and their options.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @return void
	 */
	public static function register( $manager ) {
		require_once FICTOP_INCLUDES_DIR . 'class-fictop-customize-control.php';

		$manager->add_panel(
			self::PANEL,
			array(
				'title'       => 'Fictopolis',
				'description' => __( 'The look of the pages of the stories. Visitors only see the changes after you publish them.', 'fictopolis' ),
				'capability'  => 'manage_fictopolis_settings',
				'priority'    => 25,
			)
		);

		$pages    = Fictop_Layouts::get_pages();
		$sections = array(
			'colors'  => array( __( 'Colors and letters', 'fictopolis' ), __( 'They apply to all the pages of the stories.', 'fictopolis' ) ),
			'width'   => array( __( 'Width of the pages', 'fictopolis' ), '' ),
			'home'    => array( __( 'Home page', 'fictopolis' ), '' ),
			'list'    => array( __( 'Story list', 'fictopolis' ), '' ),
			'story'   => array( $pages['story']['label'], '' ),
			'chapter' => array( $pages['chapter']['label'], '' ),
			'profile' => array( $pages['profile']['label'], '' ),
		);
		foreach ( $sections as $key => $texts ) {
			$manager->add_section(
				'fictop_' . $key,
				array(
					'title'       => $texts[0],
					'description' => $texts[1],
					'panel'       => self::PANEL,
					'capability'  => 'manage_fictopolis_settings',
				)
			);
		}

		self::add_colors( $manager );
		self::add_width( $manager );
		self::add_home( $manager );
		foreach ( array( 'list', 'story', 'chapter', 'profile' ) as $page ) {
			self::add_layouts( $manager, $page );
			self::add_column( $manager, $page );
			if ( 'list' === $page ) {
				self::add_display( $manager, 'card' );
			}
			self::add_display( $manager, $page );
		}
	}

	/**
	 * Add an option. The Customizer shows it in the preview, and saves it when the person publishes.
	 *
	 * @param WP_Customize_Manager $manager      Customizer.
	 * @param string               $id           Name of the option, with the key in brackets when it has several.
	 * @param mixed                $default      Default value.
	 * @param callable             $sanitize     Function that cleans the value.
	 * @param callable|null        $sanitize_js  Function that turns the value into text for the form.
	 * @return void
	 */
	private static function add_setting( $manager, $id, $default, $sanitize, $sanitize_js = null ) {
		$manager->add_setting(
			$id,
			array(
				'type'                 => 'option',
				'capability'           => 'manage_fictopolis_settings',
				'default'              => $default,
				'sanitize_callback'    => $sanitize,
				'sanitize_js_callback' => $sanitize_js ? $sanitize_js : '',
			)
		);
	}

	/**
	 * Add the color, the background, the font and the corners.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @return void
	 */
	private static function add_colors( $manager ) {
		$option = Fictop_Appearance::OPTION_NAME;
		foreach ( Fictop_Appearance::DEFAULTS as $key => $default ) {
			self::add_setting(
				$manager,
				"{$option}[$key]",
				$default,
				static function ( $value ) use ( $key ) {
					return Fictop_Appearance::sanitize( array( $key => $value ) )[ $key ];
				}
			);
		}

		$manager->add_control(
			new WP_Customize_Color_Control(
				$manager,
				$option . '[color]',
				array(
					'section'     => 'fictop_colors',
					'label'       => __( 'Main color', 'fictopolis' ),
					'description' => __( 'Used in buttons, links and the top of each story. The text on it turns white or dark by itself, so that it can always be read.', 'fictopolis' ),
				)
			)
		);
		$lists = array(
			'background' => array( __( 'Background', 'fictopolis' ), __( 'What is behind the text of the pages.', 'fictopolis' ), Fictop_Appearance::get_backgrounds() ),
		);
		self::add_lists( $manager, $lists );
		self::add_background( $manager );

		$lists = array(
			'font'    => array( __( 'Font', 'fictopolis' ), __( "The plugin's fonts are served by this site, not by Google.", 'fictopolis' ), wp_list_pluck( Fictop_Appearance::get_fonts(), 'label' ) ),
			'corners' => array( __( 'Corners', 'fictopolis' ), __( 'The corners of the buttons and of the boxes.', 'fictopolis' ), wp_list_pluck( Fictop_Appearance::get_corners(), 'label' ) ),
		);
		self::add_lists( $manager, $lists );
	}

	/**
	 * Add lists of choices of the appearance.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @param array[]              $lists   Label, description and choices of each option.
	 * @return void
	 */
	private static function add_lists( $manager, $lists ) {
		foreach ( $lists as $key => $list ) {
			$manager->add_control(
				Fictop_Appearance::OPTION_NAME . "[$key]",
				array(
					'section'     => 'fictop_colors',
					'type'        => 'select',
					'label'       => $list[0],
					'description' => $list[1],
					'choices'     => $list[2],
				)
			);
		}
	}

	/**
	 * Add the colors and the image of the background. The script shows only the ones of the background that is chosen.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @return void
	 */
	private static function add_background( $manager ) {
		$option = Fictop_Appearance::OPTION_NAME;
		$manager->add_control(
			new WP_Customize_Color_Control(
				$manager,
				$option . '[background_color]',
				array(
					'section'     => 'fictop_colors',
					'label'       => __( 'Color of the background', 'fictopolis' ),
					'description' => __( 'A dark color is made lighter, so that the text can always be read.', 'fictopolis' ),
				)
			)
		);
		$manager->add_control(
			new WP_Customize_Color_Control(
				$manager,
				$option . '[background_end]',
				array(
					'section' => 'fictop_colors',
					'label'   => __( 'Second color of the gradient', 'fictopolis' ),
				)
			)
		);
		$manager->add_control(
			new WP_Customize_Image_Control(
				$manager,
				$option . '[background_image]',
				array(
					'section'     => 'fictop_colors',
					'label'       => __( 'Image of the background', 'fictopolis' ),
					'description' => __( 'It fills the screen and stays still while the text moves.', 'fictopolis' ),
				)
			)
		);
		$manager->add_control(
			$option . '[background_veil]',
			array(
				'section'     => 'fictop_colors',
				'type'        => 'range',
				'label'       => __( 'Lighten the image', 'fictopolis' ),
				'description' => __( 'More to the right, the image is softer and the text is easier to read.', 'fictopolis' ),
				'input_attrs' => array(
					'min'  => 50,
					'max'  => 95,
					'step' => 5,
				),
			)
		);
	}

	/**
	 * Add the width of the pages.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @return void
	 */
	private static function add_width( $manager ) {
		self::add_setting( $manager, 'fictop_page_width', self::DEFAULT_WIDTH, array( __CLASS__, 'sanitize_width' ) );
		$manager->add_control(
			new Fictop_Customize_Control(
				$manager,
				'fictop_page_width',
				array(
					'section'     => 'fictop_width',
					'type'        => 'fictop_width',
					'label'       => __( 'Largest width', 'fictopolis' ),
					'description' => __( 'On small screens the pages shrink by themselves. Some themes do not let the pages be wider.', 'fictopolis' ),
				)
			)
		);
	}

	/**
	 * Clean the width of the pages: "automatic", pixels or a percentage.
	 *
	 * @param mixed $value Width.
	 * @return string
	 */
	public static function sanitize_width( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^(\d{1,4})(px|%)$/', $value, $parts ) || ! (int) $parts[1] ) {
			return 'automatic';
		}

		return '%' === $parts[2] ? min( 100, (int) $parts[1] ) . '%' : max( 300, (int) $parts[1] ) . 'px';
	}

	/**
	 * Add the blocks of the home page.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @return void
	 */
	private static function add_home( $manager ) {
		$option = Fictop_Home::OPTION_NAME;
		$id     = $option . '[blocks]';
		self::add_setting( $manager, $id, array(), array( 'Fictop_Home', 'sanitize_blocks' ), array( 'Fictop_Home', 'get_blocks_text' ) );
		$manager->add_control(
			new Fictop_Customize_Control(
				$manager,
				$id,
				array(
					'section'     => 'fictop_home',
					'type'        => 'fictop_blocks',
					'label'       => __( 'What to show, and in which order', 'fictopolis' ),
					'description' => __( 'A block with nothing to show stays hidden.', 'fictopolis' ) . ' ' . __( 'To add your own text, open this page in the WordPress editor and write before or after the blocks.', 'fictopolis' ),
				)
			)
		);

		$welcome = Fictop_Home::get_default_welcome();
		$empty   = __( 'Leave it empty to use the text of the plugin.', 'fictopolis' );
		$changes = __( 'Leave it empty to use the texts of the plugin, which change with the time of day and on festive days, such as Christmas.', 'fictopolis' );
		$name    = __( '{name} becomes the name of the person.', 'fictopolis' );
		$texts   = array(
			'member_title'  => array( 'text', __( 'Welcome with the name: title', 'fictopolis' ), $name . ' ' . $changes, __( 'Good morning, {name}!', 'fictopolis' ) ),
			'member_text'   => array( 'textarea', __( 'Welcome with the name: text', 'fictopolis' ), $changes, '' ),
			'visitor_title' => array( 'text', __( 'Welcome of visitors: title', 'fictopolis' ), $empty, $welcome['title'] ),
			'visitor_text'  => array( 'textarea', __( 'Welcome of visitors: text', 'fictopolis' ), $empty, $welcome['text'] ),
		);
		foreach ( $texts as $key => $text ) {
			self::add_setting( $manager, "{$option}[$key]", '', 'sanitize_textarea_field' );
			$manager->add_control(
				"{$option}[$key]",
				array(
					'section'     => 'fictop_home',
					'type'        => $text[0],
					'label'       => $text[1],
					'description' => $text[2],
					'input_attrs' => array( 'placeholder' => $text[3] ),
				)
			);
		}
	}

	/**
	 * Add the layouts of a page, and the link to make one.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @param string               $page    Page: 'list', 'story', 'chapter' or 'profile'.
	 * @return void
	 */
	private static function add_layouts( $manager, $page ) {
		$pages   = Fictop_Layouts::get_pages();
		$has_own = in_array( $page, Fictop_Own_Layouts::PAGES, true );
		foreach ( 'list' === $page ? array( 'list', 'list_phone' ) : array( $page ) as $key ) {
			$layouts = $pages[ $key ]['layouts'];
			if ( $has_own && Fictop_Own_Layouts::is_ready( $key ) ) {
				$layouts['custom'] = array(
					'label'       => __( 'My layout', 'fictopolis' ),
					'description' => __( 'The one you made in the WordPress editor.', 'fictopolis' ),
				);
			}

			$id = Fictop_Layouts::OPTION_NAME . "[$key]";
			self::add_setting(
				$manager,
				$id,
				Fictop_Layouts::DEFAULTS[ $key ],
				static function ( $value ) use ( $key ) {
					return Fictop_Layouts::sanitize( array( $key => $value ) )[ $key ];
				}
			);
			$manager->add_control(
				new Fictop_Customize_Control(
					$manager,
					$id,
					array(
						'section'     => 'fictop_' . $page,
						'type'        => 'fictop_layouts',
						'label'       => 'list' === $page ? $pages[ $key ]['label'] : __( 'Layout', 'fictopolis' ),
						'description' => $pages[ $key ]['description'],
						'choices'     => $layouts,
					)
				)
			);
		}

		if ( $has_own ) {
			$manager->add_control(
				new Fictop_Customize_Control(
					$manager,
					'fictop_own_layout_' . $page,
					array(
						'section'  => 'fictop_' . $page,
						'type'     => 'fictop_own_layout',
						'settings' => array(),
						'page'     => $page,
						'label'    => Fictop_Own_Layouts::get_post( $page ) ? __( 'My layout', 'fictopolis' ) : __( 'Make my own layout', 'fictopolis' ),
					)
				)
			);
		}
	}

	/**
	 * Add the choice of the column of a page.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @param string               $page    Page.
	 * @return void
	 */
	private static function add_column( $manager, $page ) {
		$id   = Fictop_Columns::OPTION_NAME . "[$page]";
		$text = esc_html__( 'A sidebar without widgets does not show.', 'fictopolis' );
		if ( current_user_can( 'edit_theme_options' ) ) {
			$text .= sprintf( ' <a href="%1$s" target="_blank">%2$s</a>', esc_url( admin_url( 'widgets.php' ) ), esc_html__( 'Choose the widgets', 'fictopolis' ) );
		}

		self::add_setting(
			$manager,
			$id,
			Fictop_Columns::DEFAULTS[ $page ],
			static function ( $value ) use ( $page ) {
				return Fictop_Columns::sanitize( array( $page => $value ) )[ $page ];
			}
		);
		$manager->add_control(
			$id,
			array(
				'section'     => 'fictop_' . $page,
				'type'        => 'select',
				'label'       => __( 'Sidebar', 'fictopolis' ),
				'description' => $text,
				'choices'     => Fictop_Columns::get_choices( $page ),
			)
		);
	}

	/**
	 * Add the information that a page can hide.
	 *
	 * @param WP_Customize_Manager $manager Customizer.
	 * @param string               $page    Page.
	 * @return void
	 */
	private static function add_display( $manager, $page ) {
		$pages = Fictop_Display::get_pages();
		if ( ! isset( $pages[ $page ] ) ) {
			return;
		}

		$id = Fictop_Display::OPTION_NAME . "[$page]";
		self::add_setting(
			$manager,
			$id,
			array(),
			static function ( $value ) use ( $page ) {
				return Fictop_Display::sanitize_items( $page, $value );
			},
			static function ( $value ) {
				return implode( ',', (array) $value );
			}
		);
		$manager->add_control(
			new Fictop_Customize_Control(
				$manager,
				$id,
				array(
					'section'     => 'card' === $page ? 'fictop_list' : 'fictop_' . $page,
					'type'        => 'fictop_items',
					'label'       => 'card' === $page ? $pages[ $page ]['label'] : __( 'What shows', 'fictopolis' ),
					'description' => $pages[ $page ]['description'],
					'choices'     => $pages[ $page ]['items'],
				)
			)
		);
	}

	/**
	 * Load the script and the style of the controls.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			return;
		}

		$file = 'assets/css/fictopolis-customizer.css';
		wp_enqueue_style( 'fictopolis-customizer', FICTOP_PLUGIN_URL . $file, array( 'customize-controls' ), (string) filemtime( FICTOP_PLUGIN_DIR . $file ) );
		fictop_enqueue_script( 'admin/customizer', array( 'jquery', 'customize-controls' ), 'fictopCustomizer', array( 'pages' => self::get_preview_urls() ) );
	}

	/**
	 * Get the page that each section shows. A section has none while the site has no story, or no chapter.
	 *
	 * @return array<string,string> Addresses by section.
	 */
	public static function get_preview_urls() {
		$story_ids = fictop_sort_story_ids_via_index( null, array(), 'updated', 1, 1 )['ids'];
		$story_id  = $story_ids ? (int) $story_ids[0] : 0;
		$chapters  = $story_id ? get_posts(
			array(
				'post_type'   => 'fictopolis_chapter',
				'post_parent' => $story_id,
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		) : array();

		return array_filter(
			array(
				'fictop_home'    => fictop_get_main_url(),
				'fictop_colors'  => $story_id ? get_permalink( $story_id ) : '',
				'fictop_width'   => fictop_get_story_archive_url(),
				'fictop_list'    => fictop_get_story_archive_url(),
				'fictop_story'   => $story_id ? get_permalink( $story_id ) : '',
				'fictop_chapter' => $chapters ? get_permalink( $chapters[0] ) : '',
				'fictop_profile' => fictop_get_user_profile_url( $story_id ? (int) get_post_field( 'post_author', $story_id ) : get_current_user_id() ),
			)
		);
	}
}
