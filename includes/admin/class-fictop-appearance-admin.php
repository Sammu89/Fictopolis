<?php
/**
 * Appearance: colors and letters, layout, home page and what shows on each page
 *
 * @package Fictopolis
 * @since 1.0.64
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Appearance_Admin {

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_fictop_save_appearance', array( __CLASS__, 'save' ) );
	}

	/**
	 * Get the tabs, with their names.
	 *
	 * @return array<string,string>
	 */
	public static function get_tabs() {
		return array(
			'colors'  => __( 'Colors and letters', 'fictopolis' ),
			'layout'  => __( 'Layout', 'fictopolis' ),
			'home'    => __( 'Home page', 'fictopolis' ),
			'display' => __( 'What shows', 'fictopolis' ),
		);
	}

	/**
	 * Show a tab.
	 *
	 * @param string $tab Tab.
	 * @return void
	 */
	public static function render( $tab ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fictop_save_appearance">
			<input type="hidden" name="fictop_tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php
			wp_nonce_field( 'fictop_save_appearance' );
			call_user_func( array( __CLASS__, 'render_' . $tab ) );
			submit_button( __( 'Save', 'fictopolis' ) );
			?>
		</form>
		<?php
		if ( 'layout' === $tab ) {
			self::render_menu();
		}
		fictop_enqueue_script( 'admin/options', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Show the title of a panel.
	 *
	 * @param string $title Title.
	 * @param string $text  Sentence below it.
	 * @return void
	 */
	private static function render_title( $title, $text = '' ) {
		?>
		<div class="fictop-panel-title">
			<h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $text ) : ?>
				<p><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Show the colors, the font and the corners.
	 *
	 * @return void
	 */
	private static function render_colors() {
		$appearance = Fictop_Appearance::get();
		$get_label  = static function ( $option ) {
			return $option['label'];
		};
		$lists      = array(
			'background' => array( __( 'Background', 'fictopolis' ), __( 'The color behind the text of the pages.', 'fictopolis' ), Fictop_Appearance::get_backgrounds() ),
			'font'       => array( __( 'Font', 'fictopolis' ), __( "The plugin's fonts are served by this site, not by Google.", 'fictopolis' ), array_map( $get_label, Fictop_Appearance::get_fonts() ) ),
			'corners'    => array( __( 'Corners', 'fictopolis' ), __( 'The corners of the buttons and of the boxes.', 'fictopolis' ), array_map( $get_label, Fictop_Appearance::get_corners() ) ),
		);
		?>
		<div class="fictop-panel">
			<?php self::render_title( __( 'Colors and letters', 'fictopolis' ), __( 'They apply to all the pages of the stories.', 'fictopolis' ) ); ?>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="fictop_appearance_color"><?php esc_html_e( 'Main color', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'Used in buttons, links and the top of each story. The text on it turns white or dark by itself, so that it can always be read.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="color" id="fictop_appearance_color" name="fictop_appearance[color]" value="<?php echo esc_attr( $appearance['color'] ); ?>">
				</div>
			</div>
			<?php foreach ( $lists as $name => $list ) : ?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<label for="fictop_appearance_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $list[0] ); ?></label>
						<p><?php echo esc_html( $list[1] ); ?></p>
					</div>
					<div class="fictop-option-control">
						<select id="fictop_appearance_<?php echo esc_attr( $name ); ?>" name="fictop_appearance[<?php echo esc_attr( $name ); ?>]">
							<?php foreach ( $list[2] as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $appearance[ $name ], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Show the layouts of each page, and the options of all the pages.
	 *
	 * @return void
	 */
	private static function render_layout() {
		$width     = get_option( 'fictop_page_width', '1200px' );
		$has_width = (bool) preg_match( '/^(\d+)(px|%)$/', $width, $parts );

		foreach ( Fictop_Layouts::get_pages() as $page => $settings ) :
			$layouts = $settings['layouts'];
			$has_own = in_array( $page, Fictop_Own_Layouts::PAGES, true );
			if ( $has_own && Fictop_Own_Layouts::is_ready( $page ) ) {
				$layouts['custom'] = array(
					'label'       => __( 'My layout', 'fictopolis' ),
					'description' => __( 'The one you made in the WordPress editor.', 'fictopolis' ),
				);
			}
			?>
			<div class="fictop-panel">
				<?php self::render_title( $settings['label'], $settings['description'] ); ?>
				<fieldset class="fictop-layouts">
					<legend class="screen-reader-text"><?php echo esc_html( $settings['label'] ); ?></legend>
					<?php foreach ( $layouts as $key => $layout ) : ?>
						<label>
							<input type="radio" name="fictop_layouts[<?php echo esc_attr( $page ); ?>]" value="<?php echo esc_attr( $key ); ?>" <?php checked( Fictop_Layouts::get( $page ), $key ); ?>>
							<span class="fictop-layout-picture fictop-layout-picture--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
							<strong><?php echo esc_html( $layout['label'] ); ?></strong>
							<span class="description"><?php echo esc_html( $layout['description'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<?php
				if ( $has_own ) {
					self::render_own_layout( $page );
				}
				?>
			</div>
		<?php endforeach; ?>

		<div class="fictop-panel">
			<?php self::render_title( __( 'Why can I not make my own list layout?', 'fictopolis' ), __( 'In the lists, the order of the information is fixed.', 'fictopolis' ) ); ?>
			<div class="fictop-panel-body">
				<?php self::render_limits( __( 'choose the layout, the colors and the letters, and which information shows, in "What shows".', 'fictopolis' ), __( 'change the order of the information, or hide the title and the author.', 'fictopolis' ) ); ?>
			</div>
		</div>

		<div class="fictop-panel">
			<?php self::render_title( __( 'On all the pages', 'fictopolis' ) ); ?>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="fictop_show_sidebar"><?php esc_html_e( 'Column next to the text', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'A space to show, for example, the recent stories.', 'fictopolis' ); ?></p>
					<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
						<p><a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>"><?php esc_html_e( 'Choose what it shows', 'fictopolis' ); ?></a></p>
					<?php endif; ?>
				</div>
				<div class="fictop-option-control">
					<input type="checkbox" role="switch" class="fictop-switch" id="fictop_show_sidebar" name="fictop_show_sidebar" value="1" <?php checked( '1', get_option( 'fictop_show_sidebar', '1' ) ); ?>>
				</div>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="fictop_show_breadcrumbs"><?php esc_html_e( 'Show where I am', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'A line at the top of the page, with links to go back.', 'fictopolis' ); ?></p>
					<p class="fictop-option-example"><?php esc_html_e( 'Example: Home > Stories > My story', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="checkbox" role="switch" class="fictop-switch" id="fictop_show_breadcrumbs" name="fictop_show_breadcrumbs" value="1" <?php checked( '1', get_option( 'fictop_show_breadcrumbs', '1' ) ); ?>>
				</div>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="fictop_has_page_width"><?php esc_html_e( 'Choose the width of the pages', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'When it is off, the pages have the width of the theme.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="checkbox" role="switch" class="fictop-switch" id="fictop_has_page_width" name="fictop_has_page_width" value="1" <?php checked( $has_width ); ?>>
				</div>
			</div>
			<div class="fictop-option fictop-option--child" data-fictop-parent="fictop_has_page_width">
				<div class="fictop-option-text">
					<label for="fictop_page_width"><?php esc_html_e( 'Largest width', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'On small screens the pages shrink by themselves. Some themes do not let the pages be wider.', 'fictopolis' ); ?></p>
					<p class="fictop-option-example"><?php esc_html_e( 'Example: 1200 px, or 90 % of the screen', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="number" id="fictop_page_width" name="fictop_page_width_value" value="<?php echo esc_attr( $has_width ? $parts[1] : '1200' ); ?>" min="1">
					<select name="fictop_page_width_unit" aria-label="<?php esc_attr_e( 'Unit', 'fictopolis' ); ?>">
						<option value="px">px</option>
						<option value="%" <?php selected( $has_width && '%' === $parts[2] ); ?>>%</option>
					</select>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the button that opens the administrator's own layout of a page, what it can have, and its pieces.
	 *
	 * @param string $page Page: 'story', 'chapter' or 'profile'.
	 * @return void
	 */
	private static function render_own_layout( $page ) {
		$post = Fictop_Own_Layouts::get_post( $page );
		if ( ! $post ) {
			$text = __( 'Opens a copy of the ready-made layout in the WordPress editor, the same one as for pages. Move the pieces, take out the ones you do not want and write your text. You do not need to know HTML. You can go back to a ready-made layout at any time, and yours stays saved.', 'fictopolis' );
		} elseif ( ! Fictop_Own_Layouts::is_ready( $page ) ) {
			$text = __( 'Your layout is still a draft, and visitors do not see it. Open it and publish it to use it.', 'fictopolis' );
		} elseif ( 'custom' === Fictop_Layouts::get( $page ) ) {
			$text = __( 'Visitors see your layout. If you go back to the ready-made one, yours stays saved.', 'fictopolis' );
		} else {
			$text = __( 'Your layout is saved, but visitors see a ready-made one. To use yours, choose it above and save.', 'fictopolis' );
		}
		$cannot = 'chapter' === $page
			? __( 'take out the text of the chapter (the plugin warns you and does not save), or add programs (JavaScript).', 'fictopolis' )
			: __( 'add programs (JavaScript) to the layout. They are taken out when you save, for safety.', 'fictopolis' );
		?>
		<div class="fictop-own-layout">
			<h3><?php echo esc_html( $post ? __( 'My layout', 'fictopolis' ) : __( 'Make my own layout', 'fictopolis' ) ); ?></h3>
			<p><?php echo esc_html( $text ); ?></p>
			<p>
				<a class="button" href="<?php echo esc_url( Fictop_Own_Layouts::get_action_url( 'fictop_open_own_layout', $page ) ); ?>"><?php esc_html_e( 'Open in the WordPress editor', 'fictopolis' ); ?></a>
				<?php if ( 'custom' === Fictop_Layouts::get( $page ) ) : ?>
					<a class="button" href="<?php echo esc_url( Fictop_Own_Layouts::get_action_url( 'fictop_use_ready_layout', $page ) ); ?>"><?php esc_html_e( 'Go back to the ready-made layout', 'fictopolis' ); ?></a>
				<?php endif; ?>
			</p>
			<?php self::render_limits( __( 'change the order of the pieces, take pieces out and add others, text or pictures.', 'fictopolis' ), $cannot ); ?>
			<details class="fictop-pieces">
				<summary><?php esc_html_e( 'Pieces that you can use', 'fictopolis' ); ?></summary>
				<p><?php esc_html_e( 'In the editor, these pieces are in the + button. If you prefer to write, copy the code of the piece.', 'fictopolis' ); ?></p>
				<div class="fictop-pieces-groups">
					<?php foreach ( Fictop_Pieces::get_groups( $page ) as $group ) : ?>
						<section>
							<h4><?php echo esc_html( $group['label'] ); ?></h4>
							<ul>
								<?php foreach ( $group['pieces'] as $shortcode => $texts ) : ?>
									<li>
										<div>
											<strong><?php echo esc_html( $texts[0] ); ?></strong>
											<span><?php echo esc_html( $texts[1] ); ?></span>
											<code>[<?php echo esc_html( $shortcode ); ?>]</code>
										</div>
										<?php /* translators: %s: name of a piece of the page */ ?>
										<button type="button" class="button" data-fictop-copy="[<?php echo esc_attr( $shortcode ); ?>]" aria-label="<?php echo esc_attr( sprintf( __( 'Copy: %s', 'fictopolis' ), $texts[0] ) ); ?>"><?php esc_html_e( 'Copy', 'fictopolis' ); ?></button>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endforeach; ?>
				</div>
			</details>
		</div>
		<?php
	}

	/**
	 * Show what the administrator can and cannot do.
	 *
	 * @param string $can    What they can do.
	 * @param string $cannot What they cannot do.
	 * @return void
	 */
	private static function render_limits( $can, $cannot ) {
		?>
		<div class="fictop-limits">
			<p><span aria-hidden="true">✅</span> <strong><?php esc_html_e( 'You can:', 'fictopolis' ); ?></strong> <?php echo esc_html( $can ); ?></p>
			<p><span aria-hidden="true">🚫</span> <strong><?php esc_html_e( 'You cannot:', 'fictopolis' ); ?></strong> <?php echo esc_html( $cannot ); ?></p>
		</div>
		<?php
	}

	/**
	 * Show the option that adds the links of the plugin to a menu of the site. It is a form of its own.
	 *
	 * @return void
	 */
	private static function render_menu() {
		?>
		<div class="fictop-panel" id="fictop-menu">
			<?php self::render_title( __( 'Add Fanfiction to my menu', 'fictopolis' ) ); ?>
			<form class="fictop-panel-body" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fictop_add_to_menu">
				<?php wp_nonce_field( 'fictop_add_to_menu' ); ?>
				<?php if ( Fictop_Menu::get_available_menus() ) : ?>
					<label class="screen-reader-text" for="fictop_menu_id"><?php esc_html_e( 'Menu', 'fictopolis' ); ?></label>
					<?php Fictop_Menu::render_menu_select(); ?>
					<p><button type="submit" class="button"><?php esc_html_e( 'Add to the menu', 'fictopolis' ); ?></button></p>
				<?php elseif ( Fictop_Menu::get_site_menus() ) : ?>
					<p><?php esc_html_e( 'All the menus of this site already have the Fanfiction items.', 'fictopolis' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'This site has no other menus. The theme can use the one that the plugin created, "Fanfiction Automatic Menu".', 'fictopolis' ); ?></p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Show the options of the home page.
	 *
	 * @return void
	 */
	private static function render_home() {
		$home          = Fictop_Home::get();
		$welcome       = Fictop_Home::get_default_welcome();
		$blocks        = Fictop_Home::get_blocks();
		$featured_mode = Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		$modes         = array(
			'manual'    => array( __( 'People', 'fictopolis' ), __( 'Administrators and moderators choose, with a button on the page of the story.', 'fictopolis' ) ),
			'automatic' => array( __( 'The plugin', 'fictopolis' ), __( 'Every day it chooses the stories with the best comments, votes, likes, views and followers.', 'fictopolis' ) ),
			'both'      => array( __( 'Both', 'fictopolis' ), __( 'The choices of people always show, and the plugin adds others.', 'fictopolis' ) ),
		);
		?>
		<div class="fictop-panel">
			<?php self::render_title( __( 'What opens first', 'fictopolis' ) ); ?>
			<div class="fictop-panel-body">
				<label class="screen-reader-text" for="fictop_first_page"><?php esc_html_e( 'What opens first', 'fictopolis' ); ?></label>
				<?php Fictop_URL_Config::render_first_page_select(); ?>
			</div>
		</div>

		<div class="fictop-panel" id="fictop-home">
			<?php self::render_title( __( 'What to show, and in which order', 'fictopolis' ), __( 'A block with nothing to show stays hidden.', 'fictopolis' ) ); ?>
			<div class="fictop-panel-body">
				<?php if ( ! Fictop_Home::is_in_main_page() ) : ?>
					<div class="notice notice-info inline">
						<p><?php esc_html_e( 'The home page of this site has other content, so these blocks do not show yet.', 'fictopolis' ); ?></p>
						<p>
							<label>
								<input type="checkbox" name="fictop_home[use]" value="1">
								<strong><?php esc_html_e( 'Use these blocks as the home page', 'fictopolis' ); ?></strong>
							</label>
						</p>
						<p class="description"><?php esc_html_e( 'The blocks replace the content of the page. WordPress keeps the previous content in the revisions of the page.', 'fictopolis' ); ?></p>
					</div>
				<?php endif; ?>
				<ol class="fictop-home-blocks">
					<?php foreach ( $home['blocks'] as $key => $enabled ) : ?>
						<li>
							<input type="hidden" name="fictop_home[order][]" value="<?php echo esc_attr( $key ); ?>">
							<label>
								<input type="checkbox" name="fictop_home[enabled][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $enabled ); ?>>
								<span>
									<strong><?php echo esc_html( $blocks[ $key ]['label'] ); ?></strong>
									<span class="description"><?php echo esc_html( $blocks[ $key ]['description'] ); ?></span>
								</span>
							</label>
							<?php /* translators: %s: name of a block of the home page */ ?>
							<button type="button" class="button" data-fictop-move="up" aria-label="<?php echo esc_attr( sprintf( __( 'Move up: %s', 'fictopolis' ), $blocks[ $key ]['label'] ) ); ?>">↑</button>
							<?php /* translators: %s: name of a block of the home page */ ?>
							<button type="button" class="button" data-fictop-move="down" aria-label="<?php echo esc_attr( sprintf( __( 'Move down: %s', 'fictopolis' ), $blocks[ $key ]['label'] ) ); ?>">↓</button>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</div>

		<div class="fictop-panel">
			<?php self::render_title( __( 'Welcome', 'fictopolis' ), __( 'Only visitors who are not logged in see it. Leave empty to use the default text.', 'fictopolis' ) ); ?>
			<div class="fictop-panel-body">
				<p>
					<label for="fictop_home_welcome_title"><strong><?php esc_html_e( 'Welcome title', 'fictopolis' ); ?></strong></label>
					<input type="text" id="fictop_home_welcome_title" class="large-text" name="fictop_home[welcome_title]" value="<?php echo esc_attr( $home['welcome_title'] ); ?>" placeholder="<?php echo esc_attr( $welcome['title'] ); ?>">
				</p>
				<p>
					<label for="fictop_home_welcome_text"><strong><?php esc_html_e( 'Welcome text', 'fictopolis' ); ?></strong></label>
					<textarea id="fictop_home_welcome_text" class="large-text" rows="3" name="fictop_home[welcome_text]" placeholder="<?php echo esc_attr( $welcome['text'] ); ?>"><?php echo esc_textarea( $home['welcome_text'] ); ?></textarea>
				</p>
			</div>
		</div>

		<div class="fictop-panel">
			<?php self::render_title( __( 'Featured stories', 'fictopolis' ) ); ?>
			<fieldset class="fictop-panel-body">
				<legend><strong><?php esc_html_e( 'Who chooses them', 'fictopolis' ); ?></strong></legend>
				<?php foreach ( $modes as $mode => $texts ) : ?>
					<p>
						<label>
							<input type="radio" name="fictop_settings[featured_mode]" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $featured_mode, $mode ); ?>>
							<?php echo esc_html( $texts[0] ); ?>
						</label><br>
						<span class="description"><?php echo esc_html( $texts[1] ); ?></span>
					</p>
				<?php endforeach; ?>
			</fieldset>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<label for="featured_max_count"><?php esc_html_e( 'How many the plugin chooses', 'fictopolis' ); ?></label>
					<p><?php esc_html_e( 'If the last ones are tied, all of them show. The choices of people do not count.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<input type="number" id="featured_max_count" name="fictop_settings[featured_max_count]" value="<?php echo esc_attr( Fictop_Settings::get_setting( 'featured_max_count', 6 ) ); ?>" min="1" max="50">
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the information that each page can hide.
	 *
	 * @return void
	 */
	private static function render_display() {
		?>
		<p><?php esc_html_e( 'Choose what readers see. Hidden information is not deleted.', 'fictopolis' ); ?></p>
		<input type="hidden" name="fictop_display[sent]" value="1">
		<?php foreach ( Fictop_Display::get_pages() as $page => $settings ) : ?>
			<div class="fictop-panel">
				<?php self::render_title( $settings['label'], $settings['description'] ); ?>
				<fieldset class="fictop-panel-body">
					<legend class="screen-reader-text"><?php echo esc_html( $settings['label'] ); ?></legend>
					<div class="fictop-display-items">
						<?php foreach ( $settings['items'] as $key => $label ) : ?>
							<label>
								<input type="checkbox" name="fictop_display[<?php echo esc_attr( $page ); ?>][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( Fictop_Display::shows( $page, $key ) ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Save a tab. The other tabs keep their values.
	 *
	 * @return void
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_save_appearance' );

		$tab = isset( $_POST['fictop_tab'] ) ? sanitize_key( wp_unslash( $_POST['fictop_tab'] ) ) : '';
		if ( ! isset( self::get_tabs()[ $tab ] ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each class sanitizes its fields and keeps only known values.
		$get_fields = static function ( $name ) {
			return isset( $_POST[ $name ] ) && is_array( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
		};
		// phpcs:enable

		switch ( $tab ) {
			case 'colors':
				update_option( Fictop_Appearance::OPTION_NAME, Fictop_Appearance::sanitize( array_map( 'sanitize_text_field', $get_fields( 'fictop_appearance' ) ) ) );
				break;

			case 'layout':
				update_option( Fictop_Layouts::OPTION_NAME, Fictop_Layouts::sanitize( array_map( 'sanitize_key', $get_fields( 'fictop_layouts' ) ) ) );
				update_option( 'fictop_show_sidebar', empty( $_POST['fictop_show_sidebar'] ) ? '0' : '1' );
				update_option( 'fictop_show_breadcrumbs', empty( $_POST['fictop_show_breadcrumbs'] ) ? '0' : '1' );
				update_option( 'fictop_page_width', self::get_submitted_width() );
				break;

			case 'home':
				// The box to use the blocks wins over the page that opens first.
				if ( isset( $_POST['fictop_first_page'] ) ) {
					Fictop_URL_Config::save_first_page( sanitize_text_field( wp_unslash( $_POST['fictop_first_page'] ) ) );
				}
				$home = $get_fields( 'fictop_home' );
				update_option( Fictop_Home::OPTION_NAME, Fictop_Home::from_form( $home ) );
				if ( ! empty( $home['use'] ) ) {
					Fictop_Home::use_in_main_page();
				}
				$featured = array_intersect_key( $get_fields( 'fictop_settings' ), array_flip( array( 'featured_mode', 'featured_max_count' ) ) );
				$settings = get_option( Fictop_Settings::OPTION_NAME, Fictop_Settings::get_default_settings() );
				update_option( Fictop_Settings::OPTION_NAME, Fictop_Settings::sanitize_settings( array_merge( $settings, $featured ) ) );
				break;

			case 'display':
				update_option( Fictop_Display::OPTION_NAME, Fictop_Display::from_form( $get_fields( 'fictop_display' ) ) );
				break;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-layout&tab=' . $tab . '&updated=true' ) );
		exit;
	}

	/**
	 * Get the width of the pages from the form: "automatic", pixels or a percentage.
	 *
	 * @return string
	 */
	private static function get_submitted_width() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in save().
		$value = isset( $_POST['fictop_page_width_value'] ) ? absint( $_POST['fictop_page_width_value'] ) : 0;
		if ( empty( $_POST['fictop_has_page_width'] ) || ! $value ) {
			return 'automatic';
		}

		return isset( $_POST['fictop_page_width_unit'] ) && '%' === $_POST['fictop_page_width_unit'] ? min( 100, $value ) . '%' : max( 300, $value ) . 'px';
		// phpcs:enable
	}
}
