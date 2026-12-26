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
?>

<?php
fictop_enqueue_script( 'fictopolis-form-modals', array( 'wp-i18n' ) );
?>
