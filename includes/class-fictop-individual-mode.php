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
		?>
		<p class="description"><?php esc_html_e( 'The forms to create an account disappear, and so does everything collaborative: co-authors, invitations, reports and the list of members. Everything that lets the public take part, such as comments and votes, starts turned off, but you can turn it on in the settings.', 'fictopolis' ); ?></p>
		<p class="description"><?php esc_html_e( 'Everyone can read the stories without an account. You log in on the login page of WordPress.', 'fictopolis' ); ?></p>
		<?php
	}
}
