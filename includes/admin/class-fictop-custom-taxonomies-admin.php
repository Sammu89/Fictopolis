<?php
/**
 * Custom Taxonomies Admin Interface
 *
 * Provides admin UI for managing custom taxonomies and their terms.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.4.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Custom_Taxonomies_Admin
 */
class Fictop_Custom_Taxonomies_Admin {

	/**
	 * Tab with the form of a new classification.
	 */
	const NEW_TAB = 'new';

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function init() {
		// Register action handlers for taxonomies.
		add_action( 'admin_post_fictop_create_custom_taxonomy', array( __CLASS__, 'handle_create_taxonomy' ) );
		add_action( 'admin_post_fictop_update_custom_taxonomy', array( __CLASS__, 'handle_update_taxonomy' ) );
		add_action( 'admin_post_fictop_delete_custom_taxonomy', array( __CLASS__, 'handle_delete_taxonomy' ) );

		// Register action handlers for terms.
		add_action( 'admin_post_fictop_add_custom_term', array( __CLASS__, 'handle_add_term' ) );
		add_action( 'admin_post_fictop_update_custom_term', array( __CLASS__, 'handle_update_term' ) );
		add_action( 'admin_post_fictop_delete_custom_term', array( __CLASS__, 'handle_delete_term' ) );
	}

	/**
	 * Get allowed tabs including custom taxonomies.
	 *
	 * @since 1.4.0
	 * @return array Array of tab slugs.
	 */
	public static function get_custom_taxonomy_tabs() {
		$taxonomies = Fictop_Custom_Taxonomies::get_all_taxonomies();
		$tabs       = array();

		foreach ( $taxonomies as $taxonomy ) {
			$tabs[ 'custom-' . $taxonomy['slug'] ] = $taxonomy['name'];
		}

		return $tabs;
	}

	/**
	 * Check if a tab is a custom taxonomy tab.
	 *
	 * @since 1.4.0
	 * @param string $tab Tab slug.
	 * @return bool True if custom taxonomy tab.
	 */
	public static function is_custom_taxonomy_tab( $tab ) {
		return 0 === strpos( $tab, 'custom-' );
	}

	/**
	 * Get taxonomy slug from tab.
	 *
	 * @since 1.4.0
	 * @param string $tab Tab slug.
	 * @return string Taxonomy slug.
	 */
	public static function get_taxonomy_slug_from_tab( $tab ) {
		return str_replace( 'custom-', '', $tab );
	}
	/**
	 * Get the sentence that says how many options the author can choose.
	 *
	 * @param array $taxonomy Classification.
	 * @return string
	 */
	public static function get_rule( $taxonomy ) {
		return 'multi' === $taxonomy['selection_type'] ? __( 'Optional. The author can choose several.', 'fictopolis' ) : __( 'Optional. The author chooses only one.', 'fictopolis' );
	}

	/**
	 * Show the page of a new classification.
	 *
	 * @return void
	 */
	public static function render_new_page() {
		self::display_notices();
		fictop_enqueue_script( 'admin/classification-list', array( 'jquery' ) );
		?>
		<div class="fictop-panel">
			<div class="fictop-panel-title"><h2><?php esc_html_e( 'New classification', 'fictopolis' ); ?></h2></div>
			<?php self::render_form(); ?>
		</div>
		<?php
	}

	/**
	 * Show the form of a classification.
	 *
	 * @param array|null $taxonomy Classification, or null for a new one.
	 * @return void
	 */
	private static function render_form( $taxonomy = null ) {
		$action   = $taxonomy ? 'fictop_update_custom_taxonomy' : 'fictop_create_custom_taxonomy';
		$is_multi = ! $taxonomy || 'multi' === $taxonomy['selection_type'];
		$format   = $taxonomy ? $taxonomy['display_format'] : 'grid';
		$formats  = array(
			'grid'     => array( __( 'Boxes to tick', 'fictopolis' ), __( 'All the options are in sight, and the author ticks the ones they want. Best with up to about 15 options: with more, the form gets very long.', 'fictopolis' ) ),
			'dropdown' => array( __( 'A list that opens', 'fictopolis' ), __( 'It takes one line of the form. The author clicks on it, the options open below, and they tick the ones they want. Best with about 15 to 50 options.', 'fictopolis' ) ),
			'search'   => array( __( 'A search field', 'fictopolis' ), __( 'The author types at least 2 letters, and only the options with those letters show. Each one they choose stays in the field. Best with more than 50 options, such as the names of characters.', 'fictopolis' ) ),
		);
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<?php wp_nonce_field( $action, $action . '_nonce' ); ?>
			<?php if ( $taxonomy ) : ?>
				<input type="hidden" name="taxonomy_id" value="<?php echo esc_attr( $taxonomy['id'] ); ?>">
			<?php endif; ?>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="taxonomy_name"><?php esc_html_e( 'Name', 'fictopolis' ); ?></label>
					<p class="fictop-option-example"><?php esc_html_e( 'Example: Couples, Characters, Historical period', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="text" id="taxonomy_name" name="taxonomy_name" value="<?php echo esc_attr( $taxonomy ? $taxonomy['name'] : '' ); ?>" required>
				</div>
			</div>
			<div class="fictop-option">
				<fieldset class="fictop-choices">
					<legend><strong><?php esc_html_e( 'The author can choose', 'fictopolis' ); ?></strong></legend>
					<label>
						<input type="radio" name="taxonomy_selection_type" value="multi" <?php checked( $is_multi ); ?>>
						<span><?php esc_html_e( 'Several options', 'fictopolis' ); ?> <span class="description"><?php esc_html_e( 'Example: Couples', 'fictopolis' ); ?></span></span>
					</label>
					<label>
						<input type="radio" name="taxonomy_selection_type" value="single" <?php checked( ! $is_multi ); ?>>
						<span><?php esc_html_e( 'Only one', 'fictopolis' ); ?> <span class="description"><?php esc_html_e( 'Example: Historical period', 'fictopolis' ); ?></span></span>
					</label>
				</fieldset>
			</div>
			<div class="fictop-option" id="fictop-display-format"<?php echo $is_multi ? '' : ' hidden'; ?>>
				<fieldset class="fictop-choices">
					<legend>
						<strong><?php esc_html_e( 'How the author sees them', 'fictopolis' ); ?></strong>
						<span class="description"><?php esc_html_e( 'In the form where they write the story. Readers do not notice the difference.', 'fictopolis' ); ?></span>
					</legend>
					<?php foreach ( $formats as $value => $texts ) : ?>
						<label class="fictop-format">
							<input type="radio" name="taxonomy_display_format" value="<?php echo esc_attr( $value ); ?>" <?php checked( $format, $value ); ?>>
							<span>
								<?php echo esc_html( $texts[0] ); ?>
								<span class="description"><?php echo esc_html( $texts[1] ); ?></span>
								<?php self::render_format_example( $value ); ?>
							</span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="taxonomy_is_searchable"><?php esc_html_e( 'Show to readers', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'On the page of the story and in the search. When it is off, only authors see it.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="checkbox" role="switch" class="fictop-switch" id="taxonomy_is_searchable" name="taxonomy_is_searchable" value="1" <?php checked( ! $taxonomy || ! empty( $taxonomy['is_searchable'] ) ); ?>>
				</div>
			</div>
			<?php if ( $taxonomy ) : ?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<label for="taxonomy_is_active"><?php esc_html_e( 'Use this classification', 'fictopolis' ); ?></label>
						<p><?php esc_html_e( 'When it is off, neither authors nor readers see it. Nothing is deleted.', 'fictopolis' ); ?></p>
					</div>
					<div class="fictop-option-control">
						<input type="checkbox" role="switch" class="fictop-switch" id="taxonomy_is_active" name="taxonomy_is_active" value="1" <?php checked( ! empty( $taxonomy['is_active'] ) ); ?>>
					</div>
				</div>
			<?php endif; ?>
			<div class="fictop-option fictop-classification-buttons">
				<button type="submit" class="button button-primary"><?php echo esc_html( $taxonomy ? __( 'Save', 'fictopolis' ) : __( 'Create', 'fictopolis' ) ); ?></button>
				<?php if ( $taxonomy ) : ?>
					<button type="submit" form="fictop-delete-taxonomy" class="button danger"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
				<?php endif; ?>
			</div>
		</form>
		<?php if ( $taxonomy ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-delete-taxonomy" data-fictop-confirm="<?php esc_attr_e( 'Are you sure you want to delete this classification? All its options leave the stories too. This cannot be undone.', 'fictopolis' ); ?>">
				<input type="hidden" name="action" value="fictop_delete_custom_taxonomy">
				<input type="hidden" name="taxonomy_id" value="<?php echo esc_attr( $taxonomy['id'] ); ?>">
				<?php wp_nonce_field( 'fictop_delete_custom_taxonomy', 'fictop_delete_custom_taxonomy_nonce' ); ?>
			</form>
			<?php
		endif;
	}

	/**
	 * Draw how the author sees the options.
	 *
	 * @param string $format Format: 'grid', 'dropdown' or 'search'.
	 * @return void
	 */
	private static function render_format_example( $format ) {
		$names = array( __( 'Romeo and Juliet', 'fictopolis' ), __( 'Elizabeth and Darcy', 'fictopolis' ), __( 'Tristan and Isolde', 'fictopolis' ) );
		?>
		<span class="fictop-format-example fictop-format-example--<?php echo esc_attr( $format ); ?>" aria-hidden="true">
			<?php if ( 'grid' === $format ) : ?>
				<span>☑ <?php echo esc_html( $names[0] ); ?></span>
				<span>☐ <?php echo esc_html( $names[1] ); ?></span>
				<span>☑ <?php echo esc_html( $names[2] ); ?></span>
			<?php elseif ( 'dropdown' === $format ) : ?>
				<span class="fictop-format-field"><?php echo esc_html( $names[0] . ', ' . $names[2] ); ?> <span>▾</span></span>
			<?php else : ?>
				<span class="fictop-format-field"><span class="fictop-format-chosen"><?php echo esc_html( $names[0] ); ?> ×</span> <?php echo esc_html( mb_strtolower( mb_substr( $names[2], 0, 3 ) ) ); ?>|</span>
				<span class="fictop-format-found"><?php echo esc_html( $names[2] ); ?></span>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * Show a classification that the site created: its options, and then what it is.
	 *
	 * @since 1.4.0
	 * @param string $taxonomy_slug Slug.
	 * @return void
	 */
	public static function render_terms_page( $taxonomy_slug ) {
		self::display_notices();
		$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( $taxonomy_slug );
		if ( ! $taxonomy ) {
			return;
		}

		$items = array();
		foreach ( Fictop_Custom_Taxonomies::get_taxonomy_terms( $taxonomy['id'] ) as $term ) {
			$items[] = array(
				'id'     => $term['id'],
				'name'   => $term['name'],
				'is_on'  => ! empty( $term['is_active'] ),
				'fields' => array(
					'term_id'   => $term['id'],
					'term_name' => $term['name'],
				),
			);
		}
		?>
		<p class="fictop-classification-intro"><?php echo esc_html( self::get_rule( $taxonomy ) ); ?></p>
		<?php
		Fictop_Classification_List::render(
			'term',
			'custom-' . $taxonomy_slug,
			$items,
			array(
				'add'   => __( '+ New option', 'fictopolis' ),
				'empty' => __( 'It has no options yet. Authors only see it after you create one.', 'fictopolis' ),
			)
		);
		?>
		<div class="fictop-panel">
			<div class="fictop-panel-title"><h2><?php esc_html_e( 'About this classification', 'fictopolis' ); ?></h2></div>
			<?php self::render_form( $taxonomy ); ?>
		</div>
		<?php
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-add-modal',
				'title'  => __( 'New options', 'fictopolis' ),
				'submit' => __( 'Create', 'fictopolis' ),
				'action' => 'fictop_add_custom_term',
				'hidden' => array(
					'taxonomy_id'   => $taxonomy['id'],
					'taxonomy_slug' => $taxonomy_slug,
				),
			),
			static function () {
				?>
				<label><?php esc_html_e( 'Names, with commas between them', 'fictopolis' ); ?>
					<textarea name="term_names" rows="4" required></textarea>
				</label>
				<?php
			}
		);
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-edit-modal',
				'title'  => __( 'Change option', 'fictopolis' ),
				'submit' => __( 'Save', 'fictopolis' ),
				'action' => 'fictop_update_custom_term',
				'hidden' => array(
					'term_id'       => '',
					'taxonomy_slug' => $taxonomy_slug,
				),
				'delete' => array( 'fictop_delete_custom_term', __( 'Are you sure you want to delete this option? It leaves the stories that have it.', 'fictopolis' ) ),
			),
			static function () {
				?>
				<label><?php esc_html_e( 'Name', 'fictopolis' ); ?>
					<input type="text" name="term_name" required>
				</label>
				<?php
			}
		);
	}

	// =========================================================================
	// Taxonomy Handlers
	// =========================================================================

	/**
	 * Get what the form of a classification has.
	 *
	 * @return array
	 */
	private static function get_submitted_taxonomy() {
		$type = isset( $_POST['taxonomy_selection_type'] ) && 'multi' === $_POST['taxonomy_selection_type'] ? 'multi' : 'single'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() runs before.
		$data = array(
			'name'           => isset( $_POST['taxonomy_name'] ) ? ucfirst( sanitize_text_field( wp_unslash( $_POST['taxonomy_name'] ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() runs before.
			'selection_type' => $type,
			'is_searchable'  => ! empty( $_POST['taxonomy_is_searchable'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() runs before.
		);
		if ( 'multi' === $type && isset( $_POST['taxonomy_display_format'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() runs before.
			$data['display_format'] = sanitize_key( wp_unslash( $_POST['taxonomy_display_format'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() runs before.
		}
		return $data;
	}

	/**
	 * Create a classification, and open it.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_create_taxonomy() {
		Fictop_Classification_List::check_form( 'fictop_create_custom_taxonomy' );

		$result = Fictop_Custom_Taxonomies::create_taxonomy( self::get_submitted_taxonomy() );
		if ( is_wp_error( $result ) ) {
			Fictop_Classification_List::redirect( self::NEW_TAB, 'error', $result->get_error_code() );
		}

		Fictop_Classification_List::redirect( 'custom-' . Fictop_Custom_Taxonomies::get_taxonomy_by_id( $result )['slug'], 'success', 'taxonomy_created' );
	}

	/**
	 * Save a classification.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_update_taxonomy() {
		Fictop_Classification_List::check_form( 'fictop_update_custom_taxonomy' );

		$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_id( isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		if ( ! $taxonomy ) {
			Fictop_Classification_List::redirect( 'general', 'error', 'not_found' );
		}

		$tab  = 'custom-' . $taxonomy['slug'];
		$data = self::get_submitted_taxonomy();
		if ( '' === $data['name'] ) {
			Fictop_Classification_List::redirect( $tab, 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::update_taxonomy( $taxonomy['id'], $data + array( 'is_active' => ! empty( $_POST['taxonomy_is_active'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		if ( is_wp_error( $result ) ) {
			Fictop_Classification_List::redirect( $tab, 'error', $result->get_error_code() );
		}

		Fictop_Classification_List::redirect( $tab, 'success', 'taxonomy_updated' );
	}

	/**
	 * Handle delete taxonomy.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_delete_taxonomy() {
		Fictop_Classification_List::check_form( 'fictop_delete_custom_taxonomy' );

		$taxonomy_id = isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( ! $taxonomy_id ) {
			Fictop_Classification_List::redirect( 'general', 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::delete_taxonomy( $taxonomy_id );

		if ( is_wp_error( $result ) ) {
			Fictop_Classification_List::redirect( 'general', 'error', $result->get_error_code() );
		}

		Fictop_Classification_List::redirect( 'general', 'success', 'taxonomy_deleted' );
	}

	// =========================================================================
	// Term Handlers
	// =========================================================================

	/**
	 * Create options. The ones that already exist stay as they are.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_add_term() {
		Fictop_Classification_List::check_form( 'fictop_add_custom_term' );

		$taxonomy_id = isset( $_POST['taxonomy_id'] ) ? absint( $_POST['taxonomy_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$tab         = 'custom-' . ( isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$names       = isset( $_POST['term_names'] ) ? sanitize_textarea_field( wp_unslash( $_POST['term_names'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$names       = array_filter( array_map( 'trim', preg_split( '/[,\r\n]+/', $names ) ), 'strlen' );
		if ( ! $taxonomy_id || ! $names ) {
			Fictop_Classification_List::redirect( $tab, 'error', 'missing_fields' );
		}

		foreach ( $names as $name ) {
			$result = Fictop_Custom_Taxonomies::create_term( $taxonomy_id, array( 'name' => $name ) );
			if ( is_wp_error( $result ) && ( 'duplicate_slug' !== $result->get_error_code() || 1 === count( $names ) ) ) {
				Fictop_Classification_List::redirect( $tab, 'error', $result->get_error_code() );
			}
		}

		Fictop_Classification_List::redirect( $tab, 'success', 'term_added' );
	}

	/**
	 * Handle update term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_update_term() {
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_update_custom_term' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$name          = isset( $_POST['term_name'] ) ? sanitize_text_field( wp_unslash( $_POST['term_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( ! $term_id || '' === $name ) {
			Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::update_term( $term_id, array( 'name' => $name ) );

		if ( is_wp_error( $result ) ) {
			Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'error', $result->get_error_code() );
		}

		Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'success', 'term_updated' );
	}

	/**
	 * Handle delete term.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function handle_delete_term() {
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_delete_custom_term' );

		$taxonomy_slug = isset( $_POST['taxonomy_slug'] ) ? sanitize_title( wp_unslash( $_POST['taxonomy_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( ! $term_id ) {
			Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'error', 'missing_fields' );
		}

		$result = Fictop_Custom_Taxonomies::delete_term( $term_id );

		if ( is_wp_error( $result ) ) {
			Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'error', $result->get_error_code() );
		}

		Fictop_Classification_List::redirect( 'custom-' . $taxonomy_slug, 'success', 'term_deleted' );
	}

	/**
	 * Show the answer to the last form.
	 *
	 * @since 1.4.0
	 * @return void
	 */
	public static function display_notices() {
		Fictop_Classification_List::display_notices(
			array(
				'taxonomy_created' => __( 'Classification created. Now add its options.', 'fictopolis' ),
				'taxonomy_updated' => __( 'Classification saved.', 'fictopolis' ),
				'taxonomy_deleted' => __( 'Classification deleted.', 'fictopolis' ),
				'term_added'       => __( 'Options created.', 'fictopolis' ),
				'term_updated'     => __( 'Option saved.', 'fictopolis' ),
				'term_deleted'     => __( 'Option deleted.', 'fictopolis' ),
				'missing_fields'   => __( 'Required fields are missing.', 'fictopolis' ),
				'invalid_data'     => __( 'Required fields are missing.', 'fictopolis' ),
				'duplicate_slug'   => __( 'There is already one with this name.', 'fictopolis' ),
				'reserved_slug'    => __( 'The plugin already uses this name. Choose another one.', 'fictopolis' ),
				'not_found'        => __( 'Item not found.', 'fictopolis' ),
				'insert_failed'    => __( 'Failed to save. Please try again.', 'fictopolis' ),
				'update_failed'    => __( 'Failed to update. Please try again.', 'fictopolis' ),
				'delete_failed'    => __( 'Failed to delete. Please try again.', 'fictopolis' ),
			)
		);
	}
}
