<?php
/**
 * Individual use: a site where only its owner publishes
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Individual_Mode
 *
 * Closes registrations and hides what only makes sense in a community. The other
 * settings keep their stored values, so they come back when the mode is turned off.
 *
 * @since 1.0.51
 */
class Fictop_Individual_Mode {

	/**
	 * Settings that start off when the mode is turned on. The owner can turn them on again.
	 */
	const OFF_AT_START = array( 'enable_comments', 'allow_anonymous_comments', 'enable_likes', 'enable_dislikes' );

	/**
	 * Initialize hooks
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'pre_option_users_can_register', array( __CLASS__, 'close_registration' ) );
		add_action( 'template_redirect', array( __CLASS__, 'leave_member_list' ) );
		add_action( 'admin_notices', array( __CLASS__, 'explain_closed_registration' ) );
	}

	/**
	 * Check whether the mode is on.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return (bool) Fictop_Settings::get_setting( 'individual_mode', false );
	}

	/**
	 * Close the registrations of the site, on the pages of the plugin and on wp-login.php.
	 *
	 * @param mixed $value Value from another filter, or false.
	 * @return mixed
	 */
	public static function close_registration( $value ) {
		return self::is_active() ? 0 : $value;
	}

	/**
	 * Send who opens the list of members to the stories. Profiles stay open.
	 *
	 * @return void
	 */
	public static function leave_member_list() {
		if ( 'members' === get_query_var( 'fictop_page' ) && self::is_active() ) {
			wp_safe_redirect( fictop_get_story_archive_url() );
			exit;
		}
	}

	/**
	 * Say why the "Membership" option of WordPress does not stay on.
	 *
	 * @return void
	 */
	public static function explain_closed_registration() {
		if ( 'options-general' !== get_current_screen()->id || ! self::is_active() ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Fictopolis is in individual use, so nobody can create an account, whatever the "Membership" option says.', 'fictopolis' ),
			esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=general' ) ),
			esc_html__( 'Change this in Fictopolis', 'fictopolis' )
		);
	}

	/**
	 * Show or hide the stars, which follow the "Enable Likes" option while the mode is on.
	 *
	 * @param bool $show Whether to show them.
	 * @return void
	 */
	private static function set_ratings_shown( $show ) {
		$hidden = (array) get_option( Fictop_Display::OPTION_NAME, array() );
		foreach ( array_keys( Fictop_Display::get_pages() ) as $page ) {
			$items           = array_diff( $hidden[ $page ] ?? array(), array( 'rating' ) );
			$hidden[ $page ] = array_values( $show ? $items : array_merge( $items, array( 'rating' ) ) );
		}
		update_option( Fictop_Display::OPTION_NAME, $hidden );
	}

	/**
	 * Update the stars after the settings change.
	 *
	 * @param array $old_settings Settings before.
	 * @param array $settings     Settings now.
	 * @return void
	 */
	public static function sync_ratings( $old_settings, $settings ) {
		$was_active    = ! empty( $old_settings['individual_mode'] );
		$is_active     = ! empty( $settings['individual_mode'] );
		$likes_changed = ! empty( $old_settings['enable_likes'] ) !== ! empty( $settings['enable_likes'] );

		if ( $was_active !== $is_active || ( $is_active && $likes_changed ) ) {
			self::set_ratings_shown( ! $is_active || ! empty( $settings['enable_likes'] ) );
		}
	}

	/**
	 * Save the choice made in the setup wizard.
	 *
	 * @param bool $is_active Whether the mode is on.
	 * @return void
	 */
	public static function set_active( $is_active ) {
		$old_settings = get_option( Fictop_Settings::OPTION_NAME, Fictop_Settings::get_default_settings() );
		$settings     = $old_settings;

		$settings['individual_mode'] = $is_active;
		if ( $is_active && empty( $old_settings['individual_mode'] ) ) {
			$settings = array_merge( $settings, array_fill_keys( self::OFF_AT_START, false ) );
		}
		update_option( Fictop_Settings::OPTION_NAME, $settings );
		self::sync_ratings( $old_settings, $settings );
	}

	/**
	 * Explain what the mode changes.
	 *
	 * @return void
	 */
	public static function render_explanation() {
		$changes = array(
			__( 'Nobody can create an account. The accounts that already exist still work.', 'fictopolis' ),
			__( 'Co-authors, invitations to series, content reports and the Moderation and Users screens are hidden.', 'fictopolis' ),
			__( 'The list of members and the links to log in and to register are hidden. You log in on the login page or in the WordPress admin, as before.', 'fictopolis' ),
			__( 'Comments and votes start turned off. You can turn them on at any time in the settings, also for visitors without an account. Comments from visitors need Google reCAPTCHA.', 'fictopolis' ),
		);
		?>
		<p class="description"><?php esc_html_e( 'For a site with the stories of one person, who does not want to open it to a community. Everyone can read, without an account.', 'fictopolis' ); ?></p>
		<ul class="description" style="list-style: disc; margin-left: 2em;">
			<?php foreach ( $changes as $change ) : ?>
				<li><?php echo esc_html( $change ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p class="description"><?php esc_html_e( 'Nothing is deleted. You can go back to a community in the general settings, and then choose again whether to have comments and likes.', 'fictopolis' ); ?></p>
		<?php
	}

	/**
	 * Show the option in the general settings.
	 *
	 * @return void
	 */
	public static function render_settings() {
		$other_accounts = new WP_User_Query(
			array(
				'role__in' => array( 'fictopolis_reader', 'fictopolis_author' ),
				'exclude'  => array( get_current_user_id() ),
				'number'   => 1,
				'fields'   => 'ID',
			)
		);
		$total          = $other_accounts->get_total();
		?>
		<h3><?php esc_html_e( 'Individual Use', 'fictopolis' ); ?></h3>
		<label>
			<input type="checkbox" id="fictop_individual_mode" name="fictop_settings[individual_mode]" value="1" <?php checked( self::is_active() ); ?>>
			<strong><?php esc_html_e( 'Only I publish on this site', 'fictopolis' ); ?></strong>
		</label>
		<?php self::render_explanation(); ?>
		<?php if ( $total > 0 ) : ?>
			<p class="description">
				<strong>
					<?php
					/* translators: %s: number of accounts */
					echo esc_html( sprintf( _n( '%s other account of this site can still log in and publish stories.', '%s other accounts of this site can still log in and publish stories.', $total, 'fictopolis' ), number_format_i18n( $total ) ) );
					?>
				</strong>
			</p>
		<?php endif; ?>
		<hr style="margin: 30px 0;">
		<?php
	}
}
