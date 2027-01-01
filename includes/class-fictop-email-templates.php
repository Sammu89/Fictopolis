<?php
/**
 * Email Templates System Class
 *
 * Handles email template management with variable substitution.
 *
 * @package Fictopolis
 * @subpackage Notifications
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Email_Templates
 *
 * Manages email templates for notifications.
 *
 * @since 1.0.0
 */
class Fictop_Email_Templates {

	/**
	 * Option name for storing email templates
	 */
	const OPTION_NAME = 'fictop_email_templates';

	/**
	 * Marks that stand for the colors of the site in a template, so that the emails follow them.
	 */
	const COLOR_MARKS = array( 'fictop-color-link', 'fictop-color-text', 'fictop-color' );

	/**
	 * Option with the types of email that the site does not send. New types are sent.
	 */
	const OFF_OPTION = 'fictop_emails_off';

	/**
	 * Emails of a story that is finished or abandoned. The other changes of status share one email.
	 */
	const TYPE_FINISHED  = 'story_finished';
	const TYPE_ABANDONED = 'story_abandoned';

	/**
	 * Get the editable email types
	 *
	 * @since 2.7.0
	 * @return array<string,string> Labels by type of email.
	 */
	public static function get_types() {
		$types = array_intersect_key(
			Fictop_Notifications::get_notification_types(),
			array_flip(
				array(
					Fictop_Notifications::TYPE_NEW_COMMENT,
					Fictop_Notifications::TYPE_COMMENT_REPLY,
					Fictop_Notifications::TYPE_NEW_STORY,
					Fictop_Notifications::TYPE_NEW_CHAPTER,
					Fictop_Notifications::TYPE_CHAPTER_UPDATE,
					Fictop_Notifications::TYPE_STORY_STATUS_CHANGE,
					Fictop_Notifications::TYPE_SERIES_STORY,
				)
			)
		);

		return $types + array(
			self::TYPE_FINISHED  => __( 'Story Finished', 'fictopolis' ),
			self::TYPE_ABANDONED => __( 'Story Abandoned', 'fictopolis' ),
		);
	}

	/**
	 * Whether the site sends a type of email
	 *
	 * @param string $type Type of email.
	 * @return bool
	 */
	public static function is_on( $type ) {
		return ! in_array( $type, (array) get_option( self::OFF_OPTION, array() ), true );
	}

	/**
	 * Clean the list of emails that the site does not send
	 *
	 * @param mixed $types Types of email.
	 * @return string[]
	 */
	public static function sanitize_off( $types ) {
		return array_values( array_intersect( array_keys( self::get_types() ), is_array( $types ) ? $types : array() ) );
	}

	/**
	 * Get the email for the status that a story has now
	 *
	 * @param int $story_id Story.
	 * @return string Type of email.
	 */
	public static function get_status_type( $story_id ) {
		if ( has_term( 'finished', 'fictopolis_status', $story_id ) ) {
			return self::TYPE_FINISHED;
		}

		return has_term( 'abandoned', 'fictopolis_status', $story_id ) ? self::TYPE_ABANDONED : Fictop_Notifications::TYPE_STORY_STATUS_CHANGE;
	}

	/**
	 * Get email template for notification type
	 *
	 * @since 1.0.0
	 * @param string $type Template type.
	 * @return array Template array with 'subject' and 'body' keys.
	 */
	public static function get_template( $type ) {
		$templates = get_option( self::OPTION_NAME, array() );

		if ( isset( $templates[ $type ] ) ) {
			return $templates[ $type ];
		}

		// Return default if not found
		return self::get_default_template( $type );
	}

	/**
	 * Save email template
	 *
	 * @since 1.0.0
	 * @param string $type         Template type.
	 * @param string $subject      Email subject line.
	 * @param string $template_html Email HTML body.
	 * @return bool True on success, false on failure.
	 */
	public static function save_template( $type, $subject, $template_html ) {
		$templates = get_option( self::OPTION_NAME, array() );

		$templates[ $type ] = array(
			'subject' => sanitize_text_field( $subject ),
			'body'    => wp_kses_post( $template_html ),
		);

		return update_option( self::OPTION_NAME, $templates );
	}

	/**
	 * Get default email template
	 *
	 * @since 1.0.0
	 * @param string $type Template type.
	 * @return array Default template array with 'subject' and 'body' keys.
	 */
	public static function get_default_template( $type ) {
		$defaults = array(
			Fictop_Notifications::TYPE_NEW_COMMENT         => array(
				'subject' => __( 'New comment on "{{story_title}}"', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'New Comment', 'fictopolis' ),
					__( '{{author_name}} left a new comment on your story:', 'fictopolis' ),
					true
				),
			),
			Fictop_Notifications::TYPE_COMMENT_REPLY       => array(
				'subject' => __( '{{author_name}} replied to your comment on "{{story_title}}"', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'New Reply', 'fictopolis' ),
					__( '{{author_name}} replied to your comment on:', 'fictopolis' ),
					true
				),
			),
			Fictop_Notifications::TYPE_NEW_CHAPTER         => array(
				'subject' => __( 'New chapter in "{{story_title}}": {{chapter_title}}', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'New Chapter Published', 'fictopolis' ),
					__( '{{author_name}} just published {{chapter_title}} in:', 'fictopolis' )
				),
			),
			Fictop_Notifications::TYPE_CHAPTER_UPDATE      => array(
				'subject' => __( 'Updated chapter in "{{story_title}}": {{chapter_title}}', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'Chapter Updated', 'fictopolis' ),
					__( '{{author_name}} updated {{chapter_title}} in:', 'fictopolis' )
				),
			),
			Fictop_Notifications::TYPE_STORY_STATUS_CHANGE => array(
				'subject' => __( '"{{story_title}}" is now {{story_status}}', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'Story Status Changed', 'fictopolis' ),
					__( 'A story you follow by {{author_name}} is now {{story_status}}:', 'fictopolis' )
				),
			),
			self::TYPE_FINISHED                            => array(
				'subject' => __( '"{{story_title}}" is finished', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'Story Finished', 'fictopolis' ),
					__( '{{author_name}} finished a story you follow. You can now read it to the end:', 'fictopolis' )
				),
			),
			self::TYPE_ABANDONED                           => array(
				'subject' => __( '"{{story_title}}" was abandoned', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'Story Abandoned', 'fictopolis' ),
					__( 'A story you follow by {{author_name}} was abandoned, and may not have more chapters. You can still read what is published:', 'fictopolis' )
				),
			),
			Fictop_Notifications::TYPE_NEW_STORY           => array(
				'subject' => __( 'New story: "{{story_title}}" by {{author_name}}', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'New Story Published', 'fictopolis' ),
					__( '{{author_name}} just published a new story:', 'fictopolis' )
				),
			),
			Fictop_Notifications::TYPE_SERIES_STORY        => array(
				'subject' => __( 'New story in the series "{{series_title}}": {{story_title}}', 'fictopolis' ),
				'body'    => self::get_default_template_body(
					__( 'New Story in a Series', 'fictopolis' ),
					__( 'The series {{series_title}} has a new story by {{author_name}}:', 'fictopolis' )
				),
			),
		);

		return isset( $defaults[ $type ] ) ? $defaults[ $type ] : array(
			'subject' => '',
			'body'    => '',
		);
	}

	/**
	 * Render email template with variable substitution
	 *
	 * @since 1.0.0
	 * @param string $type      Template type.
	 * @param array  $variables Associative array of variables to substitute.
	 * @param array  $template  Template to use instead of the saved one, with 'subject' and 'body' keys.
	 * @return array Rendered template with 'subject' and 'body' keys.
	 */
	public static function render_template( $type, $variables = array(), $template = null ) {
		$template = $template ? $template : self::get_template( $type );

		// Default variables
		$defaults = array(
			'site_name'     => get_bloginfo( 'name' ),
			'site_url'      => home_url(),
			'user_name'     => '',
			'author_name'   => '',
			'story_title'   => '',
			'story_url'     => '',
			'chapter_title' => '',
			'chapter_url'   => '',
			'story_status'  => '',
			'series_title'  => '',
			'series_url'    => '',
			'comment_text'  => '',
			'settings_url'  => fictop_get_dashboard_url( 'account' ) . '#notification-settings',
		);

		$variables = array_merge( $defaults, $variables );

		// Replace variables in subject
		$subject = $template['subject'];
		foreach ( $variables as $key => $value ) {
			$subject = str_replace( '{{' . $key . '}}', $value, $subject );
		}

		// Replace variables in body
		$body = $template['body'];
		foreach ( $variables as $key => $value ) {
			$value = '_url' === substr( $key, -4 ) ? esc_url( $value ) : esc_html( $value );
			$body  = str_replace( '{{' . $key . '}}', $value, $body );
		}

		return array(
			'subject' => $subject,
			'body'    => self::add_colors( $body ),
		);
	}

	/**
	 * Get the colors of the site, for a white background.
	 *
	 * @since 1.0.66
	 * @return array<string,string> Colors by mark.
	 */
	private static function get_colors() {
		$color = Fictop_Appearance::get()['color'];

		return array_combine(
			self::COLOR_MARKS,
			array( Fictop_Appearance::darken_until_readable( $color, '#ffffff' ), Fictop_Appearance::get_text_on( $color ), $color )
		);
	}

	/**
	 * Put the colors of the site in a template.
	 *
	 * @since 1.0.66
	 * @param string $body Template.
	 * @return string
	 */
	public static function add_colors( $body ) {
		return strtr( $body, self::get_colors() );
	}

	/**
	 * Put the marks back in the place of the colors of the site.
	 *
	 * The same color can have two marks, so the property tells which one it is.
	 *
	 * @since 1.0.66
	 * @param string $body Template with colors.
	 * @return string
	 */
	public static function remove_colors( $body ) {
		$colors = self::get_colors();
		foreach ( array(
			'fictop-color-link' => '(?<![\w-])color:\s*',
			'fictop-color-text' => '(?<![\w-])color:\s*',
			'fictop-color'      => '(?:background|background-color):[^;"]*',
		) as $mark => $property ) {
			$body = preg_replace( '/(' . $property . ')' . $colors[ $mark ] . '\b/i', '$1' . $mark, $body );
		}

		return $body;
	}

	/**
	 * Get the words that fill themselves in, with common names
	 *
	 * The addresses are not here, because the links and the button of the email already have them.
	 *
	 * @since 1.0.66
	 * @param string $type Template type.
	 * @return array<string,string> Names by variable.
	 */
	public static function get_words( $type ) {
		$has_comment = in_array( $type, array( Fictop_Notifications::TYPE_NEW_COMMENT, Fictop_Notifications::TYPE_COMMENT_REPLY ), true );
		$words       = array(
			'user_name'   => __( 'Name of who receives it', 'fictopolis' ),
			'author_name' => $has_comment ? __( 'Name of who commented', 'fictopolis' ) : __( 'Name of the author', 'fictopolis' ),
			'story_title' => __( 'Story title', 'fictopolis' ),
		);
		if ( $has_comment || in_array( $type, array( Fictop_Notifications::TYPE_NEW_CHAPTER, Fictop_Notifications::TYPE_CHAPTER_UPDATE ), true ) ) {
			$words['chapter_title'] = __( 'Chapter title', 'fictopolis' );
		}
		if ( $has_comment ) {
			$words['comment_text'] = __( 'Comment text', 'fictopolis' );
		}
		if ( Fictop_Notifications::TYPE_STORY_STATUS_CHANGE === $type ) {
			$words['story_status'] = __( 'New status', 'fictopolis' );
		}
		if ( Fictop_Notifications::TYPE_SERIES_STORY === $type ) {
			$words['series_title'] = __( 'Series title', 'fictopolis' );
		}
		$words['site_name'] = __( 'Site name', 'fictopolis' );

		return $words;
	}

	/**
	 * Reset templates to defaults
	 *
	 * @since 1.0.0
	 * @param string|null $type Specific template type to reset, or null for all.
	 * @return bool True on success, false on failure.
	 */
	public static function reset_to_defaults( $type = null ) {
		if ( null === $type ) {
			// Reset all templates
			return delete_option( self::OPTION_NAME );
		}

		// Reset specific template
		$templates = get_option( self::OPTION_NAME, array() );
		unset( $templates[ $type ] );

		return update_option( self::OPTION_NAME, $templates );
	}

	/**
	 * Generate plain text version from HTML
	 *
	 * @since 1.0.0
	 * @param string $html HTML content.
	 * @return string Plain text version.
	 */
	public static function generate_plain_text( $html ) {
		// Strip HTML tags
		$text = wp_strip_all_tags( $html );

		// Convert HTML entities
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );

		// Remove multiple line breaks
		$text = preg_replace( '/\n\s*\n\s*\n/', "\n\n", $text );

		// Trim whitespace
		$text = trim( $text );

		return $text;
	}

	/**
	 * Default email body
	 *
	 * @since 2.7.0
	 * @param string $heading     Email heading.
	 * @param string $intro       Sentence above the story title.
	 * @param bool   $has_comment Whether the email quotes a comment.
	 * @return string HTML template.
	 */
	private static function get_default_template_body( $heading, $intro, $has_comment = false ) {
		ob_start();
		?>
<div style="max-width: 600px; margin: 20px auto; font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #fff; border: 1px solid #ddd; border-radius: 8px;">
	<div style="background: fictop-color; color: fictop-color-text; padding: 20px; text-align: center;">
		<h1 style="margin: 0; color: fictop-color-text;"><?php echo esc_html( $heading ); ?></h1>
	</div>
	<div style="padding: 30px;">
		<p><?php esc_html_e( 'Hello {{user_name}},', 'fictopolis' ); ?></p>
		<p><?php echo esc_html( $intro ); ?></p>
		<h2><a href="{{story_url}}" style="color: fictop-color-link;">{{story_title}}</a></h2>
		<?php if ( $has_comment ) : ?>
		<div style="background: #f8f8f8; padding: 15px; border-radius: 4px; margin: 15px 0;">
			<strong><?php esc_html_e( 'Comment:', 'fictopolis' ); ?></strong><br>
			{{comment_text}}
		</div>
		<?php endif; ?>
		<p style="text-align: center; margin: 28px 0;">
			<a href="{{chapter_url}}" style="padding: 12px 24px; background: fictop-color; color: fictop-color-text; text-decoration: none; border-radius: 4px;"><?php echo esc_html( $has_comment ? __( 'Read Full Comment', 'fictopolis' ) : __( 'Read Now', 'fictopolis' ) ); ?></a>
		</p>
	</div>
	<div style="background: #f8f8f8; padding: 20px; text-align: center; font-size: 12px; color: #666;">
		<p><?php esc_html_e( 'You received this email because you have notifications enabled for {{site_name}}.', 'fictopolis' ); ?></p>
		<p><a href="{{settings_url}}" style="color: fictop-color-link;"><?php esc_html_e( 'Manage your notification preferences', 'fictopolis' ); ?></a></p>
	</div>
</div>
		<?php
		return ob_get_clean();
	}
}
