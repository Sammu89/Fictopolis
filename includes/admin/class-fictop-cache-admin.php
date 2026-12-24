<?php
/**
 * Cache Management Admin Interface
 *
 * Provides admin interface for cache management including:
 * - Clear all caches
 * - Cache statistics display
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Cache_Admin
 *
 * Manages cache-related admin functionality and UI.
 *
 * @since 1.0.0
 */
class Fictop_Cache_Admin {

	/**
	 * Initialize the cache admin class
	 *
	 * Sets up WordPress hooks for cache management.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// AJAX handlers
		add_action( 'wp_ajax_fictop_clear_all_cache', array( __CLASS__, 'ajax_clear_all_cache' ) );
		add_action( 'wp_ajax_fictop_get_cache_stats', array( __CLASS__, 'ajax_get_cache_stats' ) );

		// Enqueue admin scripts
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue admin scripts and styles
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_scripts( $hook ) {
		// Only load on settings page
		if ( 'toplevel_page_fictopolis-settings' !== $hook && 'fictopolis_page_fictopolis-settings' !== $hook ) {
			return;
		}

		// Enqueue jQuery if not already loaded
		wp_enqueue_script( 'jquery' );

		// Add inline script for cache management
		wp_add_inline_script(
			'jquery',
			self::get_inline_script(),
			'after'
		);

		// Add inline styles
		wp_add_inline_style(
			'wp-admin',
			self::get_inline_styles()
		);
	}

	/**
	 * Get inline JavaScript for cache management
	 *
	 * @since 1.0.0
	 * @return string JavaScript code
	 */
	private static function get_inline_script() {
		$nonce = wp_create_nonce( 'fictop_cache_nonce' );

		return "
		jQuery(document).ready(function($) {
			// Clear All Cache button
			$('#fictop-clear-all-cache').on('click', function(e) {
				e.preventDefault();
				var \$button = $(this);

				if (!confirm('" . esc_js( __( 'Are you sure you want to clear all caches? This will temporarily slow down the site until caches are rebuilt.', 'fictopolis' ) ) . "')) {
					return;
				}

				\$button.prop('disabled', true).text('" . esc_js( __( 'Clearing...', 'fictopolis' ) ) . "');
				$('#fictop-cache-message').remove();

				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'fictop_clear_all_cache',
						nonce: '" . esc_js( $nonce ) . "'
					},
					success: function(response) {
						if (response.success) {
							var message = '<div id=\"fictop-cache-message\" class=\"notice notice-success is-dismissible\"><p>' + response.data.message + '</p></div>';
							$('#fictop-cache-management').before(message);
							// Refresh stats
							fictopRefreshCacheStats();
						} else {
							var message = '<div id=\"fictop-cache-message\" class=\"notice error-message is-dismissible\"><p>' + (response.data.message || '" . esc_js( __( 'Failed to clear cache.', 'fictopolis' ) ) . "') + '</p></div>';
							$('#fictop-cache-management').before(message);
						}
					},
					error: function() {
						var message = '<div id=\"fictop-cache-message\" class=\"notice error-message is-dismissible\"><p>" . esc_js( __( 'Request failed.', 'fictopolis' ) ) . "</p></div>';
						$('#fictop-cache-management').before(message);
					},
					complete: function() {
						\$button.prop('disabled', false).text('" . esc_js( __( 'Clear All Caches', 'fictopolis' ) ) . "');
					}
				});
			});

			// Refresh Stats button
			$('#fictop-refresh-stats').on('click', function(e) {
				e.preventDefault();
				fictopRefreshCacheStats();
			});

			// Function to refresh cache stats
			window.fictopRefreshCacheStats = function() {
				var \$statsBox = $('#fictop-cache-stats-content');
				\$statsBox.html('<p>" . esc_js( __( 'Loading...', 'fictopolis' ) ) . "</p>');

				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'fictop_get_cache_stats',
						nonce: '" . esc_js( $nonce ) . "'
					},
					success: function(response) {
						if (response.success) {
							\$statsBox.html(response.data.html);
						} else {
							\$statsBox.html('<p>" . esc_js( __( 'Failed to load statistics.', 'fictopolis' ) ) . "</p>');
						}
					},
					error: function() {
						\$statsBox.html('<p>" . esc_js( __( 'Request failed.', 'fictopolis' ) ) . "</p>');
					}
				});
			};
		});
		";
	}

	/**
	 * Get inline CSS styles
	 *
	 * @since 1.0.0
	 * @return string CSS code
	 */
	private static function get_inline_styles() {
		return "
		.fictop-cache-stat-row {
			display: flex;
			justify-content: space-between;
			padding: 10px 0;
			border-bottom: 1px solid #e0e0e0;
		}
		.fictop-cache-stat-row:last-child {
			border-bottom: none;
		}
		.fictop-cache-stat-label {
			font-weight: 600;
			color: #23282d;
		}
		.fictop-cache-stat-value {
			color: #555;
		}
		#fictop-cache-management .button {
			margin-right: 10px;
		}
		.fictop-cache-info-box {
			background: #f0f6fc;
			border-left: 4px solid #0073aa;
			padding: 15px;
			margin: 15px 0;
		}
		.fictop-cache-info-box p {
			margin: 0.5em 0;
		}
		";
	}

	/**
	 * Render cache management section
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_cache_management() {
		// Check capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		?>
		<div id="fictop-cache-management" class="fictopolis-settings-section">
			<h3><?php esc_html_e( 'Cache Management', 'fictopolis' ); ?></h3>

			<div class="fictop-cache-info-box">
				<p><strong><?php esc_html_e( 'About Caching:', 'fictopolis' ); ?></strong></p>
				<p><?php esc_html_e( 'Fictopolis uses caching to improve performance by storing frequently accessed data temporarily. Clearing caches may temporarily slow down your site until data is cached again.', 'fictopolis' ); ?></p>
			</div>

			<table class="form-table" role="presentation">
				<tbody>
					<!-- Cache Statistics -->
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Cache Statistics', 'fictopolis' ); ?></label>
						</th>
						<td>
							<div id="fictop-cache-stats-content" style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; border-radius: 4px;">
								<?php echo self::render_cache_stats(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<p class="description">
								<button type="button" id="fictop-refresh-stats" class="button button-secondary" style="margin-top: 10px;">
									<?php esc_html_e( 'Refresh Statistics', 'fictopolis' ); ?>
								</button>
							</p>
						</td>
					</tr>

					<!-- Clear All Caches -->
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Clear All Caches', 'fictopolis' ); ?></label>
						</th>
						<td>
							<button type="button" id="fictop-clear-all-cache" class="button button-secondary">
								<?php esc_html_e( 'Clear All Caches', 'fictopolis' ); ?>
							</button>
							<p class="description">
								<?php esc_html_e( 'Removes all cached data created by the Fictopolis plugin. Use this if you experience caching issues or after making major changes.', 'fictopolis' ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render cache statistics
	 *
	 * @since 1.0.0
	 * @return string HTML content
	 */
	private static function render_cache_stats() {
		$stats = Fictop_Cache::get_stats();

		$html = '';

		// Total Transients
		$html .= '<div class="fictop-cache-stat-row">';
		$html .= '<span class="fictop-cache-stat-label">' . esc_html__( 'Total Cached Items:', 'fictopolis' ) . '</span>';
		$html .= '<span class="fictop-cache-stat-value">' . esc_html( number_format_i18n( $stats['total_transients'] ) ) . '</span>';
		$html .= '</div>';

		// Expired Transients
		$html .= '<div class="fictop-cache-stat-row">';
		$html .= '<span class="fictop-cache-stat-label">' . esc_html__( 'Expired Items:', 'fictopolis' ) . '</span>';
		$html .= '<span class="fictop-cache-stat-value">' . esc_html( number_format_i18n( $stats['expired_transients'] ) ) . '</span>';
		$html .= '</div>';

		// Active Transients
		$active = $stats['total_transients'] - $stats['expired_transients'];
		$html .= '<div class="fictop-cache-stat-row">';
		$html .= '<span class="fictop-cache-stat-label">' . esc_html__( 'Active Items:', 'fictopolis' ) . '</span>';
		$html .= '<span class="fictop-cache-stat-value">' . esc_html( number_format_i18n( $active ) ) . '</span>';
		$html .= '</div>';

		// Object Cache Status
		$html .= '<div class="fictop-cache-stat-row">';
		$html .= '<span class="fictop-cache-stat-label">' . esc_html__( 'Object Cache:', 'fictopolis' ) . '</span>';
		$html .= '<span class="fictop-cache-stat-value">';
		if ( $stats['object_cache'] ) {
			$html .= '<span style="color: #46b450;">' . esc_html__( 'Active (Redis/Memcached)', 'fictopolis' ) . '</span>';
		} else {
			$html .= '<span style="color: #999;">' . esc_html__( 'Not Active (Database Only)', 'fictopolis' ) . '</span>';
		}
		$html .= '</span>';
		$html .= '</div>';

		// Cache Version
		$html .= '<div class="fictop-cache-stat-row">';
		$html .= '<span class="fictop-cache-stat-label">' . esc_html__( 'Cache Version:', 'fictopolis' ) . '</span>';
		$html .= '<span class="fictop-cache-stat-value">' . esc_html( $stats['cache_version'] ) . '</span>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * AJAX handler: Clear all caches
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_clear_all_cache() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_cache_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'fictopolis' ) ) );
		}

		// Clear all caches
		$count = Fictop_Cache::clear_all();

		// Log the action
		self::log_cache_action( 'clear_all', $count );

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: number of cache items cleared */
					__( 'Successfully cleared %s cache items.', 'fictopolis' ),
					number_format_i18n( $count )
				),
				'count'   => $count,
			)
		);
	}


	/**
	 * AJAX handler: Get cache statistics
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function ajax_get_cache_stats() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_cache_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'fictopolis' ) ) );
		}

		// Get fresh statistics
		$html = self::render_cache_stats();

		wp_send_json_success(
			array(
				'html' => $html,
			)
		);
	}






	/**
	 * Log cache action to database
	 *
	 * Stores cache management actions for admin visibility.
	 *
	 * @since 1.0.0
	 * @param string $action Action type.
	 * @param int    $count  Number of items affected.
	 * @return void
	 */
	private static function log_cache_action( $action, $count ) {
		// Store last cleanup info as option
		$log_data = array(
			'action'    => $action,
			'count'     => $count,
			'timestamp' => current_time( 'timestamp' ),
			'user_id'   => get_current_user_id(),
		);

		update_option( 'fictop_last_cache_action', $log_data );

		// Also add to a rolling log (keep last 20 entries)
		$log_history = get_option( 'fictop_cache_action_log', array() );
		array_unshift( $log_history, $log_data );
		$log_history = array_slice( $log_history, 0, 20 );
		update_option( 'fictop_cache_action_log', $log_history );
	}





}
