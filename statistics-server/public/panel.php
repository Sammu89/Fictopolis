<?php
/**
 * Shows the errors of the plugin and the last report of each site. Any user name works, with the password of config.php.
 */

$config = require dirname( __DIR__ ) . '/config.php';
if ( ! password_verify( isset( $_SERVER['PHP_AUTH_PW'] ) ? $_SERVER['PHP_AUTH_PW'] : '', $config['panel_password'] ) ) {
	header( 'WWW-Authenticate: Basic realm="Fanfiction Manager", charset="UTF-8"' );
	http_response_code( 401 );
	exit( 'Palavra-passe necessária.' );
}

require dirname( __DIR__ ) . '/database.php';

$columns = array(
	'reported_on'       => 'Último envio',
	'first_report'      => 'Desde',
	'plugin_version'    => 'Plugin',
	'wordpress_version' => 'WordPress',
	'php_version'       => 'PHP',
	'stories'           => 'Histórias',
	'chapters'          => 'Capítulos',
	'authors'           => 'Autores',
	'views'             => 'Visualizações',
	'likes'             => 'Gostos',
	'comments'          => 'Comentários',
);
$db      = connect( $config );
$rows    = $db->query(
	'SELECT s.url, s.first_report, r.* FROM sites s
	INNER JOIN reports r ON r.site_id = s.id
	WHERE r.reported_on = (SELECT MAX(reported_on) FROM reports WHERE site_id = s.id)
	ORDER BY r.views DESC'
)->fetchAll();
$errors  = $db->query(
	"SELECT e.plugin_version, e.type, e.file, e.line, MAX(e.reported_on) AS last_day, SUM(e.occurrences) AS occurrences,
	COUNT(DISTINCT e.site_id) AS site_count, GROUP_CONCAT(DISTINCT s.url SEPARATOR ' ') AS urls
	FROM errors e INNER JOIN sites s ON s.id = e.site_id
	GROUP BY e.plugin_version, e.type, e.file, e.line
	ORDER BY last_day DESC, site_count DESC, occurrences DESC
	LIMIT 200"
)->fetchAll();

function escape( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'" );
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title>Fanfiction Manager: sites</title>
	<style>
		body { font: 16px/1.5 system-ui, sans-serif; margin: 2rem; color: #1d2327; }
		div { overflow-x: auto; }
		table { border-collapse: collapse; }
		th, td { padding: .5rem .75rem; border-bottom: 1px solid #ccc; text-align: left; vertical-align: top; white-space: nowrap; }
	</style>
</head>
<body>
	<h1>Sites com o Fanfiction Manager: <?php echo count( $rows ); ?></h1>
	<p>Só aparecem os sites que aceitaram enviar estatísticas.</p>
	<div>
		<table>
			<tr>
				<th>Site</th>
				<?php foreach ( $columns as $label ) : ?>
					<th><?php echo escape( $label ); ?></th>
				<?php endforeach; ?>
				<th>Funções ligadas</th>
			</tr>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><a href="<?php echo escape( $row['url'] ); ?>" rel="noopener noreferrer"><?php echo escape( $row['url'] ); ?></a></td>
					<?php foreach ( array_keys( $columns ) as $name ) : ?>
						<td><?php echo escape( $row[ $name ] ); ?></td>
					<?php endforeach; ?>
					<td><details><summary><?php echo $row['features'] ? substr_count( $row['features'], ',' ) + 1 : 0; ?></summary><?php echo str_replace( ',', '<br>', escape( $row['features'] ) ); ?></details></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>
	<h2>Erros fatais do plugin: <?php echo count( $errors ); ?></h2>
	<div>
		<table>
			<tr><th>Último dia</th><th>Plugin</th><th>Erro</th><th>Ficheiro e linha</th><th>Vezes</th><th>Sites</th></tr>
			<?php foreach ( $errors as $error ) : ?>
				<tr>
					<td><?php echo escape( $error['last_day'] ); ?></td>
					<td><?php echo escape( $error['plugin_version'] ); ?></td>
					<td><?php echo escape( $error['type'] ); ?></td>
					<td><?php echo escape( $error['file'] . ':' . $error['line'] ); ?></td>
					<td><?php echo escape( $error['occurrences'] ); ?></td>
					<td><details><summary><?php echo escape( $error['site_count'] ); ?></summary><?php echo str_replace( ' ', '<br>', escape( $error['urls'] ) ); ?></details></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>
</body>
</html>
