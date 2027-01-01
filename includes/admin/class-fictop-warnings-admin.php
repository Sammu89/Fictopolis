<?php
/**
 * Warnings Admin Interface
 *
 * Provides admin UI for managing content warnings and age classifications.
 * Mirrors the fandoms admin pattern for consistency.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.2.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Warnings_Admin
 *
 * @since 1.2.0
 */
class Fictop_Warnings_Admin {

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function init() {
		if ( class_exists( 'Fictop_Settings' ) && ! Fictop_Settings::get_setting( 'enable_warnings', true ) ) {
			return;
		}

		add_action( 'admin_post_fictop_add_warning', array( __CLASS__, 'handle_add_warning' ) );
		add_action( 'admin_post_fictop_update_warning', array( __CLASS__, 'handle_update_warning' ) );
		add_action( 'admin_post_fictop_delete_warning', array( __CLASS__, 'handle_delete_warning' ) );
	}

	/**
	 * Show the list of warnings.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function render() {
		if ( ! self::tables_ready() ) {
			Fictop_Database_Setup::init();
		}
		Fictop_Warnings::maybe_seed_warnings();
		if ( ! self::tables_ready() ) {
			?>
			<div class="notice notice-error inline">
				<p><?php esc_html_e( 'Warnings tables are unavailable. Please check plugin/database setup.', 'fictopolis' ); ?></p>
			</div>
			<?php
			return;
		}

		Fictop_Classification_List::display_notices(
			array(
				'warning_added'   => __( 'Warning added successfully.', 'fictopolis' ),
				'warning_updated' => __( 'Warning updated successfully.', 'fictopolis' ),
				'warning_deleted' => __( 'Warning deleted successfully.', 'fictopolis' ),
				'missing_fields'  => __( 'Required fields are missing.', 'fictopolis' ),
			)
		);

		$allow_sexual       = Fictop_Settings::get_setting( 'allow_sexual_content', true );
		$allow_pornographic = Fictop_Settings::get_setting( 'allow_pornographic_content', false );
		$items              = array();
		foreach ( self::get_all_warnings() as $warning ) {
			$note = '';
			if ( $warning['is_pornographic'] && ! $allow_pornographic ) {
				$note = __( 'Authors do not see it, because the site does not accept pornographic content.', 'fictopolis' );
			} elseif ( $warning['is_sexual'] && ! $allow_sexual ) {
				$note = __( 'Authors do not see it, because the site does not accept sexual content.', 'fictopolis' );
			}
			$items[] = array(
				'id'     => $warning['id'],
				'name'   => $warning['name'],
				'is_on'  => ! empty( $warning['enabled'] ),
				'text'   => $warning['description'],
				'note'   => $note,
				'badge'  => sprintf(
					'<span class="fictop-badge fictop-badge--age %s">%s</span>',
					esc_attr( fictop_get_badge_age_modifier_class( Fictop_Warnings::get_age_badge_class( $warning['min_age'] ) ) ),
					esc_html( Fictop_Warnings::format_age_label_for_display( $warning['min_age'], false ) )
				),
				'fields' => array(
					'warning_id'              => $warning['id'],
					'warning_name'            => $warning['name'],
					'warning_min_age'         => $warning['min_age'],
					'warning_description'     => $warning['description'],
					'warning_is_sexual'       => ! empty( $warning['is_sexual'] ),
					'warning_is_pornographic' => ! empty( $warning['is_pornographic'] ),
				),
			);
		}
		?>
		<p class="fictop-classification-intro">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=general#fictop-adult' ) ); ?>"><?php esc_html_e( 'Accept or refuse sexual content, and ask the age of the reader', 'fictopolis' ); ?></a>
		</p>
		<?php
		Fictop_Classification_List::render(
			'warning',
			'warnings',
			$items,
			array(
				'add'   => __( '+ New warning', 'fictopolis' ),
				'empty' => __( 'No warnings found.', 'fictopolis' ),
			)
		);
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-add-modal',
				'title'  => __( 'New warning', 'fictopolis' ),
				'submit' => __( 'Create', 'fictopolis' ),
				'action' => 'fictop_add_warning',
				'hidden' => array(),
			),
			array( __CLASS__, 'render_fields' )
		);
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-edit-modal',
				'title'  => __( 'Change warning', 'fictopolis' ),
				'submit' => __( 'Save', 'fictopolis' ),
				'action' => 'fictop_update_warning',
				'hidden' => array( 'warning_id' => '' ),
				'delete' => array( 'fictop_delete_warning', __( 'Are you sure you want to delete this warning? This action cannot be undone.', 'fictopolis' ) ),
			),
			array( __CLASS__, 'render_fields' )
		);
	}

	/**
	 * Show the fields of a warning. Each one is inside its label, because two windows have them.
	 *
	 * @return void
	 */
	public static function render_fields() {
		?>
		<label><?php esc_html_e( 'Name', 'fictopolis' ); ?>
			<input type="text" name="warning_name" required>
		</label>
		<label><?php esc_html_e( 'Minimum Age', 'fictopolis' ); ?>
			<input type="number" name="warning_min_age" min="3" max="99" required>
		</label>
		<label><?php esc_html_e( 'Description', 'fictopolis' ); ?>
			<textarea name="warning_description" rows="3"></textarea>
		</label>
		<label class="fictop-modal-check"><input type="checkbox" name="warning_is_sexual" value="1"> <?php esc_html_e( 'Contains sexual content', 'fictopolis' ); ?></label>
		<label class="fictop-modal-check"><input type="checkbox" name="warning_is_pornographic" value="1"> <?php esc_html_e( 'Contains pornographic content', 'fictopolis' ); ?></label>
		<?php
	}

	/**
	 * Check if warnings table exists
	 *
	 * @since 1.2.0
	 * @return bool
	 */
	private static function tables_ready() {
		global $wpdb;
		$table = $wpdb->prefix . 'fictop_warnings';
		return Fictop_Database_Setup::table_exists( $table );
	}

	/**
	 * Get all the warnings, by age and name.
	 *
	 * @since 1.2.0
	 * @return array[]
	 */
	private static function get_all_warnings() {
		global $wpdb;
		$warnings = (array) $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}fictop_warnings", ARRAY_A );

		$priority = Fictop_Warnings::get_age_priority_map( false );
		usort(
			$warnings,
			function ( $left, $right ) use ( $priority ) {
				$left_age   = Fictop_Warnings::normalize_age_label( $left['min_age'] ?? '' );
				$right_age  = Fictop_Warnings::normalize_age_label( $right['min_age'] ?? '' );
				$left_rank  = isset( $priority[ $left_age ] ) ? (int) $priority[ $left_age ] : 0;
				$right_rank = isset( $priority[ $right_age ] ) ? (int) $priority[ $right_age ] : 0;
				if ( $left_rank === $right_rank ) {
					return strcasecmp( (string) ( $left['name'] ?? '' ), (string) ( $right['name'] ?? '' ) );
				}
				return ( $left_rank < $right_rank ) ? -1 : 1;
			}
		);

		return $warnings;
	}

	/**
	 * Handle add warning
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function handle_add_warning() {
		Fictop_Classification_List::check_form( 'fictop_add_warning' );

		$name            = isset( $_POST['warning_name'] ) ? sanitize_text_field( wp_unslash( $_POST['warning_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$min_age         = isset( $_POST['warning_min_age'] ) ? Fictop_Warnings::sanitize_age_label( sanitize_text_field( wp_unslash( $_POST['warning_min_age'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$description     = isset( $_POST['warning_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['warning_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$is_sexual       = isset( $_POST['warning_is_sexual'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$is_pornographic = isset( $_POST['warning_is_pornographic'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( '' === $name || '' === $min_age ) {
			Fictop_Classification_List::redirect( 'warnings', 'error', 'missing_fields' );
		}

		// Slug is generated automatically from the warning name.
		$slug = sanitize_title( $name );
		$slug = self::ensure_unique_slug( $slug );

		global $wpdb;
		$table = $wpdb->prefix . 'fictop_warnings';

		$wpdb->insert(
			$table,
			array(
				'slug'            => $slug,
				'name'            => $name,
				'min_age'         => (int) $min_age,
				'description'     => $description,
				'is_sexual'       => $is_sexual,
				'is_pornographic' => $is_pornographic,
				'enabled'         => 1,
			),
			array( '%s', '%s', '%d', '%s', '%d', '%d', '%d' )
		);

		$new_warning_id = (int) $wpdb->insert_id;
		if ( class_exists( 'Fictop_Warnings' ) ) {
			Fictop_Warnings::ensure_lowest_age_assignment();
			if ( $new_warning_id > 0 ) {
				Fictop_Warnings::sync_age_ratings_for_warning( $new_warning_id, false );
			}
		}

		Fictop_Classification_List::redirect( 'warnings', 'success', 'warning_added' );
	}

	/**
	 * Handle update warning
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function handle_update_warning() {
		$warning_id = isset( $_POST['warning_id'] ) ? absint( $_POST['warning_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_update_warning' );

		$name            = isset( $_POST['warning_name'] ) ? sanitize_text_field( wp_unslash( $_POST['warning_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$min_age         = isset( $_POST['warning_min_age'] ) ? Fictop_Warnings::sanitize_age_label( sanitize_text_field( wp_unslash( $_POST['warning_min_age'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$description     = isset( $_POST['warning_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['warning_description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$is_sexual       = isset( $_POST['warning_is_sexual'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$is_pornographic = isset( $_POST['warning_is_pornographic'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( ! $warning_id || '' === $name || '' === $min_age ) {
			Fictop_Classification_List::redirect( 'warnings', 'error', 'missing_fields' );
		}

		global $wpdb;
		$table    = $wpdb->prefix . 'fictop_warnings';
		$existing = $wpdb->get_row(
			$wpdb->prepare( "SELECT min_age FROM {$wpdb->prefix}fictop_warnings WHERE id = %d", $warning_id ),
			ARRAY_A
		);

		$wpdb->update(
			$table,
			array(
				'name'            => $name,
				'min_age'         => (int) $min_age,
				'description'     => $description,
				'is_sexual'       => $is_sexual,
				'is_pornographic' => $is_pornographic,
			),
			array( 'id' => $warning_id ),
			array( '%s', '%d', '%s', '%d', '%d' ),
			array( '%d' )
		);

		if ( class_exists( 'Fictop_Warnings' ) ) {
			Fictop_Warnings::ensure_lowest_age_assignment();
			$min_age_changed = isset( $existing['min_age'] ) && (string) $existing['min_age'] !== (string) $min_age;
			if ( $min_age_changed ) {
				Fictop_Warnings::sync_age_ratings_for_warning( $warning_id, false );
			}
		}

		do_action( 'fictop_warning_updated', $warning_id );

		Fictop_Classification_List::redirect( 'warnings', 'success', 'warning_updated' );
	}

	/**
	 * Handle delete warning
	 *
	 * @since 1.2.0
	 * @return void
	 */
	public static function handle_delete_warning() {
		$warning_id = isset( $_POST['warning_id'] ) ? absint( $_POST['warning_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_delete_warning' );

		if ( ! $warning_id ) {
			Fictop_Classification_List::redirect( 'warnings', 'error', 'missing_fields' );
		}

		global $wpdb;
		$warnings_table     = $wpdb->prefix . 'fictop_warnings';
		$relations_table    = $wpdb->prefix . 'fictop_story_warnings';
		$affected_story_ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT DISTINCT story_id FROM {$wpdb->prefix}fictop_story_warnings WHERE warning_id = %d", $warning_id )
		);

		// Delete story relations first
		$wpdb->delete( $relations_table, array( 'warning_id' => $warning_id ), array( '%d' ) );

		// Delete the warning
		$wpdb->delete( $warnings_table, array( 'id' => $warning_id ), array( '%d' ) );

		if ( class_exists( 'Fictop_Warnings' ) ) {
			Fictop_Warnings::ensure_lowest_age_assignment();
			Fictop_Warnings::sync_story_age_ratings( $affected_story_ids );
		}

		Fictop_Classification_List::redirect( 'warnings', 'success', 'warning_deleted' );
	}

	/**
	 * Ensure unique slug
	 *
	 * @since 1.2.0
	 * @param string $slug Base slug.
	 * @param int    $exclude_id ID to exclude.
	 * @return string
	 */
	private static function ensure_unique_slug( $slug, $exclude_id = 0 ) {
		global $wpdb;
		$base    = $slug ? $slug : 'warning';
		$unique  = $base;
		$counter = 2;

		while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_warnings WHERE slug = %s AND id != %d", $unique, $exclude_id ) ) > 0 ) {
			$unique = $base . '-' . $counter;
			++$counter;
		}

		return $unique;
	}
}
