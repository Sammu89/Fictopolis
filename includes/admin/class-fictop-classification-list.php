<?php
/**
 * List of the options of a classification
 *
 * Warnings, languages and the classifications that the site creates share this list:
 * a search, one row per option with a switch and a "Change" button, and one "Save".
 *
 * @package Fictopolis
 * @since 1.0.70
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Classification_List {

	/**
	 * Table without prefix, and column that says if the option is on, of each type of list.
	 */
	const TYPES = array(
		'warning'  => array( 'fictop_warnings', 'enabled' ),
		'language' => array( 'fictop_languages', 'is_active' ),
		'term'     => array( 'fictop_custom_terms', 'is_active' ),
	);

	/**
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_fictop_save_classification_list', array( __CLASS__, 'save' ) );
	}

	/**
	 * Show the list.
	 *
	 * Keys of an item: id, name, is_on, text, badge (HTML), note, and fields: the values of
	 * the "Change" window, by the name of the field.
	 *
	 * @param string $type  Type, a key of TYPES.
	 * @param string $tab   Tab where the list is.
	 * @param array  $items Items.
	 * @param array  $texts Texts: add (button) and empty.
	 * @return void
	 */
	public static function render( $type, $tab, $items, $texts ) {
		fictop_enqueue_script( 'admin/classification-list', array( 'jquery' ) );
		?>
		<form class="fictop-classification-list" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_save_classification_list">
			<input type="hidden" name="fictop_type" value="<?php echo esc_attr( $type ); ?>">
			<input type="hidden" name="fictop_tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'fictop_save_classification_list', 'fictop_classification_list_nonce' ); ?>
			<div class="fictop-panel">
				<div class="fictop-classification-tools">
					<?php if ( $items ) : ?>
						<label class="screen-reader-text" for="fictop-classification-search"><?php esc_html_e( 'Search', 'fictopolis' ); ?></label>
						<input type="search" id="fictop-classification-search" placeholder="<?php esc_attr_e( 'Search', 'fictopolis' ); ?>">
					<?php endif; ?>
					<button type="button" class="button button-primary" data-fictop-open="fictop-add-modal"><?php echo esc_html( $texts['add'] ); ?></button>
					<?php if ( $items ) : ?>
						<span class="fictop-classification-all">
							<button type="button" class="button-link" data-fictop-all="1"><?php esc_html_e( 'Turn all on', 'fictopolis' ); ?></button>
							<button type="button" class="button-link" data-fictop-all=""><?php esc_html_e( 'Turn all off', 'fictopolis' ); ?></button>
						</span>
					<?php endif; ?>
				</div>
				<?php foreach ( $items as $item ) : ?>
					<?php $input_id = 'fictop-item-' . $item['id']; ?>
					<div class="fictop-option" data-fictop-item>
						<div class="fictop-option-text">
							<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $item['name'] ); ?></label>
							<?php echo isset( $item['badge'] ) ? wp_kses_post( $item['badge'] ) : ''; ?>
							<?php if ( ! empty( $item['text'] ) ) : ?>
								<p><?php echo esc_html( $item['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $item['note'] ) ) : ?>
								<p class="fictop-option-example"><?php echo esc_html( $item['note'] ); ?></p>
							<?php endif; ?>
						</div>
						<div class="fictop-option-control">
							<input type="hidden" name="fictop_items[<?php echo esc_attr( $item['id'] ); ?>]" value="0">
							<input type="checkbox" role="switch" class="fictop-switch" id="<?php echo esc_attr( $input_id ); ?>" name="fictop_items[<?php echo esc_attr( $item['id'] ); ?>]" value="1" <?php checked( $item['is_on'] ); ?>>
							<button type="button" class="button" data-fictop-open="fictop-edit-modal" data-fictop-fields="<?php echo esc_attr( wp_json_encode( $item['fields'] ) ); ?>"><?php esc_html_e( 'Change', 'fictopolis' ); ?><span class="screen-reader-text"> <?php echo esc_html( $item['name'] ); ?></span></button>
						</div>
					</div>
				<?php endforeach; ?>
				<p class="fictop-option"<?php echo $items ? ' hidden' : ''; ?> data-fictop-empty><?php echo esc_html( $items ? __( 'Nothing found.', 'fictopolis' ) : $texts['empty'] ); ?></p>
			</div>
			<?php if ( $items ) : ?>
				<div class="fictop-classification-save"><?php submit_button( __( 'Save', 'fictopolis' ), 'primary', 'submit', false ); ?></div>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Show a window with a form.
	 *
	 * Keys of the window:
	 * - id, title and submit (text of the button).
	 * - action: action of admin-post.php. Its nonce is in the field with the same name and "_nonce".
	 * - hidden: fields that do not show, with their values. "Change" fills in the empty ones.
	 * - delete: action that deletes the item, and the question before it, if there is one.
	 *
	 * @param array    $modal  Window.
	 * @param callable $fields Function that shows the fields.
	 * @return void
	 */
	public static function render_modal( $modal, $fields ) {
		$title_id = $modal['id'] . '-title';
		?>
		<div class="fictop-admin-modal" id="<?php echo esc_attr( $modal['id'] ); ?>" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
			<div class="fictop-admin-modal-overlay" data-fictop-close></div>
			<div class="fictop-admin-modal-content">
				<h2 id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $modal['title'] ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fictop-admin-modal-form">
					<?php
					self::render_hidden_fields( $modal['action'], $modal['hidden'] );
					call_user_func( $fields );
					?>
					<div class="fictop-admin-modal-actions">
						<?php if ( isset( $modal['delete'] ) ) : ?>
							<button type="submit" form="<?php echo esc_attr( $modal['id'] ); ?>-delete" class="button danger"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
						<?php endif; ?>
						<button type="button" class="button" data-fictop-close><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
						<button type="submit" class="button button-primary"><?php echo esc_html( $modal['submit'] ); ?></button>
					</div>
				</form>
				<?php if ( isset( $modal['delete'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="<?php echo esc_attr( $modal['id'] ); ?>-delete" data-fictop-confirm="<?php echo esc_attr( $modal['delete'][1] ); ?>">
						<?php self::render_hidden_fields( $modal['delete'][0], $modal['hidden'] ); ?>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the fields of a form that do not show.
	 *
	 * @param string $action Action of admin-post.php.
	 * @param array  $fields Fields, with their values.
	 * @return void
	 */
	private static function render_hidden_fields( $action, $fields ) {
		$fields = array(
			'action'           => $action,
			$action . '_nonce' => wp_create_nonce( $action ),
		) + $fields;
		foreach ( $fields as $name => $value ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
		}
	}

	/**
	 * Save which options are on. The browser only sends the ones that changed.
	 *
	 * @return void
	 */
	public static function save() {
		self::check_form( 'fictop_save_classification_list', 'fictop_classification_list_nonce' );

		$type  = isset( $_POST['fictop_type'] ) ? sanitize_key( wp_unslash( $_POST['fictop_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$tab   = isset( $_POST['fictop_tab'] ) ? sanitize_title( wp_unslash( $_POST['fictop_tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$items = isset( $_POST['fictop_items'] ) && is_array( $_POST['fictop_items'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['fictop_items'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		if ( ! isset( self::TYPES[ $type ] ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		global $wpdb;
		list( $table, $column ) = self::TYPES[ $type ];
		foreach ( $items as $id => $is_on ) {
			$wpdb->update( $wpdb->prefix . $table, array( $column => empty( $is_on ) ? 0 : 1 ), array( 'id' => absint( $id ) ), array( '%d' ), array( '%d' ) );
		}
		Fictop_Custom_Taxonomies::clear_cache();

		wp_safe_redirect( add_query_arg( 'updated', 'true', Fictop_Taxonomies_Admin::get_url( $tab ) ) );
		exit;
	}

	/**
	 * Stop if the person cannot change the classifications, or if the form is not from this site.
	 *
	 * @param string $action Action of the form.
	 * @param string $field  Field with the nonce, if it is not the one of the windows.
	 * @return void
	 */
	public static function check_form( $action, $field = '' ) {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		$field = $field ? $field : $action . '_nonce';
		if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), $action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}
	}

	/**
	 * Show the answer to the last form.
	 *
	 * @param array<string,string> $messages Messages, by their code.
	 * @return void
	 */
	public static function display_notices( $messages ) {
		foreach ( array( 'success', 'error' ) as $type ) {
			$code = isset( $_GET[ $type ] ) ? sanitize_key( wp_unslash( $_GET[ $type ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
			if ( isset( $messages[ $code ] ) ) {
				?>
				<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible"><p><?php echo esc_html( $messages[ $code ] ); ?></p></div>
				<?php
			}
		}
	}

	/**
	 * Go back to the tab, with a message.
	 *
	 * @param string $tab  Tab.
	 * @param string $type success or error.
	 * @param string $code Code of the message.
	 * @return void
	 */
	public static function redirect( $tab, $type, $code ) {
		wp_safe_redirect( add_query_arg( $type, $code, Fictop_Taxonomies_Admin::get_url( $tab ) ) );
		exit;
	}
}
