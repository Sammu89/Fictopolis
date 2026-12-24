<?php
/**
 * Dialogs shared by the story and chapter forms.
 *
 * @package Fictopolis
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
function fictop_get_validation_error_heading( $type = 'story' ) {
	if ( 'chapter' === $type ) {
		return __( 'Chapter cannot be made visible due to the following issues:', 'fictopolis' );
	}
	return __( 'Story cannot be made visible due to the following issues:', 'fictopolis' );
}

/**
 * Publish Story Prompt Modal (Shared across story and chapter forms)
 * Shows when a story becomes publishable after publishing its first chapter
 */
?>
<div id="publish-prompt-modal" class="fictop-modal" role="dialog" aria-labelledby="publish-modal-title" aria-modal="true" style="display: none;">
	<div class="fictop-modal-overlay"></div>
	<div class="fictop-modal-content">
		<h2 id="publish-modal-title"><?php esc_html_e( 'Ready to Make Your Story Visible?', 'fictopolis' ); ?></h2>
		<p><?php esc_html_e( 'Great! Your story now has its first visible chapter, prologue, or epilogue. Would you like to make your story visible to readers?', 'fictopolis' ); ?></p>
		<div class="fictop-modal-actions">
			<button type="button" id="publish-story-now" class="fictop-button-primary">
				<?php esc_html_e( 'Yes, Make Story Visible', 'fictopolis' ); ?>
			</button>
			<button type="button" id="keep-as-draft" class="secondary">
				<?php esc_html_e( 'No, Keep Hidden', 'fictopolis' ); ?>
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
<div id="fictop-delete-confirm-modal" class="fictop-modal" role="dialog" aria-hidden="true" aria-modal="true" aria-labelledby="fictop-delete-confirm-modal-title" style="display:none;">
	<div class="fictop-modal-overlay"></div>
	<div class="fictop-modal-content">
		<button type="button" class="fictop-modal-close" aria-label="<?php esc_attr_e( 'Close', 'fictopolis' ); ?>">&times;</button>
		<div class="fictop-modal-body">
			<h2 id="fictop-delete-confirm-modal-title"><?php esc_html_e( 'Delete Item', 'fictopolis' ); ?></h2>
			<p class="fictop-modal-warning"></p>
			<div class="fictop-modal-actions">
				<button type="button" class="fictop-button secondary" data-fictop-delete-modal-cancel>
					<?php esc_html_e( 'Cancel', 'fictopolis' ); ?>
				</button>
				<button type="button" class="fictop-button danger" data-fictop-delete-modal-confirm>
					<?php esc_html_e( 'Delete', 'fictopolis' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>

<?php
fictop_enqueue_script( 'fictopolis-form-modals', array( 'wp-i18n' ), 'fictopFormModals', array(
	'noncePublishStory' => wp_create_nonce( 'fictop_publish_story' ),
	'ajaxUrl' => admin_url( 'admin-ajax.php' ),
) );
?>
