<?php
/**
 * Problems of the site, and the button that repairs it
 *
 * @package Fictopolis
 * @since 1.0.60
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Health {

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'show_notice' ) );
		add_action( 'admin_post_fictop_repair_site', array( __CLASS__, 'handle_repair' ) );
	}

	/**
	 * Get the problems of the site.
	 *
	 * Keys of a problem:
	 * - label, text: what the person reads.
	 * - page:        key of the page whose text the button replaces. Without it, the button repairs the site.
	 * - manual:      true if only the person can solve it.
	 * - link:        screen that explains the problem, and text of the link. These problems do not show in other screens.
	 *
	 * @return array[]
	 */
	public static function get_problems() {
		// Before the wizard there is nothing to check.
		if ( ! get_option( 'fictop_wizard_completed', false ) ) {
			return array();
		}

		$problems = array();
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		foreach ( Fictop_Templates::MAIN_FILES as $file ) {
			if ( ! is_readable( FICTOP_PLUGIN_DIR . 'templates/' . $file ) ) {
				$problems[] = array(
					'label'  => __( 'Files of the plugin are missing', 'fictopolis' ),
					'text'   => __( 'Some pages may not open. Install the plugin again. Your stories are not deleted.', 'fictopolis' ),
					'manual' => true,
				);
				break;
			}
		}

		$missing_pages = self::get_missing_pages( $page_ids );
		if ( $missing_pages ) {
			$problems[] = array(
				/* translators: %s: number of pages */
				'label' => sprintf( _n( '%s page of the plugin is missing', '%s pages of the plugin are missing', count( $missing_pages ), 'fictopolis' ), number_format_i18n( count( $missing_pages ) ) ),
				'text'  => __( 'Someone deleted or hid pages that the plugin needs. The button puts them back.', 'fictopolis' ),
			);
		}

		foreach ( array_diff_key( $page_ids, array_flip( $missing_pages ) ) as $key => $page_id ) {
			if ( self::has_lost_content( $key, $page_id ) ) {
				$problems[] = array(
					/* translators: %s: title of a page */
					'label' => sprintf( __( 'The page "%s" does not work', 'fictopolis' ), get_the_title( $page_id ) ),
					'text'  => __( 'Someone edited it and removed the part that the plugin fills in. The button replaces the text of the page with the original.', 'fictopolis' ),
					'page'  => $key,
				);
			}
		}

		if ( ! Fictop_Homepage_State::is_wp_front_page_in_sync() ) {
			$problems[] = array(
				'label' => __( 'The site opens another page first', 'fictopolis' ),
				'text'  => __( 'The WordPress settings no longer match "What opens first" in the settings. The button puts your choice back.', 'fictopolis' ),
			);
		}

		if ( ! get_transient( 'fictop_skip_classification' ) && ! Fictop_Database_Setup::classification_tables_exist() ) {
			$problems[] = array(
				'label' => __( 'The place of the classifications is missing', 'fictopolis' ),
				'text'  => __( 'Fandoms, warnings and languages cannot be saved. The button creates it again.', 'fictopolis' ),
			);
		}

		$failed_emails = count( Fictop_Email_Sender::get_failed_emails() );
		if ( $failed_emails ) {
			$problems[] = array(
				/* translators: %s: number of emails */
				'label' => sprintf( _n( '%s email did not go out', '%s emails did not go out', $failed_emails, 'fictopolis' ), number_format_i18n( $failed_emails ) ),
				'text'  => __( 'The site could not send them in the last 7 days.', 'fictopolis' ),
				'link'  => array( 'fictopolis-settings&tab=emails', __( 'See the emails', 'fictopolis' ) ),
			);
		}

		return $problems;
	}

	/**
	 * Get the keys of the pages that are missing or that visitors cannot open.
	 *
	 * @param array<string,int> $page_ids Pages of the plugin.
	 * @return string[]
	 */
	private static function get_missing_pages( $page_ids ) {
		return array_values(
			array_filter(
				Fictop_Templates::REQUIRED_PAGES,
				static function ( $key ) use ( $page_ids ) {
					return empty( $page_ids[ $key ] ) || 'publish' !== get_post_status( $page_ids[ $key ] );
				}
			)
		);
	}

	/**
	 * Check if a page lost the shortcodes that it needs.
	 *
	 * @param string $key     Key of the page.
	 * @param int    $page_id Page.
	 * @return bool
	 */
	private static function has_lost_content( $key, $page_id ) {
		$content = (string) get_post_field( 'post_content', $page_id );
		foreach ( Fictop_Templates::get_required_shortcodes_for_page( $key ) as $shortcode ) {
			if ( false === strpos( $content, '[' . $shortcode ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Repair everything that does not change what the person wrote.
	 *
	 * @return void
	 */
	public static function repair() {
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		if ( self::get_missing_pages( $page_ids ) ) {
			foreach ( $page_ids as $page_id ) {
				if ( in_array( get_post_status( $page_id ), array( 'draft', 'pending', 'private', 'future' ), true ) ) {
					wp_publish_post( $page_id );
				}
			}
			Fictop_Templates::create_system_pages( get_option( 'fictop_base_slug', 'fanfiction' ) );
		}

		if ( ! Fictop_Database_Setup::classification_tables_exist() ) {
			Fictop_Database_Setup::rebuild_classification_tables();
		}

		Fictop_Homepage_State::sync_homepage_settings();
		Fictop_Templates::clear_theme_cache();
		Fictop_Cache::clear_all();
		// WordPress creates the rules again on the next visit.
		delete_option( 'rewrite_rules' );
		Fictop_Settings::run_daily_tasks();
	}

	/**
	 * Repair the site, or put back the original text of one page.
	 *
	 * @return void
	 */
	public static function handle_repair() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_repair_site' );

		$key      = isset( $_POST['fictop_page'] ) ? sanitize_key( wp_unslash( $_POST['fictop_page'] ) ) : '';
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		if ( '' === $key ) {
			self::repair();
		} elseif ( isset( $page_ids[ $key ] ) && self::has_lost_content( $key, $page_ids[ $key ] ) ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $page_ids[ $key ],
						'post_content' => Fictop_Templates::get_default_template_content( $key ),
					)
				)
			);
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fictopolis&repaired=1' ) );
		exit;
	}

	/**
	 * Show the button that repairs the site.
	 *
	 * @param string $label Text of the button.
	 * @param string $page  Key of the page whose text goes back to the original.
	 * @return void
	 */
	public static function render_button( $label, $page = '' ) {
		?>
		<form class="fictop-option-control" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_repair_site">
			<?php if ( '' !== $page ) : ?>
				<input type="hidden" name="fictop_page" value="<?php echo esc_attr( $page ); ?>">
			<?php endif; ?>
			<?php wp_nonce_field( 'fictop_repair_site' ); ?>
			<button type="submit" class="button"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	/**
	 * Show the problems in the first screen, or one line that says that there are none.
	 *
	 * @return void
	 */
	public static function render() {
		$problems = self::get_problems();
		?>
		<div class="fictop-panel <?php echo $problems ? 'fictop-panel--problem' : 'fictop-panel--good'; ?>">
			<?php if ( ! $problems ) : ?>
				<div class="fictop-panel-title">
					<h2><?php isset( $_GET['repaired'] ) ? esc_html_e( 'Done. Everything is working', 'fictopolis' ) : esc_html_e( 'Everything is working', 'fictopolis' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows. ?></h2>
					<p><?php esc_html_e( 'If there is a problem, it shows here with a button to fix it.', 'fictopolis' ); ?></p>
				</div>
			<?php endif; ?>
			<?php foreach ( $problems as $problem ) : ?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( $problem['label'] ); ?></strong>
						<p><?php echo esc_html( $problem['text'] ); ?></p>
					</div>
					<?php
					if ( isset( $problem['link'] ) ) {
						?>
						<div class="fictop-option-control">
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $problem['link'][0] ) ); ?>"><?php echo esc_html( $problem['link'][1] ); ?></a>
						</div>
						<?php
					} elseif ( empty( $problem['manual'] ) ) {
						self::render_button( __( 'Fix', 'fictopolis' ), isset( $problem['page'] ) ? $problem['page'] : '' );
					}
					?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Tell administrators, in the other screens of WordPress, to finish the wizard or to see the problems.
	 *
	 * @return void
	 */
	public static function show_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen is open.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// The notice about the permalinks comes first.
		if ( in_array( $page, array( 'fictopolis', 'fictop-setup-wizard' ), true ) || Fictop_Permalinks_Check::should_disable_plugin() || ! current_user_can( 'manage_fictopolis_settings' ) ) {
			return;
		}

		if ( ! get_option( 'fictop_wizard_completed', false ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$text = __( 'Please run the setup wizard to configure and activate the plugin.', 'fictopolis' );
			$link = array( 'fictop-setup-wizard', __( 'Run Setup Wizard', 'fictopolis' ) );
		} elseif ( array_filter(
			self::get_problems(),
			static function ( $problem ) {
				return ! isset( $problem['link'] ); }
		) ) {
			$text = __( 'Something on the site is not working.', 'fictopolis' );
			$link = array( 'fictopolis', __( 'See the problem', 'fictopolis' ) );
		} else {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Fictopolis:', 'fictopolis' ); ?></strong>
				<?php echo esc_html( $text ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $link[0] ) ); ?>" class="button"><?php echo esc_html( $link[1] ); ?></a>
			</p>
		</div>
		<?php
	}
}
