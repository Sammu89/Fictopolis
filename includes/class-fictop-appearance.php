<?php
/**
 * Appearance of the plugin pages: colour, background, font and corners.
 *
 * @package Fictopolis
 * @since 1.0.27
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Appearance
 */
class Fictop_Appearance {

	/**
	 * Option that stores the choices.
	 */
	const OPTION_NAME = 'fictop_appearance';

	/**
	 * Default choices.
	 */
	const DEFAULTS = array(
		'color'            => '#d9431e',
		'background'       => 'white',
		'background_color' => '#e8eef7',
		'background_end'   => '#f7ece8',
		'background_image' => '',
		'background_veil'  => 80,
		'font'             => 'modern',
		'corners'          => 'round',
	);

	/**
	 * Contrast that the text keeps with a background colour that the site chooses.
	 */
	const TEXT_CONTRAST = 10;

	/**
	 * Colour of the text on plugin pages.
	 */
	const TEXT_COLOR = '#1b1a1e';

	/**
	 * Get the saved choices, with defaults for the missing ones.
	 *
	 * @return array Same keys as DEFAULTS.
	 */
	public static function get() {
		return self::sanitize( get_option( self::OPTION_NAME, array() ) );
	}

	/**
	 * Keep valid choices and replace the others with the default.
	 *
	 * @param mixed $input Choices.
	 * @return array Same keys as DEFAULTS.
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = self::DEFAULTS;
		foreach ( array( 'color', 'background_color', 'background_end' ) as $key ) {
			if ( isset( $input[ $key ] ) && is_string( $input[ $key ] ) && preg_match( '/^#[0-9a-f]{6}$/i', $input[ $key ] ) ) {
				$output[ $key ] = strtolower( $input[ $key ] );
			}
		}
		if ( isset( $input['background_image'] ) && is_string( $input['background_image'] ) ) {
			$output['background_image'] = esc_url_raw( $input['background_image'], array( 'http', 'https' ) );
		}
		if ( isset( $input['background_veil'] ) && is_numeric( $input['background_veil'] ) ) {
			$output['background_veil'] = min( 95, max( 50, (int) $input['background_veil'] ) );
		}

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
			'white'    => __( 'White', 'fictopolis' ),
			'grey'     => __( 'Light grey', 'fictopolis' ),
			'paper'    => __( 'Cream', 'fictopolis' ),
			'tint'     => __( 'Light shade of the main color', 'fictopolis' ),
			'theme'    => __( 'Same as the theme (light themes only)', 'fictopolis' ),
			'color'    => __( 'Another color', 'fictopolis' ),
			'gradient' => __( 'Gradient of two colors', 'fictopolis' ),
			'texture'  => __( 'Old paper', 'fictopolis' ),
			'lined'    => __( 'Lined writing paper', 'fictopolis' ),
			'image'    => __( 'Image', 'fictopolis' ),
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
				'label'    => __( 'Modern', 'fictopolis' ),
				'files'    => array( 'Figtree' => 'figtree' ),
				'headings' => '"Fictop Figtree", system-ui, sans-serif',
				'text'     => '"Fictop Figtree", system-ui, sans-serif',
				'weight'   => 800,
			),
			'classic'   => array(
				'label'    => __( 'Classic', 'fictopolis' ),
				'files'    => array(
					'Newsreader' => 'newsreader',
					'Figtree'    => 'figtree',
				),
				'headings' => '"Fictop Newsreader", Georgia, serif',
				'text'     => '"Fictop Figtree", system-ui, sans-serif',
				'weight'   => 500,
			),
			'technical' => array(
				'label'    => __( 'Technical', 'fictopolis' ),
				'files'    => array( 'IBM Plex Sans' => 'ibm-plex-sans' ),
				'headings' => '"Fictop IBM Plex Sans", system-ui, sans-serif',
				'text'     => '"Fictop IBM Plex Sans", system-ui, sans-serif',
				'weight'   => 600,
			),
			'fun'       => array(
				'label'    => __( 'Fun', 'fictopolis' ),
				'files'    => array(
					'Gabarito' => 'gabarito',
					'Figtree'  => 'figtree',
				),
				'headings' => '"Fictop Gabarito", system-ui, sans-serif',
				'text'     => '"Fictop Figtree", system-ui, sans-serif',
				'weight'   => 800,
			),
			'theme'     => array(
				'label'    => __( 'Same as the theme', 'fictopolis' ),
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
				'label'   => __( 'Straight', 'fictopolis' ),
				'boxes'   => 0,
				'buttons' => 0,
			),
			'soft'     => array(
				'label'   => __( 'Soft', 'fictopolis' ),
				'boxes'   => 6,
				'buttons' => 6,
			),
			'round'    => array(
				'label'   => __( 'Round', 'fictopolis' ),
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
		$choices    = self::get();
		$color      = $choices['color'];
		$background = self::get_background( $choices );
		$fonts      = self::get_fonts();
		$font       = $fonts[ $choices['font'] ];
		$corners    = self::get_corners();
		$corner     = $corners[ $choices['corners'] ];

		$css = '';
		foreach ( $font['files'] as $family => $file ) {
			foreach ( array(
				'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
				'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
			) as $subset => $range ) {
				$css .= sprintf(
					'@font-face{font-family:"Fictop %1$s";font-style:normal;font-display:swap;font-weight:100 900;src:url("%2$s") format("woff2");unicode-range:%3$s}',
					$family,
					esc_url_raw( FICTOP_PLUGIN_URL . 'assets/fonts/' . $file . '-' . $subset . '-wght-normal.woff2' ),
					$range
				);
			}
		}

		$properties = array(
			'--fictop-accent'         => $color,
			'--fictop-on-accent'      => self::get_text_on( $color ),
			'--fictop-accent-text'    => self::darken_until_readable( $color, $background['darkest'] ),
			'--fictop-ink'            => self::TEXT_COLOR,
			'--fictop-font-headings'  => $font['headings'],
			'--fictop-font-text'      => $font['text'],
			'--fictop-heading-weight' => $font['weight'],
			'--fictop-radius'         => $corner['boxes'] . 'px',
			'--fictop-radius-button'  => $corner['buttons'] . 'px',
		);

		$css .= ':root{';
		foreach ( $properties as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}

		$css .= '}';

		if ( 'theme' !== $choices['background'] ) {
			$css .= '.fictop-page,.fictop-page .fictopolis-page-content{background-color:' . $background['color'] . ( '' !== $background['image'] ? ';background-image:' . $background['image'] : '' ) . '}';
			// Each line is as high as a line of the text, so the text is always on the lines, whatever its size.
			if ( 'lined' === $choices['background'] ) {
				$css .= '.fictop-page :is(.fictop-chapter-content,.story-intro) p{background:linear-gradient(transparent calc(1lh - 1px),rgb(74 111 165 / .3) 0) 0 0/100% 1lh}';
			}
		}

		return $css;
	}

	/**
	 * Get the background: its colour, its images for the CSS, and the darkest colour that text can have behind it.
	 *
	 * @param array $choices Choices, as get() returns them.
	 * @return array{color:string,image:string,darkest:string}
	 */
	private static function get_background( $choices ) {
		$colors = array(
			'grey'    => '#f3f5f7',
			'paper'   => '#f6f1e7',
			'tint'    => self::mix( $choices['color'], '#ffffff', 0.9 ),
			'color'   => self::lighten_until_readable( $choices['background_color'] ),
			'texture' => '#f3e9d2',
			'lined'   => '#fbf8ef',
		);
		$color  = isset( $colors[ $choices['background'] ] ) ? $colors[ $choices['background'] ] : '#ffffff';
		$result = array(
			'color'   => $color,
			'image'   => '',
			'darkest' => $color,
		);

		switch ( $choices['background'] ) {
			case 'gradient':
				$start = $colors['color'];
				$end   = self::lighten_until_readable( $choices['background_end'] );

				$result['color']   = $start;
				$result['image']   = "linear-gradient(160deg,$start,$end);background-attachment:fixed";
				$result['darkest'] = self::get_contrast( $start, self::TEXT_COLOR ) < self::get_contrast( $end, self::TEXT_COLOR ) ? $start : $end;
				break;

			case 'image':
				if ( '' !== $choices['background_image'] ) {
					// A layer of white over the image keeps the text easy to read.
					$veil = 'rgb(255 255 255 / ' . $choices['background_veil'] . '%)';

					$result['image']   = "linear-gradient($veil,$veil),url(\"" . $choices['background_image'] . '");background-size:cover;background-position:center;background-attachment:fixed';
					$result['darkest'] = self::mix( '#000000', '#ffffff', $choices['background_veil'] / 100 );
				}
				break;

			case 'texture':
				$result['image'] = self::get_paper_image( 0.16 ) . ';background-attachment:fixed';
				break;

			case 'lined':
				$result['image'] = self::get_paper_image( 0.07 ) . ';background-attachment:fixed';
				break;
		}

		return $result;
	}

	/**
	 * Draw the fibres of a sheet of paper, as an image that repeats without seams.
	 *
	 * @param float $strength Opacity of the fibres, from 0 to 1.
	 * @return string Image for the CSS.
	 */
	private static function get_paper_image( $strength ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400"><filter id="p" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".02 .035" numOctaves="5" seed="7" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 .45 0 0 0 0 .32 0 0 0 0 .14 1.6 0 0 0 -.45"/></filter><rect width="400" height="400" filter="url(#p)" opacity="' . $strength . '"/></svg>';

		return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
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
	 * Lighten a background colour until the text of the pages is easy to read on it.
	 *
	 * @param string $color Background colour, as #rrggbb.
	 * @return string
	 */
	public static function lighten_until_readable( $color ) {
		$result = $color;
		$amount = 5;
		while ( $amount <= 100 && self::get_contrast( $result, self::TEXT_COLOR ) < self::TEXT_CONTRAST ) {
			$result  = self::mix( $color, '#ffffff', $amount / 100 );
			$amount += 5;
		}

		return $result;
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
		$amount = 5;
		while ( $amount <= 100 && self::get_contrast( $result, $background ) < 4.6 ) {
			$result  = self::mix( $color, '#000000', $amount / 100 );
			$amount += 5;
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
