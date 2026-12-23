<?php
/**
 * Forms Shortcodes Class
 *
 * Handles all form-related shortcodes (login, register, password reset, ratings).
 *
 * @package FanfictionManager
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Shortcodes_Forms
 *
 * Form display and handling shortcodes.
 *
 * @since 1.0.0
 */
class Fanfic_Shortcodes_Forms {

	/**
	 * Register forms shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fanfic-login-form', array( __CLASS__, 'login_form' ) );
		add_shortcode( 'fanfic-register-form', array( __CLASS__, 'register_form' ) );
		add_shortcode( 'fanfic-password-reset-form', array( __CLASS__, 'password_reset_form' ) );
		add_shortcode( 'story-rating-form', array( __CLASS__, 'story_rating_form' ) );
		add_shortcode( 'chapter-rating-form', array( __CLASS__, 'chapter_rating_form' ) );

		// Register form submission handlers. This method already runs on init at the
		// default priority, so the handlers need a later one to be called at all.
		add_action( 'init', array( __CLASS__, 'handle_login_submission' ), 20 );
		add_action( 'init', array( __CLASS__, 'handle_register_submission' ), 20 );
		add_action( 'init', array( __CLASS__, 'handle_password_reset_submission' ), 20 );

		// These hooks belong to WordPress, so its own registration form gets reCAPTCHA too.
		add_action( 'register_form', array( __CLASS__, 'show_register_recaptcha' ) );
		add_filter( 'registration_errors', array( __CLASS__, 'validate_register_recaptcha' ) );
	}

	/**
	 * Login form shortcode
	 *
	 * [fanfic-login-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Login form HTML.
	 */
	/**
	 * Renders flash messages from the session.
	 *
	 * @since 1.0.0
	 * @return string HTML for the messages.
	 */
	private static function render_flash_messages() {
		$messages = Fanfic_Flash_Messages::get_messages();
		if ( empty( $messages ) ) {
			return '';
		}

		$output = '<div class="fanfic-messages-container" role="region" aria-label="' . esc_attr__( 'System Messages', 'fanfiction-manager' ) . '" aria-live="polite">';
		foreach ( $messages as $msg ) {
			$type = esc_attr( $msg['type'] );
			$message = esc_html( $msg['message'] );
			$icon = ( 'success' === $type ) ? '&#10003;' : '&#10007;'; // Simplified
			$role = ( 'error' === $type ) ? 'alert' : 'status';

			$output .= "<div class='fanfic-message fanfic-message-{$type}' role='{$role}'>
							<span class='fanfic-message-icon' aria-hidden='true'>{$icon}</span>
							<span class='fanfic-message-content'>{$message}</span>
							<button class='fanfic-message-close' aria-label='" . esc_attr__( 'Dismiss message', 'fanfiction-manager' ) . "'>&times;</button>
						  </div>";
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * Login form shortcode
	 *
	 * [fanfic-login-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Login form HTML.
	 */
	public static function login_form( $atts ) {
		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fanfic-info-box fanfic-info">' .
				esc_html__( 'You are already logged in.', 'fanfiction-manager' ) .
				'</div>';
		}

		$atts = Fanfic_Shortcodes::sanitize_atts(
			$atts,
			array(
				'redirect' => '',
			),
			'fanfic-login-form'
		);

		// Get redirect URL
		$redirect_to = ! empty( $atts['redirect'] ) ? $atts['redirect'] : home_url();

		ob_start();
		?>
		<div class="fanfic-login-form-wrapper">
			<?php echo self::render_flash_messages(); ?>
			<form class="fanfic-login-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fanfic_login_action', 'fanfic_login_nonce' ); ?>

				<div class="fanfic-form-field">
					<label for="fanfic_username">
						<?php esc_html_e( 'Username or Email', 'fanfiction-manager' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fanfiction-manager' ); ?>">*</span>
					</label>
					<input
						type="text"
						name="fanfic_username"
						id="fanfic_username"
						class="fanfic-input"
						required
						aria-required="true"
						autocomplete="username"
						value="<?php echo isset( $_POST['fanfic_username'] ) ? esc_attr( $_POST['fanfic_username'] ) : ''; ?>"
					/>
				</div>

				<div class="fanfic-form-field">
					<label for="fanfic_password">
						<?php esc_html_e( 'Password', 'fanfiction-manager' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fanfiction-manager' ); ?>">*</span>
					</label>
					<input
						type="password"
						name="fanfic_password"
						id="fanfic_password"
						class="fanfic-input"
						required
						aria-required="true"
						autocomplete="current-password"
					/>
				</div>

				<div class="fanfic-form-field fanfic-checkbox-field">
					<label>
						<input
							type="checkbox"
							name="fanfic_remember"
							id="fanfic_remember"
							value="1"
						/>
						<?php esc_html_e( 'Remember Me', 'fanfiction-manager' ); ?>
					</label>
				</div>

				<input type="hidden" name="fanfic_redirect_to" value="<?php echo esc_url( $redirect_to ); ?>" />
				<input type="hidden" name="fanfic_login_submit" value="1" />

				<div class="fanfic-form-actions">
					<button type="submit" class="fanfic-button">
						<?php esc_html_e( 'Log In', 'fanfiction-manager' ); ?>
					</button>
				</div>
			</form>
			<p class="fanfic-form-links">
				<a href="<?php echo esc_url( fanfic_get_password_reset_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'fanfiction-manager' ); ?></a>
				<?php if ( get_option( 'users_can_register' ) ) : ?>
					<a href="<?php echo esc_url( fanfic_get_register_url() ); ?>"><?php esc_html_e( 'Create account', 'fanfiction-manager' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Registration form shortcode
	 *
	 * [fanfic-register-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Registration form HTML.
	 */
	public static function register_form( $atts ) {
		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fanfic-info-box fanfic-info">' .
				esc_html__( 'You are already registered and logged in.', 'fanfiction-manager' ) .
				'</div>';
		}

		// Check if registration is enabled
		if ( ! get_option( 'users_can_register' ) ) {
			return '<div class="fanfic-info-box fanfic-error">' .
				esc_html__( 'User registration is currently disabled.', 'fanfiction-manager' ) .
				'</div>';
		}

		ob_start();
		?>
		<div class="fanfic-register-form-wrapper">
			<?php echo self::render_flash_messages(); ?>

			<form class="fanfic-register-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fanfic_register_action', 'fanfic_register_nonce' ); ?>

				<div class="fanfic-form-field">
					<label for="fanfic_reg_username">
						<?php esc_html_e( 'Username', 'fanfiction-manager' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fanfiction-manager' ); ?>">*</span>
					</label>
					<input
						type="text"
						name="fanfic_reg_username"
						id="fanfic_reg_username"
						class="fanfic-input"
						required
						aria-required="true"
						autocomplete="username"
						value="<?php echo isset( $_POST['fanfic_reg_username'] ) ? esc_attr( $_POST['fanfic_reg_username'] ) : ''; ?>"
					/>
					<p class="fanfic-field-description"><?php esc_html_e( 'Username cannot be changed later.', 'fanfiction-manager' ); ?></p>
				</div>

				<div class="fanfic-form-field">
					<label for="fanfic_reg_email">
						<?php esc_html_e( 'Email', 'fanfiction-manager' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fanfiction-manager' ); ?>">*</span>
					</label>
					<input
						type="email"
						name="fanfic_reg_email"
						id="fanfic_reg_email"
						class="fanfic-input"
						required
						aria-required="true"
						autocomplete="email"
						value="<?php echo isset( $_POST['fanfic_reg_email'] ) ? esc_attr( $_POST['fanfic_reg_email'] ) : ''; ?>"
					/>
					<p class="fanfic-field-description"><?php esc_html_e( 'We will send a link to this address so that you can choose your password.', 'fanfiction-manager' ); ?></p>
				</div>

				<div class="fanfic-form-field">
					<label for="fanfic_reg_display_name">
						<?php esc_html_e( 'Display Name', 'fanfiction-manager' ); ?>
					</label>
					<input
						type="text"
						name="fanfic_reg_display_name"
						id="fanfic_reg_display_name"
						class="fanfic-input"
						autocomplete="name"
						value="<?php echo isset( $_POST['fanfic_reg_display_name'] ) ? esc_attr( $_POST['fanfic_reg_display_name'] ) : ''; ?>"
					/>
					<p class="fanfic-field-description"><?php esc_html_e( 'If left empty, your username will be used.', 'fanfiction-manager' ); ?></p>
				</div>

				<div class="fanfic-form-field">
					<label for="fanfic_reg_bio">
						<?php esc_html_e( 'Bio (Optional)', 'fanfiction-manager' ); ?>
					</label>
					<textarea
						name="fanfic_reg_bio"
						id="fanfic_reg_bio"
						class="fanfic-textarea"
						rows="4"
						maxlength="3000"
					><?php echo isset( $_POST['fanfic_reg_bio'] ) ? esc_textarea( $_POST['fanfic_reg_bio'] ) : ''; ?></textarea>
					<p class="fanfic-field-description"><?php esc_html_e( 'Plain text only, max 3000 characters.', 'fanfiction-manager' ); ?></p>
				</div>

				<?php
				/** This action is documented in wp-login.php */
				do_action( 'register_form' );
				?>

				<input type="hidden" name="fanfic_register_submit" value="1" />

				<div class="fanfic-form-actions">
					<button type="submit" class="fanfic-button">
						<?php esc_html_e( 'Register', 'fanfiction-manager' ); ?>
					</button>
				</div>
			</form>
			<p class="fanfic-form-links">
				<a href="<?php echo esc_url( fanfic_get_login_url() ); ?>"><?php esc_html_e( 'Already have an account? Log in', 'fanfiction-manager' ); ?></a>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Password reset form shortcode
	 *
	 * [fanfic-password-reset-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Password reset form HTML.
	 */
	public static function password_reset_form( $atts ) {
		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fanfic-info-box fanfic-info">' .
				esc_html__( 'You are already logged in. If you need to change your password, please use your profile settings.', 'fanfiction-manager' ) .
				'</div>';
		}

		ob_start();
		?>
		<div class="fanfic-password-reset-form-wrapper">
			<?php echo self::render_flash_messages(); ?>
			<form class="fanfic-password-reset-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fanfic_password_reset_action', 'fanfic_password_reset_nonce' ); ?>

				<div class="fanfic-form-field">
					<label for="fanfic_reset_email">
						<?php esc_html_e( 'Email Address', 'fanfiction-manager' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fanfiction-manager' ); ?>">*</span>
					</label>
					<input
						type="email"
						name="fanfic_reset_email"
						id="fanfic_reset_email"
						class="fanfic-input"
						required
						aria-required="true"
						autocomplete="email"
						value="<?php echo isset( $_POST['fanfic_reset_email'] ) ? esc_attr( $_POST['fanfic_reset_email'] ) : ''; ?>"
					/>
					<p class="fanfic-field-description"><?php esc_html_e( 'Enter your email address and we will send you instructions to reset your password.', 'fanfiction-manager' ); ?></p>
				</div>

				<input type="hidden" name="fanfic_password_reset_submit" value="1" />

				<div class="fanfic-form-actions">
					<button type="submit" class="fanfic-button">
						<?php esc_html_e( 'Reset Password', 'fanfiction-manager' ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Story rating form shortcode
	 *
	 * [story-rating-form]
	 * Displays the mean of all chapter ratings (read-only)
	 *
	 * @since 1.0.0
	 * @since 2.0.0 Updated to use new rating system
	 * @param array $atts Shortcode attributes.
	 * @return string Story rating display HTML.
	 */
	public static function story_rating_form( $atts ) {
		$story_id = Fanfic_Shortcodes::get_current_story_id();

		if ( ! $story_id ) {
			return '';
		}

		// Get story rating data from unified interactions system.
		$rating_data = Fanfic_Interactions::get_story_rating( $story_id );

		if ( ! $rating_data || $rating_data->total_votes === 0 ) {
			return '';
		}

		$avg_rating = $rating_data->average_rating;
		$total_ratings = $rating_data->total_votes;

		ob_start();
		?>
		<div class="fanfic-story-rating" aria-label="<?php esc_attr_e( 'Story rating', 'fanfiction-manager' ); ?>" data-avg="<?php echo esc_attr( $avg_rating ); ?>" data-count="<?php echo esc_attr( $total_ratings ); ?>">
			<?php echo Fanfic_Interactions::get_stars_html( $avg_rating, false, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="fanfic-rating-info">
				<span class="fanfic-rating-average"><?php echo esc_html( number_format_i18n( $avg_rating, 1 ) ); ?></span>
				<span class="fanfic-rating-count">
					<?php
					printf(
						/* translators: %s: number of ratings */
						esc_html( _n( '(%s rating)', '(%s ratings)', $total_ratings, 'fanfiction-manager' ) ),
						esc_html( number_format_i18n( $total_ratings ) )
					);
					?>
				</span>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Chapter rating form shortcode
	 *
	 * [chapter-rating-form]
	 * 1-5 star rating (new system v2.0)
	 *
	 * @since 1.0.0
	 * @since 2.0.0 Updated to use new rating system with browser fingerprinting
	 * @param array $atts Shortcode attributes.
	 * @return string Chapter rating form HTML.
	 */
	public static function chapter_rating_form( $atts ) {
		$chapter_id = Fanfic_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		$chapter = get_post( $chapter_id );
		$story_id = $chapter ? absint( $chapter->post_parent ) : 0;
		$rating_stats = Fanfic_Interactions::get_chapter_stats( $chapter_id );
		$avg_rating = isset( $rating_stats['rating_avg'] ) ? floatval( $rating_stats['rating_avg'] ) : 0.0;
		$total_ratings = isset( $rating_stats['rating_count'] ) ? absint( $rating_stats['rating_count'] ) : 0;

		ob_start();
		?>
		<div class="fanfic-rating-widget" data-story-id="<?php echo esc_attr( $story_id ); ?>" data-chapter-id="<?php echo esc_attr( $chapter_id ); ?>" data-avg="<?php echo esc_attr( $avg_rating ); ?>" data-count="<?php echo esc_attr( $total_ratings ); ?>">
			<?php echo Fanfic_Interactions::get_stars_html( $avg_rating, true, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="fanfic-rating-info">
				<span class="fanfic-rating-average"><?php echo esc_html( number_format_i18n( $avg_rating, 1 ) ); ?></span>
				<span class="fanfic-rating-count">
					<?php
					if ( $total_ratings === 0 ) {
						esc_html_e( '(No ratings yet)', 'fanfiction-manager' );
					} else {
						printf(
							/* translators: %s: number of ratings */
							esc_html( _n( '(%s rating)', '(%s ratings)', $total_ratings, 'fanfiction-manager' ) ),
							esc_html( number_format_i18n( $total_ratings ) )
						);
					}
					?>
				</span>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Redirect back to the page that holds the submitted form.
	 *
	 * The forms post to their own page, a case in which wp_get_referer() returns false.
	 *
	 * @since 2.6.0
	 * @return void
	 */
	private static function redirect_back() {
		$referer = wp_get_raw_referer();
		wp_safe_redirect( $referer ? $referer : home_url() );
		exit;
	}

	/**
	 * Handle login form submission
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_login_submission() {
		if ( ! isset( $_POST['fanfic_login_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_login_nonce'] ) || ! wp_verify_nonce( $_POST['fanfic_login_nonce'], 'fanfic_login_action' ) ) {
			return;
		}

		// Get form data
		$username = isset( $_POST['fanfic_username'] ) ? sanitize_text_field( wp_unslash( $_POST['fanfic_username'] ) ) : '';
		// Not unslashed, because WordPress also saves and checks passwords with the slashes
		$password = isset( $_POST['fanfic_password'] ) ? $_POST['fanfic_password'] : '';
		$remember = isset( $_POST['fanfic_remember'] ) ? true : false;
		$redirect_to = isset( $_POST['fanfic_redirect_to'] ) ? esc_url_raw( $_POST['fanfic_redirect_to'] ) : home_url();

		// Validate
		if ( empty( $username ) || empty( $password ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Please enter your username and password.', 'fanfiction-manager' ) );
			self::redirect_back();
		}

		// Attempt login
		$credentials = array(
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		);

		$user = wp_signon( $credentials, is_ssl() );

		if ( is_wp_error( $user ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Login failed. Please check your username and password.', 'fanfiction-manager' ) );
			self::redirect_back();
		}

		// Success - redirect
		wp_safe_redirect( wp_validate_redirect( $redirect_to, home_url() ) );
		exit;
	}

	/**
	 * Show reCAPTCHA in the registration forms when the keys are set
	 *
	 * @since 2.12.0
	 * @return void
	 */
	public static function show_register_recaptcha() {
		if ( fanfic_has_recaptcha_keys() ) {
			// The WordPress form is narrower than the normal box
			echo '<div class="fanfic-form-field">' . fanfic_get_recaptcha_field( did_action( 'login_init' ) ? 'compact' : 'normal' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Refuse a registration without a valid reCAPTCHA answer
	 *
	 * @since 2.12.0
	 * @param WP_Error $errors Registration errors.
	 * @return WP_Error
	 */
	public static function validate_register_recaptcha( $errors ) {
		if ( fanfic_has_recaptcha_keys() && ! $errors->has_errors() ) {
			$verified = fanfic_verify_recaptcha( isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( is_wp_error( $verified ) ) {
				$errors->add( $verified->get_error_code(), $verified->get_error_message() );
			}
		}

		return $errors;
	}

	/**
	 * Create a reader account with the registration of WordPress
	 *
	 * WordPress checks the data and sends the link to choose the password, so
	 * nobody can enter without access to the email address.
	 *
	 * @since 2.12.0
	 * @param string $username     Username.
	 * @param string $email        Email address.
	 * @param string $display_name Optional. Display name.
	 * @param string $bio          Optional. Bio.
	 * @return int|WP_Error User ID.
	 */
	public static function register_reader( $username, $email, $display_name = '', $bio = '' ) {
		if ( strlen( $bio ) > 3000 ) {
			return new WP_Error( 'bio_too_long', __( 'Bio must be less than 3000 characters.', 'fanfiction-manager' ) );
		}

		$user_id = register_new_user( $username, $email );
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		if ( '' !== $display_name ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => wp_slash( $display_name ),
				)
			);
		}

		if ( '' !== $bio ) {
			update_user_meta( $user_id, 'description', wp_slash( $bio ) );
		}

		$user = new WP_User( $user_id );
		$user->set_role( 'fanfiction_reader' );

		return $user_id;
	}

	/**
	 * Handle registration form submission
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_register_submission() {
		if ( ! isset( $_POST['fanfic_register_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_register_nonce'] ) || ! wp_verify_nonce( $_POST['fanfic_register_nonce'], 'fanfic_register_action' ) ) {
			return;
		}

		// Check if registration is enabled
		if ( ! get_option( 'users_can_register' ) ) {
			return;
		}

		$email_failed = false;
		add_action(
			'wp_mail_failed',
			function () use ( &$email_failed ) {
				$email_failed = true;
			}
		);

		$user_id = self::register_reader(
			isset( $_POST['fanfic_reg_username'] ) ? sanitize_text_field( wp_unslash( $_POST['fanfic_reg_username'] ) ) : '',
			isset( $_POST['fanfic_reg_email'] ) ? sanitize_text_field( wp_unslash( $_POST['fanfic_reg_email'] ) ) : '',
			isset( $_POST['fanfic_reg_display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['fanfic_reg_display_name'] ) ) : '',
			isset( $_POST['fanfic_reg_bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fanfic_reg_bio'] ) ) : ''
		);

		// Show the errors to this visitor only
		if ( is_wp_error( $user_id ) ) {
			foreach ( $user_id->get_error_messages() as $error ) {
				Fanfic_Flash_Messages::add_message( 'error', html_entity_decode( wp_strip_all_tags( $error ), ENT_QUOTES, 'UTF-8' ) );
			}
			self::redirect_back();
		}

		if ( $email_failed ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Your account was created, but the site could not send you the email to choose your password. Try "Lost your password?" on this page later, or contact the site administrator.', 'fanfiction-manager' ) );
		} else {
			Fanfic_Flash_Messages::add_message( 'success', __( 'Almost done! Open the link we sent to your email address to choose your password. If you do not see the email, look in the spam folder.', 'fanfiction-manager' ) );
		}

		$login_url = fanfic_get_login_url();
		wp_safe_redirect( $login_url ? $login_url : wp_login_url() );
		exit;
	}

	/**
	 * Handle password reset form submission
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_password_reset_submission() {
		if ( ! isset( $_POST['fanfic_password_reset_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fanfic_password_reset_nonce'] ) || ! wp_verify_nonce( $_POST['fanfic_password_reset_nonce'], 'fanfic_password_reset_action' ) ) {
			return;
		}

		// Get email
		$email = isset( $_POST['fanfic_reset_email'] ) ? sanitize_email( $_POST['fanfic_reset_email'] ) : '';

		// Validate
		if ( empty( $email ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Please enter your email address.', 'fanfiction-manager' ) );
			self::redirect_back();
		}

		if ( ! is_email( $email ) ) {
			Fanfic_Flash_Messages::add_message( 'error', __( 'Invalid email address.', 'fanfiction-manager' ) );
			self::redirect_back();
		}

		// Get user by email
		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			// For security, don't reveal if email exists or not, but still show a success message.
			Fanfic_Flash_Messages::add_message( 'success', __( 'Password reset instructions have been sent to your email address.', 'fanfiction-manager' ) );
			self::redirect_back();
		}

		// Send password reset email
		$result = retrieve_password( $user->user_login );

		if ( is_wp_error( $result ) ) {
			Fanfic_Flash_Messages::add_message( 'error', $result->get_error_message() );
			self::redirect_back();
		}

		// Success
		Fanfic_Flash_Messages::add_message( 'success', __( 'Password reset instructions have been sent to your email address.', 'fanfiction-manager' ) );
		self::redirect_back();
	}
}
