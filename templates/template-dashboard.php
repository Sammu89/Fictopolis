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
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the method.
	echo Fictop_System_Pages::get_message_html(
		'private',
		__( 'Log in to continue', 'fictopolis' ),
		__( 'Your dashboard has your stories, your notifications and what you are reading.', 'fictopolis' ),
		'<div class="fictop-buttons"><a href="' . esc_url( wp_login_url( fictop_get_current_url() ) ) . '" class="fictop-button">' . esc_html__( 'Log In', 'fictopolis' ) . '</a></div>'
	);
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$current_user = wp_get_current_user();
$is_banned_user = fictop_is_user_suspended( $current_user->ID );
$notification_settings_saved = false;

if ( isset( $_POST['fictop_save_notification_settings'] ) &&
	isset( $_POST['fictop_notification_settings_nonce'] ) &&
	wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_notification_settings_nonce'] ) ), 'fictop_notification_settings_' . $current_user->ID )
) {
	Fictop_Notification_Preferences::save_from_request( $current_user->ID );
	$notification_settings_saved = true;
}

$notification_settings = Fictop_Notification_Preferences::get_settings( $current_user->ID );

// Check if user can access dashboard.
// Banned users keep read-only dashboard/profile access.
if ( ! fictop_current_user_has_preview_cap( 'edit_fictopolis_stories' ) && ! $is_banned_user ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content"><?php esc_html_e( 'Access Denied: You do not have permission to view the author dashboard.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

$user_id = fictop_get_effective_current_user_id();

$coauthors_enabled   = class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled();
$pending_invitations = $coauthors_enabled ? Fictop_Coauthors::get_pending_invitations( $user_id ) : array();

$series_enabled     = Fictop_Series::is_enabled();
$series_invitations = $series_enabled && $user_id && ! $is_banned_user ? Fictop_Series::get_author_entries( $user_id, Fictop_Series::STATUS_PENDING ) : array();

$dashboard_threads        = Fictop_Moderation_Messages::get_messages( array( 'author_id' => $current_user->ID, 'limit' => 20 ) );
$dashboard_unread_threads = array_filter( wp_list_pluck( $dashboard_threads, 'unread_for_author' ) );
$new_chapters             = Fictop_Member_Stats::get_new_chapters( $user_id );

// Name of each tab, and how many things wait there.
$dashboard_tabs = array(
	'read'          => array( __( 'Reading', 'fictopolis' ), 0 ),
	'write'         => array( __( 'Writing', 'fictopolis' ), count( $pending_invitations ) + count( $series_invitations ) ),
	'notifications' => array( __( 'Notifications', 'fictopolis' ), Fictop_Notifications::get_unread_count( $current_user->ID ) ),
	'account'       => array( __( 'Account', 'fictopolis' ), 0 ),
);
$dashboard_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
if ( ! isset( $dashboard_tabs[ $dashboard_tab ] ) ) {
	// In individual use, only who writes on the site has an account.
	$dashboard_tab = Fictop_Individual_Mode::is_active() ? 'write' : 'read';
}
?>

<?php
// Inject flash messages and legacy URL errors into the dashboard alerts zone.
add_action( 'fictop_page_alerts', function( $context ) {
	if ( 'dashboard' !== $context ) {
		return;
	}

	Fictop_Flash_Messages::render_messages();

	if ( isset( $_GET['error'] ) ) {
		printf(
			"<div class='fictop-message fictop-message-error' role='alert'><span class='fictop-message-icon' aria-hidden='true'>&#10007;</span><span class='fictop-message-content'>%s</span><button class='fictop-message-close' aria-label='%s'>&times;</button></div>",
			esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ),
			esc_attr__( 'Dismiss message', 'fictopolis' )
		);
	}
} );

fictop_render_page_header( 'dashboard' );
?>

<header class="fictop-dashboard-header">
	<?php echo get_avatar( $current_user->ID, 64, '', '', array( 'class' => 'fictop-avatar-image' ) ); ?>
	<div class="fictop-dashboard-welcome">
		<h1 class="fictop-dashboard-title">
			<?php
			/* translators: %s: name of the member */
			echo esc_html( sprintf( __( 'Hello, %s', 'fictopolis' ), $current_user->display_name ) );
			?>
		</h1>
		<?php if ( $new_chapters ) : ?>
			<p>
				<?php
				/* translators: %s: number of chapters */
				echo esc_html( sprintf( _n( '%s new chapter in what you follow', '%s new chapters in what you follow', count( $new_chapters ), 'fictopolis' ), number_format_i18n( count( $new_chapters ) ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
	<div class="fictop-dashboard-links">
		<?php if ( ! $is_banned_user ) : ?>
			<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="fictop-button"><?php esc_html_e( 'Write a story', 'fictopolis' ); ?></a>
		<?php endif; ?>
		<a href="<?php echo esc_url( fictop_get_user_profile_url( $current_user ) ); ?>" class="fictop-button secondary"><?php esc_html_e( 'See my profile', 'fictopolis' ); ?></a>
	</div>
</header>

<nav class="fictop-tabs" aria-label="<?php esc_attr_e( 'Dashboard', 'fictopolis' ); ?>">
	<?php foreach ( $dashboard_tabs as $key => list( $label, $count ) ) : ?>
		<a href="<?php echo esc_url( fictop_get_dashboard_url( $key ) ); ?>" data-fictop-tab="<?php echo esc_attr( $key ); ?>"<?php echo $key === $dashboard_tab ? ' aria-current="page"' : ''; ?>>
			<?php echo esc_html( $label ); ?>
			<?php if ( $count ) : ?>
				<span class="fictop-badge fictop-badge--count" data-badge-type="count" data-badge-scope="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
</nav>

<?php if ( $dashboard_unread_threads && 'notifications' !== $dashboard_tab ) : ?>
	<div class="fictop-dashboard-invitations">
		<p>
			<strong><?php esc_html_e( 'The moderators wrote to you.', 'fictopolis' ); ?></strong>
			<a href="<?php echo esc_url( fictop_get_dashboard_url( 'notifications' ) . '#moderation-messages' ); ?>"><?php esc_html_e( 'Read the message', 'fictopolis' ); ?></a>
		</p>
	</div>
<?php endif; ?>

<div class="fictop-dashboard-tab">
	<?php
	require __DIR__ . '/dashboard/' . $dashboard_tab . '.php';
	fictop_render_moderation_message_modal();
	?>
</div>

<!-- Breadcrumb Navigation (Bottom) -->
<?php fictop_render_breadcrumb( 'dashboard', array( 'position' => 'bottom' ) ); ?>
