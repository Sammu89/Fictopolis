<?php
/**
 * Appearance of the plugin pages: colour, background, font and corners.
 *
 * @package FanfictionManager
 * @since 1.0.27
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Appearance
 */
class Fanfic_Appearance {

	/**
	 * Option that stores the choices.
	 */
	const OPTION_NAME = 'fanfic_appearance';

	/**
	 * Default choices.
	 */
	const DEFAULTS = array(
		'color'      => '#d9431e',
		'background' => 'white',
		'font'       => 'modern',
		'corners'    => 'round',
	);

	/**
	 * Colour of the text on plugin pages.
	 */
	const TEXT_COLOR = '#1b1a1e';

	/**
	 * Get the saved choices, with defaults for the missing ones.
	 *
	 * @return array{color:string,background:string,font:string,corners:string}
	 */
	public static function get() {
		return self::sanitize( get_option( self::OPTION_NAME, array() ) );
	}

	/**
	 * Keep valid choices and replace the others with the default.
	 *
	 * @param mixed $input Choices.
	 * @return array{color:string,background:string,font:string,corners:string}
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$color  = isset( $input['color'] ) && is_string( $input['color'] ) ? $input['color'] : '';
		$output = array(
			'color' => preg_match( '/^#[0-9a-f]{6}$/i', $color ) ? strtolower( $color ) : self::DEFAULTS['color'],
		);

		$options = array(
			'background' => self::get_backgrounds(),
			'font'       => self::get_fonts(),
			'corners'    => self::get_corners(),
		);
		foreach ( $options as $key => $allowed ) {
			$value          = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
			$output[ $key ] = isset( $allowed[ $value ] ) ? $value : self::DEFAULTS[ $key ];
		}

		return $output;
	}

	/**
	 * Get the backgrounds.
	 *
	 * @return array<string,string> Labels by key.
	 */
	public static function get_backgrounds() {
		return array(
			'white' => __( 'White', 'fanfiction-manager' ),
			'grey'  => __( 'Light grey', 'fanfiction-manager' ),
			'paper' => __( 'Paper', 'fanfiction-manager' ),
			'tint'  => __( 'Light shade of the main colour', 'fanfiction-manager' ),
			'theme' => __( 'Same as the theme (light themes only)', 'fanfiction-manager' ),
		);
	}

	/**
	 * Get the fonts.
	 *
	 * @return array<string,array> Label, font file name, headings and text families, and weight of the headings, by key.
	 */
	public static function get_fonts() {
		return array(
			'modern'    => array(
				'label'    => __( 'Modern', 'fanfiction-manager' ),
				'files'    => array( 'Figtree' => 'figtree' ),
				'headings' => '"Fanfic Figtree", system-ui, sans-serif',
				'text'     => '"Fanfic Figtree", system-ui, sans-serif',
				'weight'   => 800,
			),
			'classic'   => array(
				'label'    => __( 'Classic', 'fanfiction-manager' ),
				'files'    => array(
					'Newsreader' => 'newsreader',
					'Figtree'    => 'figtree',
				),
				'headings' => '"Fanfic Newsreader", Georgia, serif',
				'text'     => '"Fanfic Figtree", system-ui, sans-serif',
				'weight'   => 500,
			),
			'technical' => array(
				'label'    => __( 'Technical', 'fanfiction-manager' ),
				'files'    => array( 'IBM Plex Sans' => 'ibm-plex-sans' ),
				'headings' => '"Fanfic IBM Plex Sans", system-ui, sans-serif',
				'text'     => '"Fanfic IBM Plex Sans", system-ui, sans-serif',
				'weight'   => 600,
			),
			'fun'       => array(
				'label'    => __( 'Fun', 'fanfiction-manager' ),
				'files'    => array(
					'Gabarito' => 'gabarito',
					'Figtree'  => 'figtree',
				),
				'headings' => '"Fanfic Gabarito", system-ui, sans-serif',
				'text'     => '"Fanfic Figtree", system-ui, sans-serif',
				'weight'   => 800,
			),
			'theme'     => array(
				'label'    => __( 'Same as the theme', 'fanfiction-manager' ),
				'files'    => array(),
				'headings' => 'inherit',
				'text'     => 'inherit',
				'weight'   => 700,
			),
		);
	}

	/**
	 * Get the corners.
	 *
	 * @return array<string,array> Label, and radius of boxes and of buttons in pixels, by key.
	 */
	public static function get_corners() {
		return array(
			'straight' => array(
				'label'   => __( 'Straight', 'fanfiction-manager' ),
				'boxes'   => 0,
				'buttons' => 0,
			),
			'soft'     => array(
				'label'   => __( 'Soft', 'fanfiction-manager' ),
				'boxes'   => 6,
				'buttons' => 6,
			),
			'round'    => array(
				'label'   => __( 'Round', 'fanfiction-manager' ),
				'boxes'   => 16,
				'buttons' => 999,
			),
		);
	}

	/**
	 * Build the CSS that applies the choices.
	 *
	 * @return string
	 */
	public static function get_css() {
		$choices     = self::get();
		$color       = $choices['color'];
		$backgrounds = array(
			'white' => '#ffffff',
			'grey'  => '#f3f5f7',
			'paper' => '#f6f1e7',
			'tint'  => self::mix( $color, '#ffffff', 0.9 ),
			'theme' => '#ffffff',
		);
		$background  = $backgrounds[ $choices['background'] ];
		$fonts       = self::get_fonts();
		$font        = $fonts[ $choices['font'] ];
		$corners     = self::get_corners();
		$corner      = $corners[ $choices['corners'] ];

		$css = '';
		foreach ( $font['files'] as $family => $file ) {
			foreach ( array(
				'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
				'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
			) as $subset => $range ) {
				$css .= sprintf(
					'@font-face{font-family:"Fanfic %1$s";font-style:normal;font-display:swap;font-weight:100 900;src:url("%2$s") format("woff2");unicode-range:%3$s}',
					$family,
					esc_url_raw( FANFIC_PLUGIN_URL . 'assets/fonts/' . $file . '-' . $subset . '-wght-normal.woff2' ),
					$range
				);
			}
		}

		$properties = array(
			'--fanfic-accent'         => $color,
			'--fanfic-on-accent'      => self::get_text_on( $color ),
			'--fanfic-accent-text'    => self::darken_until_readable( $color, $background ),
			'--fanfic-ink'            => self::TEXT_COLOR,
			'--fanfic-font-headings'  => $font['headings'],
			'--fanfic-font-text'      => $font['text'],
			'--fanfic-heading-weight' => $font['weight'],
			'--fanfic-radius'         => $corner['boxes'] . 'px',
			'--fanfic-radius-button'  => $corner['buttons'] . 'px',
		);

		$css .= ':root{';
		foreach ( $properties as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}

		$css .= '}';

		if ( 'theme' !== $choices['background'] ) {
			$css .= '.fanfic-page,.fanfic-page .fanfiction-page-content{background-color:' . $background . '}';
		}

		return $css;
	}

	/**
	 * Get the text colour, white or dark, that is easy to read on a colour.
	 *
	 * @param string $color Background colour, as #rrggbb.
	 * @return string
	 */
	public static function get_text_on( $color ) {
		return self::get_contrast( $color, '#ffffff' ) >= 4 ? '#ffffff' : self::TEXT_COLOR;
	}

	/**
	 * Darken a colour until text in that colour can be read on a background.
	 *
	 * @param string $color      Text colour, as #rrggbb.
	 * @param string $background Background colour, as #rrggbb.
	 * @return string
	 */
	public static function darken_until_readable( $color, $background ) {
		$result = $color;
		for ( $amount = 5; $amount <= 100 && self::get_contrast( $result, $background ) < 4.6; $amount += 5 ) {
			$result = self::mix( $color, '#000000', $amount / 100 );
		}

		return $result;
	}

	/**
	 * Get the contrast ratio of two colours, from 1 to 21, as WCAG defines it.
	 *
	 * @param string $first  Colour, as #rrggbb.
	 * @param string $second Colour, as #rrggbb.
	 * @return float
	 */
	public static function get_contrast( $first, $second ) {
		$luminance = array();
		foreach ( array( $first, $second ) as $color ) {
			$channels = array();
			foreach ( self::get_channels( $color ) as $channel ) {
				$channel    = $channel / 255;
				$channels[] = $channel <= 0.04045 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			}
			$luminance[] = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
		}

		return ( max( $luminance ) + 0.05 ) / ( min( $luminance ) + 0.05 );
	}

	/**
	 * Mix two colours.
	 *
	 * @param string $first  Colour, as #rrggbb.
	 * @param string $second Colour, as #rrggbb.
	 * @param float  $amount Part of the second colour, from 0 to 1.
	 * @return string
	 */
	private static function mix( $first, $second, $amount ) {
		$from   = self::get_channels( $first );
		$to     = self::get_channels( $second );
		$result = '#';
		foreach ( $from as $index => $channel ) {
			$result .= sprintf( '%02x', (int) round( $channel + ( $to[ $index ] - $channel ) * $amount ) );
		}

		return $result;
	}

	/**
	 * Get the red, green and blue channels of a colour.
	 *
	 * @param string $color Colour, as #rrggbb.
	 * @return int[]
	 */
	private static function get_channels( $color ) {
		return array_map( 'hexdec', str_split( ltrim( $color, '#' ), 2 ) );
	}
}
