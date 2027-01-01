<?php
/**
 * Template Name: Author Dashboard
 * Description: Main dashboard hub for logged-in authors
 *
 * It has four tabs: read, write, notifications and account. Each one has its file in templates/dashboard,
 * and only the one that is open is loaded.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if user is effectively logged in for fanfiction rendering.
if ( ! fictop_effective_is_user_logged_in() ) {
	echo Fictop_System_Pages::get_message_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
		'private',
		__( 'Log in to continue', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
		__( 'Your dashboard has your stories, your notifications and what you are reading.', 'fictopolis' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_message_html() escapes the texts.
		'<div class="fictop-buttons"><a href="' . esc_url( wp_login_url( fictop_get_current_url() ) ) . '" class="fictop-button">' . esc_html__( 'Log In', 'fictopolis' ) . '</a></div>'
	);
	return;
}

$fictop_current_user                = wp_get_current_user();
$fictop_is_banned_user              = fictop_is_user_suspended( $fictop_current_user->ID );
$fictop_notification_settings_saved = false;

if ( isset( $_POST['fictop_save_notification_settings'] ) &&
	isset( $_POST['fictop_notification_settings_nonce'] ) &&
	wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_notification_settings_nonce'] ) ), 'fictop_notification_settings_' . $fictop_current_user->ID )
) {
	Fictop_Notification_Preferences::save_from_request( $fictop_current_user->ID );
	$fictop_notification_settings_saved = true;
	Fictop_Flash_Messages::show_now( 'success', __( 'Settings saved successfully!', 'fictopolis' ) );
}

$fictop_notification_settings = Fictop_Notification_Preferences::get_settings( $fictop_current_user->ID );

// Readers have no stories. Suspended authors can still see theirs.
$fictop_can_write         = fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' );
$fictop_has_writing_tools = $fictop_can_write || $fictop_is_banned_user;

$fictop_user_id = fictop_get_effective_current_user_id();

$fictop_coauthors_enabled   = class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled();
$fictop_pending_invitations = $fictop_coauthors_enabled ? Fictop_Coauthors::get_pending_invitations( $fictop_user_id ) : array();

$fictop_series_enabled     = Fictop_Series::is_enabled();
$fictop_series_invitations = $fictop_series_enabled && $fictop_user_id && ! $fictop_is_banned_user ? Fictop_Series::get_author_entries( $fictop_user_id, Fictop_Series::STATUS_PENDING ) : array();

$fictop_dashboard_threads        = Fictop_Moderation_Messages::get_messages(
	array(
		'author_id' => $fictop_current_user->ID,
		'limit'     => 20,
	)
);
$fictop_dashboard_unread_threads = array_filter( wp_list_pluck( $fictop_dashboard_threads, 'unread_for_author' ) );
$fictop_new_chapters             = Fictop_Member_Stats::get_new_chapters( $fictop_user_id );

// Name of each tab, and how many things wait there.
$fictop_dashboard_tabs = array(
	'read'          => array( __( 'Reading', 'fictopolis' ), 0 ),
	'write'         => array( __( 'My stories', 'fictopolis' ), count( $fictop_pending_invitations ) + count( $fictop_series_invitations ) ),
	'notifications' => array( __( 'Notifications', 'fictopolis' ), Fictop_Notifications::get_unread_count( $fictop_current_user->ID ) ),
	'account'       => array( __( 'Account', 'fictopolis' ), 0 ),
);
if ( ! $fictop_has_writing_tools ) {
	unset( $fictop_dashboard_tabs['write'] );
}
$fictop_dashboard_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
if ( ! isset( $fictop_dashboard_tabs[ $fictop_dashboard_tab ] ) ) {
	// In individual use, only who writes on the site has an account.
	$fictop_dashboard_tab = Fictop_Individual_Mode::is_active() && $fictop_has_writing_tools ? 'write' : 'read';
}
?>

<?php
if ( isset( $_GET['error'] ) ) {
	Fictop_Flash_Messages::show_now( 'error', sanitize_text_field( wp_unslash( $_GET['error'] ) ) );
}

fictop_render_page_header( 'dashboard' );
?>

<header class="fictop-dashboard-header">
	<?php echo get_avatar( $fictop_current_user->ID, 64, '', '', array( 'class' => 'fictop-avatar-image' ) ); ?>
	<div class="fictop-dashboard-welcome">
		<h1 class="fictop-dashboard-title">
			<?php
			/* translators: %s: name of the member */
			echo esc_html( sprintf( __( 'Hello, %s', 'fictopolis' ), $fictop_current_user->display_name ) );
			?>
		</h1>
		<?php if ( $fictop_new_chapters ) : ?>
			<p>
				<?php
				/* translators: %s: number of chapters */
				echo esc_html( sprintf( _n( '%s new chapter in what you follow', '%s new chapters in what you follow', count( $fictop_new_chapters ), 'fictopolis' ), number_format_i18n( count( $fictop_new_chapters ) ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
	<div class="fictop-dashboard-links">
		<?php if ( $fictop_can_write ) : ?>
			<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="fictop-button"><?php esc_html_e( 'Write a story', 'fictopolis' ); ?></a>
		<?php endif; ?>
		<a href="<?php echo esc_url( fictop_get_user_profile_url( $fictop_current_user ) ); ?>" class="fictop-button secondary"><?php esc_html_e( 'See my profile', 'fictopolis' ); ?></a>
	</div>
</header>

<nav class="fictop-tabs" aria-label="<?php esc_attr_e( 'Dashboard', 'fictopolis' ); ?>">
	<?php foreach ( $fictop_dashboard_tabs as $fictop_key => list( $fictop_label, $fictop_count ) ) : ?>
		<a href="<?php echo esc_url( fictop_get_dashboard_url( $fictop_key ) ); ?>" data-fictop-tab="<?php echo esc_attr( $fictop_key ); ?>"<?php echo $fictop_key === $fictop_dashboard_tab ? ' aria-current="page"' : ''; ?>>
			<?php echo esc_html( $fictop_label ); ?>
			<?php if ( $fictop_count ) : ?>
				<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="<?php echo esc_attr( $fictop_key ); ?>"><?php echo esc_html( number_format_i18n( $fictop_count ) ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
</nav>

<?php if ( $fictop_dashboard_unread_threads && 'notifications' !== $fictop_dashboard_tab ) : ?>
	<div class="fictop-dashboard-invitations">
		<p>
			<strong><?php esc_html_e( 'The moderators wrote to you.', 'fictopolis' ); ?></strong>
			<a href="<?php echo esc_url( fictop_get_dashboard_url( 'notifications' ) . '#moderation-messages' ); ?>"><?php esc_html_e( 'Read the message', 'fictopolis' ); ?></a>
		</p>
	</div>
<?php endif; ?>

<div class="fictop-dashboard-tab">
	<?php
	require __DIR__ . '/dashboard/' . $fictop_dashboard_tab . '.php';
	fictop_render_moderation_message_modal();
	?>
</div>

<!-- Breadcrumb Navigation (Bottom) -->
<?php fictop_render_breadcrumb( 'dashboard', array( 'position' => 'bottom' ) ); ?>
