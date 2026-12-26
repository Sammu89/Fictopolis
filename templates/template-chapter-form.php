<?php
/**
 * Template: Unified Chapter Form (Create & Edit)
 * Description: Handles both creating and editing fanfiction chapters
 *
 * This template renders:
 * - New chapter forms (when on story page with ?action=add-chapter)
 * - Edit chapter forms (when on chapter page with ?action=edit)
 * - Chapter type selection (Prologue/Chapter/Epilogue)
 * - Chapter number auto-suggestion
 * - Publish story prompt modal (after first chapter)
 * - Delete confirmation modal (edit mode only)
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Check if a story already has a prologue
 */
function fictop_template_story_has_prologue( $story_id, $exclude_chapter_id = 0 ) {
	$args = array(
		'post_type'      => 'fictopolis_chapter',
		'post_parent'    => $story_id,
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array(
			array(
				'key'   => '_fictop_chapter_type',
				'value' => 'prologue',
			),
		),
	);

	if ( $exclude_chapter_id ) {
		$args['post__not_in'] = array( $exclude_chapter_id );
	}

	$prologues = get_posts( $args );
	return ! empty( $prologues );
}

/**
 * Check if a story already has an epilogue
 */
function fictop_template_story_has_epilogue( $story_id, $exclude_chapter_id = 0 ) {
	$args = array(
		'post_type'      => 'fictopolis_chapter',
		'post_parent'    => $story_id,
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => array(
			array(
				'key'   => '_fictop_chapter_type',
				'value' => 'epilogue',
			),
		),
	);

	if ( $exclude_chapter_id ) {
		$args['post__not_in'] = array( $exclude_chapter_id );
	}

	$epilogues = get_posts( $args );
	return ! empty( $epilogues );
}

/**
 * Get available chapter numbers for a story
 */
function fictop_template_get_available_chapter_numbers( $story_id, $exclude_chapter_id = 0 ) {
	// Get existing chapters
	$args = array(
		'post_type'      => 'fictopolis_chapter',
		'post_parent'    => $story_id,
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	);

	if ( $exclude_chapter_id ) {
		$args['post__not_in'] = array( $exclude_chapter_id );
	}

	$chapters = get_posts( $args );

	// Get used chapter numbers
	$used_numbers = array();
	foreach ( $chapters as $chapter_id ) {
		$chapter_number = get_post_meta( $chapter_id, '_fictop_chapter_number', true );
		if ( $chapter_number ) {
			$used_numbers[] = absint( $chapter_number );
		}
	}

	// Generate available numbers (1-999)
	$available_numbers = array();
	for ( $i = 1; $i <= 999; $i++ ) {
		if ( ! in_array( $i, $used_numbers ) || ( $exclude_chapter_id && get_post_meta( $exclude_chapter_id, '_fictop_chapter_number', true ) == $i ) ) {
			$available_numbers[] = $i;
		}
	}

	return $available_numbers;
}

// ============================================================================
// TEMPLATE DISPLAY LOGIC
// ============================================================================

?>

<?php
// ============================================================================
// PERMISSION AND MODE DETECTION
// ============================================================================

// Check if user is logged in
if ( ! is_user_logged_in() ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content">
			<?php esc_html_e( 'You must be logged in to manage chapters.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( wp_login_url( fictop_get_current_url() ) ); ?>" class="fictop-button">
				<?php esc_html_e( 'Log In', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

$fictop_chapter_form_user = wp_get_current_user();
if ( in_array( 'fictopolis_banned_user', (array) $fictop_chapter_form_user->roles, true ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content">
			<?php esc_html_e( 'Your account is suspended. You can view your stories and chapters, but you cannot create or edit chapters.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

// Detect mode based on current post type
$is_edit_mode = is_singular( 'fictopolis_chapter' );
$is_create_mode = is_singular( 'fictopolis_story' );

$story_id = 0;
$chapter_id = 0;
$chapter = null;
$story = null;

if ( $is_edit_mode ) {
	// Edit mode - on chapter post with ?action=edit
	$chapter_id = get_the_ID();
	$chapter = get_post( $chapter_id );

	if ( ! $chapter || 'fictopolis_chapter' !== $chapter->post_type ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
			<span class="fictop-message-content"><?php esc_html_e( 'Chapter not found.', 'fictopolis' ); ?></span>
		</div>
		<?php
		return;
	}

	$story_id = $chapter->post_parent;
	$story = get_post( $story_id );
} elseif ( $is_create_mode ) {
	// Create mode - on story post with ?action=add-chapter
	$story_id = get_the_ID();
	$story = get_post( $story_id );
} else {
	// Invalid context
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content"><?php esc_html_e( 'Invalid context for chapter form.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

// Validate story exists
if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content"><?php esc_html_e( 'Story not found.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

// Check permissions
if ( ! current_user_can( 'edit_fictopolis_story', $story_id ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-icon" aria-hidden="true">&#10007;</span>
		<span class="fictop-message-content">
			<?php esc_html_e( 'You do not have permission to manage chapters for this story.', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( fictop_get_dashboard_url() ); ?>" class="fictop-button">
				<?php esc_html_e( 'Back to Dashboard', 'fictopolis' ); ?>
			</a>
		</span>
	</div>
	<?php
	return;
}

$is_blocked = fictop_is_story_blocked( $story_id );
if ( $is_blocked ) {
	$is_moderator_view = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
	if ( ! $is_moderator_view && function_exists( 'fictop_render_restriction_notice' ) ) {
		fictop_render_restriction_notice( 'story', $story_id, 'edit-chapter', array(
			array( 'label' => __( 'Back to Dashboard', 'fictopolis' ), 'url' => fictop_get_dashboard_url() ),
			array( 'label' => __( 'View Story', 'fictopolis' ), 'url' => get_permalink( $story_id ), 'class' => 'secondary' ),
		) );
	}
	if ( ! $is_moderator_view ) {
		return;
	}
}

$is_chapter_blocked = $is_edit_mode ? fictop_is_chapter_blocked( $chapter_id ) : false;
if ( $is_chapter_blocked ) {
	$is_moderator_view = function_exists( 'fictop_current_user_can_use_moderation_controls' ) && fictop_current_user_can_use_moderation_controls();
	if ( ! $is_moderator_view && function_exists( 'fictop_render_restriction_notice' ) ) {
		fictop_render_restriction_notice( 'chapter', $chapter_id, 'edit-chapter', array(
			array( 'label' => __( 'Back to Story', 'fictopolis' ), 'url' => get_permalink( $story_id ) ),
			array( 'label' => __( 'View Chapter', 'fictopolis' ), 'url' => get_permalink( $chapter_id ), 'class' => 'secondary' ),
		) );
	}
	if ( ! $is_moderator_view ) {
		return;
	}
}

// Get chapter data for edit mode
$chapter_number = '';
$chapter_type = 'chapter';
$chapter_image_url = '';
$can_edit_publish_date = function_exists( 'fictop_can_edit_publish_date' ) ? fictop_can_edit_publish_date( get_current_user_id() ) : false;
$chapter_publish_date = current_time( 'Y-m-d\TH:i' );

if ( $is_edit_mode ) {
	$chapter_number = get_post_meta( $chapter_id, '_fictop_chapter_number', true );
	$chapter_type = get_post_meta( $chapter_id, '_fictop_chapter_type', true );
	$chapter_image_url = (string) get_post_meta( $chapter_id, '_fictop_chapter_image_url', true );
	$chapter_publish_date = mysql2date( 'Y-m-d\TH:i', $chapter->post_date, false );
	if ( empty( $chapter_type ) ) {
		$chapter_type = 'chapter';
	}
}
if ( isset( $_POST['fictop_chapter_publish_date'] ) ) {
	$chapter_publish_date = sanitize_text_field( wp_unslash( $_POST['fictop_chapter_publish_date'] ) );
}

// Get chapter availability data
$available_numbers = fictop_template_get_available_chapter_numbers( $story_id, $is_edit_mode ? $chapter_id : 0 );
$has_prologue = fictop_template_story_has_prologue( $story_id, $is_edit_mode ? $chapter_id : 0 );
$has_epilogue = fictop_template_story_has_epilogue( $story_id, $is_edit_mode ? $chapter_id : 0 );

// Prepare data attributes for change detection (edit mode only)
$data_attrs = '';
if ( $is_edit_mode ) {
	$chapter_notes_enabled = get_post_meta( $chapter_id, '_fictop_author_notes_enabled', true );
	if ( '1' !== $chapter_notes_enabled ) {
		$chapter_notes_enabled = '0';
	}
	$chapter_notes_position = get_post_meta( $chapter_id, '_fictop_author_notes_position', true );
	if ( 'above' !== $chapter_notes_position ) {
		$chapter_notes_position = 'below';
	}
	$chapter_notes_content = get_post_meta( $chapter_id, '_fictop_author_notes', true );

	$data_attrs = sprintf(
		'data-original-title="%s" data-original-content="%s" data-original-type="%s" data-original-number="%s" data-original-publish-date="%s" data-original-notes-enabled="%s" data-original-notes-position="%s" data-original-notes-content="%s" data-original-image="%s"',
		esc_attr( $chapter->post_title ),
		esc_attr( $chapter->post_content ),
		esc_attr( $chapter_type ),
		esc_attr( $chapter_number ),
		esc_attr( $chapter_publish_date ),
		esc_attr( $chapter_notes_enabled ),
		esc_attr( $chapter_notes_position ),
		esc_attr( $chapter_notes_content ),
		esc_attr( $chapter_image_url )
	);
}

// Pre-fill chapter number for new chapters (create mode)
if ( ! $is_edit_mode && empty( $chapter_number ) && 'chapter' === $chapter_type ) {
	// Get the lowest available chapter number
	if ( ! empty( $available_numbers ) ) {
		$chapter_number = min( $available_numbers );
	} else {
		$chapter_number = 1;
	}
}

// Get error messages
$errors = get_transient( 'fictop_chapter_errors_' . get_current_user_id() );
if ( $errors ) {
	delete_transient( 'fictop_chapter_errors_' . get_current_user_id() );
}

// Build error map for field-level validation display
$field_errors = array();
if ( is_array( $errors ) ) {
	// The messages come translated, so compare them with the translated texts.
	$messages_by_field = array(
		'chapter_number'  => array(
			__( 'Chapter number is required.', 'fictopolis' ),
			__( 'Another chapter in this story already has this number.', 'fictopolis' ),
		),
		'chapter_content' => array( __( 'Chapter content is required.', 'fictopolis' ) ),
	);
	foreach ( $messages_by_field as $field => $messages ) {
		$found = array_intersect( $messages, $errors );
		if ( $found ) {
			$field_errors[ $field ] = reset( $found );
		}
	}
}

// Get page title and description
$story_title = $story->post_title;
$page_title = $is_edit_mode
	? sprintf( /* translators: %s: chapter title */ __( 'Edit Chapter: %s', 'fictopolis' ), get_the_title( $chapter_id ) )
	: __( 'Create Chapter', 'fictopolis' );

$page_description = $is_edit_mode
	? __( 'Update your chapter details below. Changes will be saved immediately.', 'fictopolis' )
	: __( 'Create a new chapter for your story below.', 'fictopolis' );

?>

<!-- Include Warning Modals Template -->
<?php include( plugin_dir_path( __FILE__ ) . 'modal-warnings.php' ); ?>

<?php
fictop_render_page_header( 'edit-chapter', array(
	'story_id'      => $story_id,
	'story_title'   => $story_title,
	'chapter_id'    => $chapter_id,
	'chapter_title' => $is_edit_mode && $chapter ? $chapter->post_title : '',
	'is_edit_mode'  => $is_edit_mode,
) );
?>

<?php ob_start(); ?>
<!-- [STATUS MESSAGES] Zone for form save/error feedback. Do not use for cross-page alerts. -->
<div id="fictop-messages" class="fictop-messages-container" role="region" aria-label="<?php esc_attr_e( 'System Messages', 'fictopolis' ); ?>" aria-live="polite">
<?php
// Messages from the previous request.
Fictop_Flash_Messages::render_messages();

// General form errors from chapter handler.
if ( ! empty( $errors ) && is_array( $errors ) ) {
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

// Validation errors from transient (specific to chapter forms)
$validation_errors_transient = $is_edit_mode ? get_transient( 'fictop_chapter_validation_errors_' . get_current_user_id() . '_' . $chapter_id ) : false;
if ( $validation_errors_transient && is_array( $validation_errors_transient ) ) {
	delete_transient( 'fictop_chapter_validation_errors_' . get_current_user_id() . '_' . $chapter_id );
	?>
	<div class="fictop-message fictop-message-error" role="alert">
		<span class="fictop-message-icon" aria-hidden="true">✕</span>
		<span class="fictop-message-content">
			<p><strong><?php echo esc_html( fictop_get_validation_error_heading( 'chapter' ) ); ?></strong></p>
			<ul>
				<?php foreach ( $validation_errors_transient as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		</span>
		<button class="fictop-message-close" aria-label="<?php esc_attr_e( 'Dismiss message', 'fictopolis' ); ?>">&times;</button>
	</div>
	<?php
}
?>
</div>
<?php
$fictop_chapter_messages_markup = ob_get_clean();
?>
<?php
if ( $is_edit_mode ) {
	fictop_render_moderation_controls( 'view-chapter', array(
		'story_id'   => $story_id,
		'chapter_id' => $chapter_id,
	) );
}
?>

<p class="fictop-page-description"><?php echo esc_html( $page_description ); ?></p>

<!-- Chapter Form Section -->
<section class="fictop-content-section fictop-form-section" aria-labelledby="form-heading">
	<h2 id="form-heading"><?php echo esc_html( $is_edit_mode ? __( 'Chapter Details', 'fictopolis' ) : __( 'New Chapter', 'fictopolis' ) ); ?></h2>

	<!-- Chapter Form -->
	<div class="fictop-form-wrapper fictop-chapter-form-<?php echo $is_edit_mode ? 'edit' : 'create'; ?>" data-available-chapter-numbers="<?php echo esc_attr( wp_json_encode( $available_numbers ) ); ?>">
		<?php if ( $is_edit_mode ) : ?>
			<div class="fictop-form-header">
				<?php
				$chapter_post_status = get_post_status( $chapter_id );
				if ( $is_chapter_blocked ) {
					$chapter_badge_class = 'blocked';
					$chapter_badge_text  = __( 'Blocked', 'fictopolis' );
				} else {
					$chapter_badge_class = 'publish' === $chapter_post_status ? 'published' : ( 'future' === $chapter_post_status ? 'future' : 'draft' );
					$chapter_badge_text  = 'publish' === $chapter_post_status ? __( 'Visible', 'fictopolis' ) : ( 'future' === $chapter_post_status ? __( 'Scheduled', 'fictopolis' ) : __( 'Hidden', 'fictopolis' ) );
				}
				$chapter_badge_tone_class = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $chapter_badge_class ) : 'is-muted';
				?>
				<span class="fictop-badge fictop-badge--status fictop-badge--status-lg <?php echo esc_attr( $chapter_badge_tone_class ); ?> fictop-status-<?php echo esc_attr( $chapter_badge_class ); ?>" data-badge-type="status" data-badge-scope="chapter-form-status" data-status="<?php echo esc_attr( $chapter_badge_class ); ?>">
					<?php if ( $is_chapter_blocked ) : ?>
						<span class="dashicons dashicons-lock"></span>
					<?php elseif ( 'publish' !== $chapter_post_status ) : ?>
						<span class="dashicons <?php echo 'future' === $chapter_post_status ? 'dashicons-clock' : 'dashicons-hidden'; ?>"></span>
					<?php endif; ?>
					<?php echo esc_html( $chapter_badge_text ); ?>
				</span>
			</div>
		<?php endif; ?>
		<form method="post" class="fictop-<?php echo $is_edit_mode ? 'edit' : 'create'; ?>-chapter-form" id="fictop-chapter-form" novalidate <?php echo $data_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>>
			<div class="fictop-form-content">
				<?php
				if ( $is_edit_mode ) {
					wp_nonce_field( 'fictop_edit_chapter_action_' . $chapter_id, 'fictop_edit_chapter_nonce' );
				} else {
					wp_nonce_field( 'fictop_create_chapter_action_' . $story_id, 'fictop_create_chapter_nonce' );
				}
				?>

				<!-- Chapter Type -->
				<div class="fictop-form-field">
					<label><?php esc_html_e( 'Chapter Type', 'fictopolis' ); ?></label>
					<div class="fictop-radios">
						<!-- Prologue -->
						<label class="fictop-radio-label<?php echo $has_prologue && ( ! $is_edit_mode || $chapter_type !== 'prologue' ) ? ' disabled' : ''; ?>">
							<input
								type="radio"
								name="fictop_chapter_type"
								value="prologue"
								class="fictop-chapter-type-input"
								<?php checked( isset( $_POST['fictop_chapter_type'] ) ? $_POST['fictop_chapter_type'] === 'prologue' : $chapter_type === 'prologue' ); ?>
								<?php disabled( $has_prologue && ( ! $is_edit_mode || $chapter_type !== 'prologue' ) ); ?>
							/>
							<?php esc_html_e( 'Prologue', 'fictopolis' ); ?>
						</label>

						<!-- Regular Chapter -->
						<label class="fictop-radio-label">
							<input
								type="radio"
								name="fictop_chapter_type"
								value="chapter"
								class="fictop-chapter-type-input"
								<?php checked( isset( $_POST['fictop_chapter_type'] ) ? $_POST['fictop_chapter_type'] === 'chapter' : $chapter_type === 'chapter' ); ?>
							/>
							<?php esc_html_e( 'Chapter', 'fictopolis' ); ?>
						</label>

						<!-- Epilogue -->
						<label class="fictop-radio-label<?php echo $has_epilogue && ( ! $is_edit_mode || $chapter_type !== 'epilogue' ) ? ' disabled' : ''; ?>">
							<input
								type="radio"
								name="fictop_chapter_type"
								value="epilogue"
								class="fictop-chapter-type-input"
								<?php checked( isset( $_POST['fictop_chapter_type'] ) ? $_POST['fictop_chapter_type'] === 'epilogue' : $chapter_type === 'epilogue' ); ?>
								<?php disabled( $has_epilogue && ( ! $is_edit_mode || $chapter_type !== 'epilogue' ) ); ?>
							/>
							<?php esc_html_e( 'Epilogue', 'fictopolis' ); ?>
						</label>
					</div>
				</div>

				<!-- Chapter Number & Title (Row) -->
				<div class="fictop-form-row" style="display: flex; gap: 15px;">
					<!-- Chapter Number -->
					<div class="fictop-form-field fictop-chapter-number-field" data-field-type="number" style="<?php echo ( isset( $_POST['fictop_chapter_type'] ) ? $_POST['fictop_chapter_type'] === 'chapter' : $chapter_type === 'chapter' ) ? '' : 'display: none;'; ?>; flex: 0 0 120px;">
						<label for="fictop_chapter_number"><?php esc_html_e( 'Chapter #', 'fictopolis' ); ?></label>
						<input
							type="number"
							id="fictop_chapter_number"
							name="fictop_chapter_number"
							class="fictop-input fictop-chapter-number-input"
							value="<?php echo isset( $_POST['fictop_chapter_number'] ) ? absint( $_POST['fictop_chapter_number'] ) : esc_attr( $chapter_number ); ?>"
							min="1"
							required
						/>
						<?php if ( isset( $field_errors['chapter_number'] ) ) : ?>
							<p class="fictop-field-error"><?php echo esc_html( $field_errors['chapter_number'] ); ?></p>
						<?php endif; ?>
					</div>

					<!-- Chapter Title -->
					<div class="fictop-form-field" style="flex: 1;">
						<label for="fictop_chapter_title"><?php esc_html_e( 'Chapter Title', 'fictopolis' ); ?> <span class="description"><?php esc_html_e( '(Optional)', 'fictopolis' ); ?></span></label>
						<input
							type="text"
							id="fictop_chapter_title"
							name="fictop_chapter_title"
							class="fictop-input"
							value="<?php echo isset( $_POST['fictop_chapter_title'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_chapter_title'] ) ) ) : ( $is_edit_mode ? esc_attr( $chapter->post_title ) : '' ); ?>"
							placeholder="<?php esc_attr_e( 'Leave blank for default', 'fictopolis' ); ?>"
						/>
					</div>
				</div>

				<?php if ( $can_edit_publish_date ) : ?>
					<div class="fictop-form-field">
						<label for="fictop_chapter_publish_date"><?php esc_html_e( 'Publication Date', 'fictopolis' ); ?></label>
						<input
							type="datetime-local"
							id="fictop_chapter_publish_date"
							name="fictop_chapter_publish_date"
							class="fictop-input"
							data-site-time="<?php echo esc_attr( current_time( 'Y-m-d\TH:i:s' ) ); ?>"
							value="<?php echo esc_attr( $chapter_publish_date ); ?>"
						/>
						<p class="description">
							<?php
							/* translators: %s: current date and time of the site */
							printf( esc_html__( 'Choose a future date and time to schedule the chapter. Followers hear about it when it becomes visible. On this site it is now %s.', 'fictopolis' ), esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) );
							?>
						</p>
						<p class="description"><?php esc_html_e( 'Use a past date when importing older chapters. Changing this date does not count as a qualifying update for inactivity status.', 'fictopolis' ); ?></p>
					</div>
				<?php endif; ?>

				<!-- Chapter Image -->
				<div class="fictop-form-field fictop-has-dropzone">
					<label for="fictop_chapter_image_url"><?php esc_html_e( 'Chapter Cover Image', 'fictopolis' ); ?> <span class="description"><?php esc_html_e( '(Optional)', 'fictopolis' ); ?></span></label>

					<?php if ( fictop_current_user_can_add_images() ) : ?>
					<!-- Dropzone for choosing or uploading an image -->
					<div
						id="fictop_chapter_image_dropzone"
						class="fictop-image-dropzone"
						data-target="#fictop_chapter_image_url"
						data-title="<?php esc_attr_e( 'Select Chapter Cover Image', 'fictopolis' ); ?>"
						role="button"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Click or drag to upload chapter cover image', 'fictopolis' ); ?>"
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
						id="fictop_chapter_image_url"
						name="fictop_chapter_image_url"
						class="fictop-input"
						value="<?php echo esc_attr( $chapter_image_url ); ?>"
						placeholder="<?php esc_attr_e( 'Image URL will appear here', 'fictopolis' ); ?>"
						aria-label="<?php esc_attr_e( 'Chapter cover image URL', 'fictopolis' ); ?>"
					/>
					<p class="description">
						<?php echo esc_html( fictop_current_user_can_add_images() ? __( 'Select an image or enter a URL directly.', 'fictopolis' ) : __( 'Enter the URL of an image.', 'fictopolis' ) ); ?>
					</p>
				</div>

				<!-- Chapter Content -->
				<div class="fictop-form-field">
					<label><?php esc_html_e( 'Chapter Content', 'fictopolis' ); ?></label>
					<?php
					$editor_content = isset( $_POST['fictop_chapter_content'] ) ? wp_kses_post( wp_unslash( $_POST['fictop_chapter_content'] ) ) : ( $is_edit_mode ? $chapter->post_content : '' );
					$editor_settings = array(
						'textarea_name' => 'fictop_chapter_content',
						'media_buttons' => false,
						'teeny'         => false,
						'quicktags'     => false,
						'tinymce'       => array(
							'toolbar1'  => 'bold italic underline bullist numlist blockquote undo redo',
							'toolbar2'  => '',
							'menubar'   => false,
							'statusbar' => false,
						),
					);
					wp_editor( $editor_content, 'fictop_chapter_content', $editor_settings );
					?>
					<?php if ( isset( $field_errors['chapter_content'] ) ) : ?>
						<p class="fictop-field-error"><?php echo esc_html( $field_errors['chapter_content'] ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Author's Notes -->
				<?php
				$notes_enabled  = $is_edit_mode ? get_post_meta( $chapter_id, '_fictop_author_notes_enabled', true ) : '0';
				$notes_position = $is_edit_mode ? ( get_post_meta( $chapter_id, '_fictop_author_notes_position', true ) ?: 'below' ) : 'below';
				$notes_content  = $is_edit_mode ? get_post_meta( $chapter_id, '_fictop_author_notes', true ) : '';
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
							<span><?php esc_html_e( 'the chapter content', 'fictopolis' ); ?></span>
						</div>
						<?php
						wp_editor( $notes_content, 'fictop_chapter_author_notes', array(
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

				<!-- Enable Comments -->
				<?php
				$chapter_comments = $is_edit_mode ? get_post_meta( $chapter_id, '_fictop_chapter_comments_enabled', true ) : '1';
				if ( '' === $chapter_comments ) {
					$chapter_comments = '1';
				}
				if ( isset( $_POST['fictop_chapter_comments_enabled'] ) ) {
					$chapter_comments = '1';
				} elseif ( ! empty( $_POST ) ) {
					$chapter_comments = '0';
				}
				$global_comments = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_comments', true ) : true;
				$story_comments_meta = get_post_meta( $story_id, '_fictop_comments_enabled', true );
				if ( '' === $story_comments_meta ) {
					$story_comments_meta = '1';
				}
				$parent_disabled = ! $global_comments || '1' !== $story_comments_meta;
				?>
				<div class="fictop-form-field">
					<label>
						<input type="checkbox" id="fictop_chapter_comments_enabled" name="fictop_chapter_comments_enabled" value="1" <?php checked( '1', $chapter_comments ); ?> <?php disabled( $parent_disabled ); ?> />
						<?php esc_html_e( 'Enable Comments', 'fictopolis' ); ?>
					</label>
					<?php if ( $parent_disabled ) : ?>
						<input type="hidden" name="fictop_chapter_comments_enabled" value="<?php echo esc_attr( $chapter_comments ); ?>" />
					<?php endif; ?>
					<?php if ( ! $global_comments ) : ?>
						<p class="description"><?php esc_html_e( 'Comments are disabled globally by the site administrator.', 'fictopolis' ); ?></p>
					<?php elseif ( '1' !== $story_comments_meta ) : ?>
						<p class="description"><?php esc_html_e( 'Comments are disabled for this story. Enable them in story settings first.', 'fictopolis' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Allow comments on this chapter.', 'fictopolis' ); ?></p>
					<?php endif; ?>
				</div>

			</div>

			<!-- Hidden fields -->
			<?php if ( $is_edit_mode ) : ?>
				<input type="hidden" name="fictop_chapter_id" value="<?php echo esc_attr( $chapter_id ); ?>" />
				<input type="hidden" name="fictop_edit_chapter_submit" value="1" />
			<?php else : ?>
				<input type="hidden" name="fictop_create_chapter_submit" value="1" />
			<?php endif; ?>
			<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $story_id ); ?>" />

			<!-- Form Actions -->
			<div class="fictop-form-actions fictop-buttons">
				<?php if ( ! $is_edit_mode ) : ?>
					<!-- CREATE MODE -->
					<button type="submit" name="fictop_chapter_action" value="publish" class="fictop-button">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
					</button>
					<button type="submit" name="fictop_chapter_action" value="publish" class="fictop-button secondary" id="make-chapter-visible-button" disabled aria-disabled="true">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
					</button>
					<a href="#" class="fictop-button secondary is-disabled" data-fictop-chapter-view="1" aria-disabled="true" tabindex="-1">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
					</a>
					<button type="button" class="fictop-button secondary" id="chapter-reset-button" disabled aria-disabled="true">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Reset', 'fictopolis' ), 'dashicons-update' ) ); ?>
					</button>
					<a href="<?php echo esc_url( fictop_get_edit_story_url( $story_id ) ); ?>" class="fictop-button secondary">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Back to Story', 'fictopolis' ), 'dashicons-arrow-left' ) ); ?>
					</a>
				<?php else : ?>
					<!-- EDIT MODE -->
					<?php
					$current_chapter_status = get_post_status( $chapter_id );
					$is_chapter_published   = 'publish' === $current_chapter_status;
					?>

					<!-- Update: saves changes only, disabled until form is dirty -->
					<button type="submit" name="fictop_chapter_action" value="update" class="fictop-button" id="update-chapter-button" disabled>
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Update', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
					</button>

					<!-- Visibility toggle -->
					<?php if ( $is_chapter_published ) : ?>
						<button type="submit" name="fictop_chapter_action" value="draft" class="fictop-button secondary" id="hide-chapter-button" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-story-id="<?php echo absint( $story_id ); ?>">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide Chapter', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
						</button>
					<?php elseif ( 'future' === $current_chapter_status ) : ?>
						<button type="submit" name="fictop_chapter_action" value="draft" class="fictop-button secondary" id="cancel-chapter-schedule-button">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Cancel Scheduling', 'fictopolis' ), 'dashicons-dismiss' ) ); ?>
						</button>
					<?php else : ?>
						<button type="submit" name="fictop_chapter_action" value="publish" class="fictop-button secondary" id="make-chapter-visible-button">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Make Visible', 'fictopolis' ), 'dashicons-visibility' ) ); ?>
						</button>
					<?php endif; ?>

					<!-- View link: only when chapter is visible -->
						<a href="<?php echo esc_url( get_permalink( $chapter_id ) ); ?>" class="fictop-button secondary" target="_blank" rel="noopener noreferrer" data-fictop-chapter-view="1"<?php echo ( ! $is_chapter_published || $is_chapter_blocked ) ? ' hidden' : ''; ?>>
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
						</a>

					<!-- Reset: reloads the original edit state -->
					<button type="button" class="fictop-button secondary" id="chapter-reset-button">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Reset', 'fictopolis' ), 'dashicons-update' ) ); ?>
					</button>

					<!-- Back to Story: always present -->
					<a href="<?php echo esc_url( fictop_get_edit_story_url( $story_id ) ); ?>" class="fictop-button secondary">
						<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Back to Story', 'fictopolis' ), 'dashicons-arrow-left' ) ); ?>
					</a>

					<!-- Delete: for the authors of the story and administrators -->
					<?php if ( fictop_current_user_can_delete_chapter( $chapter_id ) ) : ?>
						<button type="button" id="delete-chapter-button" class="fictop-button danger" data-chapter-id="<?php echo absint( $chapter_id ); ?>" data-chapter-title="<?php echo esc_attr( get_the_title( $chapter_id ) ); ?>" data-story-id="<?php echo absint( $story_id ); ?>">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Delete', 'fictopolis' ), 'dashicons-trash' ) ); ?>
						</button>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php echo $fictop_chapter_messages_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
		</form>
	</div>
</section>

<?php
fictop_enqueue_script( 'fictopolis-chapter-form', array( 'fictopolis-form-modals' ), 'fictopChapterForm', array(
	'ajaxUrl' => admin_url( 'admin-ajax.php' ),
) );

if ( $is_edit_mode ) {
	fictop_enqueue_script( 'fictopolis-chapter-actions', array( 'fictopolis-frontend', 'fictopolis-form-modals' ), 'fictopChapterActions', array(
		'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
		'editStoryUrl'          => fictop_get_edit_story_url( $story_id ),
		'nonceDeleteChapter'    => wp_create_nonce( 'fictop_delete_chapter' ),
		'nonceCheckLastChapter' => wp_create_nonce( 'fictop_check_last_chapter' ),
	) );
}
?>

<!-- Breadcrumb Navigation (Bottom) -->
<?php
fictop_render_breadcrumb( 'edit-chapter', array(
	'story_id'      => $story_id,
	'story_title'   => $story_title,
	'chapter_id'    => $chapter_id,
	'chapter_title' => $is_edit_mode && $chapter ? $chapter->post_title : '',
	'is_edit_mode'  => $is_edit_mode,
	'position'      => 'bottom',
) );
?>
