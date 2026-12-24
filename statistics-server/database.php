<?php
/**
 * Connect to the database.
 *
 * @return PDO
 */
function connect( array $config ) {
	return new PDO(
		$config['dsn'],
		$config['user'],
		$config['password'],
		array(
			PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES   => false,
		)
	);
}
