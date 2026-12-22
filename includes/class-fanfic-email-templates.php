<?php
/**
 * Email Templates System Class
 *
 * Handles email template management with variable substitution.
 *
 * @package FanfictionManager
 * @subpackage Notifications
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Email_Templates
 *
 * Manages email templates for notifications.
 *
 * @since 1.0.0
 */
class Fanfic_Email_Templates {

	/**
	 * Option name for storing email templates
	 */
	const OPTION_NAME = 'fanfic_email_templates';

	/**
	 * Initialize the email templates class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Initialization if needed
	}

	/**
	 * Get the editable email types
	 *
	 * @since 2.7.0
	 * @return array<string,string> Labels by notification type.
	 */
	public static function get_types() {
		return array_intersect_key(
			Fanfic_Notifications::get_notification_types(),
			array_flip(
				array(
					Fanfic_Notifications::TYPE_NEW_COMMENT,
					Fanfic_Notifications::TYPE_COMMENT_REPLY,
					Fanfic_Notifications::TYPE_NEW_STORY,
					Fanfic_Notifications::TYPE_NEW_CHAPTER,
					Fanfic_Notifications::TYPE_CHAPTER_UPDATE,
					Fanfic_Notifications::TYPE_STORY_STATUS_CHANGE,
					Fanfic_Notifications::TYPE_SERIES_STORY,
				)
			)
		);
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
			Fanfic_Notifications::TYPE_NEW_COMMENT => array(
				'subject' => __( 'New comment on "{{story_title}}"', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'New Comment', 'fanfiction-manager' ),
					__( '{{author_name}} left a new comment on your story:', 'fanfiction-manager' ),
					true
				),
			),
			Fanfic_Notifications::TYPE_COMMENT_REPLY => array(
				'subject' => __( '{{author_name}} replied to your comment on "{{story_title}}"', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'New Reply', 'fanfiction-manager' ),
					__( '{{author_name}} replied to your comment on:', 'fanfiction-manager' ),
					true
				),
			),
			Fanfic_Notifications::TYPE_NEW_CHAPTER => array(
				'subject' => __( 'New chapter in "{{story_title}}": {{chapter_title}}', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'New Chapter Published', 'fanfiction-manager' ),
					__( '{{author_name}} just published {{chapter_title}} in:', 'fanfiction-manager' )
				),
			),
			Fanfic_Notifications::TYPE_CHAPTER_UPDATE => array(
				'subject' => __( 'Updated chapter in "{{story_title}}": {{chapter_title}}', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'Chapter Updated', 'fanfiction-manager' ),
					__( '{{author_name}} updated {{chapter_title}} in:', 'fanfiction-manager' )
				),
			),
			Fanfic_Notifications::TYPE_STORY_STATUS_CHANGE => array(
				'subject' => __( '"{{story_title}}" is now {{story_status}}', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'Story Status Changed', 'fanfiction-manager' ),
					__( 'A story you follow by {{author_name}} is now {{story_status}}:', 'fanfiction-manager' )
				),
			),
			Fanfic_Notifications::TYPE_NEW_STORY => array(
				'subject' => __( 'New story: "{{story_title}}" by {{author_name}}', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'New Story Published', 'fanfiction-manager' ),
					__( '{{author_name}} just published a new story:', 'fanfiction-manager' )
				),
			),
			Fanfic_Notifications::TYPE_SERIES_STORY => array(
				'subject' => __( 'New story in the series "{{series_title}}": {{story_title}}', 'fanfiction-manager' ),
				'body'    => self::get_default_template_body(
					__( 'New Story in a Series', 'fanfiction-manager' ),
					__( 'The series {{series_title}} has a new story by {{author_name}}:', 'fanfiction-manager' )
				),
			),
		);

		return isset( $defaults[ $type ] ) ? $defaults[ $type ] : array( 'subject' => '', 'body' => '' );
	}

	/**
	 * Render email template with variable substitution
	 *
	 * @since 1.0.0
	 * @param string $type      Template type.
	 * @param array  $variables Associative array of variables to substitute.
	 * @return array Rendered template with 'subject' and 'body' keys.
	 */
	public static function render_template( $type, $variables = array() ) {
		$template = self::get_template( $type );

		// Default variables
		$defaults = array(
			'site_name'      => get_bloginfo( 'name' ),
			'site_url'       => home_url(),
			'user_name'      => '',
			'author_name'    => '',
			'story_title'    => '',
			'story_url'      => '',
			'chapter_title'  => '',
			'chapter_url'    => '',
			'story_status'   => '',
			'series_title'   => '',
			'series_url'     => '',
			'comment_text'   => '',
			'settings_url'   => fanfic_get_dashboard_url() . '#notification-settings',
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
			'body'    => $body,
		);
	}

	/**
	 * Get available variables for template type
	 *
	 * @since 1.0.0
	 * @param string $type Template type.
	 * @return array Available variables for template type.
	 */
	public static function get_available_variables( $type ) {
		$common = array(
			'site_name'    => __( 'Site name', 'fanfiction-manager' ),
			'site_url'     => __( 'Site URL', 'fanfiction-manager' ),
			'user_name'    => __( 'Recipient\'s display name', 'fanfiction-manager' ),
			'settings_url' => __( 'Notification settings URL', 'fanfiction-manager' ),
		);

		$story = array(
			'author_name' => __( 'Story author name', 'fanfiction-manager' ),
			'story_title' => __( 'Story title', 'fanfiction-manager' ),
			'story_url'   => __( 'Story URL', 'fanfiction-manager' ),
		);
		$chapter = array(
			'chapter_title' => __( 'Chapter title', 'fanfiction-manager' ),
			'chapter_url'   => __( 'Chapter URL', 'fanfiction-manager' ),
		);
		$comment = array(
			'author_name'  => __( 'Comment author name', 'fanfiction-manager' ),
			'chapter_url'  => __( 'Comment URL', 'fanfiction-manager' ),
			'comment_text' => __( 'Comment text (truncated)', 'fanfiction-manager' ),
		);

		$type_specific = array(
			Fanfic_Notifications::TYPE_NEW_COMMENT         => array_merge( $story, $chapter, $comment ),
			Fanfic_Notifications::TYPE_COMMENT_REPLY       => array_merge( $story, $chapter, $comment ),
			Fanfic_Notifications::TYPE_NEW_CHAPTER         => array_merge( $story, $chapter ),
			Fanfic_Notifications::TYPE_CHAPTER_UPDATE      => array_merge( $story, $chapter ),
			Fanfic_Notifications::TYPE_NEW_STORY           => $story,
			Fanfic_Notifications::TYPE_STORY_STATUS_CHANGE => array_merge(
				$story,
				array( 'story_status' => __( 'New story status', 'fanfiction-manager' ) )
			),
			Fanfic_Notifications::TYPE_SERIES_STORY        => array_merge(
				$story,
				array(
					'series_title' => __( 'Series title', 'fanfiction-manager' ),
					'series_url'   => __( 'Series URL', 'fanfiction-manager' ),
				)
			),
		);

		$variables = $common;
		if ( isset( $type_specific[ $type ] ) ) {
			$variables = array_merge( $variables, $type_specific[ $type ] );
		}

		return $variables;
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
	<div style="background: #0073aa; color: #fff; padding: 20px; text-align: center;">
		<h1 style="margin: 0; color: #fff;"><?php echo esc_html( $heading ); ?></h1>
	</div>
	<div style="padding: 30px;">
		<p><?php esc_html_e( 'Hello {{user_name}},', 'fanfiction-manager' ); ?></p>
		<p><?php echo esc_html( $intro ); ?></p>
		<h2><a href="{{story_url}}" style="color: #0073aa;">{{story_title}}</a></h2>
		<?php if ( $has_comment ) : ?>
		<div style="background: #f8f8f8; padding: 15px; border-left: 4px solid #0073aa; margin: 15px 0;">
			<strong><?php esc_html_e( 'Comment:', 'fanfiction-manager' ); ?></strong><br>
			{{comment_text}}
		</div>
		<?php endif; ?>
		<p style="text-align: center;">
			<a href="{{chapter_url}}" style="display: inline-block; padding: 12px 24px; background: #0073aa; color: #fff; text-decoration: none; border-radius: 4px;"><?php echo esc_html( $has_comment ? __( 'Read Full Comment', 'fanfiction-manager' ) : __( 'Read Now', 'fanfiction-manager' ) ); ?></a>
		</p>
	</div>
	<div style="background: #f8f8f8; padding: 20px; text-align: center; font-size: 12px; color: #666;">
		<p><?php esc_html_e( 'You received this email because you have notifications enabled for {{site_name}}.', 'fanfiction-manager' ); ?></p>
		<p><a href="{{settings_url}}" style="color: #0073aa;"><?php esc_html_e( 'Manage your notification preferences', 'fanfiction-manager' ); ?></a></p>
	</div>
</div>
		<?php
		return ob_get_clean();
	}
}
