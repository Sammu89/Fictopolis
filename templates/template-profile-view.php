<?php
/**
 * Template: View User Profile
 *
 * This template contains two parts:
 * 1. The template of the ready-made layout (for admin settings)
 * 2. PHP logic and rendering (for frontend display)
 *
 * @package Fictopolis
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'fictop_get_default_profile_view_template' ) ) :
	/**
	 * Get the template of the ready-made profile layout
	 *
	 * An administrator can edit a copy of it in the block editor (see Fictop_Own_Layouts).
	 *
	 * @return string Template with shortcodes.
	 */
	function fictop_get_default_profile_view_template() {
		ob_start();
		?>
<div class="fictop-profile-single">
	<header class="fictop-profile-header">
		<div class="fictop-profile-avatar">
			[fictopolis-author-avatar size="104"]
		</div>
		<div class="fictop-profile-info">
			<h1>[fictopolis-author-name]</h1>
			[fictopolis-author-bio]
			[fictopolis-author-summary]
		</div>
	</header>

	[fictopolis-action-buttons]

	[fictopolis-author-works]
</div>
		<?php
		return ob_get_clean();
	}
endif;

// Stop here if we're just loading the function definition (e.g., in admin settings)
// The rest of this file is the actual template rendering logic
if ( ! isset( $fictop_load_template ) || ! $fictop_load_template ) {
	return;
}

/**
 * =========================================
 * TEMPLATE RENDERING (Frontend Only)
 * =========================================
 * This section only runs when displaying the profile on frontend.
 */

// Get the user being viewed
$fictop_member_name = get_query_var( 'fictop_url_member_name' );
$fictop_user        = get_user_by( 'login', $fictop_member_name );

if ( ! $fictop_user ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content"><?php esc_html_e( 'User not found.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

$fictop_template = Fictop_Layouts::get_template( 'profile' );
$fictop_user_id  = $fictop_user->ID;

fictop_render_page_header(
	'view-profile',
	array(
		'user_id'  => $fictop_user_id,
		'username' => $fictop_user->display_name,
	)
);
if ( fictop_get_effective_current_user_id() === $fictop_user_id && ! fictop_is_user_suspended( $fictop_user_id ) ) :
	?>
	<div class="fictop-profile-own">
		<a href="<?php echo esc_url( fictop_get_edit_profile_url( $fictop_user_id ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Edit Profile', 'fictopolis' ); ?></a>
	</div>
	<?php
endif;
fictop_render_moderation_controls( 'view-profile', array( 'user_id' => $fictop_user_id ) );

// Process shortcodes in the template
$fictop_rendered_template     = do_shortcode( $fictop_template );
$fictop_action_buttons_markup = fictop_get_dynamic_action_buttons_markup();
$fictop_rendered_template     = str_replace( '[fictopolis-action-buttons]', $fictop_action_buttons_markup, $fictop_rendered_template );
echo $fictop_rendered_template; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
