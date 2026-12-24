<?php
/**
 * Usage Statistics Class
 *
 * Sends totals about the site to the author of the plugin, once a week, and
 * only after an administrator ticks the box that allows it.
 *
 * @package FanfictionManager
 * @since 2.18.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Usage_Statistics
 *
 * Whatever get_report() returns must match the text of render_consent(), the
 * readme.txt file and docs/statistics-privacy.md.
 *
 * @since 2.18.0
 */
class Fanfic_Usage_Statistics {

	/**
	 * Address that receives the reports. While it is empty, the plugin asks for nothing and sends nothing.
	 */
	const ENDPOINT = '';

	/**
	 * Privacy policy of the reports.
	 */
	const POLICY_URL = 'https://github.com/Sammu89/fanfiction/blob/main/docs/statistics-privacy.md';

	/**
	 * Consent: when it was given and the key that proves that later requests come from this site.
	 *
	 * Not part of fanfic_settings, so that importing settings never gives consent.
	 */
	const OPTION_NAME = 'fanfic_usage_statistics';

	/**
	 * Field of the checkbox.
	 */
	const FIELD = 'fanfic_share_usage_statistics';

	/**
	 * Weekly report.
	 */
	const SEND_HOOK = 'fanfic_send_usage_statistics';

	/**
	 * Request to erase the reports of this site.
	 */
	const ERASE_HOOK = 'fanfic_erase_usage_statistics';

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
		add_action( self::SEND_HOOK, array( __CLASS__, 'send_report' ) );
		add_action( self::ERASE_HOOK, array( __CLASS__, 'send_erase_request' ), 10, 3 );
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
		return (string) apply_filters( 'fanfic_usage_statistics_endpoint', self::ENDPOINT );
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
		self::unschedule_cron();
		wp_schedule_single_event( time(), self::ERASE_HOOK, array( home_url( '/' ), $consent['key'], 1 ) );
	}

	/**
	 * Schedule the weekly report, if it is allowed
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function schedule_cron() {
		if ( self::is_allowed() && ! wp_next_scheduled( self::SEND_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::SEND_HOOK );
		}
	}

	/**
	 * Stop the weekly report
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function unschedule_cron() {
		wp_clear_scheduled_hook( self::SEND_HOOK );
	}

	/**
	 * Send the report
	 *
	 * A report that fails is not repeated, because the next one has newer totals.
	 *
	 * @since 2.18.0
	 * @return void
	 */
	public static function send_report() {
		if ( self::is_allowed() ) {
			$consent = get_option( self::OPTION_NAME );
			self::post( array( 'action' => 'report', 'key' => $consent['key'] ) + self::get_report() );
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
	 * Only totals of public content. Nothing about a person.
	 *
	 * @since 2.18.0
	 * @return array
	 */
	public static function get_report() {
		global $wpdb;

		$features = array();
		foreach ( get_option( Fanfic_Settings::OPTION_NAME, Fanfic_Settings::get_default_settings() ) as $name => $value ) {
			if ( 0 === strpos( $name, 'enable_' ) && $value ) {
				$features[] = substr( $name, strlen( 'enable_' ) );
			}
		}

		$index = $wpdb->get_row(
			"SELECT COALESCE(SUM(view_count), 0) AS views, COALESCE(SUM(likes_total), 0) AS likes
			FROM {$wpdb->prefix}fanfic_story_search_index WHERE story_status = 'publish'"
		);

		return array(
			'site'     => home_url( '/' ),
			'versions' => array(
				'plugin'    => FANFIC_VERSION,
				'wordpress' => get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
			),
			'features' => $features,
			'totals'   => array(
				'stories'  => (int) wp_count_posts( 'fanfiction_story' )->publish,
				'chapters' => (int) wp_count_posts( 'fanfiction_chapter' )->publish,
				'authors'  => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_author) FROM {$wpdb->posts} WHERE post_type = 'fanfiction_story' AND post_status = 'publish'" ),
				'views'    => $index ? (int) $index->views : 0,
				'likes'    => $index ? (int) $index->likes : 0,
				'comments' => (int) $wpdb->get_var(
					"SELECT COUNT(*) FROM {$wpdb->comments} c
					INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
					WHERE c.comment_approved = '1' AND p.post_status = 'publish'
					AND p.post_type IN ('fanfiction_story', 'fanfiction_chapter')"
				),
			),
		);
	}

	/**
	 * Render the checkbox and the explanation
	 *
	 * @since 2.18.0
	 * @param bool $checked Whether the box is ticked.
	 * @return void
	 */
	public static function render_consent( $checked ) {
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" value="1" <?php checked( $checked ); ?>>
			<?php esc_html_e( 'Send statistics about this site to the author of the plugin', 'fanfiction-manager' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'This is optional, and the plugin works the same without it. It shows the author whether the plugin is useful and where it has problems.', 'fanfiction-manager' ); ?></p>
		<ul class="ul-disc">
			<li>
				<?php
				printf(
					/* translators: %s: address of the site */
					esc_html__( 'The address of this site (%s), so this is not anonymous. The author may visit its public pages to look for problems. This gives no access to the admin area.', 'fanfiction-manager' ),
					esc_html( home_url( '/' ) )
				);
				?>
			</li>
			<li><?php esc_html_e( 'The versions of the plugin, WordPress and PHP, and which features of the plugin are on.', 'fanfiction-manager' ); ?></li>
			<li><?php esc_html_e( 'The total number of published stories, chapters, authors, views, likes and comments.', 'fanfiction-manager' ); ?></li>
			<li><?php esc_html_e( 'Never the text of stories, nor names, emails or activity of authors and readers.', 'fanfiction-manager' ); ?></li>
		</ul>
		<p class="description">
			<?php
			printf(
				/* translators: %s: name of a server */
				esc_html__( 'The site sends this once a week to %s. You can untick this box at any time in Fanfiction > Settings > General. The reports then stop, and the site asks the server to erase the ones it has.', 'fanfiction-manager' ),
				esc_html( (string) wp_parse_url( self::get_endpoint(), PHP_URL_HOST ) )
			);
			?>
			<a href="<?php echo esc_url( self::POLICY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'fanfiction-manager' ); ?></a>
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
