<?php
/**
 * Template Name: Story Form (Unified Create/Edit)
 * Description: Unified form for creating new stories and editing existing ones
 *
 * This template handles both:
 * - Create mode: /fanfiction/?action=create-story (no story_id)
 * - Edit mode: /fanfiction/stories/{story-slug}/?action=edit (has story_id from singular context)
 *
 * @package Fictopolis
 * @since 2.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if user is logged in
if ( ! is_user_logged_in() ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content">
			<?php esc_html_e( 'You must be logged in to create or edit stories.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( wp_login_url( fictop_get_current_url() ) ); ?>" class="fictop-button">
				<?php esc_html_e( 'Log In', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

$fictop_story_form_user = wp_get_current_user();
if ( in_array( 'fictopolis_banned_user', (array) $fictop_story_form_user->roles, true ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content">
			<?php esc_html_e( 'Your account is suspended. You can view your stories, but you cannot create or edit them.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

// ========================================================================
// MODE DETECTION: Create vs Edit
// ========================================================================

// Detect if we're in edit mode based on whether we're viewing a singular story
$is_edit_mode = is_singular( 'fictopolis_story' );
$story_id = $is_edit_mode ? get_the_ID() : 0;
$story = null;
$story_title = '';

// The author of a blocked story only corrects it
$is_correction = false;

// For edit mode, validate story exists and user has permission
if ( $is_edit_mode ) {
	$story = get_post( $story_id );

	if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
			<span class="fictop-message-content">
				<?php esc_html_e( 'Story not found.', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
					<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
				</a>
			</span>
		</div>
		<?php
		return;
	}

	// Check if user has permission to edit this story
	if ( ! current_user_can( 'edit_fictopolis_story', $story_id ) ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
			<span class="fictop-message-content">
				<?php esc_html_e( 'Access Denied: You do not have permission to edit this story.', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
					<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
				</a>
			</span>
		</div>
		<?php
		return;
	}

	$is_blocked = (bool) get_post_meta( $story_id, '_fictop_story_blocked', true );
	if ( $is_blocked ) {
		$is_moderator_view = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
		if ( ! $is_moderator_view && function_exists( 'fictop_render_restriction_notice' ) ) {
			fictop_render_restriction_notice( 'story', $story_id, 'edit-story', array(
				array( 'label' => __( 'Back to Dashboard', 'fictopolis' ), 'url' => fictop_get_dashboard_url() ),
				array( 'label' => __( 'View Story', 'fictopolis' ), 'url' => get_permalink( $story_id ), 'class' => 'secondary' ),
			) );
		}
		if ( ! $is_moderator_view && ! Fictop_Block_Review::can_correct( $story_id ) ) {
			return;
		}
		$is_correction = ! $is_moderator_view;
	}

	$story_title = $story->post_title;
} else {
	// Create mode - check if user has capability to create stories
	if ( ! current_user_can( 'edit_fictopolis_stories' ) ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
			<span class="fictop-message-content"><?php esc_html_e( 'Access Denied: You do not have permission to create stories.', 'fictopolis' ); ?></span>
		</div>
		<?php
		return;
	}
}

// ========================================================================
// FORM SUBMISSION HANDLING
// ========================================================================
// NOTE: Form submission is handled in includes/handlers/class-fictop-story-handler.php
// via the handle_unified_story_form() method hooked to template_redirect.
// This ensures processing happens before any output (headers) are sent.
// ========================================================================

?>

<!-- Include Warning Modals Template -->
<?php include( plugin_dir_path( __FILE__ ) . 'modal-warnings.php' ); ?>

<?php
fictop_render_page_header( 'edit-story', array(
	'story_id'     => $story_id,
	'story_title'  => $story_title,
	'is_edit_mode' => $is_edit_mode,
) );
?>

<?php ob_start(); ?>
<!-- [STATUS MESSAGES] Zone for form save/error feedback. Do not use for cross-page alerts. -->
<div id="fictop-messages" class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
<?php
// Messages from the previous request.
Fictop_Flash_Messages::render_messages();

// Success message from URL
if ( isset( $_GET['success'] ) && $_GET['success'] === 'true' ) : ?>
	<div class="fictop-message fictop-message-success" role="status">
		<span class="fictop-message-icon" aria-hidden="true">✓</span>
		<span class="fictop-message-content"><?php esc_html_e( 'Story updated successfully!', 'fictopolis' ); ?></span>
		<button class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
	</div>
<?php endif;

// Error message from URL
if ( isset( $_GET['error'] ) ) : ?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-icon" aria-hidden="true">✕</span>
		<span class="fictop-message-content"><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ); ?></span>
		<button class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
	</div>
<?php endif;

// Validation errors from transient
$errors = get_transient( 'fictop_story_errors_' . get_current_user_id() );
if ( $errors ) {
	delete_transient( 'fictop_story_errors_' . get_current_user_id() );
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-icon" aria-hidden="true">✕</span>
		<span class="fictop-message-content">
			<ul>
				<?php foreach ( $errors as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</span>
		<button class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
	</div>
	<?php
}

// Pre-save validation errors
$validation_errors = $is_edit_mode ? get_transient( 'fictop_story_validation_errors_' . get_current_user_id() . '_' . $story_id ) : false;
if ( $validation_errors ) {
	delete_transient( 'fictop_story_validation_errors_' . get_current_user_id() . '_' . $story_id );
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-icon" aria-hidden="true">✕</span>
		<span class="fictop-message-content">
			<p><strong><?php echo esc_html( fictop_get_validation_error_heading( 'story' ) ); ?></strong></p>
			<ul>
				<?php foreach ( $validation_errors as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</span>
		<button class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
	</div>
	<?php
}

/**
 * Hook for adding messages to the story form.
 *
 * @since 1.2.0
 * @param int  $story_id     Story ID (0 for create mode).
 * @param bool $is_edit_mode Whether we're in edit mode.
 */
do_action( 'fictop_story_form_messages', $story_id, $is_edit_mode );
?>
</div>
<?php
$fictop_story_messages_markup = ob_get_clean();
?>
<?php
if ( $is_edit_mode ) {
	fictop_render_moderation_controls( 'view-story', array( 'story_id' => $story_id ) );
}
?>

<?php
// ========================================================================
// PREPARE FORM VARIABLES
// ========================================================================

$current_genres = array();
$current_status = '';
$current_fandoms = array();
$current_fandom_labels = array();
$current_coauthors = array();
$original_coauthor_ids = array();
$is_original_work = false;
$featured_image = '';
$story_introduction = '';
$default_create_status = 0;
$can_edit_publish_date = function_exists( 'fictop_can_edit_publish_date' ) ? fictop_can_edit_publish_date( get_current_user_id() ) : false;
$story_publish_date = current_time( 'Y-m-d' );
$story_licence = 'all-rights-reserved';
$story_licence_type = 'all-rights-reserved';

if ( $is_edit_mode ) {
	// Pre-populate variables for edit mode
	$current_genres = wp_get_object_terms( $story->ID, 'fictopolis_genre', array( 'fields' => 'ids' ) );
	$current_status_obj = wp_get_object_terms( $story->ID, 'fictopolis_status', array( 'fields' => 'ids' ) );
	$current_status = ! empty( $current_status_obj ) ? $current_status_obj[0] : '';
	if ( class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) {
		$current_fandoms = Fictop_Fandoms::get_story_fandom_ids( $story->ID );
		$current_fandom_labels = Fictop_Fandoms::get_story_fandom_labels( $story->ID, true );
		$is_original_work = (bool) get_post_meta( $story->ID, Fictop_Fandoms::META_ORIGINAL, true );
	}
	if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) {
		$db_coauthors = Fictop_Coauthors::get_all_story_coauthors( $story->ID );
		foreach ( (array) $db_coauthors as $coauthor ) {
			$coauthor_id = isset( $coauthor->ID ) ? absint( $coauthor->ID ) : 0;
			if ( ! $coauthor_id ) {
				continue;
			}
			$current_coauthors[] = array(
				'id'           => $coauthor_id,
				'display_name' => isset( $coauthor->display_name ) ? (string) $coauthor->display_name : '',
				'status'       => isset( $coauthor->status ) ? sanitize_key( $coauthor->status ) : '',
			);
			$original_coauthor_ids[] = $coauthor_id;
		}
	}
	$featured_image = get_post_meta( $story->ID, '_fictop_featured_image', true );
	$story_introduction = $story->post_excerpt;
	$story_publish_date = mysql2date( 'Y-m-d', $story->post_date, false );
	if ( class_exists( 'Fictop_Licence' ) && Fictop_Licence::is_enabled() ) {
		$story_licence = Fictop_Licence::get_story_licence( $story->ID );
	}
}
if ( isset( $_POST['fictop_story_publish_date'] ) ) {
	$story_publish_date = sanitize_text_field( wp_unslash( $_POST['fictop_story_publish_date'] ) );
}
if ( isset( $_POST['fictop_story_licence'] ) ) {
	$story_licence = sanitize_text_field( wp_unslash( $_POST['fictop_story_licence'] ) );
}
if ( in_array( $story_licence, array( 'cc-by', 'cc-by-sa', 'cc-by-nc', 'cc-by-nc-sa', 'cc-by-nd', 'cc-by-nc-nd' ), true ) ) {
	$story_licence_type = 'creative-commons';
} elseif ( 'public-domain' === $story_licence ) {
	$story_licence_type = 'public-domain';
}
if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() && isset( $_POST['fictop_story_coauthors'] ) ) {
	$posted_coauthor_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $_POST['fictop_story_coauthors'] ) ) ) );
	$status_map = array();
	foreach ( $current_coauthors as $existing_coauthor ) {
		if ( isset( $existing_coauthor['id'] ) ) {
			$status_map[ absint( $existing_coauthor['id'] ) ] = isset( $existing_coauthor['status'] ) ? (string) $existing_coauthor['status'] : '';
		}
	}

	$current_coauthors = array();
	if ( ! empty( $posted_coauthor_ids ) ) {
		$coauthor_users = get_users(
			array(
				'include' => $posted_coauthor_ids,
				'fields'  => array( 'ID', 'display_name' ),
			)
		);

		$users_by_id = array();
		foreach ( (array) $coauthor_users as $coauthor_user ) {
			$users_by_id[ absint( $coauthor_user->ID ) ] = (string) $coauthor_user->display_name;
		}

		foreach ( $posted_coauthor_ids as $posted_coauthor_id ) {
			if ( ! isset( $users_by_id[ $posted_coauthor_id ] ) ) {
				continue;
			}
			$current_coauthors[] = array(
				'id'           => $posted_coauthor_id,
				'display_name' => $users_by_id[ $posted_coauthor_id ],
				'status'       => isset( $status_map[ $posted_coauthor_id ] ) ? $status_map[ $posted_coauthor_id ] : '',
			);
		}
	}
}

$form_mode = $is_edit_mode ? 'edit' : 'create';
if ( ! $is_edit_mode ) {
	// Default new stories to the canonical "ongoing" status term.
	$status_map = get_option( 'fictop_default_status_term_ids', array() );
	if ( isset( $status_map['ongoing'] ) ) {
		$default_create_status = absint( $status_map['ongoing'] );
	}

	if ( ! $default_create_status ) {
		$ongoing_term = get_term_by( 'slug', 'ongoing', 'fictopolis_status' );
		if ( $ongoing_term && ! is_wp_error( $ongoing_term ) ) {
			$default_create_status = absint( $ongoing_term->term_id );
		}
	}
}
$image_upload_settings = function_exists( 'fictop_get_image_upload_settings' ) ? fictop_get_image_upload_settings() : array( 'enabled' => false, 'max_value' => 1, 'max_unit' => 'mb' );
$image_upload_enabled = ! empty( $image_upload_settings['enabled'] );

// Prepare data attributes for change detection (edit mode only)
$data_attrs = '';
if ( $is_edit_mode ) {
	$story_notes_enabled = get_post_meta( $story->ID, '_fictop_author_notes_enabled', true );
	if ( '1' !== $story_notes_enabled ) {
		$story_notes_enabled = '0';
	}
	$story_notes_position = get_post_meta( $story->ID, '_fictop_author_notes_position', true );
	if ( 'above' !== $story_notes_position ) {
		$story_notes_position = 'below';
	}
	$story_notes_content = get_post_meta( $story->ID, '_fictop_author_notes', true );

	$data_attrs = sprintf(
		'data-original-title="%s" data-original-content="%s" data-original-genres="%s" data-original-status="%s" data-original-fandoms="%s" data-original-original="%s" data-original-image="%s" data-original-translations="%s" data-original-coauthors="%s" data-original-publish-date="%s" data-original-notes-enabled="%s" data-original-notes-position="%s" data-original-notes-content="%s" data-original-comments-enabled="%s"',
		esc_attr( $story->post_title ),
		esc_attr( $story->post_excerpt ),
		esc_attr( implode( ',', $current_genres ) ),
		esc_attr( $current_status ),
		esc_attr( implode( ',', $current_fandoms ) ),
		$is_original_work ? '1' : '0',
		esc_attr( $featured_image ),
		esc_attr(
			implode(
				',',
				wp_list_pluck(
					class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled()
						? Fictop_Translations::get_translation_siblings( $story_id, false )
						: array(),
					'story_id'
				)
			)
		),
		esc_attr( implode( ',', array_values( array_unique( array_map( 'absint', $original_coauthor_ids ) ) ) ) ),
		esc_attr( $story_publish_date ),
		esc_attr( $story_notes_enabled ),
		esc_attr( $story_notes_position ),
		esc_attr( $story_notes_content ),
		esc_attr( get_post_meta( $story->ID, '_fictop_comments_enabled', true ) ?: '1' )
	);
}
?>

<!-- Main Content Area -->
<div class="fictop-content-layout">
	<!-- Story Form -->
	<div class="fictop-content-primary">
		<section class="fictop-content-section" class="fictop-form-section" aria-labelledby="form-heading">
			<h2 id="form-heading" class="screen-reader-text"><?php echo $is_edit_mode ? esc_html__( 'Story Edit Form', 'fictopolis' ) : esc_html__( 'Story Creation Form', 'fictopolis' ); ?></h2>

			<!-- Story Form -->
			<div class="fictop-form-wrapper fictop-story-form-<?php echo esc_attr( $form_mode ); ?>">
				<div class="fictop-form-header">
					<h2><?php echo $is_edit_mode ? sprintf( /* translators: %s: story title */ esc_html__( 'Edit Story: "%s"', 'fictopolis' ), esc_html( $story->post_title ) ) : esc_html__( 'Create New Story', 'fictopolis' ); ?></h2>
					<?php if ( $is_edit_mode ) : ?>
						<?php
						$post_status = get_post_status( $story_id );
						if ( fictop_is_story_blocked( $story_id ) ) {
							$status_class = 'blocked';
							$status_text = __( 'Blocked', 'fictopolis' );
						} else {
							$status_class = 'publish' === $post_status ? 'published' : 'draft';
							// Use plain-language labels: "Visible" and "Hidden" instead of "Published" / "Draft"
							$status_text = 'publish' === $post_status ? __( 'Visible', 'fictopolis' ) : __( 'Hidden', 'fictopolis' );
						}
						$status_tone_class = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $status_class ) : 'is-muted';
						?>
						<span class="fictop-badge fictop-badge--status fictop-badge--status-lg <?php echo esc_attr( $status_tone_class ); ?> fictop-status-<?php echo esc_attr( $status_class ); ?>" data-badge-type="status" data-badge-scope="story-form-status" data-status="<?php echo esc_attr( $status_class ); ?>">
							<?php echo esc_html( $status_text ); ?>
						</span>
					<?php endif; ?>
				</div>

				<form method="post" class="fictop-story-form" id="fictop-story-form" novalidate <?php echo $data_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?><?php echo $image_upload_enabled ? ' enctype="multipart/form-data"' : ''; ?>>
					<?php wp_nonce_field( 'fictop_story_form_action' . ( $is_edit_mode ? '_' . $story_id : '' ), 'fictop_story_nonce' ); ?>
					<?php
					$notes_enabled  = $is_edit_mode ? get_post_meta( $story_id, '_fictop_author_notes_enabled', true ) : '0';
					$notes_position = $is_edit_mode ? ( get_post_meta( $story_id, '_fictop_author_notes_position', true ) ?: 'below' ) : 'below';
					$notes_content  = $is_edit_mode ? get_post_meta( $story_id, '_fictop_author_notes', true ) : '';
					if ( isset( $_POST['fictop_author_notes_enabled'] ) ) {
						$notes_enabled = '1';
					}
					if ( isset( $_POST['fictop_author_notes_position'] ) ) {
						$notes_position = ( 'above' === $_POST['fictop_author_notes_position'] ) ? 'above' : 'below';
					}
					if ( isset( $_POST['fictop_author_notes'] ) ) {
						$notes_content = wp_kses_post( wp_unslash( $_POST['fictop_author_notes'] ) );
					}
					?>

					<div class="fictop-form-content">

						<!-- Story Title -->
						<div class="fictop-form-field">
							<label for="fictop_story_title"><?php esc_html_e( 'Story Title', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<input
								type="text"
								id="fictop_story_title"
								name="fictop_story_title"
								class="fictop-input"
								maxlength="200"
								required
								value="<?php echo isset( $_POST['fictop_story_title'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_story_title'] ) ) ) : ( $is_edit_mode ? esc_attr( $story->post_title ) : '' ); ?>"
							/>
						</div>

						<!-- Story Introduction -->
						<div class="fictop-form-field">
							<label for="fictop_story_intro"><?php esc_html_e( 'Story Introduction', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<textarea
								id="fictop_story_intro"
								name="fictop_story_introduction"
								class="fictop-textarea"
								rows="8"
								maxlength="10000"
								required
							><?php echo isset( $_POST['fictop_story_introduction'] ) ? esc_html( wp_kses_post( wp_unslash( $_POST['fictop_story_introduction'] ) ) ) : ( $is_edit_mode ? esc_html( $story->post_excerpt ) : '' ); ?></textarea>
						</div>

						<!-- Author's Notes -->
						<div class="fictop-form-field fictop-author-notes-field">
							<label>
								<input type="checkbox" name="fictop_author_notes_enabled" value="1" class="fictop-author-notes-toggle" <?php checked( '1', $notes_enabled ); ?> />
								<?php esc_html_e( "Enable Author's Notes", 'fictopolis' ); ?>
							</label>
							<div class="fictop-author-notes-options" <?php echo '1' !== $notes_enabled ? 'style="display:none;"' : ''; ?>>
								<div class="fictop-author-notes-position-row">
									<span><?php esc_html_e( 'Notes', 'fictopolis' ); ?></span>
									<select name="fictop_author_notes_position" class="fictop-select">
										<option value="above" <?php selected( 'above', $notes_position ); ?>><?php esc_html_e( 'above', 'fictopolis' ); ?></option>
										<option value="below" <?php selected( 'below', $notes_position ); ?>><?php esc_html_e( 'below', 'fictopolis' ); ?></option>
									</select>
									<span><?php esc_html_e( 'the story content', 'fictopolis' ); ?></span>
								</div>
								<?php
								wp_editor( $notes_content, 'fictop_story_author_notes', array(
									'textarea_name' => 'fictop_author_notes',
									'media_buttons' => false,
									'teeny'         => false,
									'quicktags'     => false,
									'tinymce'       => array(
										'toolbar1'  => 'bold italic underline bullist numlist blockquote undo redo',
										'toolbar2'  => '',
										'menubar'   => false,
										'statusbar' => true,
										'resize'    => 'vertical',
										'height'    => 220,
									),
								) );
								?>
							</div>
						</div>
					</div>

					<?php
					$is_cc = 'creative-commons' === $story_licence_type;
					?>
					<div class="fictop-form-content fictop-auto-columns">
						<?php if ( class_exists( 'Fictop_Licence' ) && Fictop_Licence::is_enabled() ) : ?>
							<div class="fictop-form-field fictop-licence-field">
								<label><?php esc_html_e( 'Licence', 'fictopolis' ); ?></label>
								<select id="fictop_story_licence_type" class="fictop-select fictop-licence-select">
									<option value="all-rights-reserved" <?php selected( $story_licence_type, 'all-rights-reserved' ); ?>><?php esc_html_e( 'All Rights Reserved', 'fictopolis' ); ?></option>
									<option value="creative-commons" <?php selected( $story_licence_type, 'creative-commons' ); ?>><?php esc_html_e( 'Creative Commons', 'fictopolis' ); ?></option>
									<option value="public-domain" <?php selected( $story_licence_type, 'public-domain' ); ?>><?php esc_html_e( 'Public Domain / CC0', 'fictopolis' ); ?></option>
								</select>

								<div class="fictop-licence-details" aria-live="polite">
									<div class="fictop-licence-detail<?php echo 'all-rights-reserved' === $story_licence_type ? ' is-active' : ''; ?>" data-licence-detail="all-rights-reserved">
										<h4><?php esc_html_e( 'All Rights Reserved', 'fictopolis' ); ?></h4>
										<p class="description fictop-licence-explanation"><?php esc_html_e( 'People can read it here, but they cannot repost, translate, adapt, or sell it without asking you first.', 'fictopolis' ); ?></p>
										<p class="description fictop-licence-warning"><?php esc_html_e( 'Use this when you want to keep full control over reuse.', 'fictopolis' ); ?></p>
									</div>

									<div class="fictop-licence-detail<?php echo $is_cc ? ' is-active' : ''; ?>" data-licence-detail="creative-commons">
										<h4><?php esc_html_e( 'Creative Commons', 'fictopolis' ); ?></h4>
										<p class="description fictop-licence-explanation"><?php esc_html_e( 'You choose what others are allowed to do with your text, and the site maps those choices to the correct CC licence below.', 'fictopolis' ); ?></p>

										<div id="fictop-cc-toggles" class="fictop-cc-toggles" style="display: <?php echo $is_cc ? 'block' : 'none'; ?>;">
											<div class="fictop-cc-toggle-row">
												<span class="fictop-cc-toggle-label">
													<?php esc_html_e( 'Allow reposting / sharing (with credit)', 'fictopolis' ); ?>
												</span>
												<span class="fictop-cc-toggle-value fictop-cc-always-on"><?php esc_html_e( 'Always on', 'fictopolis' ); ?></span>
											</div>

											<div class="fictop-cc-toggle-row">
												<label for="fictop_cc_commercial">
													<?php esc_html_e( 'Allow commercial use?', 'fictopolis' ); ?>
													<span class="fictop-tooltip" title="<?php esc_attr_e( 'Commercial = someone can make money from it. For example: selling it, putting it behind a paywall, printing it, or monetizing videos/audiobooks with ads/sponsors.', 'fictopolis' ); ?>">(?)</span>
												</label>
												<select id="fictop_cc_commercial" class="fictop-select fictop-select-inline">
													<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
													<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
												</select>
											</div>

											<div class="fictop-cc-toggle-row">
												<label for="fictop_cc_modifications">
													<?php esc_html_e( 'Allow modifications?', 'fictopolis' ); ?>
													<span class="fictop-tooltip" title="<?php esc_attr_e( 'This includes translating, rewriting, making an audio version, or using it as a base.', 'fictopolis' ); ?>">(?)</span>
												</label>
												<select id="fictop_cc_modifications" class="fictop-select fictop-select-inline">
													<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
													<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
												</select>
											</div>

											<div class="fictop-cc-toggle-row" id="fictop-cc-sharealike-row">
												<label for="fictop_cc_sharealike">
													<?php esc_html_e( 'Require ShareAlike?', 'fictopolis' ); ?>
													<span class="fictop-tooltip" title="<?php esc_attr_e( 'If someone adapts your work, they must share it under the same rules.', 'fictopolis' ); ?>">(?)</span>
												</label>
												<select id="fictop_cc_sharealike" class="fictop-select fictop-select-inline">
													<option value="no"><?php esc_html_e( 'No', 'fictopolis' ); ?></option>
													<option value="yes"><?php esc_html_e( 'Yes', 'fictopolis' ); ?></option>
												</select>
											</div>

											<p class="description fictop-cc-result">
												<?php esc_html_e( 'Selected licence:', 'fictopolis' ); ?>
												<strong id="fictop-cc-result-label">CC BY</strong>
											</p>
										</div>
									</div>

									<div class="fictop-licence-detail<?php echo 'public-domain' === $story_licence_type ? ' is-active' : ''; ?>" data-licence-detail="public-domain">
										<h4><?php esc_html_e( 'Public Domain / CC0', 'fictopolis' ); ?></h4>
										<p class="description fictop-licence-explanation"><?php esc_html_e( 'Anyone can copy, remix, repost, translate, and even sell it without asking you first.', 'fictopolis' ); ?></p>
										<p class="description fictop-licence-warning"><?php esc_html_e( 'Only choose this if you truly do not care how it is used.', 'fictopolis' ); ?></p>
									</div>
								</div>

								<input type="hidden" id="fictop_story_licence" name="fictop_story_licence" value="<?php echo esc_attr( $story_licence ); ?>">

								<p class="description fictop-licence-footer"><?php esc_html_e( 'This controls rights over your original text. It doesn\'t give anyone rights over the original fandom/characters.', 'fictopolis' ); ?></p>
								<p class="description fictop-licence-hint"><?php esc_html_e( 'Not sure? Pick All Rights Reserved.', 'fictopolis' ); ?></p>
							</div>
						<?php endif; ?>

						<?php if ( $can_edit_publish_date ) : ?>
							<div class="fictop-form-field">
								<label for="fictop_story_publish_date"><?php esc_html_e( 'Publication Date', 'fictopolis' ); ?></label>
								<input
									type="date"
									id="fictop_story_publish_date"
									name="fictop_story_publish_date"
									class="fictop-input"
									max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
									value="<?php echo esc_attr( $story_publish_date ); ?>"
								/>
								<p class="description"><?php esc_html_e( 'Changing this date does not count as a update for inactivity status.', 'fictopolis' ); ?></p>
							</div>
						<?php endif; ?>

						<!-- Genres -->
						<div class="fictop-form-field">
							<label><?php esc_html_e( 'Genres', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<div class="fictop-checkboxes fictop-checkboxes-grid">
								<?php
								$genres = get_terms( array(
									'taxonomy' => 'fictopolis_genre',
									'hide_empty' => false,
								) );

								foreach ( $genres as $genre ) {
									$is_checked = isset( $_POST['fictop_story_genres'] ) ?
										in_array( $genre->term_id, (array) $_POST['fictop_story_genres'] ) :
										( $is_edit_mode && in_array( $genre->term_id, $current_genres ) );
									?>
									<label class="fictop-checkbox-label">
										<input
											type="checkbox"
											name="fictop_story_genres[]"
											value="<?php echo esc_attr( $genre->term_id ); ?>"
											class="fictop-checkbox"
											<?php checked( $is_checked ); ?>
										/>
										<?php echo esc_html( $genre->name ); ?>
									</label>
									<?php
								}
								?>
							</div>
						</div>

						<!-- Status -->
						<div class="fictop-form-field">
							<label for="fictop_story_status"><?php esc_html_e( 'Status', 'fictopolis' ); ?><?php fictop_required_field_indicator(); ?></label>
							<select id="fictop_story_status" name="fictop_story_status" class="fictop-select" required>
								<option value=""><?php esc_html_e( 'Select a status...', 'fictopolis' ); ?></option>
								<?php
								$statuses = get_terms( array(
									'taxonomy' => 'fictopolis_status',
									'hide_empty' => false,
								) );

								foreach ( $statuses as $status ) {
									$posted_status = isset( $_POST['fictop_story_status'] ) ? absint( $_POST['fictop_story_status'] ) : 0;
									$is_selected = isset( $_POST['fictop_story_status'] ) ?
										$posted_status === absint( $status->term_id ) :
										( $is_edit_mode ? absint( $current_status ) === absint( $status->term_id ) : $default_create_status === absint( $status->term_id ) );
									?>
									<option value="<?php echo esc_attr( $status->term_id ); ?>" <?php selected( $is_selected ); ?>>
										<?php echo esc_html( $status->name ); ?>
									</option>
									<?php
								}
								?>
							</select>
						</div>

						<?php if ( class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) : ?>
							<!-- Original Work -->
							<div class="fictop-form-field">
								<label><?php esc_html_e( 'Original Work', 'fictopolis' ); ?></label>
								<label class="fictop-checkbox-label">
									<input
										type="checkbox"
										name="fictop_is_original_work"
										value="1"
										class="fictop-checkbox"
										<?php checked( $is_original_work ); ?>
									/>
									<?php esc_html_e( 'This story is an original work', 'fictopolis' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Original works do not use fandom tags.', 'fictopolis' ); ?></p>
							</div>

							<!-- Fandoms -->
							<?php
							echo fictop_render_fandom_multiselect_field( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
								array(
									'wrapper_class'       => 'fictop-form-field fictop-fandoms-field',
									'input_id'            => 'fictop_fandom_search',
									'selected_fandoms'    => $current_fandom_labels,
									'trigger_placeholder' => __( 'Select Fandoms', 'fictopolis' ),
									'search_placeholder'  => __( 'Search fandoms...', 'fictopolis' ),
									'description'         => __( 'Select up to 5 fandoms. Search requires at least 2 characters.', 'fictopolis' ),
								)
							);
							?>
						<?php endif; ?>

						<?php $current_language_id = 0; ?>
						<?php if ( class_exists( 'Fictop_Languages' ) && Fictop_Languages::is_enabled() ) : ?>
							<?php
							// Get current language for edit mode, or default to WP site language for new stories
							if ( $is_edit_mode ) {
								$current_language_id = Fictop_Languages::get_story_language_id( $story_id );
							} else {
								// Default to WordPress locale with explicit pt/es/zh fallback priority.
								$site_locale = strtolower( str_replace( '_', '-', (string) get_locale() ) );
								$site_locale_base   = strtok( $site_locale, '-' );
								$candidates = array();

								if ( 'pt' === $site_locale_base ) {
									$candidates = ( 'pt-br' === $site_locale )
										? array( 'pt-br', 'pt', 'en' )
										: array( 'pt', 'pt-br', 'en' );
								} elseif ( 'es' === $site_locale_base ) {
									$candidates = ( 'es-es' === $site_locale || 'es' === $site_locale )
										? array( 'es-es', 'es-419', 'en' )
										: array( 'es-419', 'es-es', 'en' );
								} elseif ( 'zh' === $site_locale_base ) {
									$candidates = in_array( $site_locale, array( 'zh-tw', 'zh-hk' ), true )
										? array( 'zh-hant', 'zh', 'en' )
										: array( 'zh-hans', 'zh', 'en' );
								} elseif ( 'tl' === $site_locale_base ) {
									$candidates = array( 'fil', 'en' );
								} else {
									$candidates = array( $site_locale, $site_locale_base, 'en' );
								}

								$candidates = array_values( array_unique( array_filter( array_map( 'sanitize_title', $candidates ) ) ) );
								foreach ( $candidates as $candidate_slug ) {
									$wp_lang = Fictop_Languages::get_by_slug( $candidate_slug );
									if ( $wp_lang && ! empty( $wp_lang['is_active'] ) ) {
										$current_language_id = (int) $wp_lang['id'];
										break;
									}
								}
							}
							// Check for POST data
							if ( isset( $_POST['fictop_story_language'] ) ) {
								$current_language_id = absint( $_POST['fictop_story_language'] );
							}
							$available_languages = Fictop_Languages::get_active_languages();
							?>
							<!-- Language -->
							<div class="fictop-form-field">
								<label for="fictop_story_language"><?php esc_html_e( 'Language', 'fictopolis' ); ?></label>
								<select id="fictop_story_language" name="fictop_story_language" class="fictop-select">
									<option value=""><?php esc_html_e( 'Select a language...', 'fictopolis' ); ?></option>
									<?php foreach ( $available_languages as $lang ) : ?>
										<?php
										$lang_label = esc_html( $lang['name'] );
										if ( ! empty( $lang['native_name'] ) && $lang['native_name'] !== $lang['name'] ) {
											$lang_label .= ' (' . esc_html( $lang['native_name'] ) . ')';
										}
										?>
										<option value="<?php echo esc_attr( $lang['id'] ); ?>" <?php selected( $current_language_id, $lang['id'] ); ?>>
											<?php echo esc_html( $lang_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Select the language your story is written in.', 'fictopolis' ); ?></p>
							</div>
						<?php endif; ?>

						<?php if ( class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) : ?>
							<?php
							$current_translation_siblings = $is_edit_mode ? Fictop_Translations::get_translation_siblings( $story_id, false ) : array();
							?>
							<!-- Translation Links -->
							<div class="fictop-form-field fictop-translations-field" data-story-id="<?php echo esc_attr( $story_id ); ?>" data-story-language="<?php echo esc_attr( $current_language_id ); ?>">
								<label for="fictop_translation_search"><?php esc_html_e( 'Linked Translations', 'fictopolis' ); ?></label>
								<div class="fictop-pill-input-wrapper">
									<div class="fictop-selected-translations fictop-pill-values" aria-live="polite">
										<?php foreach ( $current_translation_siblings as $sibling ) : ?>
											<span class="fictop-pill-value" data-id="<?php echo esc_attr( $sibling['story_id'] ); ?>">
												<span class="fictop-pill-value-text"><?php echo esc_html( $sibling['title'] . ' - ' . $sibling['language_label'] ); ?></span>
												<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove translation link', 'fictopolis' ); ?>">&times;</button>
												<input type="hidden" name="fictop_story_translations[]" value="<?php echo esc_attr( $sibling['story_id'] ); ?>">
											</span>
										<?php endforeach; ?>
									</div>
									<input
										type="text"
										id="fictop_translation_search"
										class="fictop-input fictop-pill-input"
										autocomplete="off"
										placeholder="<?php esc_attr_e( 'Search your stories to link as translation...', 'fictopolis' ); ?>"
									/>
								</div>
								<div class="fictop-translation-results" role="listbox" aria-label="<?php esc_attr_e( 'Translation search results', 'fictopolis' ); ?>"></div>
								<p class="description"><?php esc_html_e( 'Link other stories you wrote in different languages as translations of this story. Genres, fandoms, and warnings will stay synchronized across linked translations. Changes here will automatically update the sister translated stories, and their changes will update this story as well.', 'fictopolis' ); ?></p>
							</div>
						<?php endif; ?>

						<?php if ( class_exists( 'Fictop_Coauthors' ) && Fictop_Coauthors::is_enabled() ) : ?>
							<div class="fictop-form-field fictop-coauthors-field" data-story-id="<?php echo esc_attr( $story_id ); ?>" data-max-coauthors="<?php echo esc_attr( Fictop_Coauthors::MAX_COAUTHORS ); ?>">
								<label for="fictop_coauthor_search"><?php esc_html_e( 'Co-Authors', 'fictopolis' ); ?></label>
								<input
									type="text"
									id="fictop_coauthor_search"
									class="fictop-input"
									autocomplete="off"
									placeholder="<?php esc_attr_e( 'Search users to invite as co-authors...', 'fictopolis' ); ?>"
								/>
								<div class="fictop-coauthor-results" role="listbox" aria-label="<?php esc_attr_e( 'Co-author search results', 'fictopolis' ); ?>"></div>
								<div class="fictop-selected-coauthors fictop-pill-values" aria-live="polite">
									<?php foreach ( $current_coauthors as $coauthor ) : ?>
										<?php
										$coauthor_id = isset( $coauthor['id'] ) ? absint( $coauthor['id'] ) : 0;
										$coauthor_name = isset( $coauthor['display_name'] ) ? (string) $coauthor['display_name'] : '';
										$coauthor_status = isset( $coauthor['status'] ) ? sanitize_key( $coauthor['status'] ) : '';
										if ( ! $coauthor_id || '' === $coauthor_name ) {
											continue;
										}
										?>
										<span class="fictop-pill-value" data-id="<?php echo esc_attr( $coauthor_id ); ?>" data-status="<?php echo esc_attr( $coauthor_status ); ?>">
											<?php echo wp_kses_post( get_avatar( $coauthor_id, 20, '', $coauthor_name, array( 'class' => 'fictop-coauthor-avatar', 'loading' => 'lazy' ) ) ); ?>
											<span class="fictop-pill-value-text"><?php echo esc_html( $coauthor_name ); ?></span>
											<?php if ( 'pending' === $coauthor_status ) : ?>
												<span class="fictop-badge is-muted" data-badge-type="status" data-badge-scope="coauthor-status" data-status="pending"><?php esc_html_e( 'Pending', 'fictopolis' ); ?></span>
											<?php endif; ?>
											<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove co-author', 'fictopolis' ); ?>">&times;</button>
											<input type="hidden" name="fictop_story_coauthors[]" value="<?php echo esc_attr( $coauthor_id ); ?>">
										</span>
									<?php endforeach; ?>
								</div>
								<p class="description">
									<?php
									printf(
										/* translators: %d: max co-authors per story. */
										esc_html__( 'Invite up to %d co-authors. Accepted co-authors can edit story metadata and chapters. Pending users can preview the story until they accept or refuse.', 'fictopolis' ),
										absint( Fictop_Coauthors::MAX_COAUTHORS )
									);
									?>
								</p>
							</div>
						<?php endif; ?>

						<?php
						// ========================================================================
						// CUSTOM TAXONOMIES SECTION
						// ========================================================================
						if ( class_exists( 'Fictop_Custom_Taxonomies' ) ) :
							$custom_taxonomies = Fictop_Custom_Taxonomies::get_active_taxonomies();
							foreach ( $custom_taxonomies as $custom_taxonomy ) :
								$custom_terms = Fictop_Custom_Taxonomies::get_active_terms( $custom_taxonomy['id'] );
								if ( empty( $custom_terms ) ) {
									continue;
								}

								// Get current values for edit mode
								$current_term_ids = array();
								if ( $is_edit_mode ) {
									$current_term_ids = Fictop_Custom_Taxonomies::get_story_term_ids( $story_id, $custom_taxonomy['id'] );
								}
								// Check for POST data
								$post_key = 'fictop_custom_' . $custom_taxonomy['slug'];
								if ( isset( $_POST[ $post_key ] ) ) {
									$current_term_ids = array_map( 'absint', (array) $_POST[ $post_key ] );
								}
								?>
								<?php $ct_display_format = isset( $custom_taxonomy['display_format'] ) ? $custom_taxonomy['display_format'] : 'grid'; ?>
								<div class="fictop-form-field">
									<label for="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>"><?php echo esc_html( $custom_taxonomy['name'] ); ?></label>
									<?php if ( 'single' === $custom_taxonomy['selection_type'] ) : ?>
										<select id="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>" name="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>" class="fictop-select">
											<option value=""><?php esc_html_e( 'Select...', 'fictopolis' ); ?></option>
											<?php foreach ( $custom_terms as $term ) : ?>
												<option value="<?php echo esc_attr( $term['id'] ); ?>" <?php selected( in_array( (int) $term['id'], $current_term_ids, true ) ); ?>>
													<?php echo esc_html( $term['name'] ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									<?php elseif ( 'dropdown' === $ct_display_format ) : ?>
										<!-- Multi-select dropdown -->
										<?php
										$ct_selected_names = array();
										foreach ( $custom_terms as $term ) {
											if ( in_array( (int) $term['id'], $current_term_ids, true ) ) {
												$ct_selected_names[] = $term['name'];
											}
										}
										$ct_placeholder = sprintf(
											/* translators: %s: taxonomy name */
											esc_attr__( 'Select %s...', 'fictopolis' ),
											esc_attr( strtolower( $custom_taxonomy['name'] ) )
										);
										?>
										<div class="multi-select fictop-custom-multiselect" data-placeholder="<?php echo esc_attr( $ct_placeholder ); ?>">
											<button type="button" class="multi-select__trigger" aria-haspopup="listbox">
												<?php
												if ( ! empty( $ct_selected_names ) ) {
													if ( count( $ct_selected_names ) <= 2 ) {
														echo esc_html( implode( ', ', $ct_selected_names ) );
													} else {
														printf(
															/* translators: %d: number of items selected */
															esc_html__( '%d selected', 'fictopolis' ),
															count( $ct_selected_names )
														);
													}
												} else {
													echo esc_html( $ct_placeholder );
												}
												?>
											</button>
											<div class="multi-select__dropdown">
												<?php foreach ( $custom_terms as $term ) : ?>
													<?php $is_checked = in_array( (int) $term['id'], $current_term_ids, true ); ?>
													<label>
														<input type="checkbox" name="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $term['id'] ); ?>" <?php checked( $is_checked ); ?>>
														<span class="fictop-custom-term-name"><?php echo esc_html( $term['name'] ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</div>
									<?php elseif ( 'search' === $ct_display_format ) : ?>
										<!-- Searchable field -->
										<div class="fictop-custom-search-field" data-taxonomy="<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>" data-taxonomy-id="<?php echo esc_attr( $custom_taxonomy['id'] ); ?>">
											<div class="fictop-pill-input-wrapper">
												<div class="fictop-selected-custom-terms fictop-pill-values" aria-live="polite">
													<?php foreach ( $custom_terms as $term ) : ?>
														<?php if ( in_array( (int) $term['id'], $current_term_ids, true ) ) : ?>
															<span class="fictop-pill-value" data-id="<?php echo esc_attr( $term['id'] ); ?>">
																<span class="fictop-pill-value-text"><?php echo esc_html( $term['name'] ); ?></span>
																<button type="button" class="fictop-pill-value-remove" aria-label="<?php esc_attr_e( 'Remove', 'fictopolis' ); ?>">&times;</button>
																<input type="hidden" name="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $term['id'] ); ?>">
															</span>
														<?php endif; ?>
													<?php endforeach; ?>
												</div>
												<input
													type="text"
													class="fictop-input fictop-pill-input fictop-custom-search-input"
													autocomplete="off"
													placeholder="<?php printf( /* translators: %s: taxonomy name */ esc_attr__( 'Search %s...', 'fictopolis' ), esc_attr( strtolower( $custom_taxonomy['name'] ) ) ); ?>"
												/>
											</div>
											<div class="fictop-custom-search-results" role="listbox" aria-label="<?php printf( /* translators: %s: taxonomy name */ esc_attr__( '%s search results', 'fictopolis' ), esc_attr( $custom_taxonomy['name'] ) ); ?>"></div>
											<p class="description"><?php esc_html_e( 'Type at least 2 characters to search.', 'fictopolis' ); ?></p>
										</div>
									<?php else : ?>
										<!-- Grid (default for multi) -->
										<div class="fictop-checkboxes fictop-checkboxes-grid">
											<?php foreach ( $custom_terms as $term ) : ?>
												<?php $is_checked = in_array( (int) $term['id'], $current_term_ids, true ); ?>
												<label class="fictop-checkbox-label">
													<input type="checkbox" name="fictop_custom_<?php echo esc_attr( $custom_taxonomy['slug'] ); ?>[]" value="<?php echo esc_attr( $term['id'] ); ?>" class="fictop-checkbox" <?php checked( $is_checked ); ?>>
													<?php echo esc_html( $term['name'] ); ?>
												</label>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
								<?php
							endforeach;
						endif;
						?>

						<?php
						// ========================================================================
						// WARNINGS AND TAGS SECTION (Phase 4.1)
						// ========================================================================
						?>

						<!-- Content Warnings -->
						<?php
						$enable_warnings = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_warnings', true ) : true;
						$enable_tags     = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_tags', true ) : true;

						$available_warnings = array();
						if ( $enable_warnings && class_exists( 'Fictop_Warnings' ) ) {
							$available_warnings = Fictop_Warnings::get_available_warnings();
						}
						$current_warnings = array();
						if ( $enable_warnings && $is_edit_mode && class_exists( 'Fictop_Warnings' ) ) {
							$story_warnings = Fictop_Warnings::get_story_warnings( $story_id );
							$current_warnings = wp_list_pluck( $story_warnings, 'id' );
						}
						?>
						<?php if ( $enable_warnings && ! empty( $available_warnings ) ) : ?>
						<div class="fictop-form-field">
							<label><?php esc_html_e( 'Content Warnings', 'fictopolis' ); ?></label>
							<div class="multi-select fictop-warnings-multiselect" data-placeholder="<?php esc_attr_e( 'Select warnings...', 'fictopolis' ); ?>">
								<button type="button" class="multi-select__trigger" aria-haspopup="listbox">
									<?php esc_html_e( 'Select warnings...', 'fictopolis' ); ?>
								</button>
								<div class="multi-select__dropdown">
									<?php foreach ( $available_warnings as $warning ) : ?>
										<?php
										$is_checked = isset( $_POST['fictop_story_warnings'] ) ?
											in_array( $warning['id'], (array) $_POST['fictop_story_warnings'] ) :
											( $is_edit_mode && in_array( $warning['id'], $current_warnings ) );
										$age_class = function_exists( 'fictop_get_age_badge_class' ) ? fictop_get_age_badge_class( $warning['min_age'], 'fictop-warning-age-' ) : 'fictop-warning-age-18-plus';
										$age_modifier_class = function_exists( 'fictop_get_age_badge_class' ) ? fictop_get_age_badge_class( $warning['min_age'] ) : 'is-age-18-plus';
										$age_label = function_exists( 'fictop_get_age_display_label' ) ? fictop_get_age_display_label( $warning['min_age'], false ) : (string) $warning['min_age'];
										if ( '' === $age_label ) {
											$age_label = (string) $warning['min_age'];
										}
										?>
										<label class="fictop-warning-item <?php echo esc_attr( $age_class ); ?>" title="<?php echo esc_attr( $warning['description'] ); ?>">
											<input
												type="checkbox"
												name="fictop_story_warnings[]"
												value="<?php echo esc_attr( $warning['id'] ); ?>"
												class="fictop-checkbox"
												<?php checked( $is_checked ); ?>
											/>
											<span class="fictop-warning-name"><?php echo esc_html( $warning['name'] ); ?></span>
											<span class="fictop-badge fictop-badge--age <?php echo esc_attr( $age_modifier_class ); ?>"><?php echo esc_html( $age_label ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'Select content warnings that apply to your story. Warnings affect the minimum age rating.', 'fictopolis' ); ?></p>
						</div>
						<?php endif; ?>

						<!-- Visible Tags -->
						<?php
						$current_visible_tags = array();
						if ( $enable_tags && $is_edit_mode && function_exists( 'fictop_get_visible_tags' ) ) {
							$current_visible_tags = fictop_get_visible_tags( $story_id );
						}
						$visible_tags_value = isset( $_POST['fictop_visible_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_visible_tags'] ) ) : implode( ', ', $current_visible_tags );
						?>
						<?php if ( $enable_tags ) : ?>
							<div class="fictop-form-field">
								<label for="fictop_visible_tags_input"><?php esc_html_e( 'Visible Tags', 'fictopolis' ); ?></label>
								<div class="fictop-tags-input-wrapper">
									<div class="fictop-pill-values fictop-tags-pills" data-target="fictop_visible_tags" aria-live="polite"></div>
									<input
										type="text"
										id="fictop_visible_tags_input"
										class="fictop-tags-typing"
										placeholder="<?php esc_attr_e( 'Type a tag and press Enter or comma...', 'fictopolis' ); ?>"
										data-max-tags="<?php echo esc_attr( defined( 'FICTOP_MAX_VISIBLE_TAGS' ) ? FICTOP_MAX_VISIBLE_TAGS : 5 ); ?>"
										data-target="fictop_visible_tags"
									/>
								</div>
								<input
									type="hidden"
									id="fictop_visible_tags"
									name="fictop_visible_tags"
									value="<?php echo esc_attr( $visible_tags_value ); ?>"
								/>
								<p class="description">
									<?php
									printf(
										/* translators: %d: Maximum number of visible tags */
										esc_html__( 'Add up to %d tags to further help classify your story. Press Enter or comma to add each tag.', 'fictopolis' ),
										absint( FICTOP_MAX_VISIBLE_TAGS )
									);
									?>
								</p>
							</div>
						<?php endif; ?>

						<!-- Invisible Tags (for search only) -->
						<?php
						$current_invisible_tags = array();
						if ( $enable_tags && $is_edit_mode && function_exists( 'fictop_get_invisible_tags' ) ) {
							$current_invisible_tags = fictop_get_invisible_tags( $story_id );
						}
						$invisible_tags_value = isset( $_POST['fictop_invisible_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['fictop_invisible_tags'] ) ) : implode( ', ', $current_invisible_tags );
						?>
						<?php if ( $enable_tags ) : ?>
							<div class="fictop-form-field">
								<label for="fictop_invisible_tags_input"><?php esc_html_e( 'Search Tags (Hidden)', 'fictopolis' ); ?></label>
								<div class="fictop-tags-input-wrapper">
									<div class="fictop-pill-values fictop-tags-pills" data-target="fictop_invisible_tags" aria-live="polite"></div>
									<input
										type="text"
										id="fictop_invisible_tags_input"
										class="fictop-tags-typing"
										placeholder="<?php esc_attr_e( 'Type a tag and press Enter or comma...', 'fictopolis' ); ?>"
										data-max-tags="<?php echo esc_attr( defined( 'FICTOP_MAX_INVISIBLE_TAGS' ) ? FICTOP_MAX_INVISIBLE_TAGS : 10 ); ?>"
										data-target="fictop_invisible_tags"
									/>
								</div>
								<input
									type="hidden"
									id="fictop_invisible_tags"
									name="fictop_invisible_tags"
									value="<?php echo esc_attr( $invisible_tags_value ); ?>"
								/>
								<p class="description">
									<?php
									printf(
										/* translators: %d: Maximum number of invisible tags */
										esc_html__( 'Add up to %d search tags. These will not be visible, but they will help your story appear in search results when someone looks for them. Press Enter or a comma to add each tag.', 'fictopolis' ),
										absint( FICTOP_MAX_INVISIBLE_TAGS )
									);
									?>
								</p>
							</div>
						<?php endif; ?>

						<!-- Featured Image -->
						<div class="fictop-form-field fictop-has-dropzone">
							<label for="fictop_story_image"><?php esc_html_e( 'Featured Image', 'fictopolis' ); ?></label>

							<?php if ( fictop_current_user_can_add_images() ) : ?>
							<!-- Dropzone for choosing or uploading an image -->
							<div
								id="fictop_story_image_dropzone"
								class="fictop-image-dropzone"
								data-target="#fictop_story_image"
								data-title="<?php esc_attr_e( 'Select Story Cover Image', 'fictopolis' ); ?>"
								role="button"
								tabindex="0"
								aria-label="<?php esc_attr_e( 'Click or drag to upload story cover image', 'fictopolis' ); ?>"
							>
								<div class="fictop-dropzone-placeholder">
									<span class="fictop-dropzone-placeholder-icon dashicons dashicons-cloud-upload" aria-hidden="true"></span>
									<span class="fictop-dropzone-placeholder-text"><?php esc_html_e( 'Click to select image', 'fictopolis' ); ?></span>
									<span class="fictop-dropzone-placeholder-hint"><?php esc_html_e( 'or drag and drop here', 'fictopolis' ); ?></span>
								</div>
							</div>
							<?php endif; ?>

							<!-- Image URL (filled in by the dropzone) -->
							<input
								type="url"
								id="fictop_story_image"
								name="fictop_story_image"
								class="fictop-input"
								value="<?php echo isset( $_POST['fictop_story_image'] ) ? esc_attr( esc_url_raw( wp_unslash( $_POST['fictop_story_image'] ) ) ) : ( $is_edit_mode ? esc_attr( $featured_image ) : '' ); ?>"
								placeholder="<?php esc_attr_e( 'Image URL will appear here', 'fictopolis' ); ?>"
								aria-label="<?php esc_attr_e( 'Story cover image URL', 'fictopolis' ); ?>"
							/>
							<p class="description">
								<?php echo esc_html( fictop_current_user_can_add_images() ? __( 'Select an image or enter a URL directly.', 'fictopolis' ) : __( 'Enter the URL of an image.', 'fictopolis' ) ); ?>
							</p>
						</div>

						<!-- Enable Comments -->
						<?php
						$comments_enabled = $is_edit_mode ? get_post_meta( $story_id, '_fictop_comments_enabled', true ) : '1';
						if ( '' === $comments_enabled ) {
							$comments_enabled = '1';
						}
						if ( isset( $_POST['fictop_comments_enabled'] ) ) {
							$comments_enabled = '1';
						} elseif ( ! empty( $_POST ) ) {
							$comments_enabled = '0';
						}
						$global_comments = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_comments', true ) : true;
						?>
						<div class="fictop-form-field fictop-comment-option">
							<div class="fictop-comment-toggle-row">
								<label for="fictop_comments_enabled" class="fictop-comment-toggle-label">
									<?php esc_html_e( 'Comments', 'fictopolis' ); ?>
								</label>
								<label class="fictop-switch fictop-comment-switch<?php echo ! $global_comments ? ' is-disabled' : ''; ?>">
									<input
										type="checkbox"
										id="fictop_comments_enabled"
										name="fictop_comments_enabled"
										value="1"
										<?php checked( '1', $comments_enabled ); ?>
										<?php disabled( ! $global_comments ); ?>
									/>
									<span class="fictop-slider round" aria-hidden="true">
										<span class="fictop-slider-state fictop-slider-state-off"><?php esc_html_e( 'Off', 'fictopolis' ); ?></span>
										<span class="fictop-slider-state fictop-slider-state-on"><?php esc_html_e( 'On', 'fictopolis' ); ?></span>
									</span>
								</label>
							</div>
							<?php if ( ! $global_comments ) : ?>
								<input type="hidden" name="fictop_comments_enabled" value="<?php echo esc_attr( $comments_enabled ); ?>" />
								<p class="description"><?php esc_html_e( 'Comments are disabled globally by the site administrator.', 'fictopolis' ); ?></p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Allow comments on this story and its chapters. You can disable comments on individual chapters.', 'fictopolis' ); ?></p>
							<?php endif; ?>
						</div>
					</div>

					<!-- Hidden fields -->
					<?php if ( $is_edit_mode ) : ?>
						<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $story_id ); ?>" />
					<?php endif; ?>
					<input type="hidden" name="fictop_story_form_mode" value="<?php echo esc_attr( $form_mode ); ?>" />

					<!-- Form Actions -->
					<div class="fictop-form-actions">
						<?php if ( ! $is_edit_mode ) : ?>
							<!-- CREATE MODE -->
							<button type="submit" name="fictop_form_action" value="add_chapter" class="fictop-button">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt' ) ); ?>
							</button>
							<button type="submit" name="fictop_form_action" value="save_draft" class="fictop-button secondary">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save as Hidden', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
							</button>
							<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button secondary">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Cancel', 'fictopolis' ), 'dashicons-no-alt' ) ); ?>
							</a>
						<?php else : ?>
							<!-- EDIT MODE -->
							<?php
							$current_post_status    = get_post_status( $story_id );
							$is_published           = 'publish' === $current_post_status;
							$has_published_chapters = ! empty( get_posts( array(
								'post_type'      => 'fictopolis_chapter',
								'post_parent'    => $story_id,
								'post_status'    => 'publish',
								'posts_per_page' => 1,
								'fields'         => 'ids',
							) ) );
							?>

							<!-- Update: saves changes only, disabled until form is dirty -->
							<button type="submit" name="fictop_form_action" value="update" class="fictop-button" id="update-button" disabled>
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Update', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
							</button>

							<!-- Visibility toggle -->
							<?php if ( $is_correction ) : ?>
								<p class="description"><?php esc_html_e( 'Saving does not show the story to the readers.', 'fictopolis' ); ?></p>
							<?php elseif ( $is_published ) : ?>
								<button type="submit" name="fictop_form_action" value="save_draft" class="fictop-button secondary" id="hide-story-button">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide Story', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
								</button>
							<?php else : ?>
								<button type="submit" name="fictop_form_action" value="publish" class="fictop-button secondary" id="make-visible-button">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
								</button>
							<?php endif; ?>

							<!-- View link: only when story is visible -->
							<?php if ( $is_published ) : ?>
								<a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>" class="fictop-button secondary" target="_blank" rel="noopener noreferrer" data-fictop-story-view="1">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
								</a>
							<?php endif; ?>

							<!-- Cancel: always present -->
							<button type="button" class="fictop-button secondary" id="story-back-button">
								<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Reset', 'fictopolis' ), 'dashicons-update' ) ); ?>
							</button>

							<!-- Delete: if user has permission -->
							<?php if ( current_user_can( 'delete_fictopolis_story', $story_id ) ) : ?>
								<button type="button" id="delete-story-button" class="fictop-button danger" data-story-id="<?php echo absint( $story_id ); ?>" data-story-title="<?php echo esc_attr( $story_title ); ?>">
									<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
								</button>
							<?php endif; ?>

							<!-- Warning: shown when story is hidden and has no published chapters -->
							<?php if ( ! $is_correction && ! $is_published && ! $has_published_chapters ) : ?>
								<div class="fictop-message fictop-message-warning">
									<span class="fictop-message-icon" aria-hidden="true">&#9888;</span>
									<span class="fictop-message-content"><?php esc_html_e( 'To make the story visible, you need to make at least one chapter visible.', 'fictopolis' ); ?></span>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<?php echo $fictop_story_messages_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
				</form>
			</div>
		</section>
	</div><!-- /.fictop-content-primary -->

	<!-- Help Sidebar (Create mode only) -->
	<?php if ( ! $is_edit_mode ) : ?>
	<?php
	$help_genres = array();
	$genre_terms = get_terms(
		array(
			'taxonomy'   => 'fictopolis_genre',
			'hide_empty' => false,
		)
	);
	if ( ! is_wp_error( $genre_terms ) && ! empty( $genre_terms ) ) {
		foreach ( $genre_terms as $genre_term ) {
			$name = trim( (string) $genre_term->name );
			if ( '' === $name ) {
				continue;
			}

			$help_genres[] = array(
				'name'        => $name,
				'description' => trim( wp_strip_all_tags( (string) $genre_term->description ) ),
			);
		}
	}

	$help_warnings = array();
	$warnings_enabled_for_help = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_warnings', true ) : true;
	if ( $warnings_enabled_for_help && class_exists( 'Fictop_Warnings' ) ) {
		$available_help_warnings = Fictop_Warnings::get_available_warnings();
		foreach ( (array) $available_help_warnings as $warning ) {
			$name = isset( $warning['name'] ) ? trim( (string) $warning['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}

			$help_warnings[] = array(
				'name'        => $name,
				'description' => isset( $warning['description'] ) ? trim( wp_strip_all_tags( (string) $warning['description'] ) ) : '',
			);
		}
	}
	?>
	<aside class="fictop-content-sidebar" aria-labelledby="help-heading">
		<h2 id="help-heading"><?php esc_html_e( 'Tips & Guidelines', 'fictopolis' ); ?></h2>

		<!-- Tips for Good Story Titles -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="title-tips-heading">
			<h3 id="title-tips-heading">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<?php esc_html_e( 'Tips for Good Story Titles', 'fictopolis' ); ?>
			</h3>
			<ul class="fictop-help-list">
				<li><?php esc_html_e( 'Make it memorable and unique', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Keep it concise (50-100 characters)', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Avoid generic titles like "Untitled"', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Consider including keywords from your story', 'fictopolis' ); ?></li>
			</ul>
		</section>

		<!-- Tips for Writing Good Introductions -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="intro-tips-heading">
			<h3 id="intro-tips-heading">
				<span class="dashicons dashicons-edit" aria-hidden="true"></span>
				<?php esc_html_e( 'Writing Good Story Descriptions', 'fictopolis' ); ?>
			</h3>
			<ul class="fictop-help-list">
				<li><?php esc_html_e( 'Hook readers with the first sentence', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Summarize the main plot without spoilers', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Mention key themes or genres', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'Keep it between 100-300 words', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'If a non-finished story has no qualifying updates for 4 months, it is automatically marked as On Hiatus.', 'fictopolis' ); ?></li>
				<li><?php esc_html_e( 'If a story has no qualifying updates for 10 months, it is automatically marked as Abandoned.', 'fictopolis' ); ?></li>
			</ul>
		</section>

		<!-- Genre Information -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="genre-tips-heading">
			<h3 id="genre-tips-heading">
				<span class="dashicons dashicons-category" aria-hidden="true"></span>
				<?php esc_html_e( 'Understanding Genres', 'fictopolis' ); ?>
			</h3>
			<?php if ( ! empty( $help_genres ) ) : ?>
				<ul class="fictop-help-list">
					<?php foreach ( $help_genres as $help_genre ) : ?>
						<li>
							<strong><?php echo esc_html( $help_genre['name'] ); ?>:</strong>
							<?php echo '' !== $help_genre['description'] ? esc_html( $help_genre['description'] ) : esc_html__( 'No description provided yet.', 'fictopolis' ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="fictop-help-text"><?php esc_html_e( 'No active genres are currently available.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</section>

		<!-- Warning Information -->
		<section class="fictop-content-section" class="fictop-help-widget" aria-labelledby="warning-tips-heading">
			<h3 id="warning-tips-heading">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<?php esc_html_e( 'Available Content Warnings', 'fictopolis' ); ?>
			</h3>
			<?php if ( ! empty( $help_warnings ) ) : ?>
				<ul class="fictop-help-list">
					<?php foreach ( $help_warnings as $help_warning ) : ?>
						<li>
							<strong><?php echo esc_html( $help_warning['name'] ); ?>:</strong>
							<?php echo '' !== $help_warning['description'] ? esc_html( $help_warning['description'] ) : esc_html__( 'No description provided yet.', 'fictopolis' ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="fictop-help-text"><?php esc_html_e( 'No active warnings are currently available.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</section>

		<!-- Back to Dashboard Link -->
		<div class="fictop-help-footer">
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button-link">
				<span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</div>
	</aside>
	<?php endif; ?>
	</div><!-- /.fictop-content-layout -->

	<!-- Chapters Management Section (Edit mode only) — outside the column layout -->
	<?php if ( $is_edit_mode ) : ?>
	<?php $add_chapter_url = fictop_get_edit_chapter_url( 0, $story_id ); ?>
	<section class="fictop-content-section fictop-chapters-section" aria-labelledby="chapters-heading">
		<div class="fictop-section-header">
			<h2 id="chapters-heading"><?php esc_html_e( 'Chapters', 'fictopolis' ); ?></h2>
			<?php if ( '' !== $add_chapter_url && ! $is_correction ) : ?>
				<a href="<?php echo esc_url( $add_chapter_url ); ?>" class="fictop-button fictop-edit-button fictop-add-chapter-button">
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Add Chapter', 'fictopolis' ), 'dashicons-plus-alt' ) ); ?>
				</a>
			<?php endif; ?>
		</div>

	<!-- Chapters List -->
	<div class="fictop-chapters-list">
		<?php
		// Get all chapters for this story
		$chapters_args = array(
			'post_type'      => 'fictopolis_chapter',
			'post_parent'    => $story_id,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
		);

		$chapters_query = new WP_Query( $chapters_args );
		$chapters = $chapters_query->posts;

		// Sort chapters by chapter number
		if ( ! empty( $chapters ) ) {
			usort( $chapters, function( $a, $b ) {
				$number_a = get_post_meta( $a->ID, '_fictop_chapter_number', true );
				$number_b = get_post_meta( $b->ID, '_fictop_chapter_number', true );

				// Convert to integers for proper comparison
				$number_a = absint( $number_a );
				$number_b = absint( $number_b );

				// Prologue (0) comes first, then regular chapters (1-999), then epilogue (1000+)
				return $number_a - $number_b;
			} );
		}

		if ( ! empty( $chapters ) ) :
			?>
			<div class="fictop-chapter-order-bar" id="chapter-order-bar" hidden>
				<p><?php esc_html_e( 'The new order is not saved yet. Saving it changes the numbers of the chapters and their links.', 'fictopolis' ); ?></p>
				<button type="button" class="fictop-button small" id="chapter-order-save"><?php esc_html_e( 'Save Order', 'fictopolis' ); ?></button>
				<button type="button" class="fictop-button small secondary" id="chapter-order-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
			</div>
			<span class="screen-reader-text" id="chapter-order-status" role="status"></span>
			<table class="fictop-table" role="table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Chapter #', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Title', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Visibility', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Word Count', 'fictopolis' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $chapters as $chapter ) :
						$chapter_id = $chapter->ID;
						$chapter_type = get_post_meta( $chapter_id, '_fictop_chapter_type', true );
						$stored_chapter_number = get_post_meta( $chapter_id, '_fictop_chapter_number', true );

						// Display chapter label based on type
						if ( 'prologue' === $chapter_type ) {
							$display_number = __( 'Prologue', 'fictopolis' );
						} elseif ( 'epilogue' === $chapter_type ) {
							$display_number = __( 'Epilogue', 'fictopolis' );
						} else {
							/* translators: %s: chapter number */
							$display_number = sprintf( __( 'Chapter %s', 'fictopolis' ), $stored_chapter_number );
						}

						// Get word count
						$content = $chapter->post_content;
						$word_count = fictop_count_words( $content );

						// Get status
						$status = $chapter->post_status;
						$is_chapter_blocked = fictop_is_chapter_blocked( $chapter_id );
						$can_moderate_chapter = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
						$chapter_block_endpoint = admin_url( 'admin-post.php' );
						$status_labels = array(
							'publish' => __( 'Visible', 'fictopolis' ),
							'draft'   => __( 'Hidden', 'fictopolis' ),
							'pending' => __( 'Pending', 'fictopolis' ),
							'future'  => __( 'Scheduled', 'fictopolis' ),
						);
						$status_label = $is_chapter_blocked ? __( 'Blocked', 'fictopolis' ) : ( isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : $status );
						$status_class = $is_chapter_blocked ? 'blocked' : $status;
						$status_tone_class = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $status_class ) : 'is-muted';
						?>
						<?php $is_movable = ! $is_correction && ! in_array( $chapter_type, array( 'prologue', 'epilogue' ), true ); ?>
						<tr class="fictop-chapter-row<?php echo $is_movable ? ' fictop-chapter-movable' : ''; ?>" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-post-status="<?php echo esc_attr( $status ); ?>">
							<td data-label="<?php esc_attr_e( 'Chapter #', 'fictopolis' ); ?>">
								<strong class="fictop-chapter-label"><?php echo esc_html( $display_number ); ?></strong>
								<?php if ( $is_movable ) : ?>
									<span class="fictop-chapter-move-buttons">
										<button type="button" class="fictop-button small fictop-move-chapter" data-offset="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: chapter title */ __( 'Move "%s" up', 'fictopolis' ), $chapter->post_title ) ); ?>" title="<?php esc_attr_e( 'Up', 'fictopolis' ); ?>"><?php echo wp_kses_post( fictop_get_button_icon_markup( 'dashicons-arrow-up-alt2' ) ); ?></button>
										<button type="button" class="fictop-button small fictop-move-chapter" data-offset="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: chapter title */ __( 'Move "%s" down', 'fictopolis' ), $chapter->post_title ) ); ?>" title="<?php esc_attr_e( 'Down', 'fictopolis' ); ?>"><?php echo wp_kses_post( fictop_get_button_icon_markup( 'dashicons-arrow-down-alt2' ) ); ?></button>
									</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Title', 'fictopolis' ); ?>">
								<?php echo esc_html( $chapter->post_title ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Visibility', 'fictopolis' ); ?>">
								<span class="fictop-badge fictop-badge--status <?php echo esc_attr( $status_tone_class ); ?> fictop-status-<?php echo esc_attr( $status_class ); ?>" data-badge-type="status" data-badge-scope="chapter-row-status" data-status="<?php echo esc_attr( $status_class ); ?>">
									<?php echo esc_html( $status_label ); ?>
								</span>
								<?php if ( 'future' === $status && ! $is_chapter_blocked ) : ?>
									<small class="fictop-chapter-schedule"><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $chapter ) ); ?></small>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Word Count', 'fictopolis' ); ?>">
								<?php echo esc_html( number_format_i18n( $word_count ) ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Actions', 'fictopolis' ); ?>">
								<div class="fictop-actions-buttons">
									<?php if ( $can_moderate_chapter ) : ?>
										<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Edit chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
										</a>
										<a href="<?php echo esc_url( get_permalink( $chapter_id ) ); ?>" class="fictop-button small" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
										</a>
										<?php if ( 'publish' === $status ) : ?>
											<button type="button" class="fictop-button small fictop-button-warning fictop-hide-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" data-story-id="<?php echo absint( $story_id ); ?>" aria-label="<?php esc_attr_e( 'Hide chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
											</button>
										<?php else : ?>
											<button type="button" class="fictop-button small fictop-button-primary fictop-publish-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Make chapter visible', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
											</button>
										<?php endif; ?>
										<?php if ( $is_chapter_blocked ) : ?>
											<form method="post" action="<?php echo esc_url( $chapter_block_endpoint ); ?>" class="fictop-inline-block-toggle fictop-chapter-block-toggle fictop-chapter-block-toggle--unblock">
												<input type="hidden" name="action" value="fictop_toggle_chapter_block">
												<input type="hidden" name="chapter_id" value="<?php echo esc_attr( $chapter_id ); ?>">
												<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'fictop_toggle_chapter_block_' . $chapter_id ) ); ?>">
												<button type="submit" class="fictop-button small fictop-button-primary" aria-label="<?php esc_attr_e( 'Unblock chapter', 'fictopolis' ); ?>">
													<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Unblock', 'fictopolis' ), 'dashicons-unlock' ) ); ?>
												</button>
											</form>
										<?php else : ?>
											<button
												type="button"
												class="fictop-button small fictop-button-warning fictop-open-block-modal fictop-inline-block-toggle fictop-chapter-block-toggle"
												data-fictop-block-target-type="chapter"
												data-fictop-block-target-id="<?php echo absint( $chapter_id ); ?>"
												data-fictop-block-target-input="chapter_id"
												data-fictop-block-target-action="fictop_toggle_chapter_block"
												data-fictop-block-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_toggle_chapter_block_' . $chapter_id ) ); ?>"
												data-fictop-block-title="<?php echo esc_attr__( 'Block Chapter', 'fictopolis' ); ?>"
												data-fictop-block-warning="<?php echo esc_attr__( 'Choose a reason and optional details for the author before blocking this chapter.', 'fictopolis' ); ?>"
												data-fictop-block-submit-label="<?php echo esc_attr__( 'Block Chapter', 'fictopolis' ); ?>"
												aria-label="<?php esc_attr_e( 'Block chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Block', 'fictopolis' ), 'dashicons-lock' ) ); ?>
											</button>
										<?php endif; ?>
										<?php if ( fictop_current_user_can_delete_chapter( $chapter_id ) ) : ?>
											<button type="button" class="fictop-button small danger fictop-delete-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Delete chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
											</button>
										<?php endif; ?>
									<?php elseif ( $is_correction || $is_chapter_blocked ) : ?>
										<?php if ( Fictop_Block_Review::can_correct( $chapter_id ) ) : ?>
											<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Correct the chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Correct', 'fictopolis' ), 'dashicons-edit' ) ); ?>
											</a>
										<?php endif; ?>
									<?php else : ?>
										<a href="<?php echo esc_url( fictop_get_edit_chapter_url( $chapter_id ) ); ?>" class="fictop-button small fictop-edit-button" aria-label="<?php esc_attr_e( 'Edit chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Edit', 'fictopolis' ), 'dashicons-edit' ) ); ?>
										</a>
										<a href="<?php echo esc_url( get_permalink( $chapter_id ) ); ?>" class="fictop-button small" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'View chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
										</a>
										<?php if ( 'publish' === $status ) : ?>
											<button type="button" class="fictop-button small fictop-button-warning fictop-hide-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" data-story-id="<?php echo absint( $story_id ); ?>" aria-label="<?php esc_attr_e( 'Hide chapter', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
											</button>
										<?php else : ?>
											<button type="button" class="fictop-button small fictop-button-primary fictop-publish-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Make chapter visible', 'fictopolis' ); ?>">
												<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
											</button>
										<?php endif; ?>
										<button type="button" class="fictop-button small danger fictop-delete-chapter" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( $chapter->post_title ); ?>" aria-label="<?php esc_attr_e( 'Delete chapter', 'fictopolis' ); ?>">
											<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
										</button>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			wp_reset_postdata();
		else :
			?>
			<div class="fictop-empty-state" role="status">
				<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
				<p><?php esc_html_e( 'No chapters yet. Add your first chapter to get started!', 'fictopolis' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<!-- Breadcrumb Navigation (Bottom) -->
<?php
fictop_render_breadcrumb( 'edit-story', array(
	'story_id'     => $story_id,
	'story_title'  => $story_title,
	'is_edit_mode' => $is_edit_mode,
	'position'     => 'bottom',
) );
?>

<?php
fictop_enqueue_script( 'fictopolis-story-form', array( 'fictopolis-frontend', 'fictopolis-form-modals' ), 'fictopStoryForm', array(
	'isEditMode' => $is_edit_mode,
	'termSearchUrl' => rest_url( 'fictopolis/v1/custom-terms/search' ),
	'nonceWpRest' => wp_create_nonce( 'wp_rest' ),
	'nonceDeleteStory' => wp_create_nonce( 'fictop_delete_story' ),
	'dashboardUrl' => fictop_get_dashboard_url(),
	'ajaxUrl' => admin_url( 'admin-ajax.php' ),
	'storyId' => $story_id,
	'nonceReorderChapters' => wp_create_nonce( 'fictop_reorder_chapters' ),
	'nonceCheckLastChapter' => wp_create_nonce( 'fictop_check_last_chapter' ),
	'nonceHideChapter' => wp_create_nonce( 'fictop_hide_chapter' ),
	'noncePublishChapter' => wp_create_nonce( 'fictop_publish_chapter' ),
	'editStoryUrl' => fictop_get_edit_story_url( $story_id ),
	'nonceDeleteChapter' => wp_create_nonce( 'fictop_delete_chapter' ),
) );
?>
