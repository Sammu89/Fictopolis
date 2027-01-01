<?php
/**
 * Languages Admin Interface
 *
 * Provides admin UI for managing the language catalogue.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.3.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Languages_Admin
 */
class Fictop_Languages_Admin {

	/**
	 * Initialize admin hooks
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function init() {
		if ( ! Fictop_Languages::is_enabled() ) {
			return;
		}

		add_action( 'admin_post_fictop_add_language', array( __CLASS__, 'handle_add_language' ) );
		add_action( 'admin_post_fictop_update_language', array( __CLASS__, 'handle_update_language' ) );
		add_action( 'admin_post_fictop_delete_language', array( __CLASS__, 'handle_delete_language' ) );
		add_action( 'admin_post_fictop_import_languages', array( __CLASS__, 'handle_import' ) );
	}

	/**
	 * Show the list of languages.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function render() {
		if ( ! Fictop_Languages::tables_ready() ) {
			?>
			<div class="notice notice-error inline">
				<p><?php esc_html_e( 'Language tables are missing. Please re-activate the plugin to create database tables.', 'fictopolis' ); ?></p>
			</div>
			<?php
			return;
		}

		Fictop_Classification_List::display_notices(
			array(
				'language_added'         => __( 'Language added.', 'fictopolis' ),
				'language_updated'       => __( 'Language updated.', 'fictopolis' ),
				'language_deleted'       => __( 'Language deleted.', 'fictopolis' ),
				'language_imported'      => __( 'Languages imported.', 'fictopolis' ),
				'language_imported_none' => __( 'No languages imported (file missing or already imported).', 'fictopolis' ),
				'missing_fields'         => __( 'Required fields are missing.', 'fictopolis' ),
			)
		);

		global $wpdb;
		$items = array();
		foreach ( (array) $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}fictop_languages ORDER BY name ASC", ARRAY_A ) as $language ) {
			$items[] = array(
				'id'     => $language['id'],
				'name'   => $language['name'],
				'is_on'  => ! empty( $language['is_active'] ),
				'text'   => $language['native_name'],
				'fields' => array(
					'language_id'          => $language['id'],
					'language_name'        => $language['name'],
					'language_native_name' => (string) $language['native_name'],
					'language_slug'        => $language['slug'],
				),
			);
		}

		if ( ! $items ) {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_import_languages">
				<?php wp_nonce_field( 'fictop_import_languages', 'fictop_import_languages_nonce' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Import Default Languages', 'fictopolis' ); ?></button>
			</form>
			<?php
		}
		Fictop_Classification_List::render(
			'language',
			'languages',
			$items,
			array(
				'add'   => __( '+ New language', 'fictopolis' ),
				'empty' => __( 'No languages found.', 'fictopolis' ),
			)
		);
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-add-modal',
				'title'  => __( 'New language', 'fictopolis' ),
				'submit' => __( 'Create', 'fictopolis' ),
				'action' => 'fictop_add_language',
				'hidden' => array(),
			),
			array( __CLASS__, 'render_fields' )
		);
		Fictop_Classification_List::render_modal(
			array(
				'id'     => 'fictop-edit-modal',
				'title'  => __( 'Change language', 'fictopolis' ),
				'submit' => __( 'Save', 'fictopolis' ),
				'action' => 'fictop_update_language',
				'hidden' => array( 'language_id' => '' ),
				'delete' => array( 'fictop_delete_language', __( 'Are you sure you want to delete this language? Stories using this language will lose their language assignment.', 'fictopolis' ) ),
			),
			array( __CLASS__, 'render_fields' )
		);
	}

	/**
	 * Show the fields of a language. Each one is inside its label, because two windows have them.
	 *
	 * @return void
	 */
	public static function render_fields() {
		?>
		<label><?php esc_html_e( 'Name', 'fictopolis' ); ?>
			<input type="text" name="language_name" required>
		</label>
		<label><?php esc_html_e( 'Name in the language itself', 'fictopolis' ); ?>
			<input type="text" name="language_native_name">
			<span class="description"><?php esc_html_e( 'Example: "Deutsch" for German', 'fictopolis' ); ?></span>
		</label>
		<label><?php esc_html_e( 'Word in the address', 'fictopolis' ); ?>
			<input type="text" name="language_slug" maxlength="191">
			<span class="description"><?php esc_html_e( 'Example: "de" for German. If you leave it empty, it is made from the name.', 'fictopolis' ); ?></span>
		</label>
		<?php
	}

	/**
	 * Handle add language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_add_language() {
		Fictop_Classification_List::check_form( 'fictop_add_language' );

		$name        = isset( $_POST['language_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$native_name = isset( $_POST['language_native_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_native_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$slug        = isset( $_POST['language_slug'] ) ? sanitize_title( wp_unslash( $_POST['language_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( '' === $name ) {
			Fictop_Classification_List::redirect( 'languages', 'error', 'missing_fields' );
		}

		if ( '' === $slug ) {
			$slug = sanitize_title( $name );
		}

		// Ensure unique slug
		$slug = self::ensure_unique_slug( $slug );

		global $wpdb;
		$table = self::get_languages_table();
		$wpdb->insert(
			$table,
			array(
				'slug'        => $slug,
				'name'        => $name,
				'native_name' => $native_name ? $native_name : null,
				'is_active'   => 1,
			),
			array( '%s', '%s', '%s', '%d' )
		);

		Fictop_Classification_List::redirect( 'languages', 'success', 'language_added' );
	}

	/**
	 * Handle update language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_update_language() {
		$language_id = isset( $_POST['language_id'] ) ? absint( $_POST['language_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_update_language' );

		$name        = isset( $_POST['language_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$native_name = isset( $_POST['language_native_name'] ) ? sanitize_text_field( wp_unslash( $_POST['language_native_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		$slug        = isset( $_POST['language_slug'] ) ? sanitize_title( wp_unslash( $_POST['language_slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.

		if ( ! $language_id || '' === $name ) {
			Fictop_Classification_List::redirect( 'languages', 'error', 'missing_fields' );
		}

		if ( '' === $slug ) {
			$slug = sanitize_title( $name );
		}

		$slug = self::ensure_unique_slug( $slug, $language_id );

		global $wpdb;
		$table = self::get_languages_table();
		$wpdb->update(
			$table,
			array(
				'name'        => $name,
				'native_name' => $native_name ? $native_name : null,
				'slug'        => $slug,
			),
			array( 'id' => $language_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		Fictop_Classification_List::redirect( 'languages', 'success', 'language_updated' );
	}

	/**
	 * Handle delete language
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_delete_language() {
		$language_id = isset( $_POST['language_id'] ) ? absint( $_POST['language_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_form() verifies it above.
		Fictop_Classification_List::check_form( 'fictop_delete_language' );

		if ( ! $language_id ) {
			Fictop_Classification_List::redirect( 'languages', 'error', 'missing_fields' );
		}

		global $wpdb;

		// Delete language
		$table = self::get_languages_table();
		$wpdb->delete( $table, array( 'id' => $language_id ), array( '%d' ) );

		// Delete story relations
		$relations_table = self::get_story_languages_table();
		$wpdb->delete( $relations_table, array( 'language_id' => $language_id ), array( '%d' ) );

		Fictop_Classification_List::redirect( 'languages', 'success', 'language_deleted' );
	}

	/**
	 * Handle import
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public static function handle_import() {
		Fictop_Classification_List::check_form( 'fictop_import_languages' );

		$count = Fictop_Languages::import_from_json();
		$code  = $count > 0 ? 'language_imported' : 'language_imported_none';

		Fictop_Classification_List::redirect( 'languages', 'success', $code );
	}

	/**
	 * Ensure unique slug
	 *
	 * @since 1.3.0
	 * @param string $slug Base slug.
	 * @param int    $exclude_id ID to exclude from check.
	 * @return string
	 */
	private static function ensure_unique_slug( $slug, $exclude_id = 0 ) {
		global $wpdb;
		$base    = $slug ? $slug : 'lang';
		$unique  = $base;
		$counter = 2;

		while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}fictop_languages WHERE slug = %s AND id != %d", $unique, $exclude_id ) ) > 0 ) {
			$unique = $base . '-' . $counter;
			++$counter;
		}

		return $unique;
	}

	/**
	 * Get languages table name
	 *
	 * @since 1.3.0
	 * @return string
	 */
	private static function get_languages_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_languages';
	}

	/**
	 * Get story_languages table name
	 *
	 * @since 1.3.0
	 * @return string
	 */
	private static function get_story_languages_table() {
		global $wpdb;
		return $wpdb->prefix . 'fictop_story_languages';
	}
}
