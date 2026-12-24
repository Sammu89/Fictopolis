<?php
/**
 * Forms Shortcodes Class
 *
 * Handles all form-related shortcodes (login, register, password reset, ratings).
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_Forms
 *
 * Form display and handling shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Forms {

	/**
	 * Register forms shortcodes
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fictop-login-form', array( __CLASS__, 'login_form' ) );
		add_shortcode( 'fictop-register-form', array( __CLASS__, 'register_form' ) );
		add_shortcode( 'fictop-password-reset-form', array( __CLASS__, 'password_reset_form' ) );
		add_shortcode( 'story-rating-form', array( __CLASS__, 'story_rating_form' ) );
		add_shortcode( 'chapter-rating-form', array( __CLASS__, 'chapter_rating_form' ) );

		// Register form submission handlers. This method already runs on init at the
		// default priority, so the handlers need a later one to be called at all.
		add_action( 'init', array( __CLASS__, 'handle_login_submission' ), 20 );
		add_action( 'init', array( __CLASS__, 'handle_register_submission' ), 20 );
		add_action( 'init', array( __CLASS__, 'handle_password_reset_submission' ), 20 );
		add_action( 'init', array( __CLASS__, 'handle_new_password_submission' ), 20 );

		// These hooks belong to WordPress, so its own registration form gets reCAPTCHA too.
		add_action( 'register_form', array( __CLASS__, 'show_register_recaptcha' ) );
		add_filter( 'registration_errors', array( __CLASS__, 'validate_register_recaptcha' ) );
	}

	/**
	 * Login form shortcode
	 *
	 * [fictop-login-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Login form HTML.
	 */
	public static function login_form( $atts ) {
		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fictop-info-box fictop-info">' .
				esc_html__( 'You are already logged in.', 'fictopolis' ) .
				'</div>';
		}

		$atts = Fictop_Shortcodes::sanitize_atts(
			$atts,
			array(
				'redirect' => '',
			),
			'fictop-login-form'
		);

		// The page that sent the visitor here comes first.
		$redirect_to = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $redirect_to ) {
			$redirect_to = ! empty( $atts['redirect'] ) ? $atts['redirect'] : Fictop_Account_Pages::get_start_url();
		}

		ob_start();
		?>
		<div class="fictop-login-form-wrapper">
			<div class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
				<?php Fictop_Flash_Messages::render_messages(); ?>
			</div>
			<form class="fictop-login-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fictop_login_action', 'fictop_login_nonce' ); ?>

				<div class="fictop-form-field">
					<label for="fictop_username">
						<?php esc_html_e( 'Username or Email', 'fictopolis' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fictopolis' ); ?>">*</span>
					</label>
					<input
						type="text"
						name="fictop_username"
						id="fictop_username"
						class="fictop-input"
						required
						aria-required="true"
						autocomplete="username"
						value="<?php echo isset( $_POST['fictop_username'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_username'] ) ) ) : ''; ?>"
					/>
				</div>

				<div class="fictop-form-field">
					<label for="fictop_password">
						<?php esc_html_e( 'Password', 'fictopolis' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fictopolis' ); ?>">*</span>
					</label>
					<input
						type="password"
						name="fictop_password"
						id="fictop_password"
						class="fictop-input"
						required
						aria-required="true"
						autocomplete="current-password"
					/>
				</div>

				<div class="fictop-form-field fictop-checkbox-field">
					<label>
						<input
							type="checkbox"
							name="fictop_remember"
							id="fictop_remember"
							value="1"
						/>
						<?php esc_html_e( 'Remember Me', 'fictopolis' ); ?>
					</label>
				</div>

				<input type="hidden" name="fictop_redirect_to" value="<?php echo esc_url( $redirect_to ); ?>" />
				<input type="hidden" name="fictop_login_submit" value="1" />

				<div class="fictop-form-actions">
					<button type="submit" class="fictop-button">
						<?php esc_html_e( 'Log In', 'fictopolis' ); ?>
					</button>
				</div>
			</form>
			<p class="fictop-form-links">
				<a href="<?php echo esc_url( fictop_get_password_reset_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'fictopolis' ); ?></a>
				<?php if ( get_option( 'users_can_register' ) ) : ?>
					<a href="<?php echo esc_url( fictop_get_register_url() ); ?>"><?php esc_html_e( 'Create account', 'fictopolis' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Registration form shortcode
	 *
	 * [fictop-register-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Registration form HTML.
	 */
	public static function register_form( $atts ) {
		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fictop-info-box fictop-info">' .
				esc_html__( 'You are already registered and logged in.', 'fictopolis' ) .
				'</div>';
		}

		// Check if registration is enabled
		if ( ! get_option( 'users_can_register' ) ) {
			return Fictop_System_Pages::get_message_html(
				'private',
				'',
				__( 'User registration is currently disabled.', 'fictopolis' ),
				'<div class="fictop-buttons"><a href="' . esc_url( fictop_get_story_archive_url() ) . '" class="fictop-button">' . esc_html__( 'Back to Stories', 'fictopolis' ) . '</a><a href="' . esc_url( fictop_get_login_url() ) . '" class="fictop-button secondary">' . esc_html__( 'Log In', 'fictopolis' ) . '</a></div>'
			);
		}

		ob_start();
		?>
		<div class="fictop-register-form-wrapper">
			<div class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
				<?php Fictop_Flash_Messages::render_messages(); ?>
			</div>

			<form class="fictop-register-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fictop_register_action', 'fictop_register_nonce' ); ?>

				<div class="fictop-form-field">
					<label for="fictop_reg_username">
						<?php esc_html_e( 'Username', 'fictopolis' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fictopolis' ); ?>">*</span>
					</label>
					<input
						type="text"
						name="fictop_reg_username"
						id="fictop_reg_username"
						class="fictop-input"
						required
						aria-required="true"
						autocomplete="username"
						value="<?php echo isset( $_POST['fictop_reg_username'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_reg_username'] ) ) ) : ''; ?>"
					/>
					<p class="fictop-field-description"><?php esc_html_e( 'Username cannot be changed later.', 'fictopolis' ); ?></p>
				</div>

				<div class="fictop-form-field">
					<label for="fictop_reg_email">
						<?php esc_html_e( 'Email', 'fictopolis' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fictopolis' ); ?>">*</span>
					</label>
					<input
						type="email"
						name="fictop_reg_email"
						id="fictop_reg_email"
						class="fictop-input"
						required
						aria-required="true"
						autocomplete="email"
						value="<?php echo isset( $_POST['fictop_reg_email'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_reg_email'] ) ) ) : ''; ?>"
					/>
					<p class="fictop-field-description"><?php esc_html_e( 'We will send a link to this address so that you can choose your password.', 'fictopolis' ); ?></p>
				</div>

				<div class="fictop-form-field">
					<label for="fictop_reg_display_name">
						<?php esc_html_e( 'Display Name', 'fictopolis' ); ?>
					</label>
					<input
						type="text"
						name="fictop_reg_display_name"
						id="fictop_reg_display_name"
						class="fictop-input"
						autocomplete="name"
						value="<?php echo isset( $_POST['fictop_reg_display_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_reg_display_name'] ) ) ) : ''; ?>"
					/>
					<p class="fictop-field-description"><?php esc_html_e( 'If left empty, your username will be used.', 'fictopolis' ); ?></p>
				</div>

				<div class="fictop-form-field">
					<label for="fictop_reg_bio">
						<?php esc_html_e( 'Bio (Optional)', 'fictopolis' ); ?>
					</label>
					<textarea
						name="fictop_reg_bio"
						id="fictop_reg_bio"
						class="fictop-textarea"
						rows="4"
						maxlength="3000"
					><?php echo isset( $_POST['fictop_reg_bio'] ) ? esc_textarea( sanitize_textarea_field( wp_unslash( $_POST['fictop_reg_bio'] ) ) ) : ''; ?></textarea>
					<p class="fictop-field-description"><?php esc_html_e( 'Plain text only, max 3000 characters.', 'fictopolis' ); ?></p>
				</div>

				<?php
				/** This action is documented in wp-login.php */
				do_action( 'register_form' );
				?>

				<input type="hidden" name="fictop_register_submit" value="1" />

				<div class="fictop-form-actions">
					<button type="submit" class="fictop-button">
						<?php esc_html_e( 'Register', 'fictopolis' ); ?>
					</button>
				</div>
			</form>
			<p class="fictop-form-links">
				<a href="<?php echo esc_url( fictop_get_login_url() ); ?>"><?php esc_html_e( 'Already have an account? Log in', 'fictopolis' ); ?></a>
			</p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Password reset form shortcode
	 *
	 * [fictop-password-reset-form]
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string Password reset form HTML.
	 */
	public static function password_reset_form( $atts ) {
		// The visitor opened the link of the email
		if ( Fictop_Account_Pages::get_password_user() instanceof WP_User ) {
			return self::new_password_form();
		}

		// If user is already logged in, show message
		if ( is_user_logged_in() ) {
			return '<div class="fictop-info-box fictop-info">' .
				esc_html__( 'You are already logged in. If you need to change your password, please use your profile settings.', 'fictopolis' ) .
				'</div>';
		}

		ob_start();
		?>
		<div class="fictop-password-reset-form-wrapper">
			<div class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
				<?php Fictop_Flash_Messages::render_messages(); ?>
			</div>
			<form class="fictop-password-reset-form" method="post" action="" novalidate>
				<?php wp_nonce_field( 'fictop_password_reset_action', 'fictop_password_reset_nonce' ); ?>

				<div class="fictop-form-field">
					<label for="fictop_reset_email">
						<?php esc_html_e( 'Email Address', 'fictopolis' ); ?>
						<span class="required" aria-label="<?php esc_attr_e( 'required', 'fictopolis' ); ?>">*</span>
					</label>
					<input
						type="email"
						name="fictop_reset_email"
						id="fictop_reset_email"
						class="fictop-input"
						required
						aria-required="true"
						autocomplete="email"
						value="<?php echo isset( $_POST['fictop_reset_email'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_reset_email'] ) ) ) : ''; ?>"
					/>
					<p class="fictop-field-description"><?php esc_html_e( 'Enter your email address and we will send you instructions to reset your password.', 'fictopolis' ); ?></p>
				</div>

				<input type="hidden" name="fictop_password_reset_submit" value="1" />

				<div class="fictop-form-actions">
					<button type="submit" class="fictop-button">
						<?php esc_html_e( 'Reset Password', 'fictopolis' ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Form to choose a password, for who opened the link of the email
	 *
	 * @since 1.0.49
	 * @return string Form HTML.
	 */
	private static function new_password_form() {
		ob_start();
		?>
		<div class="fictop-password-reset-form-wrapper">
			<div class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
				<?php Fictop_Flash_Messages::render_messages(); ?>
			</div>
			<form class="fictop-new-password-form" method="post" action="">
				<?php wp_nonce_field( 'fictop_new_password_action', 'fictop_new_password_nonce' ); ?>
				<p><?php esc_html_e( 'Choose the password of your account.', 'fictopolis' ); ?></p>
				<?php Fictop_Account_Pages::render_password_fields( true ); ?>
				<input type="hidden" name="fictop_new_password_submit" value="1" />
				<div class="fictop-form-actions">
					<button type="submit" class="fictop-button">
						<?php esc_html_e( 'Save Password', 'fictopolis' ); ?>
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
		$story_id = Fictop_Shortcodes::get_current_story_id();

		if ( ! $story_id ) {
			return '';
		}

		// Get story rating data from unified interactions system.
		$rating_data = Fictop_Interactions::get_story_rating( $story_id );

		if ( ! $rating_data || $rating_data->total_votes === 0 ) {
			return '';
		}

		$avg_rating = $rating_data->average_rating;
		$total_ratings = $rating_data->total_votes;

		ob_start();
		?>
		<div class="fictop-story-rating" aria-label="<?php esc_attr_e( 'Story rating', 'fictopolis' ); ?>" data-avg="<?php echo esc_attr( $avg_rating ); ?>" data-count="<?php echo esc_attr( $total_ratings ); ?>">
			<?php echo Fictop_Interactions::get_stars_html( $avg_rating, false, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="fictop-rating-info">
				<span class="fictop-rating-average"><?php echo esc_html( number_format_i18n( $avg_rating, 1 ) ); ?></span>
				<span class="fictop-rating-count">
					<?php
					printf(
						/* translators: %s: number of ratings */
						esc_html( _n( '(%s rating)', '(%s ratings)', $total_ratings, 'fictopolis' ) ),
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
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		$chapter = get_post( $chapter_id );
		$story_id = $chapter ? absint( $chapter->post_parent ) : 0;
		$rating_stats = Fictop_Interactions::get_chapter_stats( $chapter_id );
		$avg_rating = isset( $rating_stats['rating_avg'] ) ? floatval( $rating_stats['rating_avg'] ) : 0.0;
		$total_ratings = isset( $rating_stats['rating_count'] ) ? absint( $rating_stats['rating_count'] ) : 0;

		ob_start();
		?>
		<div class="fictop-rating-widget" data-story-id="<?php echo esc_attr( $story_id ); ?>" data-chapter-id="<?php echo esc_attr( $chapter_id ); ?>" data-avg="<?php echo esc_attr( $avg_rating ); ?>" data-count="<?php echo esc_attr( $total_ratings ); ?>">
			<?php echo Fictop_Interactions::get_stars_html( $avg_rating, true, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="fictop-rating-info">
				<span class="fictop-rating-average"><?php echo esc_html( number_format_i18n( $avg_rating, 1 ) ); ?></span>
				<span class="fictop-rating-count">
					<?php
					if ( $total_ratings === 0 ) {
						esc_html_e( '(No ratings yet)', 'fictopolis' );
					} else {
						printf(
							/* translators: %s: number of ratings */
							esc_html( _n( '(%s rating)', '(%s ratings)', $total_ratings, 'fictopolis' ) ),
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
		if ( ! isset( $_POST['fictop_login_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_login_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fictop_login_nonce'] ), 'fictop_login_action' ) ) {
			return;
		}

		// Get form data
		$username = isset( $_POST['fictop_username'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_username'] ) ) : '';
		// Not unslashed, because WordPress also saves and checks passwords with the slashes
		$password = isset( $_POST['fictop_password'] ) ? $_POST['fictop_password'] : '';
		$remember = isset( $_POST['fictop_remember'] ) ? true : false;
		$redirect_to = isset( $_POST['fictop_redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['fictop_redirect_to'] ) ) : home_url();

		// Validate
		if ( empty( $username ) || empty( $password ) ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'Please enter your username and password.', 'fictopolis' ) );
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
			Fictop_Flash_Messages::add_message( 'error', __( 'Login failed. Please check your username and password.', 'fictopolis' ) );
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
		if ( fictop_has_recaptcha_keys() ) {
			// The WordPress form is narrower than the normal box
			echo '<div class="fictop-form-field">' . fictop_get_recaptcha_field( did_action( 'login_init' ) ? 'compact' : 'normal' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
		if ( fictop_has_recaptcha_keys() && ! $errors->has_errors() ) {
			$verified = fictop_verify_recaptcha( isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( wp_unslash( $_POST['g-recaptcha-response'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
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
			return new WP_Error( 'bio_too_long', __( 'Bio must be less than 3000 characters.', 'fictopolis' ) );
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
		$user->set_role( 'fictopolis_reader' );

		return $user_id;
	}

	/**
	 * Handle registration form submission
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_register_submission() {
		if ( ! isset( $_POST['fictop_register_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_register_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fictop_register_nonce'] ), 'fictop_register_action' ) ) {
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
			isset( $_POST['fictop_reg_username'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_reg_username'] ) ) : '',
			isset( $_POST['fictop_reg_email'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_reg_email'] ) ) : '',
			isset( $_POST['fictop_reg_display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_reg_display_name'] ) ) : '',
			isset( $_POST['fictop_reg_bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fictop_reg_bio'] ) ) : ''
		);

		// Show the errors to this visitor only
		if ( is_wp_error( $user_id ) ) {
			foreach ( $user_id->get_error_messages() as $error ) {
				Fictop_Flash_Messages::add_message( 'error', html_entity_decode( wp_strip_all_tags( $error ), ENT_QUOTES, 'UTF-8' ) );
			}
			self::redirect_back();
		}

		if ( $email_failed ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'Your account was created, but the site could not send you the email to choose your password. Try "Lost your password?" on this page later, or contact the site administrator.', 'fictopolis' ) );
		} else {
			Fictop_Flash_Messages::add_message( 'success', __( 'Almost done! Open the link we sent to your email address to choose your password. If you do not see the email, look in the spam folder.', 'fictopolis' ) );
		}

		$login_url = fictop_get_login_url();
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
		if ( ! isset( $_POST['fictop_password_reset_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_password_reset_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fictop_password_reset_nonce'] ), 'fictop_password_reset_action' ) ) {
			return;
		}

		// Get email
		$email = isset( $_POST['fictop_reset_email'] ) ? sanitize_email( wp_unslash( $_POST['fictop_reset_email'] ) ) : '';

		// Validate
		if ( empty( $email ) ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'Please enter your email address.', 'fictopolis' ) );
			self::redirect_back();
		}

		if ( ! is_email( $email ) ) {
			Fictop_Flash_Messages::add_message( 'error', __( 'Invalid email address.', 'fictopolis' ) );
			self::redirect_back();
		}

		// Get user by email
		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			// For security, don't reveal if email exists or not, but still show a success message.
			Fictop_Flash_Messages::add_message( 'success', __( 'Password reset instructions have been sent to your email address.', 'fictopolis' ) );
			self::redirect_back();
		}

		// Send password reset email
		$result = retrieve_password( $user->user_login );

		if ( is_wp_error( $result ) ) {
			Fictop_Flash_Messages::add_message( 'error', $result->get_error_message() );
			self::redirect_back();
		}

		// Success
		Fictop_Flash_Messages::add_message( 'success', __( 'Password reset instructions have been sent to your email address.', 'fictopolis' ) );
		self::redirect_back();
	}

	/**
	 * Save the password chosen with the link of the email
	 *
	 * @since 1.0.49
	 * @return void
	 */
	public static function handle_new_password_submission() {
		if ( ! isset( $_POST['fictop_new_password_submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['fictop_new_password_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['fictop_new_password_nonce'] ), 'fictop_new_password_action' ) ) {
			return;
		}

		$user = Fictop_Account_Pages::get_password_user();
		if ( ! $user instanceof WP_User ) {
			Fictop_Account_Pages::set_password_cookie( '' );
			Fictop_Flash_Messages::add_message( 'error', __( 'This link is no longer valid. Ask for a new one here.', 'fictopolis' ) );
			self::redirect_back();
		}

		// Not unslashed, because WordPress also saves and checks passwords with the slashes
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput
		$password = isset( $_POST['fictop_new_password'] ) ? (string) $_POST['fictop_new_password'] : '';
		$repeated = isset( $_POST['fictop_new_password_repeat'] ) ? (string) $_POST['fictop_new_password_repeat'] : '';
		// phpcs:enable

		$errors  = new WP_Error();
		$message = Fictop_Account_Pages::get_password_error( $password, $repeated );
		if ( '' !== $message ) {
			$errors->add( 'fictop_password', $message );
		}

		/** This action is documented in wp-login.php */
		do_action( 'validate_password_reset', $errors, $user );

		if ( $errors->has_errors() ) {
			foreach ( $errors->get_error_messages() as $error ) {
				Fictop_Flash_Messages::add_message( 'error', html_entity_decode( wp_strip_all_tags( $error ), ENT_QUOTES, 'UTF-8' ) );
			}
			self::redirect_back();
		}

		reset_password( $user, $password );
		Fictop_Account_Pages::set_password_cookie( '' );
		Fictop_Flash_Messages::add_message( 'success', __( 'Your password was saved. You can log in now.', 'fictopolis' ) );
		wp_safe_redirect( wp_login_url() );
		exit;
	}
}
