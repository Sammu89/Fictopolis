<?php
/**
 * Emails: the ones that the site could not send, and the texts of each one
 *
 * @package Fictopolis
 * @since 1.0.63
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Emails_Admin {

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_fictop_save_email', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_fictop_save_emails_on', array( __CLASS__, 'save_on' ) );
		add_action( 'wp_ajax_fictop_try_email', array( __CLASS__, 'ajax_try' ) );
	}

	/**
	 * Get who receives each email, and when.
	 *
	 * @return array<string,string> Sentences by type of email.
	 */
	private static function get_receivers() {
		return array(
			Fictop_Notifications::TYPE_NEW_COMMENT         => __( 'To the author, when someone comments', 'fictopolis' ),
			Fictop_Notifications::TYPE_COMMENT_REPLY       => __( 'To who wrote the comment', 'fictopolis' ),
			Fictop_Notifications::TYPE_NEW_CHAPTER         => __( 'To who follows the story or the author', 'fictopolis' ),
			Fictop_Notifications::TYPE_CHAPTER_UPDATE      => __( 'To who follows the chapter or the author', 'fictopolis' ),
			Fictop_Notifications::TYPE_NEW_STORY           => __( 'To who follows the author', 'fictopolis' ),
			Fictop_Notifications::TYPE_SERIES_STORY        => __( 'To who follows the series', 'fictopolis' ),
			Fictop_Notifications::TYPE_STORY_STATUS_CHANGE => __( 'To who follows the story. Example: it is now On Hiatus', 'fictopolis' ),
			Fictop_Email_Templates::TYPE_FINISHED          => __( 'To who follows the story, when it reaches the end', 'fictopolis' ),
			Fictop_Email_Templates::TYPE_ABANDONED         => __( 'To who follows the story, when it will not go on', 'fictopolis' ),
		);
	}

	/**
	 * Show the list of emails, or the form of one.
	 *
	 * @return void
	 */
	public static function render() {
		$types = Fictop_Email_Templates::get_types();
		$type  = isset( $_GET['email'] ) ? sanitize_key( wp_unslash( $_GET['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		if ( isset( $types[ $type ] ) ) {
			self::render_email( $type );
			return;
		}

		$failed = Fictop_Email_Sender::get_failed_emails();
		if ( $failed ) {
			self::render_failed( $failed );
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_save_emails_on">
			<?php wp_nonce_field( 'fictop_emails_on' ); ?>
			<div class="fictop-panel">
				<div class="fictop-panel-title">
					<h2><?php esc_html_e( 'Emails that the site sends', 'fictopolis' ); ?></h2>
					<p><?php esc_html_e( 'The site sends them by itself. Turn off the ones you do not want, and change what the others say. Each person can also refuse them in their dashboard, and the notices in the dashboard stay.', 'fictopolis' ); ?></p>
					<p>
						<button type="button" class="button-link" data-fictop-all="1"><?php esc_html_e( 'Turn all on', 'fictopolis' ); ?></button> &nbsp;
						<button type="button" class="button-link" data-fictop-all=""><?php esc_html_e( 'Turn all off', 'fictopolis' ); ?></button>
					</p>
				</div>
				<?php foreach ( self::get_receivers() as $type => $receiver ) : ?>
					<div class="fictop-option">
						<div class="fictop-option-text">
							<label for="fictop-email-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $types[ $type ] ); ?></label>
							<p><?php echo esc_html( $receiver ); ?></p>
						</div>
						<div class="fictop-option-control fictop-email-controls">
							<?php /* translators: %s: type of email, such as "New Comment" */ ?>
							<a class="button" href="<?php echo esc_url( self::get_url( $type ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Change: %s', 'fictopolis' ), $types[ $type ] ) ); ?>"><?php esc_html_e( 'Change', 'fictopolis' ); ?></a>
							<input type="checkbox" role="switch" class="fictop-switch" id="fictop-email-<?php echo esc_attr( $type ); ?>" name="fictop_on[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( Fictop_Email_Templates::is_on( $type ) ); ?>>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p><?php esc_html_e( 'The emails that people ask for always go out: a new password, or the confirmation of their address.', 'fictopolis' ); ?></p>
			<?php submit_button( __( 'Save', 'fictopolis' ) ); ?>
		</form>
		<?php
		if ( ! $failed ) {
			?>
			<p><?php esc_html_e( 'All the emails of the last 7 days went out.', 'fictopolis' ); ?></p>
			<?php
		}
		fictop_enqueue_script( 'admin/options', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Get the address of the list of emails, or of the form of one.
	 *
	 * @param string $type Type of email. Empty for the list.
	 * @return string
	 */
	private static function get_url( $type = '' ) {
		return admin_url( 'admin.php?page=fictopolis-settings&tab=emails' . ( '' === $type ? '' : '&email=' . $type ) );
	}

	/**
	 * Show the emails that failed, in common words.
	 *
	 * @param array[] $failed Emails, from Fictop_Email_Sender::get_failed_emails().
	 * @return void
	 */
	private static function render_failed( $failed ) {
		$types = Fictop_Email_Templates::get_types();
		?>
		<div class="fictop-panel fictop-panel--problem">
			<div class="fictop-panel-title">
				<?php /* translators: %s: number of emails */ ?>
				<h2><?php echo esc_html( sprintf( _n( '%s email did not go out', '%s emails did not go out', count( $failed ), 'fictopolis' ), number_format_i18n( count( $failed ) ) ) ); ?></h2>
				<p><?php esc_html_e( 'The site could not send these emails in the last 7 days. If there are many, ask the company that hosts your site if it can send emails.', 'fictopolis' ); ?></p>
			</div>
			<details class="fictop-panel-body">
				<summary><?php esc_html_e( 'See which', 'fictopolis' ); ?></summary>
				<?php foreach ( $failed as $email ) : ?>
					<?php $user = $email['user_id'] ? get_userdata( $email['user_id'] ) : false; ?>
					<div class="fictop-option">
						<div class="fictop-option-text">
							<strong><?php echo esc_html( isset( $types[ $email['notification_type'] ] ) ? $types[ $email['notification_type'] ] : $email['notification_type'] ); ?></strong>
							<p>
								<?php
								/* translators: %s: name of a person */
								echo esc_html( sprintf( __( 'To: %s', 'fictopolis' ), $user ? $user->display_name : __( 'a reader without an account', 'fictopolis' ) ) );
								?>
							</p>
						</div>
						<div class="fictop-option-control">
							<?php
							// The time is already the local time of the site.
							echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $email['timestamp'] ) );
							?>
						</div>
					</div>
				<?php endforeach; ?>
			</details>
		</div>
		<?php
	}

	/**
	 * Show the form that changes the text of an email.
	 *
	 * @param string $type Type of email.
	 * @return void
	 */
	private static function render_email( $type ) {
		$template = Fictop_Email_Templates::get_template( $type );
		$words    = Fictop_Email_Templates::get_words( $type );
		?>
		<p><a href="<?php echo esc_url( self::get_url() ); ?>"><?php esc_html_e( 'Back to the list of emails', 'fictopolis' ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-email" class="fictop-email">
			<input type="hidden" name="action" value="fictop_save_email">
			<input type="hidden" name="fictop_type" value="<?php echo esc_attr( $type ); ?>">
			<?php wp_nonce_field( 'fictop_email' ); ?>
			<div class="fictop-panel">
				<div class="fictop-panel-title">
					<h2><?php echo esc_html( Fictop_Email_Templates::get_types()[ $type ] ); ?></h2>
					<p><?php echo esc_html( self::get_receivers()[ $type ] ); ?></p>
				</div>
				<div class="fictop-panel-body">
					<h3 id="fictop-email-subject-label"><?php esc_html_e( 'Subject', 'fictopolis' ); ?></h3>
					<div id="fictop-email-subject" class="fictop-email-subject" contenteditable="true" role="textbox" aria-labelledby="fictop-email-subject-label"><?php echo self::show_words( esc_html( $template['subject'] ), $words ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- show_words() escapes the names. ?></div>
					<input type="hidden" name="fictop_subject">

					<h3><label for="fictop_email_body"><?php esc_html_e( 'Text of the email', 'fictopolis' ); ?></label></h3>
					<?php
					$body = Fictop_Email_Templates::add_colors( $template['body'] );
					wp_editor(
						user_can_richedit() ? self::show_words( $body, $words ) : $body,
						'fictop_email_body',
						array(
							'textarea_name' => 'fictop_body',
							'textarea_rows' => 24,
							'media_buttons' => false,
							'quicktags'     => false,
							'wpautop'       => false,
							'tinymce'       => array(
								'toolbar1'      => 'bold,italic,link,unlink,bullist,numlist,alignleft,aligncenter,undo,redo',
								'toolbar2'      => '',
								// Without the styles of the theme, which the emails do not have.
								'content_css'   => includes_url( 'js/tinymce/skins/wordpress/wp-content.css' ),
								'content_style' => self::get_word_style(),
							),
						)
					);
					?>
					<p>
						<?php esc_html_e( 'The colors are the ones of the site.', 'fictopolis' ); ?>
						<a href="<?php echo esc_url( Fictop_Customizer::get_url( 'colors' ) ); ?>"><?php esc_html_e( 'Change them in Appearance', 'fictopolis' ); ?></a>
					</p>

					<h3><?php esc_html_e( 'Words that fill themselves in', 'fictopolis' ); ?></h3>
					<p><?php esc_html_e( 'Tap one to put it in the text, where the cursor is. Example: "Story title" becomes "My story".', 'fictopolis' ); ?></p>
					<p class="fictop-email-words">
						<?php foreach ( $words as $word => $name ) : ?>
							<button type="button" class="button" data-fictop-insert="<?php echo esc_attr( $word ); ?>"><?php echo esc_html( $name ); ?></button>
						<?php endforeach; ?>
					</p>
				</div>
			</div>
			<p class="fictop-email-buttons">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'fictopolis' ); ?></button>
				<button type="button" class="button" data-fictop-try="see"><?php esc_html_e( 'See how it looks', 'fictopolis' ); ?></button>
				<button type="button" class="button" data-fictop-try="send"><?php esc_html_e( 'Send me a test', 'fictopolis' ); ?></button>
				<button type="submit" class="button fictop-button-danger" name="fictop_reset" value="1"><?php esc_html_e( 'Go back to the original text', 'fictopolis' ); ?></button>
			</p>
			<p id="fictop-email-status" role="status"></p>
			<div id="fictop-email-preview" class="fictop-panel" hidden>
				<div class="fictop-panel-title">
					<h2><?php esc_html_e( 'How it looks', 'fictopolis' ); ?></h2>
					<p></p>
				</div>
				<iframe sandbox title="<?php esc_attr_e( 'How it looks', 'fictopolis' ); ?>"></iframe>
			</div>
		</form>
		<?php
		fictop_enqueue_script( 'admin/emails', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Get the look of the words that fill themselves in, for the editor.
	 *
	 * @return string
	 */
	private static function get_word_style() {
		return '.fictop-word{padding:1px 8px;border-radius:10px;background:#e0effb;color:#0a4b78;}';
	}

	/**
	 * Show the common names in the place of the variables of a text. The ones inside the tags stay.
	 *
	 * @param string               $html  Text.
	 * @param array<string,string> $words Names by variable.
	 * @return string
	 */
	private static function show_words( $html, $words ) {
		$parts = wp_html_split( $html );
		foreach ( $parts as $index => $part ) {
			if ( 0 === strpos( $part, '<' ) ) {
				continue;
			}
			foreach ( $words as $word => $name ) {
				$part = str_replace( '{{' . $word . '}}', '<span class="fictop-word" contenteditable="false" data-fictop-word="' . esc_attr( $word ) . '">' . esc_html( $name ) . '</span>', $part );
			}
			$parts[ $index ] = $part;
		}

		return implode( '', $parts );
	}

	/**
	 * Get the template of the form.
	 *
	 * @return array{subject:string,body:string}
	 */
	private static function get_submitted_template() {
		$subject = isset( $_POST['fictop_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_subject'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by who calls it.
		$body    = isset( $_POST['fictop_body'] ) ? wp_kses_post( wp_unslash( $_POST['fictop_body'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by who calls it.

		return array(
			'subject' => $subject,
			'body'    => Fictop_Email_Templates::remove_colors( preg_replace( '/<span[^>]*\bdata-fictop-word="(\w+)"[^>]*>.*?<\/span>/s', '{{$1}}', $body ) ),
		);
	}

	/**
	 * Get the type of email of the form.
	 *
	 * @return string Type, or an empty string.
	 */
	private static function get_submitted_type() {
		$type = isset( $_POST['fictop_type'] ) ? sanitize_key( wp_unslash( $_POST['fictop_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by who calls it.

		return isset( Fictop_Email_Templates::get_types()[ $type ] ) ? $type : '';
	}

	/**
	 * Save the text of an email, or go back to the original one.
	 *
	 * @return void
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_email' );

		$type = self::get_submitted_type();
		if ( '' === $type ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		if ( empty( $_POST['fictop_reset'] ) ) {
			$template = self::get_submitted_template();
			Fictop_Email_Templates::save_template( $type, $template['subject'], $template['body'] );
		} else {
			Fictop_Email_Templates::reset_to_defaults( $type );
		}

		wp_safe_redirect( self::get_url( $type ) . '&updated=true' );
		exit;
	}

	/**
	 * Save which emails the site sends.
	 *
	 * @return void
	 */
	public static function save_on() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_emails_on' );

		$on = isset( $_POST['fictop_on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['fictop_on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_key() cleans each one.
		update_option( Fictop_Email_Templates::OFF_OPTION, array_values( array_diff( array_keys( Fictop_Email_Templates::get_types() ), $on ) ) );

		wp_safe_redirect( self::get_url() . '&updated=true' );
		exit;
	}

	/**
	 * Show the email of the form with made-up information, or send it to the person who asks.
	 *
	 * @return void
	 */
	public static function ajax_try() {
		check_ajax_referer( 'fictop_email' );
		$type = self::get_submitted_type();
		if ( ! current_user_can( 'manage_fictopolis_settings' ) || '' === $type ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'fictopolis' ) ) );
		}

		$user     = wp_get_current_user();
		$rendered = Fictop_Email_Templates::render_template(
			$type,
			array(
				'user_name'     => $user->display_name,
				'author_name'   => __( 'Author Name', 'fictopolis' ),
				'story_title'   => __( 'Sample Story Title', 'fictopolis' ),
				'story_url'     => home_url( '/' ),
				'story_status'  => __( 'Finished', 'fictopolis' ),
				'chapter_title' => __( 'Chapter 5: The Adventure Begins', 'fictopolis' ),
				'chapter_url'   => home_url( '/' ),
				'series_title'  => __( 'Sample Series Title', 'fictopolis' ),
				'series_url'    => home_url( '/' ),
				'comment_text'  => __( 'This is a great chapter! I cannot wait to see what happens next.', 'fictopolis' ),
			),
			self::get_submitted_template()
		);

		if ( empty( $_POST['fictop_send'] ) ) {
			wp_send_json_success( $rendered );
		}

		/* translators: %s: subject of an email */
		$subject = sprintf( __( 'Test: %s', 'fictopolis' ), $rendered['subject'] );
		if ( Fictop_Email_Sender::send_email( $user->user_email, $subject, $rendered['body'] ) ) {
			/* translators: %s: email address */
			wp_send_json_success( array( 'message' => sprintf( __( 'The test was sent to %s.', 'fictopolis' ), $user->user_email ) ) );
		}
		wp_send_json_error( array( 'message' => __( 'The test did not go out. Ask the company that hosts your site if it can send emails.', 'fictopolis' ) ) );
	}
}
