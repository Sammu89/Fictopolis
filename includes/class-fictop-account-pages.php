<?php
/**
 * Keeps readers and authors on the pages of the site, out of the WordPress admin
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Account_Pages
 *
 * Readers and authors register, log in, choose a password and log out on the pages of
 * the plugin. Moderators and administrators keep wp-login.php and the WordPress admin,
 * which also work when the pages of the plugin do not exist.
 *
 * @since 1.0.50
 */
class Fictop_Account_Pages {

	/**
	 * Roles that never need the WordPress admin.
	 */
	const MEMBER_ROLES = array( 'fictopolis_author', 'fictopolis_banned_user', 'subscriber' );

	/**
	 * Shortest password that the plugin accepts.
	 */
	const MIN_PASSWORD_LENGTH = 8;

	/**
	 * Cookie that keeps the key of the password email out of the address of the page.
	 */
	const PASSWORD_COOKIE = 'fictop_password_key';

	/**
	 * Initialize hooks
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'leave_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_admin_bar' ) );
		add_filter( 'get_edit_user_link', array( __CLASS__, 'filter_edit_user_link' ), 10, 2 );
		add_filter( 'edit_comment_link', array( __CLASS__, 'hide_edit_comment_link' ) );
		add_filter( 'render_block_core/comment-edit-link', array( __CLASS__, 'hide_edit_comment_link' ) );

		add_filter( 'login_url', array( __CLASS__, 'filter_login_url' ), 10, 3 );
		add_filter( 'register_url', array( __CLASS__, 'filter_register_url' ) );
		add_filter( 'lostpassword_url', array( __CLASS__, 'filter_lostpassword_url' ) );
		add_action( 'login_form_register', array( __CLASS__, 'leave_register_screen' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'filter_login_redirect' ), 10, 3 );
		add_filter( 'logout_redirect', array( __CLASS__, 'filter_logout_redirect' ), 10, 3 );

		add_filter( 'wp_new_user_notification_email', array( __CLASS__, 'filter_new_user_email' ), 10, 2 );
		add_filter( 'retrieve_password_message', array( __CLASS__, 'filter_password_message' ), 10, 4 );
		add_action( 'template_redirect', array( __CLASS__, 'store_password_key' ), 1 );
	}

	/**
	 * Check whether a user only uses the pages of the site.
	 *
	 * Someone who also has another role, such as editor or shop manager, keeps the admin.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function is_member( $user ) {
		return $user instanceof WP_User
			&& $user->exists()
			&& ! array_diff( $user->roles, self::MEMBER_ROLES )
			&& ! user_can( $user, 'moderate_fictopolis' )
			&& ! user_can( $user, 'manage_options' )
			&& ! user_can( $user, 'edit_posts' );
	}

	/**
	 * Get the address of a page of the plugin that visitors can open.
	 *
	 * @param string $page_key Key of the system page.
	 * @return string Empty when the page does not exist or is not published.
	 */
	private static function get_page_url( $page_key ) {
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		return ! empty( $page_ids[ $page_key ] ) && 'publish' === get_post_status( $page_ids[ $page_key ] )
			? (string) get_permalink( $page_ids[ $page_key ] )
			: '';
	}

	/**
	 * Get the page where a member lands after login.
	 *
	 * @return string
	 */
	public static function get_start_url() {
		$dashboard_url = fictop_get_dashboard_url();

		return $dashboard_url ? $dashboard_url : home_url( '/' );
	}

	/**
	 * Check whether an address belongs to the WordPress admin.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	private static function is_admin_address( $url ) {
		$admin = untrailingslashit( preg_replace( '~^https?:~', '', admin_url() ) );

		return 0 === strpos( preg_replace( '~^https?:~', '', $url ), $admin );
	}

	/**
	 * Send members who open the WordPress admin to their dashboard.
	 *
	 * Runs before WordPress checks the permissions of the screen, which would end in an error.
	 * The pages of the site send their requests and files through the three excluded files.
	 *
	 * @return void
	 */
	public static function leave_admin() {
		global $pagenow;

		if ( ! is_admin()
			|| in_array( $pagenow, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ), true )
			|| ! self::is_member( wp_get_current_user() )
		) {
			return;
		}

		wp_safe_redirect( self::get_start_url() );
		exit;
	}

	/**
	 * Hide the WordPress toolbar from members, because its links open the admin.
	 *
	 * @param bool $show Whether to show the toolbar.
	 * @return bool
	 */
	public static function hide_admin_bar( $show ) {
		return $show && ! self::is_member( wp_get_current_user() );
	}

	/**
	 * Use the profile page of the plugin in the comment form and in themes.
	 *
	 * @param string $link    Address of the profile in the admin.
	 * @param int    $user_id User.
	 * @return string
	 */
	public static function filter_edit_user_link( $link, $user_id ) {
		return self::is_member( wp_get_current_user() ) ? fictop_get_edit_profile_url( $user_id ) : $link;
	}

	/**
	 * Remove the link that opens a comment in the admin.
	 *
	 * WordPress shows it to authors in the comments of their own stories.
	 *
	 * @param string $link HTML of the link.
	 * @return string
	 */
	public static function hide_edit_comment_link( $link ) {
		return self::is_member( wp_get_current_user() ) ? '' : $link;
	}

	/**
	 * Use the login page of the plugin, except to enter the admin.
	 *
	 * @param string $login_url    Address of wp-login.php.
	 * @param string $redirect     Page to open after login.
	 * @param bool   $force_reauth Whether to ask for the password again.
	 * @return string
	 */
	public static function filter_login_url( $login_url, $redirect, $force_reauth ) {
		$redirect = (string) $redirect;
		if ( is_admin() || $force_reauth || self::is_admin_address( $redirect ) ) {
			return $login_url;
		}

		$page_url = self::get_page_url( 'login' );
		if ( ! $page_url ) {
			return $login_url;
		}

		return '' === $redirect ? $page_url : add_query_arg( 'redirect_to', rawurlencode( $redirect ), $page_url );
	}

	/**
	 * Use the registration page of the plugin.
	 *
	 * @param string $url Address of the WordPress screen.
	 * @return string
	 */
	public static function filter_register_url( $url ) {
		$page_url = self::get_page_url( 'register' );

		return $page_url ? $page_url : $url;
	}

	/**
	 * Use the lost password page of the plugin.
	 *
	 * @param string $url Address of the WordPress screen.
	 * @return string
	 */
	public static function filter_lostpassword_url( $url ) {
		$page_url = self::get_page_url( 'password-reset' );

		return $page_url ? $page_url : $url;
	}

	/**
	 * Send the visitors of the WordPress registration screen to the page of the plugin.
	 *
	 * @return void
	 */
	public static function leave_register_screen() {
		$page_url = self::get_page_url( 'register' );
		if ( $page_url && isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			wp_safe_redirect( $page_url );
			exit;
		}
	}

	/**
	 * Send members who log in on wp-login.php to their dashboard instead of the admin.
	 *
	 * @param string           $redirect_to Page to open after login.
	 * @param string           $requested   Page asked for in the address.
	 * @param WP_User|WP_Error $user        User.
	 * @return string
	 */
	public static function filter_login_redirect( $redirect_to, $requested, $user ) {
		return self::is_member( $user ) && ( '' === $redirect_to || self::is_admin_address( $redirect_to ) )
			? self::get_start_url()
			: $redirect_to;
	}

	/**
	 * Send members to the home page after they log out, instead of wp-login.php.
	 *
	 * @param string  $redirect_to Page to open.
	 * @param string  $requested   Page asked for in the address.
	 * @param WP_User $user        User who logged out.
	 * @return string
	 */
	public static function filter_logout_redirect( $redirect_to, $requested, $user ) {
		return '' === (string) $requested && self::is_member( $user ) ? home_url( '/' ) : $redirect_to;
	}

	/**
	 * Replace the links to wp-login.php in a password email.
	 *
	 * @param string $message Text of the email.
	 * @return string
	 */
	private static function replace_password_link( $message ) {
		$page_url = self::get_page_url( 'password-reset' );
		if ( ! $page_url ) {
			return $message;
		}

		return preg_replace_callback(
			'~https?://\S+[?&]action=rp\b[^\s<>"]*~',
			function ( $link ) use ( $page_url ) {
				wp_parse_str( (string) wp_parse_url( $link[0], PHP_URL_QUERY ), $args );
				if ( empty( $args['key'] ) || empty( $args['login'] ) ) {
					return $link[0];
				}

				// The name can end in a period, which email programs leave out of a link, so it is not the last one.
				return add_query_arg(
					array(
						'login' => rawurlencode( $args['login'] ),
						'key'   => rawurlencode( $args['key'] ),
					),
					$page_url
				);
			},
			$message
		);
	}

	/**
	 * Change the links in the email that a new member receives.
	 *
	 * @param array   $email Email.
	 * @param WP_User $user  New user.
	 * @return array
	 */
	public static function filter_new_user_email( $email, $user ) {
		if ( self::is_member( $user ) ) {
			$email['message'] = self::replace_password_link( $email['message'] );
		}

		return $email;
	}

	/**
	 * Change the link in the email for a lost password.
	 *
	 * @param string  $message    Text of the email.
	 * @param string  $key        Key.
	 * @param string  $user_login Username.
	 * @param WP_User $user       User.
	 * @return string
	 */
	public static function filter_password_message( $message, $key, $user_login, $user ) {
		return self::is_member( $user ) ? self::replace_password_link( $message ) : $message;
	}

	/**
	 * Move the key of the password email from the address to a cookie, as WordPress does.
	 *
	 * Other scripts on the page, such as the ones for statistics, read the address.
	 *
	 * @return void
	 */
	public static function store_password_key() {
		$page_ids = get_option( 'fictop_system_page_ids', array() );
		if ( empty( $page_ids['password-reset'] ) || ! is_page( $page_ids['password-reset'] ) ) {
			return;
		}

		nocache_headers();

		if ( isset( $_GET['key'], $_GET['login'] ) && is_string( $_GET['key'] ) && is_string( $_GET['login'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The key of the email proves who opens the link.
			self::set_password_cookie( sanitize_text_field( wp_unslash( $_GET['login'] ) ) . ':' . sanitize_text_field( wp_unslash( $_GET['key'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The key of the email proves who opens the link.
			$page_url = self::get_page_url( 'password-reset' );
			wp_safe_redirect( $page_url ? $page_url : home_url( '/' ) );
			exit;
		}

		if ( is_wp_error( self::get_password_user() ) ) {
			self::set_password_cookie( '' );
			Fictop_Flash_Messages::add_message( 'error', __( 'This link is no longer valid. Ask for a new one here.', 'fictopolis' ) );
		}
	}

	/**
	 * Get the user who opened the link of a password email.
	 *
	 * @return WP_User|WP_Error|null Null when no link was opened, an error when the link is no longer valid.
	 */
	public static function get_password_user() {
		$value = isset( $_COOKIE[ self::PASSWORD_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::PASSWORD_COOKIE ] ) ) : '';
		$colon = strrpos( $value, ':' );

		return $colon ? check_password_reset_key( substr( $value, $colon + 1 ), substr( $value, 0, $colon ) ) : null;
	}

	/**
	 * Save or delete the cookie with the key.
	 *
	 * @param string $value Username and key. Empty to delete.
	 * @return void
	 */
	public static function set_password_cookie( $value ) {
		if ( ! headers_sent() ) {
			setcookie( self::PASSWORD_COOKIE, '' === $value ? ' ' : $value, '' === $value ? time() - YEAR_IN_SECONDS : 0, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		}
		if ( '' === $value ) {
			unset( $_COOKIE[ self::PASSWORD_COOKIE ] );
		}
	}

	/**
	 * Check a new password that was typed twice.
	 *
	 * @param string $password Password.
	 * @param string $repeated Password typed again.
	 * @return string Error, or an empty string when the password can be used.
	 */
	public static function get_password_error( $password, $repeated ) {
		if ( strlen( trim( $password ) ) < self::MIN_PASSWORD_LENGTH ) {
			/* translators: %d: number of characters */
			return sprintf( __( 'The password must have at least %d characters.', 'fictopolis' ), self::MIN_PASSWORD_LENGTH );
		}

		return $password === $repeated ? '' : __( 'The two passwords are different.', 'fictopolis' );
	}

	/**
	 * Show the two fields for a new password.
	 *
	 * @param bool $required Whether the form needs a new password.
	 * @return void
	 */
	public static function render_password_fields( $required ) {
		$fields = array(
			'fictop_new_password'        => __( 'New Password', 'fictopolis' ),
			'fictop_new_password_repeat' => __( 'Repeat New Password', 'fictopolis' ),
		);
		foreach ( $fields as $name => $label ) :
			?>
			<div class="fictop-form-field">
				<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
				<input
					type="password"
					name="<?php echo esc_attr( $name ); ?>"
					id="<?php echo esc_attr( $name ); ?>"
					class="fictop-input"
					minlength="<?php echo esc_attr( self::MIN_PASSWORD_LENGTH ); ?>"
					autocomplete="new-password"
					<?php echo $required ? 'required' : ''; ?>
				/>
			</div>
			<?php
		endforeach;
	}
}
