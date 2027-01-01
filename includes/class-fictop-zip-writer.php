<?php
/**
 * ZIP Writer Class
 *
 * Writes a ZIP file in several requests.
 *
 * @package Fictopolis
 * @since 1.0.49
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Zip_Writer
 *
 * ZipArchive and PclZip copy the whole file each time that something is added to
 * a closed file, which needs twice the disk space and gets slower with each request.
 * This class only adds to the end. The list of entries, which a ZIP file has at its
 * end, waits in a second file.
 *
 * @since 1.0.49
 */
class Fictop_Zip_Writer {

	/**
	 * Largest number that fits in a field of 4 bytes.
	 */
	const MAX_32_BITS = 0xFFFFFFFF;

	/**
	 * The ZIP file and the list of entries.
	 *
	 * @var array<string,resource>
	 */
	private $files = array();

	/**
	 * Written bytes of both files, and names of the entries as keys.
	 *
	 * @var array{zip:int,list:int,names:array<string,int>}
	 */
	private $state;

	/**
	 * Open the file, and forget what was written after the state was saved
	 *
	 * @since 1.0.49
	 * @param string     $path  Path of the ZIP file.
	 * @param array|null $state Result of save(), null for a new file.
	 * @throws RuntimeException When the file cannot be written.
	 */
	public function __construct( $path, $state = null ) {
		$this->state = $state ? $state : array(
			'zip'   => 0,
			'list'  => 0,
			'names' => array(),
		);
		foreach ( array(
			'zip'  => $path,
			'list' => $path . '.list',
		) as $key => $name ) {
			$file = @fopen( $name, 'c+b' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Piece by piece, to save memory. The result is checked.
			if ( ! $file || fstat( $file )['size'] < $this->state[ $key ] || ! ftruncate( $file, $this->state[ $key ] ) ) {
				throw new RuntimeException( 'write_error' );
			}
			fseek( $file, 0, SEEK_END );
			$this->files[ $key ] = $file;
		}
	}

	/**
	 * Whether the file has an entry
	 *
	 * @since 1.0.49
	 * @param string $name Path in the ZIP file.
	 * @return bool
	 */
	public function has( $name ) {
		return isset( $this->state['names'][ $name ] );
	}

	/**
	 * Add a text
	 *
	 * @since 1.0.49
	 * @param string $name Path in the ZIP file.
	 * @param string $text Text.
	 * @return void
	 * @throws RuntimeException When the file cannot be written.
	 */
	public function add_text( $name, $text ) {
		$can_compress = function_exists( 'gzdeflate' );
		$data         = $can_compress ? gzdeflate( $text ) : $text;

		$fields = $this->start_entry( $name, $can_compress ? 8 : 0, crc32( $text ), strlen( $data ), strlen( $text ) );
		$this->write( 'zip', $data );
		$this->end_entry( $name, $fields, strlen( $data ) );
	}

	/**
	 * Add an image, as it is, because images are already compressed
	 *
	 * @since 1.0.49
	 * @param string $name Path in the ZIP file.
	 * @param string $path File.
	 * @return bool False when the image cannot be read.
	 * @throws RuntimeException When the file cannot be written.
	 */
	public function add_file( $name, $path ) {
		$file = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Piece by piece, to save memory. The result is checked.
		$hash = $file ? @hash_file( 'crc32b', $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Piece by piece, to save memory. The result is checked.
		if ( ! $hash ) {
			return false;
		}

		$size   = fstat( $file )['size'];
		$fields = $this->start_entry( $name, 0, hexdec( $hash ), $size, $size );
		$copied = @stream_copy_to_stream( $file, $this->files['zip'], $size ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Piece by piece, to save memory. The result is checked.
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the file that was read piece by piece.
		if ( $copied !== $size ) {
			throw new RuntimeException( 'write_error' );
		}
		$this->end_entry( $name, $fields, $size );

		return true;
	}

	/**
	 * Make sure that everything is on the disk
	 *
	 * @since 1.0.49
	 * @return array State to continue in another request.
	 * @throws RuntimeException When the file cannot be written.
	 */
	public function save() {
		if ( ! fflush( $this->files['zip'] ) || ! fflush( $this->files['list'] ) ) {
			throw new RuntimeException( 'write_error' );
		}

		return $this->state;
	}

	/**
	 * Write the list of entries at the end, which completes the file
	 *
	 * @since 1.0.49
	 * @return void
	 * @throws RuntimeException When the file cannot be written.
	 */
	public function finish() {
		$start = $this->state['zip'];
		$size  = $this->state['list'];
		$count = count( $this->state['names'] );

		rewind( $this->files['list'] );
		if ( @stream_copy_to_stream( $this->files['list'], $this->files['zip'] ) !== $size ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Piece by piece, to save memory. The result is checked.
			throw new RuntimeException( 'write_error' );
		}

		// The Zip64 fields, for more than 65,535 entries or 4 GB.
		if ( $count >= 0xFFFF || $start + $size >= self::MAX_32_BITS ) {
			$this->write( 'zip', pack( 'VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $count, $count, $size, $start ) . pack( 'VVPV', 0x07064b50, 0, $start + $size, 1 ) );
		}
		$this->write( 'zip', pack( 'VvvvvVVv', 0x06054b50, 0, 0, min( $count, 0xFFFF ), min( $count, 0xFFFF ), min( $size, self::MAX_32_BITS ), min( $start, self::MAX_32_BITS ), 0 ) );
		$this->save();
	}

	/**
	 * Write what comes before the data of an entry
	 *
	 * @since 1.0.49
	 * @param string $name       Path in the ZIP file.
	 * @param int    $method     0 for data as it is, 8 for compressed data.
	 * @param int    $crc        Checksum of the data.
	 * @param int    $compressed Size in the ZIP file.
	 * @param int    $size       Size.
	 * @return string Fields that the list of entries repeats.
	 */
	private function start_entry( $name, $method, $crc, $compressed, $size ) {
		$now    = array_map( 'intval', explode( ' ', gmdate( 'Y n j G i s' ) ) );
		$fields = pack(
			'vvvvVVVvv',
			0x0800, // The names are UTF-8.
			$method,
			$now[3] << 11 | $now[4] << 5 | $now[5] >> 1,
			( $now[0] - 1980 ) << 9 | $now[1] << 5 | $now[2],
			$crc,
			$compressed,
			$size,
			strlen( $name ),
			0
		);
		$this->write( 'zip', pack( 'Vv', 0x04034b50, 20 ) . $fields . $name );

		return $fields;
	}

	/**
	 * Add an entry to the list, after its data
	 *
	 * @since 1.0.49
	 * @param string $name       Path in the ZIP file.
	 * @param string $fields     Result of start_entry().
	 * @param int    $compressed Size in the ZIP file.
	 * @return void
	 */
	private function end_entry( $name, $fields, $compressed ) {
		$offset = $this->state['zip'];
		$extra  = $offset >= self::MAX_32_BITS ? pack( 'vvP', 1, 8, $offset ) : '';
		$record = pack( 'Vvv', 0x02014b50, 45, $extra ? 45 : 20 ) . substr( $fields, 0, -2 ) . pack( 'vvvvVV', strlen( $extra ), 0, 0, 0, 0, min( $offset, self::MAX_32_BITS ) ) . $name . $extra;
		$this->write( 'list', $record );

		$this->state['zip']           += 30 + strlen( $name ) + $compressed;
		$this->state['list']          += strlen( $record );
		$this->state['names'][ $name ] = 1;
	}

	/**
	 * Write to one of the files
	 *
	 * @since 1.0.49
	 * @param string $key  "zip" or "list".
	 * @param string $data Data.
	 * @return void
	 * @throws RuntimeException When the disk is full.
	 */
	private function write( $key, $data ) {
		if ( @fwrite( $this->files[ $key ], $data ) !== strlen( $data ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Piece by piece, to save memory. The result is checked.
			throw new RuntimeException( 'write_error' );
		}
	}
}
