<?php
/**
 * Log: what happened on the site, and the technical data for those who help with a problem
 *
 * @package Fictopolis
 * @since 1.0.60
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Log_Admin {

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_fictop_download_log', array( __CLASS__, 'download' ) );
	}

	/**
	 * Show the security events and the technical data, with the button that saves everything in a file.
	 *
	 * @return void
	 */
	public static function render() {
		$events = Fictop_Security::get_security_logs( 100 );
		?>
		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Technical information', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'You do not need this page every day. If someone helps you with a problem, send them this file. It has names of accounts, but no passwords.', 'fictopolis' ); ?></p>
				</div>
				<form class="fictop-option-control" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="fictop_download_log">
					<?php wp_nonce_field( 'fictop_download_log' ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Download', 'fictopolis' ); ?></button>
				</form>
			</div>
		</div>

		<h2><?php esc_html_e( 'Security events', 'fictopolis' ); ?></h2>
		<?php if ( ! $events ) : ?>
			<p><?php esc_html_e( 'No security events were recorded.', 'fictopolis' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'The newest 100. The older ones are deleted.', 'fictopolis' ); ?></p>
			<div class="fictop-log-table">
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Date', 'fictopolis' ); ?></th>
							<th scope="col"><?php esc_html_e( 'User', 'fictopolis' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Event', 'fictopolis' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Details', 'fictopolis' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $events as $event ) : ?>
							<tr>
								<td><?php echo esc_html( $event['timestamp'] ); ?></td>
								<td><?php echo esc_html( self::get_user_name( $event['user_id'] ) ); ?></td>
								<td><?php echo esc_html( $event['event_type'] ); ?></td>
								<td><?php echo esc_html( self::get_details( $event ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Technical data', 'fictopolis' ); ?></h2>
		<pre class="fictop-technical-data"><?php echo esc_html( self::get_technical_data() ); ?></pre>
		<?php
	}

	/**
	 * Get the user name of an account.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	private static function get_user_name( $user_id ) {
		$user = $user_id ? get_userdata( $user_id ) : false;

		return $user ? $user->user_login : '-';
	}

	/**
	 * Get the details of a security event in one line.
	 *
	 * @param array $event Event.
	 * @return string
	 */
	private static function get_details( $event ) {
		return $event['details'] ? (string) wp_json_encode( $event['details'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';
	}

	/**
	 * Send the file with the technical data, the security events and the emails.
	 *
	 * @return void
	 */
	public static function download() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_download_log' );

		$path = Fictop_Transfer_Files::get_private_path( 'log' );
		file_put_contents( $path, self::get_file_text() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A private file that is sent and deleted in the next line.
		Fictop_Export::send_file( $path, Fictop_Export::get_file_name( 'log', 'txt' ) );
	}

	/**
	 * Get the text of the file. It stays in English, because it is for those who help.
	 *
	 * @return string
	 */
	public static function get_file_text() {
		$text = self::get_technical_data() . "\n\n== Security events ==\n";
		foreach ( Fictop_Security::get_security_logs( 100 ) as $event ) {
			$text .= rtrim( implode( ' | ', array( $event['timestamp'], self::get_user_name( $event['user_id'] ), $event['event_type'], self::get_details( $event ) ) ), ' |' ) . "\n";
		}

		$text .= "\n== Emails ==\n";
		foreach ( Fictop_Email_Sender::get_email_log( null, 100 ) as $email ) {
			// The time is already the local time of the site.
			$text .= rtrim( implode( ' | ', array( gmdate( 'Y-m-d H:i:s', $email['timestamp'] ), self::get_user_name( $email['user_id'] ), $email['notification_type'], $email['status'], $email['error_message'] ) ), ' |' ) . "\n";
		}

		return $text;
	}

	/**
	 * Get the technical data. It stays in English, because it is for those who help.
	 *
	 * @return string
	 */
	public static function get_technical_data() {
		$state  = Fictop_Homepage_State::get_current_state();
		$target = Fictop_Homepage_State::resolve_wp_front_page_target( $state );
		$theme  = wp_get_theme();

		$sections = array(
			'Versions'                   => array(
				'Fictopolis' => FICTOP_VERSION,
				'Database'   => get_option( 'fictop_db_version', '' ),
				'WordPress'  => get_bloginfo( 'version' ),
				'PHP'        => PHP_VERSION,
				'Theme'      => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
				'Permalinks' => get_option( 'permalink_structure' ),
				'Language'   => get_locale(),
			),
			'First page, choice'         => $state,
			'First page, expected'       => null === $target ? array( 'independent' => 'yes, the pages are in a folder' ) : $target,
			'First page, now'            => array(
				'show_on_front' => get_option( 'show_on_front', 'posts' ),
				'page_on_front' => (int) get_option( 'page_on_front', 0 ),
			),
			'Addresses'                  => Fictop_URL_Schema::get_current_slugs(),
			'Pages (id, state, address)' => array_map(
				static function ( $page_id ) {
					$page = get_post( $page_id );
					return $page ? "$page_id, $page->post_status, $page->post_name" : "$page_id, not found";
				},
				get_option( 'fictop_system_page_ids', array() )
			),
			'Cache'                      => Fictop_Cache::get_stats(),
			'Active plugins'             => array_values( get_option( 'active_plugins', array() ) ),
			'Problems'                   => wp_list_pluck( Fictop_Health::get_problems(), 'label' ),
		);

		$text = '';
		foreach ( $sections as $title => $values ) {
			$text .= "== $title ==\n";
			foreach ( $values as $key => $value ) {
				$text .= ( is_int( $key ) ? '' : "$key: " ) . ( is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : $value ) . "\n";
			}
			$text .= "\n";
		}

		return trim( $text );
	}
}
