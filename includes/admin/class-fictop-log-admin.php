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
		add_action( 'admin_post_fictop_clear_logs', array( __CLASS__, 'clear_logs' ) );
	}

	/**
	 * Show the newest emails and security events, and the technical data.
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function render() {
		$sections = array(
			array(
				'title'   => __( 'Emails', 'fictopolis' ),
				'empty'   => __( 'No emails were sent yet.', 'fictopolis' ),
				'columns' => array( __( 'Date', 'fictopolis' ), __( 'User', 'fictopolis' ), __( 'Type', 'fictopolis' ), __( 'Result', 'fictopolis' ) ),
				'rows'    => array_map(
					function ( $entry ) {
						return array(
							// Stored in the site's local time.
							gmdate( 'Y-m-d H:i:s', $entry['timestamp'] ),
							self::get_log_user_name( $entry['user_id'] ),
							$entry['notification_type'],
							'success' === $entry['status'] ? __( 'Sent', 'fictopolis' ) : trim( __( 'Failed', 'fictopolis' ) . '. ' . $entry['error_message'] ),
						);
					},
					Fictop_Email_Sender::get_email_log( null, 100 )
				),
			),
			array(
				'title'   => __( 'Security events', 'fictopolis' ),
				'empty'   => __( 'No security events were recorded.', 'fictopolis' ),
				'columns' => array( __( 'Date', 'fictopolis' ), __( 'User', 'fictopolis' ), __( 'Event', 'fictopolis' ), __( 'Details', 'fictopolis' ) ),
				'rows'    => array_map(
					function ( $entry ) {
						return array(
							$entry['timestamp'],
							self::get_log_user_name( $entry['user_id'] ),
							$entry['event_type'],
							$entry['details'] ? wp_json_encode( $entry['details'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '',
						);
					},
					Fictop_Security::get_security_logs( 100 )
				),
			),
		);

		if ( isset( $_GET['logs_cleared'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Logs cleared.', 'fictopolis' ) . '</p></div>';
		}

		echo '<p>' . esc_html__( 'The newest 100 entries of each log.', 'fictopolis' ) . '</p>';

		foreach ( $sections as $section ) {
			echo '<h2>' . esc_html( $section['title'] ) . '</h2>';
			if ( empty( $section['rows'] ) ) {
				echo '<p>' . esc_html( $section['empty'] ) . '</p>';
				continue;
			}

			echo '<table class="widefat striped"><thead><tr>';
			foreach ( $section['columns'] as $column ) {
				echo '<th scope="col">' . esc_html( $column ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $section['rows'] as $row ) {
				echo '<tr><td>' . implode( '</td><td>', array_map( 'esc_html', $row ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_clear_logs">
			<?php
			wp_nonce_field( 'fictop_clear_logs' );
			submit_button( __( 'Clear Logs', 'fictopolis' ), 'secondary' );
			?>
		</form>
		<h2><?php esc_html_e( 'Technical data', 'fictopolis' ); ?></h2>
		<p><?php esc_html_e( 'Whoever helps you with a problem may ask for this. It has no passwords.', 'fictopolis' ); ?></p>
		<pre class="fictop-technical-data"><?php echo esc_html( self::get_technical_data() ); ?></pre>
		<?php
	}

	/**
	 * Get the name to show for a user in the logs
	 *
	 * @since 2.7.0
	 * @param int $user_id User ID.
	 * @return string
	 */
	private static function get_log_user_name( $user_id ) {
		$user = $user_id ? get_userdata( $user_id ) : false;

		return $user ? $user->user_login : __( 'None', 'fictopolis' );
	}

	/**
	 * Clear the email and security logs
	 *
	 * @since 2.7.0
	 * @return void
	 */
	public static function clear_logs() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_clear_logs' );

		Fictop_Email_Sender::clear_log();
		Fictop_Security::clear_security_logs();

		wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-settings&tab=logs&logs_cleared=1' ) );
		exit;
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
			'Versions'               => array(
				'Fictopolis' => FICTOP_VERSION,
				'Database'   => get_option( 'fictop_db_version', '' ),
				'WordPress'  => get_bloginfo( 'version' ),
				'PHP'        => PHP_VERSION,
				'Theme'      => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
				'Permalinks' => get_option( 'permalink_structure' ),
				'Language'   => get_locale(),
			),
			'First page, choice'     => $state,
			'First page, expected'   => null === $target ? array( 'independent' => 'yes, the pages are in a folder' ) : $target,
			'First page, now'        => array(
				'show_on_front' => get_option( 'show_on_front', 'posts' ),
				'page_on_front' => (int) get_option( 'page_on_front', 0 ),
			),
			'Addresses'              => Fictop_URL_Schema::get_current_slugs(),
			'Pages (id, state, address)' => array_map(
				static function ( $page_id ) {
					$page = get_post( $page_id );
					return $page ? "$page_id, $page->post_status, $page->post_name" : "$page_id, not found";
				},
				get_option( 'fictop_system_page_ids', array() )
			),
			'Cache'                  => Fictop_Cache::get_stats(),
			'Active plugins'         => array_values( get_option( 'active_plugins', array() ) ),
			'Problems'               => wp_list_pluck( Fictop_Health::get_problems(), 'label' ),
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
