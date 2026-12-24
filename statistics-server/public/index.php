<?php
/**
 * Receives the usage statistics of the Fanfiction Manager plugin.
 *
 * What it stores and for how long must match docs/statistics-privacy.md.
 */

const MAX_BYTES      = 16384;
const MONTHS_TO_KEEP = 24;
const TOTALS         = array( 'stories', 'chapters', 'authors', 'views', 'likes', 'comments' );

/**
 * Answer and stop.
 */
function answer( $status, $message ) {
	http_response_code( $status );
	header( 'Content-Type: application/json' );
	echo json_encode( array( 'message' => $message ) );
	exit;
}

/**
 * Get a number from 0, or stop.
 */
function read_number( $data, $name ) {
	$value = is_array( $data ) && isset( $data[ $name ] ) ? $data[ $name ] : null;
	if ( ! is_int( $value ) || $value < 0 ) {
		answer( 400, "Invalid $name" );
	}

	return $value;
}

/**
 * Get a text that matches a pattern, or stop.
 */
function read_text( $data, $name, $pattern ) {
	$value = is_array( $data ) && isset( $data[ $name ] ) ? $data[ $name ] : null;
	if ( ! is_string( $value ) || ! preg_match( $pattern, $value ) ) {
		answer( 400, "Invalid $name" );
	}

	return $value;
}

if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
	header( 'Allow: POST' );
	answer( 405, 'Only POST' );
}

$body = file_get_contents( 'php://input', false, null, 0, MAX_BYTES + 1 );
if ( strlen( $body ) > MAX_BYTES ) {
	answer( 413, 'Too large' );
}

$data     = json_decode( $body, true );
$action   = read_text( $data, 'action', '/^(report|erase)$/D' );
$key_hash = hash( 'sha256', read_text( $data, 'key', '/^[A-Za-z0-9]{40}$/D' ) );
$url      = read_text( $data, 'site', '#^https?://[^\s<>"\']{1,240}$#D' );

if ( 'report' === $action ) {
	$versions = isset( $data['versions'] ) ? $data['versions'] : null;
	$row      = array();
	foreach ( array( 'plugin', 'wordpress', 'php' ) as $name ) {
		$row[ $name . '_version' ] = read_text( $versions, $name, '/^[\w.+~-]{1,40}$/D' );
	}

	$features = isset( $data['features'] ) ? $data['features'] : null;
	if ( ! is_array( $features ) || count( $features ) > 100 ) {
		answer( 400, 'Invalid features' );
	}
	foreach ( array_keys( $features ) as $index ) {
		read_text( $features, $index, '/^[a-z0-9_]{1,60}$/D' );
	}
	$row['features'] = implode( ',', $features );

	foreach ( TOTALS as $name ) {
		$row[ $name ] = read_number( isset( $data['totals'] ) ? $data['totals'] : null, $name );
	}

	$errors = isset( $data['errors'] ) ? $data['errors'] : null;
	if ( ! is_array( $errors ) || count( $errors ) > 20 ) {
		answer( 400, 'Invalid errors' );
	}
	$error_rows = array();
	foreach ( $errors as $error ) {
		$error_rows[] = array(
			read_text( $error, 'version', '/^[A-Za-z0-9_.+~-]{1,40}$/D' ),
			read_text( $error, 'type', '/^[A-Za-z0-9_ \\\\]{1,100}$/D' ),
			read_text( $error, 'file', '#^[A-Za-z0-9_./-]{1,200}$#D' ),
			min( read_number( $error, 'line' ), 4294967295 ),
			read_number( $error, 'count' ),
		);
	}
}

require dirname( __DIR__ ) . '/database.php';

try {
	$db = connect( require dirname( __DIR__ ) . '/config.php' );

	if ( 'erase' === $action ) {
		// The reports go with the site. A site that is not there needs nothing else.
		$db->prepare( 'DELETE FROM sites WHERE key_hash = ? AND url = ?' )->execute( array( $key_hash, $url ) );
		answer( 200, 'Erased' );
	}

	$db->beginTransaction();
	$db->prepare( 'INSERT INTO sites (url, key_hash, first_report) VALUES (?, ?, UTC_DATE()) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)' )->execute( array( $url, $key_hash ) );

	$site_id = (int) $db->lastInsertId();
	$row     = array( 'site_id' => $site_id ) + $row;
	$db->prepare(
		'REPLACE INTO reports (reported_on, ' . implode( ', ', array_keys( $row ) ) . ') VALUES (UTC_DATE()' . str_repeat( ', ?', count( $row ) ) . ')'
	)->execute( array_values( $row ) );

	$insert = $db->prepare(
		'INSERT INTO errors (site_id, reported_on, plugin_version, type, file, line, occurrences) VALUES (?, UTC_DATE(), ?, ?, ?, ?, ?)
		ON DUPLICATE KEY UPDATE occurrences = occurrences + VALUES(occurrences)'
	);
	foreach ( $error_rows as $error_row ) {
		$insert->execute( array_merge( array( $site_id ), $error_row ) );
	}

	$db->exec( 'DELETE FROM errors WHERE reported_on < UTC_DATE() - INTERVAL ' . MONTHS_TO_KEEP . ' MONTH' );
	$db->exec( 'DELETE FROM reports WHERE reported_on < UTC_DATE() - INTERVAL ' . MONTHS_TO_KEEP . ' MONTH' );
	$db->exec( 'DELETE FROM sites WHERE NOT EXISTS (SELECT 1 FROM reports WHERE site_id = sites.id)' );
	$db->commit();
} catch ( PDOException $e ) {
	error_log( 'Fanfiction statistics: ' . $e->getMessage() );
	answer( 500, 'Not saved' );
}

answer( 200, 'Saved' );
