<?php
/**
 * Usage Statistics Class
 *
 * Sends totals about the site and the fatal errors of the plugin to its author,
 * only after an administrator ticks the box that allows it.
 *
 * @package Fictopolis
 * @since 2.18.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Usage_Statistics
 *
 * Whatever get_report() returns must match the text of render_explanation(), the
 * readme.txt file, docs/statistics-privacy.md and docs/statistics-terms.md.
 *
 * @since 2.18.0
 */
class Fictop_Usage_Statistics {

	/**
	 * Address that receives the reports. While it is empty, the plugin asks for nothing and sends nothing.
	 *
	 * It ends in a slash, because the web server redirects the address of a folder without it.
	 */
	const ENDPOINT = 'https://sammu.freeboxos.fr/plugins/receiver/';

	/**
	 * Name of this plugin in the reports. The same server receives those of other plugins.
	 */
	const PLUGIN = 'fictopolis';

	/**
	 * Privacy policy of the reports.
	 */
	const POLICY_URL = 'https://github.com/Sammu89/Fictopolis/blob/main/docs/statistics-privacy.md';

	/**
	 * Consent: when it was given and the key that proves that later requests come from this site.
	 *
	 * Not part of fictop_settings, so that importing settings never gives consent.
	 */
	const OPTION_NAME = 'fictop_usage_statistics';

	/**
	 * Fatal errors that wait for the next report.
	 */
	const ERRORS_OPTION = 'fictop_plugin_errors';

	/**
	 * Different errors kept until the next report.
	 */
	const MAX_ERRORS = 20;

	/**
	 * Field of the checkbox.
	 */
	const FIELD = 'fictop_share_usage_statistics';

	/**
	 * Report of every two days.
	 */
	const SEND_HOOK = 'fictop_send_usage_statistics';

	/**
	 * Name of the interval of two days, which WordPress does not have.
	 */
	const SCHEDULE = 'fictop_two_days';

	/**
	 * Request to erase the reports of this site.
	 */
	const ERASE_HOOK = 'fictop_erase_usage_statistics';

	/**
	 * Days on which a failed request to erase is tried.
	 */
	const ERASE_ATTEMPTS = 7;

	/**
	 * Initialize hooks
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval -- Two days.
		add_action( self::SEND_HOOK, array( __CLASS__, 'send_report' ) );
		add_action( self::ERASE_HOOK, array( __CLASS__, 'send_erase_request' ), 10, 3 );
		register_shutdown_function(
			function () {
				self::record_error( error_get_last() );
			}
		);
	}

	/**
	 * Add the interval of two days to the ones of WordPress
	 *
	 * @param array[] $schedules Intervals.
	 * @return array[]
	 */
	public static function add_schedule( $schedules ) {
		$schedules[ self::SCHEDULE ] = array(
			'interval' => 2 * DAY_IN_SECONDS,
			'display'  => 'Every two days (Fictopolis)',
		);

		return $schedules;
	}

	/**
	 * Get the address that receives the reports
	 *
	 * @since 2.18.0
	 * @return string Empty when there is none.
	 */
	public static function get_endpoint() {
		/**
		 * Filters the address that receives the usage statistics.
		 *
		 * @since 2.18.0
		 * @param string $endpoint Address.
		 */
		return (string) apply_filters( 'fictop_usage_statistics_endpoint', self::ENDPOINT );
	}

	/**
	 * Whether an administrator allowed the reports
	 *
	 * @since 2.18.0
	 * @return bool
	 */
	public static function is_allowed() {
		return (bool) get_option( self::OPTION_NAME );
	}

	/**
	 * Save the answer of an administrator
	 *
	 * @since 2.18.0
	 * @param bool $allowed Whether the reports are allowed.
	 * @return void
	 */
	public static function set_allowed( $allowed ) {
		if ( $allowed === self::is_allowed() ) {
			return;
		}

		if ( $allowed ) {
			update_option(
				self::OPTION_NAME,
				array(
					'allowed_at' => gmdate( 'c' ),
					'key'        => wp_generate_password( 40, false ),
				),
				false
			);
			self::schedule_cron();
			return;
		}

		$consent = get_option( self::OPTION_NAME );
		delete_option( self::OPTION_NAME );
		delete_option( self::ERRORS_OPTION );
		self::unschedule_cron();
		wp_schedule_single_event( time(), self::ERASE_HOOK, array( home_url( '/' ), $consent['key'], 1 ) );
	}

	/**
	 * Schedule the report of every two days, if it is allowed
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function schedule_cron() {
		if ( self::is_allowed() && ! wp_next_scheduled( self::SEND_HOOK ) ) {
			// WordPress refuses an interval that it does not know, and activation runs before init().
			add_filter( 'cron_schedules', array( __CLASS__, 'add_schedule' ) ); // phpcs:ignore WordPress.WP.CronInterval -- Two days.
			wp_schedule_event( time() + HOUR_IN_SECONDS, self::SCHEDULE, self::SEND_HOOK );
		}
	}

	/**
	 * Stop the reports
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function unschedule_cron() {
		wp_clear_scheduled_hook( self::SEND_HOOK );
	}

	/**
	 * Keep a fatal error of the plugin for a report within the hour
	 *
	 * The message stays out, because it can have data about a person.
	 *
	 * @since 2.18.0
	 * @param array|null $error Error, as error_get_last() returns it.
	 * @return void
	 */
	public static function record_error( $error ) {
		$types = array(
			E_ERROR             => 'E_ERROR',
			E_PARSE             => 'E_PARSE',
			E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
			E_USER_ERROR        => 'E_USER_ERROR',
			E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
		);
		if ( ! $error || ! isset( $types[ $error['type'] ] ) || ! self::is_allowed() ) {
			return;
		}

		$plugin_dir = wp_normalize_path( FICTOP_PLUGIN_DIR );
		$file       = wp_normalize_path( $error['file'] );
		if ( 0 !== strpos( $file, $plugin_dir ) ) {
			return;
		}

		$type = $types[ $error['type'] ];
		if ( preg_match( '/^Uncaught ([\w\\\\]+)/', $error['message'], $match ) ) {
			$type = $match[1];
		} elseif ( 0 === strpos( $error['message'], 'Allowed memory size' ) ) {
			$type = 'Out of memory';
		} elseif ( 0 === strpos( $error['message'], 'Maximum execution time' ) ) {
			$type = 'Timeout';
		}

		$entry  = array(
			'version' => FICTOP_VERSION,
			'type'    => $type,
			'file'    => substr( $file, strlen( $plugin_dir ) ),
			'line'    => (int) $error['line'],
		);
		$id     = implode( '|', $entry );
		$errors = get_option( self::ERRORS_OPTION, array() );
		if ( ! $errors ) {
			wp_schedule_single_event( time() + HOUR_IN_SECONDS, self::SEND_HOOK );
		}
		if ( isset( $errors[ $id ] ) ) {
			$errors[ $id ]['count']++;
		} elseif ( count( $errors ) < self::MAX_ERRORS ) {
			$errors[ $id ] = $entry + array( 'count' => 1 );
		}
		update_option( self::ERRORS_OPTION, $errors, false );
	}

	/**
	 * Send the report
	 *
	 * A report that fails is not repeated, because the next one has newer totals
	 * and the errors that wait.
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function send_report() {
		if ( self::is_allowed() ) {
			$consent = get_option( self::OPTION_NAME );
			if ( self::post( array( 'action' => 'report', 'plugin' => self::PLUGIN, 'key' => $consent['key'] ) + self::get_report() ) ) {
				delete_option( self::ERRORS_OPTION );
			}
		}
	}

	/**
	 * Ask for the reports of this site to be erased
	 *
	 * @since 2.18.0
	 * @param string $site    Address of the site in the reports.
	 * @param string $key     Key of the consent that ended.
	 * @param int    $attempt Attempt number, from 1.
	 * @return void
	 */
	public static function send_erase_request( $site, $key, $attempt ) {
		$sent = self::post(
			array(
				'action' => 'erase',
				'plugin' => self::PLUGIN,
				'key'    => $key,
				'site'   => $site,
			)
		);

		if ( ! $sent && $attempt < self::ERASE_ATTEMPTS ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS, self::ERASE_HOOK, array( $site, $key, $attempt + 1 ) );
		}
	}

	/**
	 * Get the content of a report
	 *
	 * Only totals of public content and errors without their message. Nothing about a person.
	 *
	 * @since 2.18.0
	 * @return array
	 */
	public static function get_report() {
		global $wpdb;

		$features = array();
		foreach ( get_option( Fictop_Settings::OPTION_NAME, Fictop_Settings::get_default_settings() ) as $name => $value ) {
			if ( 0 === strpos( $name, 'enable_' ) && $value && Fictop_Settings::get_setting( $name ) ) {
				$features[] = substr( $name, strlen( 'enable_' ) );
			}
		}

		$index = $wpdb->get_row(
			"SELECT COALESCE(SUM(view_count), 0) AS views, COALESCE(SUM(likes_total), 0) AS likes
			FROM {$wpdb->prefix}fictop_story_search_index WHERE story_status = 'publish'"
		);

		return array(
			'site'     => home_url( '/' ),
			'versions' => array(
				'plugin'    => FICTOP_VERSION,
				'wordpress' => get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
			),
			'features' => $features,
			'errors'   => array_values( get_option( self::ERRORS_OPTION, array() ) ),
			'totals'   => array(
				'stories'  => (int) wp_count_posts( 'fictopolis_story' )->publish,
				'chapters' => (int) wp_count_posts( 'fictopolis_chapter' )->publish,
				'authors'  => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_author) FROM {$wpdb->posts} WHERE post_type = 'fictopolis_story' AND post_status = 'publish'" ),
				'views'    => $index ? (int) $index->views : 0,
				'likes'    => $index ? (int) $index->likes : 0,
				'comments' => (int) $wpdb->get_var(
					"SELECT COUNT(*) FROM {$wpdb->comments} c
					INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
					WHERE c.comment_approved = '1' AND p.post_status = 'publish'
					AND p.post_type IN ('fictopolis_story', 'fictopolis_chapter')"
				),
			),
		);
	}

	/**
	 * Render the checkbox and the explanation, for the setup wizard
	 *
	 * @since 2.18.0
	 * @param bool $checked Whether the box is ticked.
	 * @return void
	 */
	public static function render_consent( $checked ) {
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" value="1" <?php checked( $checked ); ?>>
			<?php esc_html_e( 'Send statistics about how the plugin works', 'fictopolis' ); ?>
		</label>
		<?php
		self::render_explanation();
	}

	/**
	 * Render what is sent and what is not
	 *
	 * @since 1.0.58
	 * @return void
	 */
	public static function render_explanation() {
		?>
		<p><?php esc_html_e( 'I make this plugin for free, in my own time, and I give it to everyone. What I ask in return is to know who uses it and how: that is my reward, and what makes me want to continue. Above all, I need to know about the errors, because I can only fix the ones that I know about.', 'fictopolis' ); ?></p>
		<p><?php esc_html_e( 'If you accept, every two days your site sends me its address, the versions of the plugin, WordPress and PHP, the features that are on, and how many stories, chapters, authors, views, likes and comments it has. When an error stops the plugin, I receive its type, the file and the line within an hour. I never receive the texts of the stories, nor names, emails, passwords or what each person reads and votes.', 'fictopolis' ); ?></p>
		<p>
			<?php esc_html_e( 'You can turn it off whenever you want, and your site asks for everything that it sent to be erased. If you do nothing, it is erased after 24 months. Thank you for helping!', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( self::POLICY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'fictopolis' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Send data to the author of the plugin
	 *
	 * @since 2.18.0
	 * @param array $data Data.
	 * @return bool Whether the server accepted it.
	 */
	private static function post( $data ) {
		$endpoint = self::get_endpoint();
		if ( '' === $endpoint ) {
			return false;
		}

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $data ),
			)
		);

		return 200 === wp_remote_retrieve_response_code( $response );
	}
}
