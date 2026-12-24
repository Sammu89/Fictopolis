<?php
/**
 * Drawn covers for the stories without a picture
 *
 * @package FanfictionManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Auto_Cover
 *
 * The story ID chooses the drawing, the colours and the sizes, so a story always
 * has the same cover and no picture is stored.
 *
 * @since 1.0.39
 */
class Fanfic_Auto_Cover {

	/**
	 * Colours of a cover: background, title, and the two colours of the drawing.
	 */
	const PALETTES = array(
		array( '#12343b', '#ffffff', '#f7dc9b', '#e17055' ),
		array( '#244a7c', '#ffffff', '#fff0cf', '#f2a65a' ),
		array( '#f0c9bc', '#4d0e20', '#4d0e20', '#d9593d' ),
		array( '#4b2142', '#ffffff', '#f5a6a0', '#ffd98e' ),
		array( '#f4e3c1', '#23395b', '#23395b', '#d1495b' ),
		array( '#1f5c4d', '#ffffff', '#f3e9d2', '#f0b429' ),
		array( '#d8542f', '#ffffff', '#ffe3c2', '#6d1f1a' ),
		array( '#cfe0dc', '#17343a', '#2f6f73', '#ef7b5b' ),
		array( '#2b2d5b', '#ffffff', '#c9b6f2', '#ffcf70' ),
		array( '#f6cf6d', '#3a2a12', '#a63d2f', '#33513f' ),
	);

	/**
	 * Drawings. Each one is a method that returns shapes below the title, on a page of 200 × 300.
	 */
	const DRAWINGS = array( 'sun', 'hills', 'arches', 'moon', 'rings', 'books', 'tiles', 'waves' );

	/**
	 * Get the cover of a story.
	 *
	 * @param int    $story_id Story ID.
	 * @param string $title    Story title.
	 * @return string
	 */
	public static function get_html( $story_id, $title ) {
		$seed = crc32( 'fanfic-cover-' . absint( $story_id ) );

		return self::draw( $seed, $seed % count( self::PALETTES ), self::DRAWINGS[ intdiv( $seed, 16 ) % count( self::DRAWINGS ) ], $title );
	}

	/**
	 * Draw a cover.
	 *
	 * @since 1.0.43
	 * @param int    $seed    Number that chooses the sizes in the drawing.
	 * @param int    $palette Position in PALETTES.
	 * @param string $drawing One of DRAWINGS.
	 * @param string $title   Title on the cover.
	 * @return string
	 */
	public static function draw( $seed, $palette, $drawing, $title ) {
		list( $back, $ink, $color, $highlight ) = self::PALETTES[ $palette ];
		$numbers                                = array();
		foreach ( str_split( md5( (string) $seed ), 2 ) as $pair ) {
			$numbers[] = hexdec( $pair );
		}

		return sprintf(
			'<span class="fanfic-auto-cover" style="background-color:%1$s;color:%2$s" aria-hidden="true"><svg viewBox="0 0 200 300" preserveAspectRatio="xMidYMax slice" focusable="false">%3$s</svg><span class="fanfic-auto-cover-title">%4$s</span></span>',
			esc_attr( $back ),
			esc_attr( $ink ),
			self::$drawing( $numbers, $color, $highlight, $back ),
			esc_html( $title )
		);
	}

	/**
	 * Turn a number from 0 to 255 into one between two limits.
	 *
	 * @param int $number Number.
	 * @param int $min    Lowest result.
	 * @param int $max    Highest result.
	 * @return int
	 */
	private static function between( $number, $min, $max ) {
		return $min + (int) round( $number / 255 * ( $max - $min ) );
	}

	/**
	 * A circle.
	 *
	 * @param int    $x     Centre.
	 * @param int    $y     Centre.
	 * @param int    $r     Radius.
	 * @param string $color Colour.
	 * @return string
	 */
	private static function circle( $x, $y, $r, $color ) {
		return "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"{$r}\" fill=\"{$color}\"/>";
	}

	/**
	 * A sun, whole or half behind the horizon.
	 */
	private static function sun( $n, $color, $highlight, $back ) {
		$x      = self::between( $n[0], 70, 130 );
		$shapes = self::circle( $x, 205, self::between( $n[1], 48, 66 ), $color );
		if ( $n[2] % 2 ) {
			$y       = self::between( $n[3], 200, 235 );
			$shapes .= "<path d=\"M0 {$y}h200v100H0z\" fill=\"{$highlight}\"/>";
			$shapes .= '<path d="M' . ( $x - 40 ) . ' ' . ( $y + 18 ) . 'h80M' . ( $x - 26 ) . ' ' . ( $y + 32 ) . "h52\" stroke=\"{$color}\" stroke-width=\"5\" stroke-linecap=\"round\"/>";
		}

		return $shapes;
	}

	/**
	 * Mountains with a sun behind.
	 */
	private static function hills( $n, $color, $highlight, $back ) {
		$first  = self::between( $n[0], 30, 90 );
		$second = self::between( $n[1], 120, 180 );

		return self::circle( self::between( $n[2], 50, 150 ), 160, self::between( $n[3], 20, 30 ), $highlight ) .
			"<path d=\"M-60 300L{$first} 170L190 300z\" fill=\"{$color}\"/>" .
			"<path d=\"M40 300L{$second} 205L290 300z\" fill=\"{$highlight}\"/>" .
			"<path d=\"M-60 300L20 245L120 300z\" fill=\"{$back}\" opacity=\"0.55\"/>";
	}

	/**
	 * Arches, one inside the other, with a light at the end.
	 */
	private static function arches( $n, $color, $highlight, $back ) {
		$shapes = '';
		foreach ( array( 80, 58, 36 ) as $index => $r ) {
			$left    = 100 - $r;
			$width   = 2 * $r;
			$top     = 130 + $r + $index * 20;
			$shapes .= "<path d=\"M{$left} 300V{$top}a{$r} {$r} 0 0 1 {$width} 0V300z\" fill=\"" . ( 1 === $index ? $back : $color ) . '"/>';
		}

		return $shapes . self::circle( 100, self::between( $n[0], 215, 260 ), self::between( $n[1], 10, 18 ), $highlight );
	}

	/**
	 * A crescent moon with stars.
	 */
	private static function moon( $n, $color, $highlight, $back ) {
		$x      = self::between( $n[0], 80, 120 );
		$side   = $n[1] % 2 ? 26 : -26;
		$shapes = self::circle( $x, 205, 56, $color ) . self::circle( $x + $side, 193, 48, $back );
		for ( $i = 0; $i < 7; $i++ ) {
			$star_x = self::between( $n[ 2 + $i ], 12, 188 );
			$star_y = 130 + $i * 22;
			if ( hypot( $star_x - $x, $star_y - 205 ) > 66 ) {
				$shapes .= self::circle( $star_x, $star_y, 2 + $i % 2, $highlight );
			}
		}

		return $shapes;
	}

	/**
	 * Rings that leave a corner.
	 */
	private static function rings( $n, $color, $highlight, $back ) {
		$x      = $n[0] % 2 ? 0 : 200;
		$shapes = '';
		foreach ( array( 170, 138, 106, 74, 42 ) as $index => $r ) {
			$shapes .= self::circle( $x, 300, $r, array( $color, $back, $highlight, $back, $color )[ $index ] );
		}

		return $shapes;
	}

	/**
	 * Books on a shelf.
	 */
	private static function books( $n, $color, $highlight, $back ) {
		$shapes = '';
		$x      = 22;
		for ( $i = 0; $x < 160; $i++ ) {
			$width   = self::between( $n[ $i ], 16, 30 );
			$height  = self::between( $n[ $i + 5 ], 80, 135 );
			$y       = 270 - $height;
			$shapes .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$width}\" height=\"{$height}\" rx=\"2\" fill=\"" . ( $i % 2 ? $highlight : $color ) . '"/>';
			$shapes .= '<path d="M' . $x . ' ' . ( $y + 14 ) . "h{$width}\" stroke=\"{$back}\" stroke-width=\"4\"/>";
			$x      += $width + 4;
		}

		return $shapes . "<path d=\"M12 273h176\" stroke=\"{$color}\" stroke-width=\"6\" stroke-linecap=\"round\"/>";
	}

	/**
	 * Tiles with quarters of a circle.
	 */
	private static function tiles( $n, $color, $highlight, $back ) {
		$corners = array( 'M0 0h50A50 50 0 0 1 0 50z', 'M50 0v50A50 50 0 0 1 0 0z', 'M50 50H0A50 50 0 0 1 50 0z', 'M0 50V0A50 50 0 0 1 50 50z' );
		$shapes  = '';
		for ( $i = 0; $i < 12; $i++ ) {
			$shapes .= '<path transform="translate(' . ( $i % 4 * 50 ) . ' ' . ( 150 + intdiv( $i, 4 ) * 50 ) . ')" d="' . $corners[ $n[ $i ] % 4 ] . '" fill="' . ( $n[ $i ] % 3 ? $color : $highlight ) . '"/>';
		}

		return $shapes;
	}

	/**
	 * Waves of the sea with a sun or a moon.
	 */
	private static function waves( $n, $color, $highlight, $back ) {
		$shapes = self::circle( self::between( $n[0], 50, 150 ), 165, self::between( $n[1], 22, 34 ), $highlight );
		foreach ( array( $color, $back, $color, $back, $color ) as $index => $fill ) {
			$x       = -50 + self::between( $n[ 2 + $index ], -40, 40 );
			$y       = 188 + $index * 22;
			$shapes .= "<path d=\"M{$x} {$y}q25 -22 50 0t50 0t50 0t50 0t50 0t50 0V300H{$x}z\" fill=\"{$fill}\"/>";
		}

		return $shapes;
	}
}
