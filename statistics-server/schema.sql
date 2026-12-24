CREATE TABLE sites (
	id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
	url VARCHAR(255) NOT NULL,
	key_hash CHAR(64) CHARACTER SET ascii NOT NULL,
	first_report DATE NOT NULL,
	UNIQUE KEY site_key (key_hash, url)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE reports (
	site_id INT UNSIGNED NOT NULL,
	reported_on DATE NOT NULL,
	plugin_version VARCHAR(40) NOT NULL,
	wordpress_version VARCHAR(40) NOT NULL,
	php_version VARCHAR(40) NOT NULL,
	features TEXT NOT NULL,
	stories BIGINT UNSIGNED NOT NULL,
	chapters BIGINT UNSIGNED NOT NULL,
	authors BIGINT UNSIGNED NOT NULL,
	views BIGINT UNSIGNED NOT NULL,
	likes BIGINT UNSIGNED NOT NULL,
	comments BIGINT UNSIGNED NOT NULL,
	PRIMARY KEY (site_id, reported_on),
	KEY reported_on (reported_on),
	FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE errors (
	site_id INT UNSIGNED NOT NULL,
	reported_on DATE NOT NULL,
	plugin_version VARCHAR(40) CHARACTER SET ascii NOT NULL,
	type VARCHAR(100) CHARACTER SET ascii NOT NULL,
	file VARCHAR(200) CHARACTER SET ascii NOT NULL,
	line INT UNSIGNED NOT NULL,
	occurrences BIGINT UNSIGNED NOT NULL,
	PRIMARY KEY (site_id, reported_on, plugin_version, file, line, type),
	KEY reported_on (reported_on),
	FOREIGN KEY (site_id) REFERENCES sites (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
