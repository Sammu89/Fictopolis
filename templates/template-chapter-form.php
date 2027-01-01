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
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the chapters of one story.
			array(
				'key'   => '_fictop_chapter_type',
				'value' => 'prologue',
			),
		),
	);

	if ( $exclude_chapter_id ) {
		$args['post__not_in'] = array( $exclude_chapter_id ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- It only leaves out one chapter of the story.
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
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- It only looks at the chapters of one story.
			array(
				'key'   => '_fictop_chapter_type',
				'value' => 'epilogue',
			),
		),
	);

	if ( $exclude_chapter_id ) {
		$args['post__not_in'] = array( $exclude_chapter_id ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- It only leaves out one chapter of the story.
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
		$args['post__not_in'] = array( $exclude_chapter_id ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- It only leaves out one chapter of the story.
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
		if ( ! in_array( $i, $used_numbers, true ) || ( $exclude_chapter_id && (int) get_post_meta( $exclude_chapter_id, '_fictop_chapter_number', true ) === $i ) ) {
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
$fictop_is_edit_mode   = is_singular( 'fictopolis_chapter' );
$fictop_is_create_mode = is_singular( 'fictopolis_story' );

$fictop_story_id   = 0;
$fictop_chapter_id = 0;
$fictop_chapter    = null;
$fictop_story      = null;

if ( $fictop_is_edit_mode ) {
	// Edit mode - on chapter post with ?action=edit
	$fictop_chapter_id = get_the_ID();
	$fictop_chapter    = get_post( $fictop_chapter_id );

	if ( ! $fictop_chapter || 'fictopolis_chapter' !== $fictop_chapter->post_type ) {
		?>
		<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
			<span class="fictop-message-content"><?php esc_html_e( 'Chapter not found.', 'fictopolis' ); ?></span>
		</div>
		<?php
		return;
	}

	$fictop_story_id = $fictop_chapter->post_parent;
	$fictop_story    = get_post( $fictop_story_id );
} elseif ( $fictop_is_create_mode ) {
	// Create mode - on story post with ?action=add-chapter
	$fictop_story_id = get_the_ID();
	$fictop_story    = get_post( $fictop_story_id );
} else {
	// Invalid context
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content"><?php esc_html_e( 'Invalid context for chapter form.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

// Validate story exists
if ( ! $fictop_story || 'fictopolis_story' !== $fictop_story->post_type ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
		<span class="fictop-message-content"><?php esc_html_e( 'Story not found.', 'fictopolis' ); ?></span>
	</div>
	<?php
	return;
}

// Check permissions
if ( ! current_user_can( 'edit_fictopolis_story', $fictop_story_id ) ) {
	?>
	<div class="fictop-message fictop-message-error" role="alert" aria-live="assertive">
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

$fictop_is_chapter_blocked = $fictop_is_edit_mode && fictop_is_chapter_blocked( $fictop_chapter_id );
$fictop_is_correction      = false;
if ( $fictop_is_chapter_blocked || fictop_is_story_blocked( $fictop_story_id ) ) {
	if ( ! fictop_current_user_can_use_moderation_controls() ) {
		$fictop_blocked_story_id = fictop_is_story_blocked( $fictop_story_id ) ? $fictop_story_id : 0;
		$fictop_is_correction    = $fictop_is_edit_mode && Fictop_Block_Review::can_correct( $fictop_chapter_id );
		fictop_render_restriction_notice(
			$fictop_blocked_story_id ? 'story' : 'chapter',
			$fictop_blocked_story_id ? $fictop_blocked_story_id : $fictop_chapter_id,
			// There are no new chapters while the story is blocked
			$fictop_is_edit_mode ? 'edit-chapter' : 'view-story',
			array(
				array(
					'label' => __( 'Back to Dashboard', 'fictopolis' ),
					'url'   => fictop_get_dashboard_url(),
				),
				array(
					'label' => __( 'View Story', 'fictopolis' ),
					'url'   => get_permalink( $fictop_story_id ),
					'class' => 'secondary',
				),
			)
		);
		if ( ! $fictop_is_correction ) {
			return;
		}
	}
}

// Get chapter data for edit mode
$fictop_chapter_number        = '';
$fictop_chapter_type          = 'chapter';
$fictop_chapter_image_url     = '';
$fictop_can_edit_publish_date = function_exists( 'fictop_can_edit_publish_date' ) ? fictop_can_edit_publish_date( get_current_user_id() ) : false;
$fictop_chapter_publish_date  = current_time( 'Y-m-d\TH:i' );

if ( $fictop_is_edit_mode ) {
	$fictop_chapter_number       = get_post_meta( $fictop_chapter_id, '_fictop_chapter_number', true );
	$fictop_chapter_type         = get_post_meta( $fictop_chapter_id, '_fictop_chapter_type', true );
	$fictop_chapter_image_url    = (string) get_post_meta( $fictop_chapter_id, '_fictop_chapter_image_url', true );
	$fictop_chapter_publish_date = mysql2date( 'Y-m-d\TH:i', $fictop_chapter->post_date, false );
	if ( empty( $fictop_chapter_type ) ) {
		$fictop_chapter_type = 'chapter';
	}
}
if ( isset( $_POST['fictop_chapter_publish_date'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
	$fictop_chapter_publish_date = sanitize_text_field( wp_unslash( $_POST['fictop_chapter_publish_date'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
}

// Get chapter availability data
$fictop_available_numbers = fictop_template_get_available_chapter_numbers( $fictop_story_id, $fictop_is_edit_mode ? $fictop_chapter_id : 0 );
$fictop_has_prologue      = fictop_template_story_has_prologue( $fictop_story_id, $fictop_is_edit_mode ? $fictop_chapter_id : 0 );
$fictop_has_epilogue      = fictop_template_story_has_epilogue( $fictop_story_id, $fictop_is_edit_mode ? $fictop_chapter_id : 0 );

// Pre-fill chapter number for new chapters (create mode)
if ( ! $fictop_is_edit_mode && empty( $fictop_chapter_number ) && 'chapter' === $fictop_chapter_type ) {
	// Get the lowest available chapter number
	if ( ! empty( $fictop_available_numbers ) ) {
		$fictop_chapter_number = min( $fictop_available_numbers );
	} else {
		$fictop_chapter_number = 1;
	}
}

// Get error messages
$fictop_errors = get_transient( 'fictop_chapter_errors_' . get_current_user_id() );
if ( $fictop_errors ) {
	delete_transient( 'fictop_chapter_errors_' . get_current_user_id() );
}

// Build error map for field-level validation display
$fictop_field_errors = array();
if ( is_array( $fictop_errors ) ) {
	// The messages come translated, so compare them with the translated texts.
	$fictop_messages_by_field = array(
		'chapter_number'  => array(
			__( 'Chapter number is required.', 'fictopolis' ),
			__( 'Another chapter in this story already has this number.', 'fictopolis' ),
		),
		'chapter_content' => array( __( 'Chapter content is required.', 'fictopolis' ) ),
	);
	foreach ( $fictop_messages_by_field as $fictop_field => $fictop_messages ) {
		$fictop_found = array_intersect( $fictop_messages, $fictop_errors );
		if ( $fictop_found ) {
			$fictop_field_errors[ $fictop_field ] = reset( $fictop_found );
		}
	}
}

// Get page title and description
$fictop_story_title = $fictop_story->post_title;
$fictop_page_title  = $fictop_is_edit_mode
	? sprintf( /* translators: %s: chapter title */ __( 'Edit Chapter: %s', 'fictopolis' ), get_the_title( $fictop_chapter_id ) )
	: __( 'Create Chapter', 'fictopolis' );

$fictop_page_description = $fictop_is_edit_mode
	? __( 'Update your chapter details below. Changes will be saved immediately.', 'fictopolis' )
	: __( 'Create a new chapter for your story below.', 'fictopolis' );

?>

<!-- Include Warning Modals Template -->
<?php require __DIR__ . '/modal-warnings.php'; ?>

<?php
fictop_render_page_header(
	'edit-chapter',
	array(
		'story_id'      => $fictop_story_id,
		'story_title'   => $fictop_story_title,
		'chapter_id'    => $fictop_chapter_id,
		'chapter_title' => $fictop_is_edit_mode && $fictop_chapter ? $fictop_chapter->post_title : '',
		'is_edit_mode'  => $fictop_is_edit_mode,
	)
);
?>

<?php
// General form errors from chapter handler.
if ( ! empty( $fictop_errors ) && is_array( $fictop_errors ) ) {
	Fictop_Flash_Messages::show_now( 'error', '', $fictop_errors );
}

// Validation errors from transient (specific to chapter forms)
$fictop_validation_errors_transient = $fictop_is_edit_mode ? get_transient( 'fictop_chapter_validation_errors_' . get_current_user_id() . '_' . $fictop_chapter_id ) : false;
if ( $fictop_validation_errors_transient && is_array( $fictop_validation_errors_transient ) ) {
	delete_transient( 'fictop_chapter_validation_errors_' . get_current_user_id() . '_' . $fictop_chapter_id );
	Fictop_Flash_Messages::show_now( 'error', fictop_get_validation_error_heading( 'chapter' ), $fictop_validation_errors_transient );
}
?>
<?php
if ( $fictop_is_edit_mode ) {
	fictop_render_moderation_controls(
		'view-chapter',
		array(
			'story_id'   => $fictop_story_id,
			'chapter_id' => $fictop_chapter_id,
		)
	);
}
?>

<p class="fictop-page-description"><?php echo esc_html( $fictop_page_description ); ?></p>

<!-- Chapter Form Section -->
<section class="fictop-content-section fictop-form-section" aria-labelledby="form-heading">
	<h2 id="form-heading"><?php echo esc_html( $fictop_is_edit_mode ? __( 'Chapter Details', 'fictopolis' ) : __( 'New Chapter', 'fictopolis' ) ); ?></h2>

	<!-- Chapter Form -->
	<div class="fictop-form-wrapper fictop-chapter-form-<?php echo $fictop_is_edit_mode ? 'edit' : 'create'; ?>" data-available-chapter-numbers="<?php echo esc_attr( wp_json_encode( $fictop_available_numbers ) ); ?>">
		<?php if ( $fictop_is_edit_mode ) : ?>
			<div class="fictop-form-header">
				<?php
				$fictop_chapter_post_status = get_post_status( $fictop_chapter_id );
				if ( $fictop_is_chapter_blocked || $fictop_is_correction ) {
					$fictop_chapter_badge_class = 'blocked';
					$fictop_chapter_badge_text  = __( 'Blocked', 'fictopolis' );
				} else {
					$fictop_chapter_badge_class = 'publish' === $fictop_chapter_post_status ? 'published' : ( 'future' === $fictop_chapter_post_status ? 'future' : 'draft' );
					$fictop_chapter_badge_text  = 'publish' === $fictop_chapter_post_status ? __( 'Visible', 'fictopolis' ) : ( 'future' === $fictop_chapter_post_status ? __( 'Scheduled', 'fictopolis' ) : __( 'Hidden', 'fictopolis' ) );
				}
				$fictop_chapter_badge_tone_class = function_exists( 'fictop_get_badge_tone_for_status' ) ? fictop_get_badge_tone_for_status( $fictop_chapter_badge_class ) : 'is-muted';
				?>
				<span class="fictop-badge fictop-badge--status fictop-badge--status-lg <?php echo esc_attr( $fictop_chapter_badge_tone_class ); ?> fictop-status-<?php echo esc_attr( $fictop_chapter_badge_class ); ?>" data-badge-type="status" data-badge-scope="chapter-form-status" data-status="<?php echo esc_attr( $fictop_chapter_badge_class ); ?>">
					<?php
					$fictop_chapter_badge_icons = array(
						'blocked'   => 'lock',
						'published' => 'visibility',
						'future'    => 'clock',
						'draft'     => 'hidden',
					);
					?>
					<span class="dashicons dashicons-<?php echo esc_attr( $fictop_chapter_badge_icons[ $fictop_chapter_badge_class ] ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $fictop_chapter_badge_text ); ?>
				</span>
			</div>
		<?php endif; ?>
		<form method="post" class="fictop-<?php echo $fictop_is_edit_mode ? 'edit' : 'create'; ?>-chapter-form" id="fictop-chapter-form" novalidate>
			<div class="fictop-form-content">
				<?php
				if ( $fictop_is_edit_mode ) {
					wp_nonce_field( 'fictop_edit_chapter_action_' . $fictop_chapter_id, 'fictop_edit_chapter_nonce' );
				} else {
					wp_nonce_field( 'fictop_create_chapter_action_' . $fictop_story_id, 'fictop_create_chapter_nonce' );
				}
				?>

				<!-- Chapter Type, Number & Title (Row) -->
				<?php
				$fictop_selected_type = isset( $_POST['fictop_chapter_type'] ) ? sanitize_key( wp_unslash( $_POST['fictop_chapter_type'] ) ) : $fictop_chapter_type; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
				$fictop_chapter_types = array(
					'chapter'  => __( 'Chapter', 'fictopolis' ),
					'prologue' => __( 'Prologue', 'fictopolis' ),
					'epilogue' => __( 'Epilogue', 'fictopolis' ),
				);
				// A story has one prologue and one epilogue
				$fictop_taken_types = array(
					'prologue' => $fictop_has_prologue && 'prologue' !== $fictop_chapter_type,
					'epilogue' => $fictop_has_epilogue && 'epilogue' !== $fictop_chapter_type,
				);
				?>
				<div class="fictop-form-row">
					<div class="fictop-form-field fictop-chapter-type-field">
						<label for="fictop_chapter_type"><?php esc_html_e( 'Type', 'fictopolis' ); ?></label>
						<select id="fictop_chapter_type" name="fictop_chapter_type" class="fictop-select">
							<?php foreach ( $fictop_chapter_types as $fictop_type => $fictop_type_label ) : ?>
								<option value="<?php echo esc_attr( $fictop_type ); ?>" <?php selected( $fictop_selected_type, $fictop_type ); ?> <?php disabled( ! empty( $fictop_taken_types[ $fictop_type ] ) ); ?>><?php echo esc_html( $fictop_type_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<!-- Chapter Number -->
					<div class="fictop-form-field fictop-chapter-number-field" data-field-type="number"<?php echo 'chapter' === $fictop_selected_type ? '' : ' style="display: none;"'; ?>>
						<label for="fictop_chapter_number"><?php esc_html_e( 'Number', 'fictopolis' ); ?></label>
						<input
							type="number"
							id="fictop_chapter_number"
							name="fictop_chapter_number"
							class="fictop-input fictop-chapter-number-input"
							value="<?php echo isset( $_POST['fictop_chapter_number'] ) ? absint( $_POST['fictop_chapter_number'] ) : esc_attr( $fictop_chapter_number ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
							min="1"
							required
						/>
						<?php if ( isset( $fictop_field_errors['chapter_number'] ) ) : ?>
							<p class="fictop-field-error"><?php echo esc_html( $fictop_field_errors['chapter_number'] ); ?></p>
						<?php endif; ?>
					</div>

					<!-- Chapter Title -->
					<div class="fictop-form-field fictop-chapter-title-field">
						<label for="fictop_chapter_title"><?php esc_html_e( 'Chapter Title', 'fictopolis' ); ?> <span class="description"><?php esc_html_e( '(Optional)', 'fictopolis' ); ?></span></label>
						<input
							type="text"
							id="fictop_chapter_title"
							name="fictop_chapter_title"
							class="fictop-input"
							value="<?php echo isset( $_POST['fictop_chapter_title'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['fictop_chapter_title'] ) ) ) : ( $fictop_is_edit_mode ? esc_attr( $fictop_chapter->post_title ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent. ?>"
							placeholder="<?php esc_attr_e( 'Leave blank for default', 'fictopolis' ); ?>"
						/>
					</div>
				</div>

				<?php if ( $fictop_can_edit_publish_date ) : ?>
					<div class="fictop-form-field">
						<label for="fictop_chapter_publish_date"><?php esc_html_e( 'Publication Date', 'fictopolis' ); ?></label>
						<input
							type="datetime-local"
							id="fictop_chapter_publish_date"
							name="fictop_chapter_publish_date"
							class="fictop-input"
							data-site-time="<?php echo esc_attr( current_time( 'Y-m-d\TH:i:s' ) ); ?>"
							value="<?php echo esc_attr( $fictop_chapter_publish_date ); ?>"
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

				<!-- Chapter Cover -->
				<?php
				Fictop_Cover_Maker::render_field(
					array(
						'field'       => 'fictop_chapter_image_url',
						'label'       => __( 'Chapter Cover (Optional)', 'fictopolis' ),
						'image_url'   => $fictop_chapter_image_url,
						'post_id'     => absint( $fictop_chapter_id ),
						'title_field' => 'fictop_chapter_title',
						'plain_cover' => '',
						'empty_text'  => __( 'No cover', 'fictopolis' ),
					)
				);
				?>

				<!-- Chapter Content -->
				<div class="fictop-form-field">
					<label><?php esc_html_e( 'Chapter Content', 'fictopolis' ); ?></label>
					<?php
					$fictop_editor_content  = isset( $_POST['fictop_chapter_content'] ) ? wp_kses_post( wp_unslash( $_POST['fictop_chapter_content'] ) ) : ( $fictop_is_edit_mode ? $fictop_chapter->post_content : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_editor_settings = array(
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
					wp_editor( $fictop_editor_content, 'fictop_chapter_content', $fictop_editor_settings );
					?>
					<?php if ( isset( $fictop_field_errors['chapter_content'] ) ) : ?>
						<p class="fictop-field-error"><?php echo esc_html( $fictop_field_errors['chapter_content'] ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Author's Notes -->
				<?php
				$fictop_notes_enabled  = $fictop_is_edit_mode ? get_post_meta( $fictop_chapter_id, '_fictop_author_notes_enabled', true ) : '0';
				$fictop_notes_position = $fictop_is_edit_mode && 'above' === get_post_meta( $fictop_chapter_id, '_fictop_author_notes_position', true ) ? 'above' : 'below';
				$fictop_notes_content  = $fictop_is_edit_mode ? get_post_meta( $fictop_chapter_id, '_fictop_author_notes', true ) : '';
				if ( isset( $_POST['fictop_author_notes_enabled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_notes_enabled = '1';
				}
				if ( isset( $_POST['fictop_author_notes_position'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_notes_position = ( 'above' === sanitize_key( wp_unslash( $_POST['fictop_author_notes_position'] ) ) ) ? 'above' : 'below'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
				}
				if ( isset( $_POST['fictop_author_notes'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_notes_content = wp_kses_post( wp_unslash( $_POST['fictop_author_notes'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
				}
				?>
				<div class="fictop-form-field fictop-author-notes-field">
					<label>
						<input type="checkbox" name="fictop_author_notes_enabled" value="1" class="fictop-author-notes-toggle" <?php checked( '1', $fictop_notes_enabled ); ?> />
						<?php esc_html_e( "Enable Author's Notes", 'fictopolis' ); ?>
					</label>
					<div class="fictop-author-notes-options" <?php echo '1' !== $fictop_notes_enabled ? 'style="display:none;"' : ''; ?>>
						<div class="fictop-author-notes-position-row">
							<span><?php esc_html_e( 'Notes', 'fictopolis' ); ?></span>
							<select name="fictop_author_notes_position" class="fictop-select">
								<option value="above" <?php selected( 'above', $fictop_notes_position ); ?>><?php esc_html_e( 'above', 'fictopolis' ); ?></option>
								<option value="below" <?php selected( 'below', $fictop_notes_position ); ?>><?php esc_html_e( 'below', 'fictopolis' ); ?></option>
							</select>
							<span><?php esc_html_e( 'the chapter content', 'fictopolis' ); ?></span>
						</div>
						<?php
						wp_editor(
							$fictop_notes_content,
							'fictop_chapter_author_notes',
							array(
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
							)
						);
						?>
					</div>
				</div>

				<!-- Enable Comments -->
				<?php
				$fictop_chapter_comments = $fictop_is_edit_mode ? get_post_meta( $fictop_chapter_id, '_fictop_chapter_comments_enabled', true ) : '1';
				if ( '' === $fictop_chapter_comments ) {
					$fictop_chapter_comments = '1';
				}
				if ( isset( $_POST['fictop_chapter_comments_enabled'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_chapter_comments = '1';
				} elseif ( ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
					$fictop_chapter_comments = '0';
				}
				$fictop_global_comments     = class_exists( 'Fictop_Settings' ) ? Fictop_Settings::get_setting( 'enable_comments', true ) : true;
				$fictop_story_comments_meta = get_post_meta( $fictop_story_id, '_fictop_comments_enabled', true );
				if ( '' === $fictop_story_comments_meta ) {
					$fictop_story_comments_meta = '1';
				}
				$fictop_parent_disabled = ! $fictop_global_comments || '1' !== $fictop_story_comments_meta;
				?>
				<div class="fictop-form-field">
					<label>
						<input type="checkbox" id="fictop_chapter_comments_enabled" name="fictop_chapter_comments_enabled" value="1" <?php checked( '1', $fictop_chapter_comments ); ?> <?php disabled( $fictop_parent_disabled ); ?> />
						<?php esc_html_e( 'Enable Comments', 'fictopolis' ); ?>
					</label>
					<?php if ( $fictop_parent_disabled ) : ?>
						<input type="hidden" name="fictop_chapter_comments_enabled" value="<?php echo esc_attr( $fictop_chapter_comments ); ?>" />
					<?php endif; ?>
					<?php if ( ! $fictop_global_comments ) : ?>
						<p class="description"><?php esc_html_e( 'Comments are disabled globally by the site administrator.', 'fictopolis' ); ?></p>
					<?php elseif ( '1' !== $fictop_story_comments_meta ) : ?>
						<p class="description"><?php esc_html_e( 'Comments are disabled for this story. Enable them in story settings first.', 'fictopolis' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Allow comments on this chapter.', 'fictopolis' ); ?></p>
					<?php endif; ?>
				</div>

			</div>

			<!-- Hidden fields -->
			<?php if ( $fictop_is_edit_mode ) : ?>
				<input type="hidden" name="fictop_chapter_id" value="<?php echo esc_attr( $fictop_chapter_id ); ?>" />
				<input type="hidden" name="fictop_edit_chapter_submit" value="1" />
			<?php else : ?>
				<input type="hidden" name="fictop_create_chapter_submit" value="1" />
			<?php endif; ?>
			<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $fictop_story_id ); ?>" />

			<!-- Form Actions: each button says in which states of the chapter it shows -->
			<?php
			$fictop_current_status = $fictop_is_edit_mode ? get_post_status( $fictop_chapter_id ) : 'new';
			$fictop_is_first       = 'draft' === get_post_status( $fictop_story_id ) && ! Fictop_Validation::get_published_story_children( $fictop_story_id, $fictop_chapter_id );
			$fictop_show_in_states = function ( $states ) use ( $fictop_current_status, $fictop_is_correction ) {
				printf( 'data-chapter-status="%s"%s', esc_attr( $states ), $fictop_is_correction || ! in_array( $fictop_current_status, explode( ' ', $states ), true ) ? ' hidden' : '' );
			};
			?>
			<div class="fictop-form-actions">
				<button type="submit" name="fictop_chapter_action" value="publish" class="fictop-button" id="make-chapter-visible-button" <?php $fictop_show_in_states( 'new draft pending' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Publish', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
				</button>
				<button type="submit" name="fictop_chapter_action" value="draft" class="fictop-button secondary" <?php $fictop_show_in_states( 'new draft pending' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save Draft', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
				</button>
				<!-- Disabled until something changes -->
				<button type="submit" name="fictop_chapter_action" value="update" class="fictop-button" id="update-chapter-button" disabled <?php $fictop_is_correction ? print '' : $fictop_show_in_states( 'publish future' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Save', 'fictopolis' ), 'dashicons-yes-alt' ) ); ?>
				</button>
				<button type="submit" name="fictop_chapter_action" value="draft" class="fictop-button secondary" id="hide-chapter-button" data-chapter-id="<?php echo absint( $fictop_chapter_id ); ?>" <?php $fictop_show_in_states( 'publish' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Hide Chapter', 'fictopolis' ), 'dashicons-hidden' ) ); ?>
				</button>
				<button type="submit" name="fictop_chapter_action" value="draft" class="fictop-button secondary" id="cancel-chapter-schedule-button" <?php $fictop_show_in_states( 'future' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Cancel Scheduling', 'fictopolis' ), 'dashicons-dismiss' ) ); ?>
				</button>
				<a href="<?php echo esc_url( $fictop_is_edit_mode ? get_permalink( $fictop_chapter_id ) : '#' ); ?>" class="fictop-button secondary" target="_blank" rel="noopener noreferrer" data-fictop-chapter-view="1" <?php $fictop_show_in_states( 'publish' ); ?>>
					<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'View', 'fictopolis' ), 'dashicons-external' ) ); ?>
				</a>
				<a href="<?php echo esc_url( fictop_get_edit_story_url( $fictop_story_id ) ); ?>" class="fictop-form-leave"><?php esc_html_e( 'Back to Story', 'fictopolis' ); ?></a>
				<?php if ( $fictop_is_correction ) : ?>
					<p class="fictop-form-note"><?php esc_html_e( 'Saving does not show the chapter to the readers.', 'fictopolis' ); ?></p>
				<?php elseif ( $fictop_is_first ) : ?>
					<p class="fictop-form-note" <?php $fictop_show_in_states( 'new draft pending future' ); ?>><?php esc_html_e( 'The story becomes visible to readers with its first chapter.', 'fictopolis' ); ?></p>
				<?php endif; ?>
			</div>
		</form>
	</div>
</section>

<?php
fictop_enqueue_script(
	'fictopolis-chapter-form',
	array( 'fictopolis-form-modals' ),
	'fictopChapterForm',
	array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
	)
);

// A new chapter keeps the same page after it is saved, so it needs these too
fictop_enqueue_script(
	'fictopolis-chapter-actions',
	array( 'fictopolis-frontend', 'fictopolis-form-modals' ),
	'fictopChapterActions',
	array(
		'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
		'nonceCheckLastChapter' => wp_create_nonce( 'fictop_check_last_chapter' ),
	)
);
?>

<!-- Breadcrumb Navigation (Bottom) -->
<?php
fictop_render_breadcrumb(
	'edit-chapter',
	array(
		'story_id'      => $fictop_story_id,
		'story_title'   => $fictop_story_title,
		'chapter_id'    => $fictop_chapter_id,
		'chapter_title' => $fictop_is_edit_mode && $fictop_chapter ? $fictop_chapter->post_title : '',
		'is_edit_mode'  => $fictop_is_edit_mode,
		'position'      => 'bottom',
	)
);
?>
