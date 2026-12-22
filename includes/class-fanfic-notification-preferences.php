<?php
/**
 * Notification Preferences Class
 *
 * Reads and saves the notification settings each user chooses in the dashboard.
 *
 * @package FanfictionManager
 * @subpackage NotificationPreferences
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fanfic_Notification_Preferences
 *
 * @since 1.0.0
 */
class Fanfic_Notification_Preferences {

	/**
	 * User meta key that stores the settings.
	 */
	const META_KEY = 'fanfic_notification_settings';

	/**
	 * Get default settings
	 *
	 * All notifications are enabled by default.
	 *
	 * @since 2.7.0
	 * @return array<string,bool>
	 */
	public static function get_defaults() {
		return array(
			'email_followed_stories'  => true,
			'email_followed_chapters' => true,
			'email_followed_authors'  => true,
			'email_followed_series'   => true,
			'email_new_comment'       => true,
			'inapp_new_chapter'       => true,
			'inapp_new_comment'       => true,
			'inapp_author_update'     => true,
			'inapp_series_story'      => true,
		);
	}

	/**
	 * Get the settings of a user
	 *
	 * @since 2.7.0
	 * @param int $user_id User ID.
	 * @return array<string,bool>
	 */
	public static function get_settings( $user_id ) {
		$settings = get_user_meta( absint( $user_id ), self::META_KEY, true );

		return wp_parse_args( is_array( $settings ) ? $settings : array(), self::get_defaults() );
	}

	/**
	 * Save the settings form of a user
	 *
	 * The caller verifies the nonce. Unticked checkboxes are not sent.
	 *
	 * @since 2.7.0
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function save_from_request( $user_id ) {
		$settings = array();
		foreach ( array_keys( self::get_defaults() ) as $key ) {
			$settings[ $key ] = isset( $_POST[ $key ] );
		}

		update_user_meta( absint( $user_id ), self::META_KEY, $settings );
	}

	/**
	 * Check whether a user has a setting enabled
	 *
	 * @since 2.7.0
	 * @param int    $user_id User ID.
	 * @param string $key     Settings key.
	 * @return bool
	 */
	public static function is_enabled( $user_id, $key ) {
		$settings = self::get_settings( $user_id );

		return ! empty( $settings[ $key ] );
	}

	/**
	 * Check if a comment email should be sent
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function should_send_comment_email( $user_id ) {
		return self::is_enabled( $user_id, 'email_new_comment' );
	}

	/**
	 * Check if in-app notification should be created
	 *
	 * Types without a setting, such as moderation messages, are always created.
	 *
	 * @since 1.0.0
	 * @param int    $user_id           User ID.
	 * @param string $notification_type Notification type.
	 * @return bool
	 */
	public static function should_create_inapp( $user_id, $notification_type ) {
		$keys = array(
			Fanfic_Notifications::TYPE_NEW_COMMENT         => 'inapp_new_comment',
			Fanfic_Notifications::TYPE_COMMENT_REPLY       => 'inapp_new_comment',
			Fanfic_Notifications::TYPE_NEW_CHAPTER         => 'inapp_new_chapter',
			Fanfic_Notifications::TYPE_NEW_STORY           => 'inapp_author_update',
			Fanfic_Notifications::TYPE_CHAPTER_UPDATE      => 'inapp_author_update',
			Fanfic_Notifications::TYPE_STORY_STATUS_CHANGE => 'inapp_author_update',
			Fanfic_Notifications::TYPE_SERIES_STORY        => 'inapp_series_story',
		);

		return ! isset( $keys[ $notification_type ] ) || self::is_enabled( $user_id, $keys[ $notification_type ] );
	}
}
