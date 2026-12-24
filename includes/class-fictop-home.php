<?php
/**
 * Home page: blocks that the site can turn on, turn off and put in order.
 *
 * @package Fictopolis
 * @since 1.0.28
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Home
 */
class Fictop_Home {

	/**
	 * Option that stores the blocks and the welcome texts.
	 */
	const OPTION_NAME = 'fictop_home';

	/**
	 * Shortcode that shows the blocks.
	 */
	const SHORTCODE = 'fictop-home';

	/**
	 * Most slides in the featured stories.
	 */
	const MAX_FEATURED = 10;

	/**
	 * Register the shortcode.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Get the blocks, in the default order.
	 *
	 * @return array<string,array{label:string,description:string}> Labels and descriptions by key.
	 */
	public static function get_blocks() {
		return array(
			'featured' => array(
				'label'       => __( 'Featured stories', 'fictopolis' ),
				'description' => __( 'The stories marked as featured, one at a time, with arrows to go through them.', 'fictopolis' ),
			),
			'continue' => array(
				'label'       => __( 'Continue reading', 'fictopolis' ),
				'description' => __( 'The next chapter of the last story read. Only for logged-in readers.', 'fictopolis' ),
			),
			'search'   => array(
				'label'       => __( 'Search', 'fictopolis' ),
				'description' => __( 'A search box that opens the results in the list of stories.', 'fictopolis' ),
			),
			'updated'  => array(
				'label'       => __( 'Recently updated', 'fictopolis' ),
				'description' => __( 'The 8 stories updated last.', 'fictopolis' ),
			),
			'followed' => array(
				'label'       => __( 'Most followed', 'fictopolis' ),
				'description' => __( 'The 10 stories with the most followers, in a row.', 'fictopolis' ),
			),
			'fandoms'  => array(
				'label'       => __( 'Popular fandoms', 'fictopolis' ),
				'description' => __( 'The 12 fandoms with the most stories.', 'fictopolis' ),
			),
			'welcome'  => array(
				'label'       => __( 'Welcome and create account', 'fictopolis' ),
				'description' => __( 'Only for visitors who are not logged in.', 'fictopolis' ),
			),
		);
	}

	/**
	 * Get the saved settings, with defaults for the missing ones.
	 *
	 * @return array{blocks:array<string,bool>,welcome_title:string,welcome_text:string}
	 */
	public static function get() {
		return self::sanitize( get_option( self::OPTION_NAME, array() ) );
	}

	/**
	 * Clean the settings. A block that is missing from them goes last, turned on.
	 *
	 * @param mixed $input Settings.
	 * @return array{blocks:array<string,bool>,welcome_title:string,welcome_text:string}
	 */
	public static function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$known  = array_fill_keys( array_keys( self::get_blocks() ), true );
		$blocks = isset( $input['blocks'] ) && is_array( $input['blocks'] ) ? $input['blocks'] : array();
		$title  = isset( $input['welcome_title'] ) && is_string( $input['welcome_title'] ) ? $input['welcome_title'] : '';
		$text   = isset( $input['welcome_text'] ) && is_string( $input['welcome_text'] ) ? $input['welcome_text'] : '';

		return array(
			'blocks'        => array_map( 'boolval', array_intersect_key( $blocks, $known ) ) + $known,
			'welcome_title' => sanitize_text_field( $title ),
			'welcome_text'  => sanitize_textarea_field( $text ),
		);
	}

	/**
	 * Turn the settings form into settings.
	 *
	 * @param array $form Unslashed form values: 'order' has the keys of the blocks in order, 'enabled' has those turned on.
	 * @return array{blocks:array<string,bool>,welcome_title:string,welcome_text:string}
	 */
	public static function from_form( $form ) {
		$order   = isset( $form['order'] ) && is_array( $form['order'] ) ? array_filter( $form['order'], 'is_string' ) : array();
		$enabled = isset( $form['enabled'] ) && is_array( $form['enabled'] ) ? $form['enabled'] : array();

		$form['blocks'] = array();
		foreach ( $order as $key ) {
			$form['blocks'][ $key ] = in_array( $key, $enabled, true );
		}

		return self::sanitize( $form );
	}

	/**
	 * Get the default welcome texts.
	 *
	 * @return array{title:string,text:string}
	 */
	public static function get_default_welcome() {
		if ( Fictop_Individual_Mode::is_active() ) {
			return array(
				'title' => __( 'Welcome', 'fictopolis' ),
				'text'  => __( 'Here you can read all my stories, from the first chapter to the latest one.', 'fictopolis' ),
			);
		}

		return array(
			'title' => __( 'Welcome to the Fanfiction Archive', 'fictopolis' ),
			'text'  => __( 'Become part of our creative community! Share your own stories, get feedback from readers, and connect with fellow writers.', 'fictopolis' ),
		);
	}

	/**
	 * Show the blocks: [fictop-home]
	 *
	 * @return string HTML output. A block with nothing to show is left out.
	 */
	public static function render() {
		$settings = self::get();
		$output   = '';

		foreach ( array_keys( array_filter( $settings['blocks'] ) ) as $key ) {
			$output .= call_user_func( array( __CLASS__, 'render_' . $key ), $settings );
		}

		return '<div class="fictop-home"><h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>' . $output . '</div>';
	}

	/**
	 * Show the featured stories.
	 *
	 * @return string HTML output.
	 */
	private static function render_featured() {
		$limit     = min( self::MAX_FEATURED, absint( Fictop_Settings::get_setting( 'featured_max_count', 6 ) ) );
		$story_ids = $limit ? wp_list_pluck( Fictop_Featured_Stories::get_featured_stories( $limit ), 'ID' ) : array();
		$story_ids = array_values( array_filter( $story_ids, 'fictop_current_user_can_view_post' ) );
		if ( empty( $story_ids ) ) {
			return '';
		}
		fictop_preload_story_card_index_data( $story_ids );

		ob_start();
		?>
		<section class="fictop-home-featured" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Featured stories', 'fictopolis' ); ?>" data-fictop-carousel>
			<div class="fictop-home-slides" tabindex="0" data-fictop-carousel-track>
				<?php foreach ( $story_ids as $index => $story_id ) : ?>
					<?php
					$story   = get_post( $story_id );
					$data    = fictop_get_story_card_index_data( $story_id );
					$summary = '' !== trim( (string) $data['story_summary'] ) ? $data['story_summary'] : $story->post_excerpt;
					?>
					<article class="fictop-home-slide" aria-roledescription="slide">
						<a class="fictop-home-slide-cover" href="<?php echo esc_url( get_permalink( $story ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php echo fictop_get_story_cover_html( $story_id, '220px', $index > 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
						<div class="fictop-home-slide-text">
							<p class="fictop-home-slide-label"><?php esc_html_e( 'Featured', 'fictopolis' ); ?></p>
							<h2><a href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php echo esc_html( get_the_title( $story ) ); ?></a></h2>
							<p class="fictop-home-slide-author"><?php echo esc_html( get_the_author_meta( 'display_name', $story->post_author ) ); ?></p>
							<?php if ( '' !== trim( (string) $summary ) ) : ?>
								<p class="fictop-home-slide-summary"><?php echo esc_html( wp_trim_words( $summary, 40 ) ); ?></p>
							<?php endif; ?>
							<a class="fictop-button" href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php esc_html_e( 'See the story', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $story ) ); ?></span></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $story_ids ) > 1 ) : ?>
				<div class="fictop-home-slides-controls" data-fictop-carousel-controls hidden>
					<button type="button" class="fictop-button" data-fictop-carousel-step="-1" aria-label="<?php esc_attr_e( 'Previous story', 'fictopolis' ); ?>"><span aria-hidden="true">‹</span></button>
					<span class="fictop-home-dots" aria-hidden="true"><?php echo str_repeat( '<span></span>', count( $story_ids ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<button type="button" class="fictop-button" data-fictop-carousel-step="1" aria-label="<?php esc_attr_e( 'Next story', 'fictopolis' ); ?>"><span aria-hidden="true">›</span></button>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Show the next chapter of the last story that the reader has not finished.
	 *
	 * @return string HTML output.
	 */
	private static function render_continue() {
		$next = self::get_next_chapter( get_current_user_id() );
		if ( empty( $next ) ) {
			return '';
		}

		$story_id = $next['story_id'];
		fictop_preload_story_card_index_data( array( $story_id ) );

		ob_start();
		?>
		<section class="fictop-home-continue" aria-label="<?php esc_attr_e( 'Continue reading', 'fictopolis' ); ?>">
			<a class="fictop-home-continue-cover" href="<?php echo esc_url( get_permalink( $story_id ) ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo fictop_get_story_cover_html( $story_id, '64px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<div class="fictop-home-continue-text">
				<h2><a href="<?php echo esc_url( get_permalink( $story_id ) ); ?>"><?php echo esc_html( get_the_title( $story_id ) ); ?></a></h2>
				<p>
					<?php
					printf(
						/* translators: 1: number of chapters read, 2: number of chapters of the story */
						esc_html( _n( '%1$s of %2$s chapter read', '%1$s of %2$s chapters read', $next['total'], 'fictopolis' ) ),
						esc_html( number_format_i18n( $next['read'] ) ),
						esc_html( number_format_i18n( $next['total'] ) )
					);
					?>
				</p>
				<div class="fictop-home-bar" aria-hidden="true"><span style="width:<?php echo absint( round( 100 * $next['read'] / $next['total'] ) ); ?>%"></span></div>
			</div>
			<a class="fictop-button" href="<?php echo esc_url( get_permalink( $next['chapter_id'] ) ); ?>"><?php esc_html_e( 'Continue', 'fictopolis' ); ?></a>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Find where a reader stopped: the first chapter not read after the last one read.
	 *
	 * @param int $user_id User ID.
	 * @return array{story_id:int,chapter_id:int,read:int,total:int}|array{} Empty when there is nothing to continue.
	 */
	public static function get_next_chapter( $user_id ) {
		global $wpdb;

		if ( ! $user_id ) {
			return array();
		}

		$story_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.post_parent
				FROM {$wpdb->prefix}fictop_interactions i
				INNER JOIN {$wpdb->posts} p ON p.ID = i.chapter_id
				WHERE i.user_id = %d AND i.interaction_type = 'read' AND p.post_type = 'fictopolis_chapter'
				GROUP BY p.post_parent
				ORDER BY MAX(i.updated_at) DESC, p.post_parent DESC
				LIMIT 10",
				$user_id
			)
		);

		foreach ( array_map( 'absint', $story_ids ) as $story_id ) {
			if ( ! fictop_current_user_can_view_post( $story_id ) ) {
				continue;
			}

			$chapter_ids = wp_list_pluck( Fictop_Shortcodes_Navigation::get_story_chapters( $story_id ), 'ID' );
			if ( empty( $chapter_ids ) ) {
				continue;
			}

			$placeholders = implode( ',', array_fill( 0, count( $chapter_ids ), '%d' ) );
			$read_ids     = array_map(
				'absint',
				$wpdb->get_col(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						"SELECT chapter_id FROM {$wpdb->prefix}fictop_interactions WHERE user_id = %d AND interaction_type = 'read' AND chapter_id IN ({$placeholders}) ORDER BY updated_at DESC, id DESC",
						array_merge( array( $user_id ), $chapter_ids )
					)
				)
			);
			if ( empty( $read_ids ) ) {
				continue;
			}

			$later   = array_slice( $chapter_ids, array_search( $read_ids[0], $chapter_ids, true ) + 1 );
			$not_yet = array_values( array_diff( $later, $read_ids ) );
			if ( ! empty( $not_yet ) ) {
				return array(
					'story_id'   => $story_id,
					'chapter_id' => $not_yet[0],
					'read'       => count( $read_ids ),
					'total'      => count( $chapter_ids ),
				);
			}
		}

		return array();
	}

	/**
	 * Show the search box.
	 *
	 * @return string HTML output.
	 */
	public static function render_search() {
		ob_start();
		?>
		<form class="fictop-home-search" method="get" action="<?php echo esc_url( fictop_get_story_archive_url() ); ?>" role="search">
			<label for="fictop-home-search-input" class="screen-reader-text"><?php esc_html_e( 'Search stories', 'fictopolis' ); ?></label>
			<input type="text" id="fictop-home-search-input" name="q" placeholder="<?php esc_attr_e( 'Search titles, tags, authors...', 'fictopolis' ); ?>">
			<button type="submit" class="fictop-button"><?php esc_html_e( 'Search', 'fictopolis' ); ?></button>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * Show the stories updated last.
	 *
	 * @return string HTML output.
	 */
	private static function render_updated() {
		$cards = implode( '', array_map( 'fictop_get_story_card_html', self::get_story_ids( 'updated', 8 ) ) );
		if ( '' === $cards ) {
			return '';
		}

		return '<section class="fictop-home-section fictop-stories-page">'
			. self::render_heading( __( 'Recently updated', 'fictopolis' ), 'updated' )
			. '<div class="fictop-story-grid">' . $cards . '</div></section>';
	}

	/**
	 * Show the stories updated last in a row of covers.
	 *
	 * @since 1.0.43
	 * @return string HTML output.
	 */
	public static function render_updated_row() {
		$story_ids = array_filter( self::get_story_ids( 'updated', 10 ), 'fictop_current_user_can_view_post' );
		if ( empty( $story_ids ) ) {
			return '';
		}

		return '<section class="fictop-home-section">'
			. self::render_heading( __( 'Recently updated', 'fictopolis' ), 'updated' )
			. fictop_get_cover_row_html( array_fill_keys( $story_ids, '' ) ) . '</section>';
	}

	/**
	 * Show the stories with the most followers.
	 *
	 * @return string HTML output.
	 */
	private static function render_followed() {
		$stories = array();
		foreach ( self::get_story_ids( 'followers', 10 ) as $story_id ) {
			$followers = absint( fictop_get_story_card_index_data( $story_id )['follow_count'] );
			if ( $followers && fictop_current_user_can_view_post( $story_id ) ) {
				$stories[ $story_id ] = sprintf(
					/* translators: %s: number of followers */
					_n( '%s follower', '%s followers', $followers, 'fictopolis' ),
					Fictop_Shortcodes::format_engagement_number( $followers )
				);
			}
		}
		if ( empty( $stories ) ) {
			return '';
		}

		return '<section class="fictop-home-section">'
			. self::render_heading( __( 'Most followed', 'fictopolis' ), 'followers' )
			. fictop_get_cover_row_html( $stories ) . '</section>';
	}

	/**
	 * Show the fandoms with the most stories.
	 *
	 * @return string HTML output.
	 */
	private static function render_fandoms() {
		if ( ! Fictop_Fandoms::is_enabled() ) {
			return '';
		}

		$counts = array_filter( fictop_get_search_filter_option_counts()['fandoms'] );
		arsort( $counts );

		$items = '';
		foreach ( array_slice( $counts, 0, 12, true ) as $slug => $count ) {
			$items .= sprintf(
				'<li><a href="%1$s">%2$s <span>%3$s</span></a></li>',
				esc_url( fictop_story_card_build_clean_filter_url( 'fandom', (string) $slug ) ),
				esc_html( Fictop_Fandoms::get_fandom_label_by_id( Fictop_Fandoms::get_fandom_id_by_slug( (string) $slug ) ) ),
				esc_html( number_format_i18n( $count ) )
			);
		}
		if ( '' === $items ) {
			return '';
		}

		return '<section class="fictop-home-section"><h2>' . esc_html__( 'Popular fandoms', 'fictopolis' ) . '</h2><ul class="fictop-home-fandoms">' . $items . '</ul></section>';
	}

	/**
	 * Show the welcome, with links to create an account and to log in.
	 *
	 * @param array $settings Settings of the home page.
	 * @return string HTML output.
	 */
	private static function render_welcome( $settings ) {
		if ( is_user_logged_in() ) {
			return '';
		}

		$default = self::get_default_welcome();
		$title   = '' !== $settings['welcome_title'] ? $settings['welcome_title'] : $default['title'];
		$text    = '' !== $settings['welcome_text'] ? $settings['welcome_text'] : $default['text'];

		ob_start();
		?>
		<section class="fictop-home-welcome">
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo nl2br( esc_html( $text ) ); ?></p>
			<div class="fictop-buttons">
				<?php if ( Fictop_Individual_Mode::is_active() ) : ?>
					<a class="fictop-button" href="<?php echo esc_url( fictop_get_story_archive_url() ); ?>"><?php esc_html_e( 'All Stories', 'fictopolis' ); ?></a>
				<?php else : ?>
					<?php if ( get_option( 'users_can_register' ) ) : ?>
						<a class="fictop-button" href="<?php echo esc_url( fictop_get_register_url() ); ?>"><?php esc_html_e( 'Create Account', 'fictopolis' ); ?></a>
					<?php endif; ?>
					<a class="fictop-button secondary" href="<?php echo esc_url( fictop_get_login_url() ); ?>"><?php esc_html_e( 'Log In', 'fictopolis' ); ?></a>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get stories in the order of the story list, ready for story cards.
	 *
	 * @param string $sort  Order, as in the "sort" parameter of the story list.
	 * @param int    $limit Number of stories.
	 * @return int[] Story IDs.
	 */
	private static function get_story_ids( $sort, $limit ) {
		$result = fictop_sort_story_ids_via_index( null, array(), $sort, 1, $limit );
		fictop_preload_story_card_index_data( $result['ids'] );

		return $result['ids'];
	}

	/**
	 * Show the heading of a list of stories, with a link to the whole list.
	 *
	 * @param string $title Heading.
	 * @param string $sort  Order of the story list.
	 * @return string HTML output.
	 */
	private static function render_heading( $title, $sort ) {
		return sprintf(
			'<div class="fictop-section-heading"><h2>%1$s</h2><a href="%2$s">%3$s<span class="screen-reader-text">: %1$s</span></a></div>',
			esc_html( $title ),
			esc_url( add_query_arg( 'sort', $sort, fictop_get_story_archive_url() ) ),
			esc_html__( 'See all', 'fictopolis' )
		);
	}

	/**
	 * Get the main page of the plugin.
	 *
	 * @return WP_Post|null
	 */
	private static function get_main_page() {
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		return isset( $page_ids['main'] ) ? get_post( $page_ids['main'] ) : null;
	}

	/**
	 * Check whether the home page shows the blocks.
	 *
	 * @return bool
	 */
	public static function is_in_main_page() {
		$page = self::get_main_page();
		if ( ! $page || ! has_shortcode( $page->post_content, self::SHORTCODE ) ) {
			return false;
		}

		// Without a base slug the settings can give the front page of the site to another page.
		$target = Fictop_Homepage_State::resolve_wp_front_page_target( Fictop_Homepage_State::get_current_state() );

		return null === $target || $page->ID === $target['page_on_front'];
	}

	/**
	 * Make the blocks the home page, in place of the current one.
	 *
	 * @return void
	 */
	public static function use_in_main_page() {
		$page = self::get_main_page();
		if ( ! $page ) {
			return;
		}

		update_option( 'fictop_main_page_mode', 'custom_homepage' );
		update_option( 'fictop_homepage_source', 'fictopolis_page' );
		update_option( 'fictop_homepage_source_id', 0 );
		if ( ! has_shortcode( $page->post_content, self::SHORTCODE ) ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => Fictop_Templates::get_default_template_content( 'main' ),
				)
			);
		}
		Fictop_Homepage_State::sync_homepage_settings();
	}
}
