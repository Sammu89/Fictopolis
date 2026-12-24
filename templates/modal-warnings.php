<?php
/**
 * Dialogs shared by the story and chapter forms.
 *
 * @package Fanfiction_Manager
 * @since 1.0.8
 */

// Security check - prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get validation error heading message
 *
 * Centralized function for validation error messages to ensure consistency
 * and translatability across all forms.
 *
 * @since 1.0.9
 * @param string $type Type of validation error ('story' or 'chapter').
 * @return string Translated validation error heading.
 */
function fanfic_get_validation_error_heading( $type = 'story' ) {
	if ( 'chapter' === $type ) {
		return __( 'Chapter cannot be made visible due to the following issues:', 'fanfiction-manager' );
	}
	return __( 'Story cannot be made visible due to the following issues:', 'fanfiction-manager' );
}

/**
 * Publish Story Prompt Modal (Shared across story and chapter forms)
 * Shows when a story becomes publishable after publishing its first chapter
 */
?>
<div id="publish-prompt-modal" class="fanfic-modal" role="dialog" aria-labelledby="publish-modal-title" aria-modal="true" style="display: none;">
	<div class="fanfic-modal-overlay"></div>
	<div class="fanfic-modal-content">
		<h2 id="publish-modal-title"><?php esc_html_e( 'Ready to Make Your Story Visible?', 'fanfiction-manager' ); ?></h2>
		<p><?php esc_html_e( 'Great! Your story now has its first visible chapter, prologue, or epilogue. Would you like to make your story visible to readers?', 'fanfiction-manager' ); ?></p>
		<div class="fanfic-modal-actions">
			<button type="button" id="publish-story-now" class="fanfic-button-primary">
				<?php esc_html_e( 'Yes, Make Story Visible', 'fanfiction-manager' ); ?>
			</button>
			<button type="button" id="keep-as-draft" class="secondary">
				<?php esc_html_e( 'No, Keep Hidden', 'fanfiction-manager' ); ?>
			</button>
		</div>
	</div>
</div>

<?php
/**
 * Delete Confirmation Modal
 * Shared across story and chapter edit forms.
 */
?>
<div id="fanfic-delete-confirm-modal" class="fanfic-modal" role="dialog" aria-hidden="true" aria-modal="true" aria-labelledby="fanfic-delete-confirm-modal-title" style="display:none;">
	<div class="fanfic-modal-overlay"></div>
	<div class="fanfic-modal-content">
		<button type="button" class="fanfic-modal-close" aria-label="<?php esc_attr_e( 'Close', 'fanfiction-manager' ); ?>">&times;</button>
		<div class="fanfic-modal-body">
			<h2 id="fanfic-delete-confirm-modal-title"><?php esc_html_e( 'Delete Item', 'fanfiction-manager' ); ?></h2>
			<p class="fanfic-modal-warning"></p>
			<div class="fanfic-modal-actions">
				<button type="button" class="fanfic-button secondary" data-fanfic-delete-modal-cancel>
					<?php esc_html_e( 'Cancel', 'fanfiction-manager' ); ?>
				</button>
				<button type="button" class="fanfic-button danger" data-fanfic-delete-modal-confirm>
					<?php esc_html_e( 'Delete', 'fanfiction-manager' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>

<?php
fanfic_enqueue_script( 'fanfiction-form-modals', array( 'wp-i18n' ), 'fanficFormModals', array(
	'noncePublishStory' => wp_create_nonce( 'fanfic_publish_story' ),
	'ajaxUrl' => admin_url( 'admin-ajax.php' ),
) );
?>
