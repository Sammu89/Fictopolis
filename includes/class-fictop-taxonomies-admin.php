<?php
/**
 * Classifications screen
 *
 * One page with all the classifications of the stories, and a tab for each one.
 * Genres and status are taxonomies of WordPress, so their tabs open its own screen.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Taxonomies_Admin
 *
 * @since 1.0.0
 */
class Fictop_Taxonomies_Admin {

	/**
	 * Tabs that are screens of WordPress, with their taxonomy.
	 */
	const WORDPRESS_TABS = array(
		'genres' => 'fictopolis_genre',
		'status' => 'fictopolis_status',
	);

	/**
	 * Initialize admin hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'render_missing_statuses_notice' ) );
		add_action( 'all_admin_notices', array( __CLASS__, 'render_wordpress_tab_header' ) );
		add_action( 'wp_ajax_fictop_rebuild_status_terms', array( __CLASS__, 'ajax_rebuild_status_terms' ) );
		add_filter( 'parent_file', array( __CLASS__, 'open_plugin_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'mark_menu_item' ) );
	}

	/**
	 * Get the address of a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function get_url( $tab = 'general' ) {
		if ( isset( self::WORDPRESS_TABS[ $tab ] ) ) {
			return admin_url( 'edit-tags.php?taxonomy=' . self::WORDPRESS_TABS[ $tab ] . '&post_type=fictopolis_story' );
		}
		return admin_url( 'admin.php?page=fictopolis-taxonomies&tab=' . rawurlencode( $tab ) );
	}

	/**
	 * Get the classifications that the plugin brings.
	 *
	 * Keys: label, rule, text, option (setting that turns it on, if it is optional) and shortcodes.
	 *
	 * @return array<string,array>
	 */
	private static function get_classifications() {
		return array(
			'genres'    => array(
				'label'      => __( 'Genres', 'fictopolis' ),
				'rule'       => __( 'Required. The author can choose several.', 'fictopolis' ),
				'text'       => __( 'The kind of story.', 'fictopolis' ),
				'shortcodes' => array( 'story-genres-pills' ),
			),
			'status'    => array(
				'label'      => __( 'Status', 'fictopolis' ),
				'rule'       => __( 'Required. The author chooses only one.', 'fictopolis' ),
				'text'       => __( 'It says if the story is still being written.', 'fictopolis' ),
				'shortcodes' => array( 'story-status' ),
			),
			'warnings'  => array(
				'label'      => __( 'Warnings and age rating', 'fictopolis' ),
				'rule'       => __( 'Optional. The author can choose several.', 'fictopolis' ),
				'text'       => __( 'They tell readers what they will find. The age of the story is the one of its highest warning: a warning for 16+ makes the story 16+.', 'fictopolis' ),
				'option'     => 'enable_warnings',
				'shortcodes' => array( 'story-warnings', 'story-age-badge' ),
			),
			'fandoms'   => array(
				'label'      => __( 'Fandoms', 'fictopolis' ),
				'rule'       => __( 'Optional. The author can choose several.', 'fictopolis' ),
				'text'       => __( 'The book, series, film or game that the story comes from. Turn it off if your site only has original stories.', 'fictopolis' ),
				'option'     => 'enable_fandom_classification',
				'shortcodes' => array( 'story-fandoms' ),
			),
			'languages' => array(
				'label'      => __( 'Languages', 'fictopolis' ),
				'rule'       => __( 'Optional. The author chooses only one.', 'fictopolis' ),
				'text'       => __( 'The language of the story. The same story can have translations, with links between them. Turn it off if your site has only one language.', 'fictopolis' ),
				'option'     => 'enable_language_classification',
				'shortcodes' => array( 'story-language' ),
			),
		);
	}

	/**
	 * Check if a classification of the plugin is in use.
	 *
	 * @param array $classification Classification.
	 * @return bool
	 */
	private static function is_on( $classification ) {
		return ! isset( $classification['option'] ) || Fictop_Settings::get_setting( $classification['option'] );
	}

	/**
	 * Get the tabs, with their names.
	 *
	 * @return array<string,string>
	 */
	private static function get_tabs() {
		$tabs = array( 'general' => __( 'General', 'fictopolis' ) );
		foreach ( self::get_classifications() as $tab => $classification ) {
			if ( self::is_on( $classification ) ) {
				$tabs[ $tab ] = $classification['label'];
			}
		}
		return $tabs + Fictop_Custom_Taxonomies_Admin::get_custom_taxonomy_tabs();
	}

	/**
	 * Render the page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		$tab    = isset( $_GET['tab'] ) ? sanitize_title( wp_unslash( $_GET['tab'] ) ) : 'general';
		$is_new = Fictop_Custom_Taxonomies_Admin::NEW_TAB === $tab;
		if ( ! $is_new && ( ! isset( self::get_tabs()[ $tab ] ) || isset( self::WORDPRESS_TABS[ $tab ] ) ) ) {
			$tab = 'general';
		}

		?>
		<div class="wrap">
			<?php
			self::render_header( $is_new ? 'general' : $tab );
			Fictop_Settings::display_admin_notices();
			if ( $is_new ) {
				Fictop_Custom_Taxonomies_Admin::render_new_page();
			} elseif ( 'general' === $tab ) {
				self::render_general_tab();
			} elseif ( 'warnings' === $tab ) {
				Fictop_Warnings_Admin::render();
			} elseif ( 'fandoms' === $tab ) {
				Fictop_Fandoms_Admin::render();
			} elseif ( 'languages' === $tab ) {
				Fictop_Languages_Admin::render();
			} else {
				Fictop_Custom_Taxonomies_Admin::render_terms_page( Fictop_Custom_Taxonomies_Admin::get_taxonomy_slug_from_tab( $tab ) );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Show the title, the tabs and the explanation of the open one.
	 *
	 * @param string $current Open tab.
	 * @return void
	 */
	private static function render_header( $current ) {
		$classifications = self::get_classifications();
		?>
		<h1><?php esc_html_e( 'Classifications', 'fictopolis' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( self::get_tabs() as $tab => $label ) : ?>
				<a href="<?php echo esc_url( self::get_url( $tab ) ); ?>" class="nav-tab<?php echo $current === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $current === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php if ( isset( $classifications[ $current ] ) ) : ?>
			<p class="fictop-classification-intro">
				<?php echo esc_html( $classifications[ $current ]['text'] . ' ' . $classifications[ $current ]['rule'] ); ?>
				<?php
				if ( 'status' === $current ) {
					esc_html_e( 'You can change all the names, but the plugin needs these four and they cannot be deleted: Ongoing, Finished, On Hiatus and Abandoned.', 'fictopolis' );
				}
				?>
			</p>
			<?php
		endif;
	}

	/**
	 * Show the general page: every classification in one row, and the switches of the optional ones.
	 *
	 * @since 1.2.0
	 * @return void
	 */
	private static function render_general_tab() {
		Fictop_Custom_Taxonomies_Admin::display_notices();
		$taxonomies = Fictop_Custom_Taxonomies::get_all_taxonomies();
		?>
		<p class="fictop-classification-intro"><?php esc_html_e( 'Classifications help to organize the stories, and help readers to find them. The author chooses them in the form of the story.', 'fictopolis' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php Fictop_Options_Admin::render_form_fields( 'classifications' ); ?>
			<div class="fictop-panel">
				<?php foreach ( self::get_classifications() as $tab => $classification ) : ?>
					<?php
					$is_on  = self::is_on( $classification );
					$option = isset( $classification['option'] ) ? $classification['option'] : '';
					?>
					<div class="fictop-option fictop-classification">
						<div class="fictop-option-text">
							<?php if ( $option ) : ?>
								<label for="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $classification['label'] ); ?></label>
							<?php else : ?>
								<strong><?php echo esc_html( $classification['label'] ); ?></strong>
							<?php endif; ?>
							<p><?php echo esc_html( $classification['text'] . ' ' . $classification['rule'] ); ?></p>
							<?php
							if ( $is_on ) {
								self::render_details( self::get_details( $tab ), $classification['shortcodes'] );
							}
							?>
						</div>
						<div class="fictop-option-control">
							<?php if ( $option ) : ?>
								<input type="checkbox" role="switch" class="fictop-switch" id="<?php echo esc_attr( $option ); ?>" name="fictop_settings[<?php echo esc_attr( $option ); ?>]" value="1" <?php checked( $is_on ); ?>>
							<?php endif; ?>
							<?php if ( $is_on ) : ?>
								<a class="button" href="<?php echo esc_url( self::get_url( $tab ) ); ?>"><?php esc_html_e( 'Manage', 'fictopolis' ); ?><span class="screen-reader-text"> <?php echo esc_html( $classification['label'] ); ?></span></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php submit_button( __( 'Save', 'fictopolis' ) ); ?>
		</form>

		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'Your own classifications', 'fictopolis' ); ?></h2>
				<p><?php esc_html_e( 'Create the ones that your site needs.', 'fictopolis' ); ?></p>
				<p class="fictop-option-example"><?php esc_html_e( 'Example: "Couples", with the options "Romeo and Juliet" and "Elizabeth and Darcy"', 'fictopolis' ); ?></p>
			</div>
			<?php foreach ( $taxonomies as $taxonomy ) : ?>
				<?php $tab = 'custom-' . $taxonomy['slug']; ?>
				<div class="fictop-option fictop-classification">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( $taxonomy['name'] ); ?></strong>
						<p>
							<?php
							echo esc_html( Fictop_Custom_Taxonomies_Admin::get_rule( $taxonomy ) );
							if ( empty( $taxonomy['is_active'] ) ) {
								echo ' ' . esc_html__( 'It is off: neither authors nor readers see it.', 'fictopolis' );
							}
							?>
						</p>
						<?php self::render_details( self::get_details( $tab, $taxonomy ), array( 'story-' . $taxonomy['slug'] ) ); ?>
					</div>
					<div class="fictop-option-control">
						<a class="button" href="<?php echo esc_url( self::get_url( $tab ) ); ?>"><?php esc_html_e( 'Manage', 'fictopolis' ); ?><span class="screen-reader-text"> <?php echo esc_html( $taxonomy['name'] ); ?></span></a>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="fictop-option">
				<a class="button button-primary" href="<?php echo esc_url( self::get_url( Fictop_Custom_Taxonomies_Admin::NEW_TAB ) ); ?>"><?php esc_html_e( '+ New classification', 'fictopolis' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the number of options of a classification, two of their names and the address of the first.
	 *
	 * @param string     $tab      Tab.
	 * @param array|null $taxonomy Classification that the site created.
	 * @return array{count:int,names:string[],url:string}
	 */
	private static function get_details( $tab, $taxonomy = null ) {
		$url = '';
		if ( isset( self::WORDPRESS_TABS[ $tab ] ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => self::WORDPRESS_TABS[ $tab ],
					'hide_empty' => false,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);
			$names = is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name' );
			if ( $names ) {
				$link = get_term_link( reset( $terms ) );
				$url  = is_wp_error( $link ) ? '' : $link;
			}
		} else {
			if ( $taxonomy ) {
				$items = Fictop_Custom_Taxonomies::get_taxonomy_terms( $taxonomy['id'], true );
			} elseif ( 'warnings' === $tab ) {
				$items = Fictop_Warnings::get_available_warnings();
			} elseif ( 'fandoms' === $tab ) {
				$items = Fictop_Fandoms::get_all_active();
			} else {
				$items = Fictop_Languages::get_active_languages();
			}
			if ( ! $taxonomy ) {
				$items = self::put_most_used_first( $tab, $items );
			}
			$names = wp_list_pluck( $items, 'name' );
			// A classification that readers do not see has no address.
			if ( $items && ( ! $taxonomy || ( $taxonomy['is_active'] && $taxonomy['is_searchable'] ) ) ) {
				$facets = array(
					'warnings'  => 'warning',
					'fandoms'   => 'fandom',
					'languages' => 'language',
				);
				$url    = fictop_story_card_build_clean_filter_url( $taxonomy ? 'custom' : $facets[ $tab ], reset( $items )['slug'], $taxonomy ? $taxonomy['slug'] : '' );
			}
		}

		return array(
			'count' => count( $names ),
			'names' => array_slice( array_values( $names ), 0, 2 ),
			'url'   => $url,
		);
	}

	/**
	 * Put the two options that most stories have before the others, because they are better examples.
	 *
	 * @param string $tab   Tab: warnings, fandoms or languages.
	 * @param array  $items Options.
	 * @return array
	 */
	private static function put_most_used_first( $tab, $items ) {
		global $wpdb;
		$columns = array(
			'warnings'  => 'warning_id',
			'fandoms'   => 'fandom_id',
			'languages' => 'language_id',
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The table and the column are from the list above.
		$ids  = $wpdb->get_col( "SELECT {$columns[ $tab ]} FROM {$wpdb->prefix}fictop_story_{$tab} GROUP BY {$columns[ $tab ]} ORDER BY COUNT(*) DESC LIMIT 2" );
		$used = array_filter(
			$items,
			static function ( $item ) use ( $ids ) {
				return in_array( (string) $item['id'], $ids, true );
			}
		);
		return $used + $items;
	}

	/**
	 * Show the number of options, the address and the shortcodes of a classification.
	 *
	 * @param array    $details    Details, from get_details().
	 * @param string[] $shortcodes Shortcodes.
	 * @return void
	 */
	private static function render_details( $details, $shortcodes ) {
		?>
		<p class="fictop-option-example">
			<?php
			/* translators: %s: number of options */
			echo esc_html( sprintf( _n( '%s option.', '%s options.', $details['count'], 'fictopolis' ), number_format_i18n( $details['count'] ) ) );
			if ( $details['names'] ) {
				/* translators: %s: names of one or two options */
				echo ' ' . esc_html( sprintf( __( 'Example: %s', 'fictopolis' ), implode( ', ', $details['names'] ) ) );
			}
			?>
		</p>
		<p class="fictop-classification-codes">
			<?php if ( $details['url'] ) : ?>
				<?php esc_html_e( 'Address:', 'fictopolis' ); ?>
				<a href="<?php echo esc_url( $details['url'] ); ?>" target="_blank"><?php echo esc_html( urldecode( $details['url'] ) ); ?></a><br>
			<?php endif; ?>
			<?php esc_html_e( 'Shortcode:', 'fictopolis' ); ?>
			<?php foreach ( $shortcodes as $shortcode ) : ?>
				<code>[<?php echo esc_html( $shortcode ); ?>]</code>
			<?php endforeach; ?>
		</p>
		<?php
	}

	/**
	 * Get the tab that a screen of WordPress is, if it is one.
	 *
	 * @return string Tab, or empty.
	 */
	private static function get_wordpress_tab() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) || ! current_user_can( 'manage_fictopolis_settings' ) ) {
			return '';
		}
		return (string) array_search( $screen->taxonomy, self::WORDPRESS_TABS, true );
	}

	/**
	 * Show the tabs above the screens of WordPress for genres and status.
	 *
	 * @return void
	 */
	public static function render_wordpress_tab_header() {
		$tab = self::get_wordpress_tab();
		if ( $tab ) {
			echo '<div class="fictop-classification-header">';
			self::render_header( $tab );
			echo '</div>';
		}
	}

	/**
	 * Keep the menu of the plugin open in the screens of genres and status.
	 *
	 * @param string $parent_file Open menu.
	 * @return string
	 */
	public static function open_plugin_menu( $parent_file ) {
		return self::get_wordpress_tab() ? 'fictopolis' : $parent_file;
	}

	/**
	 * Mark "Classifications" in the menu, in the screens of genres and status.
	 *
	 * @param string|null $submenu_file Marked item.
	 * @return string|null
	 */
	public static function mark_menu_item( $submenu_file ) {
		return self::get_wordpress_tab() ? 'fictopolis-taxonomies' : $submenu_file;
	}

	/**
	 * Say in the screen of the statuses that one that the plugin needs is missing.
	 *
	 * @return void
	 */
	public static function render_missing_statuses_notice() {
		$missing = 'status' === self::get_wordpress_tab() ? Fictop_Taxonomies::get_missing_default_status_slugs() : array();
		if ( ! $missing ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p>
				<?php
				/* translators: %s: names of the missing statuses */
				echo esc_html( sprintf( __( 'The plugin needs these statuses, and they are missing: %s.', 'fictopolis' ), implode( ', ', $missing ) ) );
				?>
			</p>
			<p><button type="button" class="button button-primary" id="fictop-rebuild-statuses" data-nonce="<?php echo esc_attr( wp_create_nonce( 'fictop_rebuild_status_terms' ) ); ?>"><?php esc_html_e( 'Fix', 'fictopolis' ); ?></button></p>
		</div>
		<?php
		fictop_enqueue_script( 'admin/rebuild-statuses', array( 'wp-i18n' ) );
	}

	/**
	 * AJAX handler: rebuild missing required status terms.
	 *
	 * @return void
	 */
	public static function ajax_rebuild_status_terms() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'fictopolis' ) ) );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'fictop_rebuild_status_terms' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		Fictop_Taxonomies::ensure_default_statuses();
		wp_send_json_success( array( 'message' => __( 'Status terms rebuilt successfully.', 'fictopolis' ) ) );
	}
}
