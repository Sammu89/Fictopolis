<?php
/**
 * Addresses of the pages, and which page opens first
 *
 * The settings and the setup wizard show the same fields.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_URL_Config {

	/**
	 * What the last form had, when it had errors.
	 */
	const FAILED_FORM = 'fictop_url_config_failed';

	/**
	 * Initialize hooks
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_fictop_save_url_config', array( __CLASS__, 'save' ) );
	}

	/**
	 * Show the screen in Settings > URLs and names.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		$failed = get_transient( self::FAILED_FORM . get_current_user_id() );
		delete_transient( self::FAILED_FORM . get_current_user_id() );
		?>
		<?php if ( $failed ) : ?>
			<div class="notice notice-error inline">
				<p><strong><?php esc_html_e( 'Nothing was saved. Correct this and save again:', 'fictopolis' ); ?></strong></p>
				<?php foreach ( $failed['errors'] as $error ) : ?>
					<p><?php echo esc_html( $error ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<form id="fictop-url-config-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_save_url_config">
			<?php
			wp_nonce_field( 'fictop_save_url_config', 'fictop_url_config_nonce' );
			?>
			<div class="fictop-panel">
				<div class="fictop-panel-title">
					<h2><?php esc_html_e( 'Addresses of the pages', 'fictopolis' ); ?></h2>
					<p><?php esc_html_e( 'The URL is the address that appears at the top of the browser. Here you choose the names that it has, for example to have them in your language. The titles of the pages do not change.', 'fictopolis' ); ?></p>
				</div>
			</div>
			<?php
			self::render_fields( $failed ? $failed['slugs'] : Fictop_URL_Schema::get_current_slugs(), $failed ? $failed['use_base_slug'] : (bool) get_option( 'fictop_use_base_slug', 1 ) );
			submit_button( __( 'Save', 'fictopolis' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Show the fields.
	 *
	 * @since 1.0.59
	 * @param array<string,string> $slugs         Parts of the addresses.
	 * @param bool                 $use_base_slug Whether the pages are inside a main address.
	 * @return void
	 */
	public static function render_fields( $slugs, $use_base_slug ) {
		$groups = array(
			array(
				'title' => __( 'Stories', 'fictopolis' ),
				'text'  => __( 'Use one word, or more words with hyphens. Old addresses go to the new ones for 3 months.', 'fictopolis' ),
				'keys'  => array( 'story_path', 'series', 'collection', 'prologue', 'chapter', 'epilogue' ),
			),
			array(
				'title' => __( 'Accounts and notices', 'fictopolis' ),
				'keys'  => array( 'dashboard', 'members', 'login', 'register', 'password-reset', 'error', 'maintenance' ),
			),
		);
		?>
		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="fictop_use_base_slug"><?php esc_html_e( 'Put all the pages under a main address', 'fictopolis' ); ?></label>
					<p>
						<?php
						/* translators: 1: address inside the main one, 2: address without it */
						echo esc_html( sprintf( __( 'All the pages of the plugin become children of one main address. For example, %1$s instead of %2$s. If you change this later, links that people saved may stop working.', 'fictopolis' ), home_url( '/' . $slugs['base'] . '/' . $slugs['story_path'] . '/' ), home_url( '/' . $slugs['story_path'] . '/' ) ) );
						?>
					</p>
				</div>
				<div class="fictop-option-control">
					<input type="checkbox" role="switch" class="fictop-switch" id="fictop_use_base_slug" name="fictop_use_base_slug" value="1" <?php checked( $use_base_slug ); ?>>
				</div>
			</div>
			<?php self::render_field( 'base', $slugs, $use_base_slug ); ?>
		</div>
		<?php foreach ( $groups as $group ) : ?>
			<div class="fictop-panel">
				<div class="fictop-panel-title">
					<h2><?php echo esc_html( $group['title'] ); ?></h2>
					<?php if ( isset( $group['text'] ) ) : ?>
						<p><?php echo esc_html( $group['text'] ); ?></p>
					<?php endif; ?>
				</div>
				<?php
				foreach ( $group['keys'] as $key ) {
					self::render_field( $key, $slugs, $use_base_slug );
				}
				?>
			</div>
		<?php endforeach; ?>
		<?php
		fictop_enqueue_script( 'admin/options', array( 'jquery', 'wp-i18n' ) );
		fictop_enqueue_script( 'admin/url-config', array( 'wp-i18n' ), 'fictopUrlConfig', array( 'home' => home_url( '/' ) ) );
	}

	/**
	 * Show one field, with an example of the address.
	 *
	 * @since 1.0.59
	 * @param string               $key           Part of the addresses.
	 * @param array<string,string> $slugs         All the parts.
	 * @param bool                 $use_base_slug Whether the pages are inside a main address.
	 * @return void
	 */
	private static function render_field( $key, $slugs, $use_base_slug ) {
		$config = Fictop_URL_Schema::get_slug_config()[ $key ];
		$parts  = array( '{home}' => esc_html( home_url( '/' ) . ( $use_base_slug ? $slugs['base'] . '/' : '' ) ) );
		foreach ( $slugs as $name => $slug ) {
			$parts[ '{' . $name . '}' ] = $name === $key ? '<strong>' . esc_html( $slug ) . '</strong>' : esc_html( $slug );
		}
		$id = 'fictop_slug_' . $key;
		?>
		<div class="fictop-option<?php echo 'base' === $key ? ' fictop-option--child' : ''; ?>"<?php echo 'base' === $key ? ' data-fictop-parent="fictop_use_base_slug" data-fictop-parent-value="1"' : ''; ?>>
			<div class="fictop-option-text">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $config['label'] ); ?></label>
				<p class="fictop-option-example" data-fictop-preview="<?php echo esc_attr( $config['preview'] ); ?>" data-fictop-key="<?php echo esc_attr( $key ); ?>"><?php echo wp_kses( strtr( $config['preview'], $parts ), array( 'strong' => array() ) ); ?></p>
			</div>
			<div class="fictop-option-control">
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="fictop_slugs[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $slugs[ $key ] ); ?>" maxlength="50" autocapitalize="none" autocomplete="off" spellcheck="false" required>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the addresses. With an error in one of them, nothing changes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_save_url_config', 'fictop_url_config_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fictop_URL_Schema::from_form() sanitizes it.
		$slugs         = Fictop_URL_Schema::from_form( isset( $_POST['fictop_slugs'] ) ? map_deep( wp_unslash( $_POST['fictop_slugs'] ), 'sanitize_text_field' ) : array() );
		$use_base_slug = ! empty( $_POST['fictop_use_base_slug'] );
		$errors        = Fictop_URL_Schema::get_errors( $slugs, $use_base_slug );
		$redirect_url  = admin_url( 'admin.php?page=fictopolis-settings&tab=addresses' );

		if ( $errors ) {
			set_transient( self::FAILED_FORM . get_current_user_id(), compact( 'errors', 'slugs', 'use_base_slug' ), 5 * MINUTE_IN_SECONDS );
			wp_safe_redirect( $redirect_url );
			exit;
		}

		Fictop_URL_Schema::save( $slugs, $use_base_slug );
		Fictop_Templates::create_system_pages( $slugs['base'] );

		// The rules with the old addresses are still registered in this request.
		delete_option( 'rewrite_rules' );
		wp_safe_redirect( $redirect_url . '&updated=true' );
		exit;
	}

	/**
	 * Show the choice of the page that opens first, with the address where it opens.
	 *
	 * @since 1.0.59
	 * @param string $name      Name of the field.
	 * @param string $page_name Name of the field with the page, for "Another page".
	 * @return void
	 */
	public static function render_first_page_choice( $name = 'fictop_first_page', $page_name = 'fictop_first_page_id' ) {
		$current = get_option( 'fictop_homepage_source', 'fictopolis_page' );
		$page_id = 0;
		if ( 'stories_homepage' === get_option( 'fictop_main_page_mode', 'custom_homepage' ) ) {
			$current = 'stories';
		} elseif ( 'existing_page' === $current ) {
			$current = 'page';
			$page_id = (int) get_option( 'fictop_homepage_source_id', 0 );
		}
		$pages   = get_pages(
			array(
				'exclude'     => array_values( get_option( 'fictop_system_page_ids', array() ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Only leaves out the few pages of the plugin, in a screen of the admin.
				'sort_column' => 'post_title',
			)
		);
		$choices = array(
			'fictopolis_page'   => array( __( 'The home page of Fictopolis', 'fictopolis' ), __( 'Made of blocks: featured stories, recently updated, most followed, a search and a button to see all the stories. You choose the blocks and their order.', 'fictopolis' ) ),
			'stories'           => array( __( 'The list of all the stories', 'fictopolis' ), __( 'Visitors go straight to the list, with the advanced search at the top.', 'fictopolis' ) ),
			'page'              => array( __( 'A page that you already have', 'fictopolis' ), __( 'One that you wrote in WordPress. To show the blocks of Fictopolis in it, write [fictopolis-home] where you want them.', 'fictopolis' ) ),
			'wordpress_archive' => array( __( 'The posts of WordPress', 'fictopolis' ), __( 'For a site that is mostly a blog. The stories stay one click away, in the menu.', 'fictopolis' ) ),
		);
		if ( ! $pages ) {
			unset( $choices['page'] );
		}
		?>
		<fieldset class="fictop-choices">
			<legend class="screen-reader-text"><?php esc_html_e( 'What opens first', 'fictopolis' ); ?></legend>
			<?php foreach ( $choices as $value => $texts ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
					<span>
						<?php echo esc_html( $texts[0] ); ?>
						<span class="description"><?php echo esc_html( $texts[1] ); ?></span>
					</span>
				</label>
				<?php if ( 'page' === $value ) : ?>
					<select class="fictop-first-page-select" name="<?php echo esc_attr( $page_name ); ?>" aria-label="<?php echo esc_attr( $texts[0] ); ?>">
						<?php foreach ( $pages as $page ) : ?>
							<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $page_id, $page->ID ); ?>><?php echo esc_html( get_the_title( $page ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	/**
	 * Say at which address the first page opens, and how to make it the front page of the whole site.
	 *
	 * @since 1.0.88
	 * @return void
	 */
	public static function render_first_page_address() {
		$has_main_address = (bool) get_option( 'fictop_use_base_slug', 1 );
		$url              = $has_main_address ? fictop_get_main_url() : home_url( '/' );
		if ( '' === (string) $url ) {
			return;
		}
		?>
		<p>
			<?php esc_html_e( 'It opens at:', 'fictopolis' ); ?>
			<a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( urldecode( $url ) ); ?></a>
		</p>
		<?php if ( $has_main_address ) : ?>
			<p>
				<?php esc_html_e( 'The pages of the stories have a main address of their own, so the front page of your site stays as it is. To open the stories as soon as someone enters the site, turn off the main address.', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=addresses' ) ); ?>"><?php esc_html_e( 'Open the addresses', 'fictopolis' ); ?></a>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'It is the front page of the whole site. Saving here also changes the one that is in WordPress, in Settings > Reading.', 'fictopolis' ); ?></p>
			<?php
		endif;
	}

	/**
	 * Read the choice of the page that opens first.
	 *
	 * @since 1.0.59
	 * @param string $value   Choice.
	 * @param int    $page_id Page, when the choice is 'page'.
	 * @return array Mode, source and page. Empty when there is no such choice.
	 */
	public static function parse_first_page( $value, $page_id = 0 ) {
		$choice = array(
			'main_page_mode'     => 'stories' === $value ? 'stories_homepage' : 'custom_homepage',
			'homepage_source'    => 'fictopolis_page',
			'homepage_source_id' => 0,
		);
		if ( 'wordpress_archive' === $value ) {
			$choice['homepage_source'] = 'wordpress_archive';
		} elseif ( 'page' === $value ) {
			if ( ! $page_id || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
				return array();
			}
			$choice['homepage_source']    = 'existing_page';
			$choice['homepage_source_id'] = $page_id;
		} elseif ( ! in_array( $value, array( 'stories', 'fictopolis_page' ), true ) ) {
			return array();
		}
		return $choice;
	}

	/**
	 * Save the page that opens first.
	 *
	 * @since 1.0.59
	 * @param string $value   Choice.
	 * @param int    $page_id Page, when the choice is 'page'.
	 * @return void
	 */
	public static function save_first_page( $value, $page_id = 0 ) {
		$previous_content = Fictop_Templates::get_main_page_content();
		foreach ( self::parse_first_page( $value, $page_id ) as $key => $choice ) {
			update_option( 'fictop_' . $key, $choice );
		}
		Fictop_Templates::update_main_page_content( $previous_content );
		Fictop_Homepage_State::sync_homepage_settings();
	}
}
