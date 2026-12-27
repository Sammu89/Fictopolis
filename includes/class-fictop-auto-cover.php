<?php
/**
 * Drawn covers
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Auto_Cover
 *
 * Draws every cover that is not a picture: the simple one of a story without a cover,
 * the ones that people make (see Fictop_Cover_Maker) and those of the system pages.
 * No picture is stored. The colours of a drawing are CSS properties, so the cover maker
 * can change them without asking the server for the drawing again.
 *
 * @since 1.0.39
 */
class Fictop_Auto_Cover {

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
	 * CSS properties with the colours of a cover, in the order of PALETTES.
	 *
	 * @since 1.0.93
	 */
	const COLORS = array( '--fictop-cover-back', '--fictop-cover-title', '--fictop-cover-first', '--fictop-cover-second' );

	/**
	 * Shapes of the figures, on a square of 100 × 100.
	 *
	 * @since 1.0.93
	 */
	const FIGURES = array(
		'heart'      => 'M50 90C8 60 4 40 8 27C14 8 40 8 50 28C60 8 86 8 92 27C96 40 92 60 50 90z',
		'star'       => 'M50 5L63 37L97 39L71 61L79 95L50 76L21 95L29 61L3 39L37 37z',
		'moon'       => 'M66 8A44 44 0 1 0 92 66A36 36 0 1 1 66 8z',
		'sword'      => 'M50 2L58 14V62H76V71H56V86H60V97H40V86H44V71H24V62H42V14z',
		'crown'      => 'M8 26L30 48L50 16L70 48L92 26L84 74H16zM16 80H84V90H16z',
		'key'        => 'M50 4a22 22 0 0 1 6 43V97H45V89H31V79H45V71H35V61H45V47A22 22 0 0 1 50 4zM50 16a10 10 0 1 0 .1 0z',
		'castle'     => 'M8 95V34H4V16H13V24H20V16H29V24H36V50H42V42H50H58V50H64V24H71V16H80V24H87V16H96V34H92V95H62V78a12 12 0 0 0-24 0V95z',
		'flower'     => 'M50 4C64 4 68 16 64 24C76 20 86 32 78 42C70 50 62 46 60 44C62 56 56 60 53 60V74C58 62 72 60 82 64C78 78 62 82 53 80V98H47V88C38 90 24 86 20 72C32 68 43 72 47 82V60C44 60 38 56 40 44C38 46 30 50 22 42C14 32 24 20 36 24C32 16 36 4 50 4zM50 25a8 8 0 1 0 .1 0z',
		'cat'        => 'M26 96C18 74 24 58 34 50C26 44 24 34 26 8L40 20H56L70 8C72 34 70 44 62 50C72 58 76 74 72 84C82 84 86 74 80 64C77 58 82 52 87 57C98 72 92 96 70 96z',
		'bird'       => 'M4 36C24 22 40 30 50 50C60 30 76 22 96 36C80 36 66 46 58 66C54 74 46 74 42 66C34 46 20 36 4 36z',
		'ship'       => 'M48 6V62H12C16 40 32 20 48 6zM54 18C72 30 80 46 82 62H54zM4 68H96C92 84 84 92 76 92H24C14 92 6 82 4 68z',
		'tree'       => 'M50 3L74 34H64L84 62H72L92 86H56V98H44V86H8L28 62H16L36 34H26z',
		'candle'     => 'M50 2C62 16 64 24 58 32C54 37 46 37 42 32C36 24 40 14 50 2zM36 42H64V86H82V96H18V86H36z',
		'skull'      => 'M50 5C80 5 93 26 91 46C90 60 82 66 74 70V90H62V80H55V90H45V80H38V90H26V70C18 66 10 60 9 46C7 26 20 5 50 5zM32 36a11 11 0 1 0 .1 0zM68 36a11 11 0 1 0 .1 0zM50 58L43 70H57z',
		'letter'     => 'M6 22H94L50 56zM6 32L50 66L94 32V80H6z',
		'feather'    => 'M94 5C60 6 30 24 24 60L6 94L13 97L30 70C50 72 64 64 72 52L58 50L80 40C88 28 92 16 94 5zM74 24L34 64L32 60z',
		'planet'     => 'M50 22A28 28 0 0 1 77 43C90 38 97 32 95 28C93 24 84 25 74 28L71 24C86 18 98 18 100 26C103 38 78 52 52 62C28 71 4 76 0 68C-2 62 8 53 22 45L23 51C12 58 5 63 6 66C8 69 24 66 49 57C60 53 70 48 78 45A28 28 0 0 1 32 71C44 68 66 60 77 53A28 28 0 1 1 22 50A28 28 0 0 1 50 22z',
		'lightning'  => 'M60 2L16 56H44L34 98L84 38H54z',
		'house'      => 'M50 8L96 48H84V92H58V64H42V92H16V48H4zM68 14H78V30L68 21z',
		'lighthouse' => 'M50 4L66 18H34zM38 22H62V34H38zM32 38H68V44H32zM38 48H62L64 60H36zM35 65H65L67 78H33zM32 83H68L70 97H30z',
		'rocket'     => 'M50 2C66 14 70 34 68 56L82 72V88L64 76H36L18 88V72L32 56C30 34 34 14 50 2zM50 28a9 9 0 1 0 .1 0zM42 80H58L50 98z',
		'balloon'    => 'M50 3C74 3 86 20 84 38C82 54 66 66 60 74H40C34 66 18 54 16 38C14 20 26 3 50 3zM41 80H59V95H41z',
		'anchor'     => 'M50 4a12 12 0 0 1 5 23V34H70V44H55V84C68 82 76 74 78 66L70 68L82 50L94 68L87 66C84 84 68 96 50 97C32 96 16 84 13 66L6 68L18 50L30 68L22 66C24 74 32 82 45 84V44H30V34H45V27A12 12 0 0 1 50 4zM50 11a5 5 0 1 0 .1 0z',
		'shield'     => 'M50 4L90 16V46C90 72 70 88 50 97C30 88 10 72 10 46V16zM50 16L22 24V46H50zM50 46V84C66 76 78 64 78 46z',
		'flame'      => 'M54 3C58 24 84 36 84 64C84 84 68 97 50 97C32 97 16 84 16 64C16 50 24 42 30 32C32 42 36 46 40 48C38 30 42 14 54 3zM52 56C44 66 38 70 38 78C38 86 44 90 50 90C57 90 63 86 63 78C63 70 56 66 52 56z',
		'jewel'      => 'M26 14H46L34 38H6zM54 14H74L94 38H66zM50 14L61 38H39zM6 43H33L46 88zM94 43H67L54 88zM38 43H62L50 92z',
		'music'      => 'M36 14L86 4V72A15 12 0 1 1 78 62V28L44 35V84A15 12 0 1 1 36 74z',
		'cup'        => 'M12 36H74V42C94 38 98 66 72 70C68 78 60 84 54 84H32C20 84 12 70 12 56zM74 50V62C86 60 86 48 74 50zM8 88H78V94H8zM30 8C38 16 24 20 32 30H26C18 20 32 16 24 8zM52 8C60 16 46 20 54 30H48C40 20 54 16 46 8z',
		'hourglass'  => 'M18 4H82V14H76C76 34 64 42 56 50C64 58 76 66 76 86H82V96H18V86H24C24 66 36 58 44 50C36 42 24 34 24 14H18zM34 86H66C62 76 54 72 50 66C46 72 38 76 34 86z',
		'potion'     => 'M36 4H64V12H60V36L84 78C90 90 84 96 76 96H24C16 96 10 90 16 78L40 36V12H36zM46 12V38L34 58H66L54 38V12z',
		'ghost'      => 'M50 5C74 5 84 22 84 44V94L72 84L61 95L50 84L39 95L28 84L16 94V44C16 22 26 5 50 5zM37 34a7 9 0 1 0 .1 0zM63 34a7 9 0 1 0 .1 0z',
		'paw'        => 'M50 46C66 46 80 64 80 78C80 90 66 92 50 86C34 92 20 90 20 78C20 64 34 46 50 46zM36 8a10 14 0 1 0 .1 0zM64 8a10 14 0 1 0 .1 0zM14 32a9 13 0 1 0 .1 0zM86 32a9 13 0 1 0 .1 0z',
		'butterfly'  => 'M47 34C36 10 10 8 6 18C2 36 14 52 32 52C16 56 14 72 22 84C32 92 44 78 47 62V86H53V62C56 78 68 92 78 84C86 72 84 56 68 52C86 52 98 36 94 18C90 8 64 10 53 34L62 14L58 12L50 28L42 12L38 14z',
		'leaf'       => 'M92 6C96 50 80 82 42 80C36 80 30 78 26 76L12 96L5 91L20 71C8 40 40 10 92 6zM76 22C54 34 38 48 28 66L32 69C42 52 58 38 76 22z',
		'umbrella'   => 'M47 4H53V10C78 12 94 30 96 54C88 46 78 46 70 54C66 48 60 46 53 48V82C53 100 27 100 27 82H34C34 91 46 91 46 82V48C40 46 34 48 30 54C22 46 12 46 4 54C6 30 22 12 47 10z',
		'ring'       => 'M38 4H62L70 14L50 32L30 14zM50 34A31 31 0 1 1 49.900 34zM50 43A22 22 0 1 0 50.100 43z',
	);

	/**
	 * Get the names of the backgrounds. Each key, except 'flat', is a method that returns
	 * shapes on a page of 200 × 300, below the title.
	 *
	 * @since 1.0.93
	 * @return array<string,string>
	 */
	public static function get_backgrounds() {
		return array(
			'flat'     => _x( 'Plain', 'background of a cover', 'fictopolis' ),
			'frame'    => _x( 'Frame', 'background of a cover', 'fictopolis' ),
			'sun'      => _x( 'Sun', 'background of a cover', 'fictopolis' ),
			'hills'    => _x( 'Mountains', 'background of a cover', 'fictopolis' ),
			'arches'   => _x( 'Arches', 'background of a cover', 'fictopolis' ),
			'moon'     => _x( 'Night', 'background of a cover', 'fictopolis' ),
			'rings'    => _x( 'Rings', 'background of a cover', 'fictopolis' ),
			'books'    => _x( 'Books', 'background of a cover', 'fictopolis' ),
			'tiles'    => _x( 'Tiles', 'background of a cover', 'fictopolis' ),
			'waves'    => _x( 'Sea', 'background of a cover', 'fictopolis' ),
			'city'     => _x( 'City', 'background of a cover', 'fictopolis' ),
			'forest'   => _x( 'Forest', 'background of a cover', 'fictopolis' ),
			'dunes'    => _x( 'Desert', 'background of a cover', 'fictopolis' ),
			'rays'     => _x( 'Rays', 'background of a cover', 'fictopolis' ),
			'clouds'   => _x( 'Clouds', 'background of a cover', 'fictopolis' ),
			'stars'    => _x( 'Stars', 'background of a cover', 'fictopolis' ),
			'rain'     => _x( 'Rain', 'background of a cover', 'fictopolis' ),
			'stripes'  => _x( 'Stripes', 'background of a cover', 'fictopolis' ),
			'dots'     => _x( 'Dots', 'background of a cover', 'fictopolis' ),
			'chess'    => _x( 'Chess', 'background of a cover', 'fictopolis' ),
			'diamonds' => _x( 'Diamonds', 'background of a cover', 'fictopolis' ),
			'curtain'  => _x( 'Theater', 'background of a cover', 'fictopolis' ),
			'window'   => _x( 'Window', 'background of a cover', 'fictopolis' ),
			'road'     => _x( 'Road', 'background of a cover', 'fictopolis' ),
		);
	}

	/**
	 * Get the names of the figures.
	 *
	 * @since 1.0.93
	 * @return array<string,string>
	 */
	public static function get_figure_names() {
		return array(
			'heart'      => _x( 'Heart', 'figure on a cover', 'fictopolis' ),
			'star'       => _x( 'Star', 'figure on a cover', 'fictopolis' ),
			'moon'       => _x( 'Moon', 'figure on a cover', 'fictopolis' ),
			'sword'      => _x( 'Sword', 'figure on a cover', 'fictopolis' ),
			'crown'      => _x( 'Crown', 'figure on a cover', 'fictopolis' ),
			'key'        => _x( 'Key', 'figure on a cover', 'fictopolis' ),
			'castle'     => _x( 'Castle', 'figure on a cover', 'fictopolis' ),
			'flower'     => _x( 'Flower', 'figure on a cover', 'fictopolis' ),
			'cat'        => _x( 'Cat', 'figure on a cover', 'fictopolis' ),
			'bird'       => _x( 'Bird', 'figure on a cover', 'fictopolis' ),
			'ship'       => _x( 'Ship', 'figure on a cover', 'fictopolis' ),
			'tree'       => _x( 'Tree', 'figure on a cover', 'fictopolis' ),
			'candle'     => _x( 'Candle', 'figure on a cover', 'fictopolis' ),
			'skull'      => _x( 'Skull', 'figure on a cover', 'fictopolis' ),
			'letter'     => _x( 'Letter', 'figure on a cover', 'fictopolis' ),
			'feather'    => _x( 'Feather', 'figure on a cover', 'fictopolis' ),
			'planet'     => _x( 'Planet', 'figure on a cover', 'fictopolis' ),
			'lightning'  => _x( 'Lightning', 'figure on a cover', 'fictopolis' ),
			'house'      => _x( 'House', 'figure on a cover', 'fictopolis' ),
			'lighthouse' => _x( 'Lighthouse', 'figure on a cover', 'fictopolis' ),
			'rocket'     => _x( 'Rocket', 'figure on a cover', 'fictopolis' ),
			'balloon'    => _x( 'Balloon', 'figure on a cover', 'fictopolis' ),
			'anchor'     => _x( 'Anchor', 'figure on a cover', 'fictopolis' ),
			'shield'     => _x( 'Shield', 'figure on a cover', 'fictopolis' ),
			'flame'      => _x( 'Flame', 'figure on a cover', 'fictopolis' ),
			'jewel'      => _x( 'Jewel', 'figure on a cover', 'fictopolis' ),
			'music'      => _x( 'Music', 'figure on a cover', 'fictopolis' ),
			'cup'        => _x( 'Cup', 'figure on a cover', 'fictopolis' ),
			'hourglass'  => _x( 'Hourglass', 'figure on a cover', 'fictopolis' ),
			'potion'     => _x( 'Potion', 'figure on a cover', 'fictopolis' ),
			'ghost'      => _x( 'Ghost', 'figure on a cover', 'fictopolis' ),
			'paw'        => _x( 'Paw', 'figure on a cover', 'fictopolis' ),
			'butterfly'  => _x( 'Butterfly', 'figure on a cover', 'fictopolis' ),
			'leaf'       => _x( 'Leaf', 'figure on a cover', 'fictopolis' ),
			'umbrella'   => _x( 'Umbrella', 'figure on a cover', 'fictopolis' ),
			'ring'       => _x( 'Ring', 'figure on a cover', 'fictopolis' ),
		);
	}

	/**
	 * Get the cover of a story without a picture: the one that its author made, or a plain
	 * one with the title. The story ID chooses the colours and the frame of the plain one,
	 * so a story always has the same.
	 *
	 * @param int    $story_id Story ID.
	 * @param string $title    Story title.
	 * @return string
	 */
	public static function get_html( $story_id, $title ) {
		$design = Fictop_Cover_Maker::get_design( $story_id );

		return $design ? self::draw_design( $design, $title ) : self::draw_plain( $story_id, $title );
	}

	/**
	 * Draw the plain cover of a story, series or collection: one colour, with no frame, one or two.
	 *
	 * @since 1.0.93
	 * @param int    $story_id ID, which chooses the colours and the frame.
	 * @param string $title    Title.
	 * @return string
	 */
	public static function draw_plain( $story_id, $title ) {
		$seed   = crc32( 'fictop-cover-' . absint( $story_id ) );
		$frames = intdiv( $seed, 16 ) % 3;
		$shapes = $frames ? self::border( 10, 2.5, self::color( 2 ) ) : '';
		if ( 2 === $frames ) {
			$shapes .= self::border( 15, 1, self::color( 2 ) );
		}

		return self::render( self::PALETTES[ $seed % count( self::PALETTES ) ], $shapes, $title, $frames > 0, true );
	}

	/**
	 * Draw a cover with one of the backgrounds.
	 *
	 * @since 1.0.43
	 * @param int    $seed       Number that chooses the sizes in the drawing.
	 * @param int    $palette    Position in PALETTES.
	 * @param string $background Key of get_backgrounds().
	 * @param string $title      Title on the cover.
	 * @return string
	 */
	public static function draw( $seed, $palette, $background, $title ) {
		return self::render( self::PALETTES[ $palette ], self::get_background( $background, $seed ), $title, 'frame' === $background, in_array( $background, array( 'flat', 'frame' ), true ) );
	}

	/**
	 * Draw a cover that a person made.
	 *
	 * @since 1.0.93
	 * @param array  $design Design from Fictop_Cover_Maker::sanitize().
	 * @param string $title  Title.
	 * @return string
	 */
	public static function draw_design( $design, $title ) {
		$shapes = self::get_background( $design['background'], $design['variant'] );
		foreach ( $design['figures'] as $figure ) {
			$shapes .= sprintf(
				'<path transform="translate(%1$s %2$s) scale(%3$s)" d="%4$s" fill="%5$s" fill-rule="evenodd"/>',
				self::number( $figure['x'] - $figure['size'] / 2 ),
				self::number( $figure['y'] - $figure['size'] / 2 ),
				self::number( $figure['size'] / 100 ),
				self::FIGURES[ $figure['figure'] ],
				self::color( $figure['color'] )
			);
		}

		$framed = 'frame' === $design['background'];
		$plain  = ! $design['figures'] && ( $framed || 'flat' === $design['background'] );

		return self::render( $design['colors'], $shapes, $title, $framed, $plain, $design['title'] );
	}

	/**
	 * Get the shapes of a background.
	 *
	 * @since 1.0.93
	 * @param string $background Key of get_backgrounds().
	 * @param int    $seed       Number that chooses the sizes in the drawing.
	 * @return string SVG shapes.
	 */
	public static function get_background( $background, $seed ) {
		if ( 'flat' === $background ) {
			return '';
		}

		$numbers = array();
		foreach ( str_split( md5( (string) $seed ), 2 ) as $pair ) {
			$numbers[] = hexdec( $pair );
		}

		return self::$background( $numbers, self::color( 2 ), self::color( 3 ), self::color( 0 ) );
	}

	/**
	 * Put the colours, the shapes and the title together. Where the cover is too small for
	 * the title, the CSS shows the first letter instead.
	 *
	 * @since 1.0.93
	 * @param string[] $colors     Four colours, as in PALETTES.
	 * @param string   $shapes     SVG shapes.
	 * @param string   $title      Title, or an empty string for none.
	 * @param bool     $framed     Whether the title must stay inside a frame.
	 * @param bool     $plain      Whether the title is all that the cover has.
	 * @param bool     $show_title False when the author hid the title. A plain cover then shows only the letter.
	 * @return string
	 */
	private static function render( $colors, $shapes, $title, $framed, $plain, $show_title = true ) {
		$style = '';
		foreach ( self::COLORS as $index => $property ) {
			$style .= $property . ':' . $colors[ $index ] . ';';
		}

		$text = $show_title && '' !== $title ? '<span class="fictop-auto-cover-title">' . esc_html( $title ) . '</span>' : '';
		if ( ( $show_title || $plain ) && preg_match( '/[\p{L}\p{N}]\p{M}*/u', $title, $letter ) ) {
			$text .= '<span class="fictop-auto-cover-letter' . ( $show_title ? '' : ' is-alone' ) . '">' . esc_html( $letter[0] ) . '</span>';
		}

		return sprintf(
			'<span class="fictop-auto-cover%1$s%2$s" style="%3$s" aria-hidden="true"><svg viewBox="0 0 200 300" preserveAspectRatio="xMidYMax slice" focusable="false">%4$s</svg>%5$s</span>',
			$framed ? ' fictop-auto-cover--framed' : '',
			$plain ? ' fictop-auto-cover--plain' : '',
			esc_attr( $style ),
			$shapes,
			$text
		);
	}

	/**
	 * Get the CSS value of one of the four colours.
	 *
	 * @param int $index Position in COLORS.
	 * @return string
	 */
	private static function color( $index ) {
		return 'var(' . self::COLORS[ $index ] . ')';
	}

	/**
	 * Write a number with a point, whatever the language of the server.
	 *
	 * @param float $number Number.
	 * @return string
	 */
	private static function number( $number ) {
		return rtrim( rtrim( sprintf( '%.2F', $number ), '0' ), '.' );
	}

	/**
	 * The line of a frame.
	 *
	 * @param int       $space Distance to the edge.
	 * @param int|float $width Width of the line.
	 * @param string    $color Colour.
	 * @return string
	 */
	private static function border( $space, $width, $color ) {
		return sprintf( '<rect x="%1$d" y="%1$d" width="%2$d" height="%3$d" fill="none" stroke="%4$s" stroke-width="%5$s"/>', $space, 200 - 2 * $space, 300 - 2 * $space, $color, self::number( $width ) );
	}

	/**
	 * A shape.
	 *
	 * @param string $path  Path.
	 * @param string $color Colour.
	 * @return string
	 */
	private static function path( $path, $color ) {
		return "<path d=\"{$path}\" fill=\"{$color}\"/>";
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

	/**
	 * A frame with two lines.
	 */
	private static function frame( $n, $color, $highlight, $back ) {
		$space = self::between( $n[0], 8, 11 );

		return self::border( $space, 3, $color ) . self::border( $space + 5, 1, $highlight );
	}

	/**
	 * Buildings with windows, and a moon.
	 */
	private static function city( $n, $color, $highlight, $back ) {
		$shapes = self::circle( self::between( $n[9], 40, 160 ), 160, 20, $highlight );
		$x      = 0;
		for ( $i = 0; $x < 200; $i++ ) {
			$width   = self::between( $n[ $i ], 24, 38 );
			$y       = self::between( $n[ $i + 4 ], 175, 240 );
			$shapes .= self::path( "M{$x} 300V{$y}h{$width}V300z", $i % 2 ? $highlight : $color );
			$windows = '';
			for ( $row = $y + 10; $row < 290; $row += 16 ) {
				$windows .= 'M' . ( $x + 6 ) . " {$row}h5v7h-5zM" . ( $x + $width - 11 ) . " {$row}h5v7h-5z";
			}
			$shapes .= self::path( $windows, $back );
			$x      += $width;
		}

		return $shapes;
	}

	/**
	 * Two rows of fir trees.
	 */
	private static function forest( $n, $color, $highlight, $back ) {
		$shapes = '';
		for ( $i = 0; $i < 9; $i++ ) {
			$near    = $i > 4;
			$x       = $near ? ( $i - 5 ) * 62 + 8 : $i * 48 + 4;
			$y       = $near ? self::between( $n[ $i ], 205, 232 ) : self::between( $n[ $i ], 165, 200 );
			$shapes .= self::path( "M{$x} {$y}l27 40h-11l16 32h-28V300h-8V" . ( $y + 72 ) . 'h-28l16 -32h-11z', $near ? $color : $highlight );
		}

		return $shapes;
	}

	/**
	 * Dunes below a sun.
	 */
	private static function dunes( $n, $color, $highlight, $back ) {
		return self::circle( self::between( $n[0], 40, 160 ), 170, self::between( $n[1], 20, 32 ), $highlight ) .
			self::path( 'M0 230Q' . self::between( $n[2], 40, 80 ) . ' 180 110 225T200 215V300H0z', $color ) .
			self::path( 'M0 270Q' . self::between( $n[3], 50, 90 ) . ' 235 130 262T200 250V300H0z', $highlight );
	}

	/**
	 * Rays of a sun on the horizon.
	 */
	private static function rays( $n, $color, $highlight, $back ) {
		$x    = self::between( $n[0], 60, 140 );
		$path = '';
		for ( $i = 0; $i < 9; $i++ ) {
			$path .= "M{$x} 300";
			foreach ( array( 0.25, 0.75 ) as $side ) {
				$angle = M_PI + ( $i + $side ) * M_PI / 9;
				$path .= 'L' . (int) round( $x + 165 * cos( $angle ) ) . ' ' . (int) round( 300 + 165 * sin( $angle ) );
			}
			$path .= 'z';
		}

		return self::path( $path, $color ) . self::circle( $x, 300, 52, $highlight );
	}

	/**
	 * Clouds, the near ones larger.
	 */
	private static function clouds( $n, $color, $highlight, $back ) {
		$shapes = '';
		foreach ( array( array( 165, '0.8' ), array( 205, '1' ), array( 250, '1.1' ), array( 285, '1.5' ) ) as $index => list( $y, $scale ) ) {
			$shapes .= '<path transform="translate(' . self::between( $n[ $index ], 10, 110 ) . " {$y}) scale({$scale})\" d=\"M0 0a16 16 0 0 1 4-31a24 24 0 0 1 44-6a18 18 0 0 1 26 12a13 13 0 0 1 0 25z\" fill=\"" . ( $index % 2 ? $color : $highlight ) . '"/>';
		}

		return $shapes;
	}

	/**
	 * Stars with four points.
	 */
	private static function stars( $n, $color, $highlight, $back ) {
		$shapes = '';
		for ( $i = 0; $i < 14; $i++ ) {
			$x       = $i % 4 * 52 + self::between( $n[ $i ], 4, 40 );
			$y       = 150 + intdiv( $i, 4 ) * 40 + self::between( $n[ ( $i + 5 ) % 16 ], 0, 24 );
			$size    = self::between( $n[ ( $i + 9 ) % 16 ], 5, 13 );
			$shapes .= self::path( "M{$x} " . ( $y - $size ) . "Q{$x} {$y} " . ( $x + $size ) . " {$y}Q{$x} {$y} {$x} " . ( $y + $size ) . "Q{$x} {$y} " . ( $x - $size ) . " {$y}Q{$x} {$y} {$x} " . ( $y - $size ) . 'z', $i % 3 ? $color : $highlight );
		}

		return $shapes;
	}

	/**
	 * Rain.
	 */
	private static function rain( $n, $color, $highlight, $back ) {
		$lines = array( '', '' );
		for ( $i = 0; $i < 30; $i++ ) {
			$x = $i % 6 * 36 + self::between( $n[ $i % 16 ], 0, 24 );
			$y = 150 + intdiv( $i, 6 ) * 30 + self::between( $n[ $i * 5 % 16 ], 0, 16 );

			$lines[ $i % 4 ? 0 : 1 ] .= "M{$x} {$y}l-7 20";
		}

		return "<g stroke-width=\"4\" stroke-linecap=\"round\"><path d=\"{$lines[0]}\" stroke=\"{$color}\"/><path d=\"{$lines[1]}\" stroke=\"{$highlight}\"/></g>";
	}

	/**
	 * Stripes.
	 */
	private static function stripes( $n, $color, $highlight, $back ) {
		$width  = self::between( $n[0], 12, 26 );
		$shapes = '';
		for ( $i = 0, $y = 165; $y < 300; $i++, $y += $width + 12 ) {
			$shapes .= self::path( "M0 {$y}h200v{$width}H0z", $i % 2 ? $highlight : $color );
		}

		return $shapes;
	}

	/**
	 * Dots.
	 */
	private static function dots( $n, $color, $highlight, $back ) {
		$r      = self::between( $n[0], 5, 10 );
		$shapes = '';
		for ( $i = 0; $i < 48; $i++ ) {
			$row     = intdiv( $i, 8 );
			$shapes .= self::circle( $i % 8 * 28 + $row % 2 * 14, 160 + $row * 26, $r, ( $i % 8 + $row ) % 3 ? $color : $highlight );
		}

		return $shapes;
	}

	/**
	 * A chess board.
	 */
	private static function chess( $n, $color, $highlight, $back ) {
		$size   = $n[0] % 2 ? 25 : 20;
		$shapes = '';
		for ( $row = 1; $row * $size <= 140; $row++ ) {
			$path = '';
			for ( $x = $row % 2 * $size; $x < 200; $x += 2 * $size ) {
				$path .= "M{$x} " . ( 300 - $row * $size ) . "h{$size}v{$size}h-{$size}z";
			}
			$shapes .= self::path( $path, $row % 3 ? $color : $highlight );
		}

		return $shapes;
	}

	/**
	 * Diamonds.
	 */
	private static function diamonds( $n, $color, $highlight, $back ) {
		$width  = $n[0] % 2 ? 40 : 50;
		$side   = $width / 2 - 4;
		$shapes = '';
		for ( $row = 0; $row < 7; $row++ ) {
			$path = '';
			for ( $x = $row % 2 ? 0 : $width / 2; $x <= 200; $x += $width ) {
				$path .= "M{$x} " . ( 150 + $row * 25 ) . "l{$side} 20l-{$side} 20l-{$side} -20z";
			}
			$shapes .= self::path( $path, $row % 2 ? $highlight : $color );
		}

		return $shapes;
	}

	/**
	 * The curtains of a theatre.
	 */
	private static function curtain( $n, $color, $highlight, $back ) {
		$open   = self::between( $n[0], 6, 10 );
		$shapes = self::path( 'M0 270h200v30H0zM0 122h200v8H0z', $highlight );
		for ( $i = 0; $i < 4; $i++ ) {
			$left    = array( $i * 18, ( $i + 1 ) * 18, ( $i + 1 ) * 14, ( $i + 1 ) * $open, $i * $open, $i * 14 );
			$right   = array_map(
				static function ( $x ) {
					return 200 - $x;
				},
				$left
			);
			$shapes .= self::path( vsprintf( 'M%d 130H%dQ%d 220 %d 270H%dQ%d 220 ', $left ) . $left[0] . ' 130z' . vsprintf( 'M%d 130H%dQ%d 220 %d 270H%dQ%d 220 ', $right ) . $right[0] . ' 130z', $i % 2 ? $highlight : $color );
		}

		return $shapes;
	}

	/**
	 * A window with a moon.
	 */
	private static function window( $n, $color, $highlight, $back ) {
		return self::path( 'M40 290V190a60 60 0 0 1 120 0V290z', $color ) .
			self::circle( self::between( $n[0], 75, 125 ), self::between( $n[1], 170, 205 ), 16, $highlight ) .
			"<path d=\"M100 130V290M40 215H160\" stroke=\"{$back}\" stroke-width=\"6\"/>" .
			self::path( 'M28 286h144v10H28z', $highlight );
	}

	/**
	 * A road to the horizon.
	 */
	private static function road( $n, $color, $highlight, $back ) {
		$x    = self::between( $n[0], 70, 130 );
		$near = $x + (int) round( ( 100 - $x ) * 0.75 );
		$far  = $x + (int) round( ( 100 - $x ) * 0.4 );

		return self::circle( $x, 190, self::between( $n[1], 26, 36 ), $highlight ) .
			self::path( 'M0 190h200v110H0z', $color ) .
			self::path( 'M' . ( $x - 5 ) . ' 190h10L180 300H20z', $back ) .
			self::path( 'M' . ( $x - 1 ) . ' 200h2l2 20h-6zM' . ( $far - 3 ) . ' 234h6l3 22h-12zM' . ( $near - 6 ) . ' 270h12l3 30h-18z', $highlight );
	}
}
