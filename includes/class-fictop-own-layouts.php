<?php
/**
 * Layouts that the administrator makes in the block editor
 *
 * @package Fictopolis
 * @since 1.0.65
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Own_Layouts
 *
 * Each page has at most one, a post that starts as a copy of a ready-made layout.
 * Its pieces are Shortcode blocks (see Fictop_Pieces). Visitors only see it after it is
 * published, when it becomes the 'custom' layout of that page (see Fictop_Layouts).
 */
class Fictop_Own_Layouts {

	/**
	 * Post type of the layouts.
	 */
	const POST_TYPE = 'fictop_layout';

	/**
	 * Option that stores the post of each page.
	 */
	const OPTION_NAME = 'fictop_own_layouts';

	/**
	 * Pages that can have one.
	 */
	const PAGES = array( 'story', 'chapter', 'profile' );

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'use_when_published' ), 10, 3 );
		add_filter( 'rest_pre_insert_' . self::POST_TYPE, array( __CLASS__, 'check_before_saving' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_block_editor' ), 1000, 2 );
		add_filter( 'block_categories_all', array( __CLASS__, 'add_categories' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_pieces' ) );
		add_action( 'admin_post_fictop_open_own_layout', array( __CLASS__, 'open' ) );
		add_action( 'load-edit.php', array( __CLASS__, 'leave_list' ) );
	}

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		$capabilities = array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts' );

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'           => array(
					'name'          => __( 'Layouts', 'fictopolis' ),
					'singular_name' => __( 'Layout', 'fictopolis' ),
				),
				'public'           => false,
				'show_ui'          => true,
				'show_in_menu'     => false,
				'show_in_rest'     => true,
				'rewrite'          => false,
				'query_var'        => false,
				'map_meta_cap'     => false,
				'capabilities'     => array_fill_keys( $capabilities, 'manage_fictopolis_settings' ) + array( 'create_posts' => 'do_not_allow' ),
				'supports'         => array( 'title', 'editor', 'revisions' ),
				'delete_with_user' => false,
			)
		);
	}

	/**
	 * Get the layout of a page, published or not.
	 *
	 * @param string $page Page: 'story', 'chapter' or 'profile'.
	 * @return WP_Post|null
	 */
	public static function get_post( $page ) {
		$ids  = get_option( self::OPTION_NAME, array() );
		$post = empty( $ids[ $page ] ) ? null : get_post( $ids[ $page ] );

		return $post && self::POST_TYPE === $post->post_type && 'trash' !== $post->post_status ? $post : null;
	}

	/**
	 * Get the page that a layout belongs to.
	 *
	 * @param int $post_id Post ID.
	 * @return string Page, or an empty string.
	 */
	private static function get_page( $post_id ) {
		return (string) array_search( (int) $post_id, get_option( self::OPTION_NAME, array() ), true );
	}

	/**
	 * Check whether a page has a layout that visitors can see.
	 *
	 * @param string $page Page.
	 * @return bool
	 */
	public static function is_ready( $page ) {
		$post = self::get_post( $page );

		return $post && 'publish' === $post->post_status && '' !== trim( $post->post_content );
	}

	/**
	 * Get the layout of a page as a template with shortcodes.
	 *
	 * @param string $page Page.
	 * @return string
	 */
	public static function get_template( $page ) {
		// On classic themes, WordPress puts one more element inside each group.
		$has_container = remove_filter( 'render_block_core/group', 'wp_restore_group_inner_container', 10 );
		$template      = do_blocks( self::get_post( $page )->post_content );
		if ( $has_container ) {
			add_filter( 'render_block_core/group', 'wp_restore_group_inner_container', 10, 2 );
		}

		// WordPress puts a paragraph around the shortcode of each piece.
		$template = preg_replace( '/<p>\s*(\[[^\]]+\])\s*<\/p>/', '$1', $template );

		// The parts of the ready-made layout have their own spaces, so they lose the classes that give them the ones of the theme.
		return preg_replace_callback(
			'/ class="([^"]*\bfictop-[^"]*)"/',
			static function ( $matches ) {
				return ' class="' . implode( ' ', preg_grep( '/^(?:wp-block-|is-layout-flow$)/', preg_split( '/\s+/', $matches[1] ), PREG_GREP_INVERT ) ) . '"';
			},
			$template
		);
	}

	/**
	 * Open the layout of a page in the block editor. The first time, it is a copy of the layout in use.
	 *
	 * @return void
	 */
	public static function open() {
		$page = self::check_request();
		$post = self::get_post( $page );
		$id   = $post ? $post->ID : self::create( $page );

		wp_safe_redirect( $id ? get_edit_post_link( $id, 'raw' ) : Fictop_Customizer::get_url( $page ) );
		exit;
	}

	/**
	 * Check who opens a layout, and get its page.
	 *
	 * @return string Page.
	 */
	private static function check_request() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}
		check_admin_referer( 'fictop_open_own_layout' );

		$page = isset( $_GET['fictop_page'] ) ? sanitize_key( wp_unslash( $_GET['fictop_page'] ) ) : '';
		if ( ! in_array( $page, self::PAGES, true ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		return $page;
	}

	/**
	 * Get the address that opens the layout of a page in the editor.
	 *
	 * @param string $page Page.
	 * @return string
	 */
	public static function get_open_url( $page ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=fictop_open_own_layout&fictop_page=' . $page ), 'fictop_open_own_layout' );
	}

	/**
	 * Make a draft with a copy of the layout that a page uses.
	 *
	 * @param string $page Page.
	 * @return int Post ID, or 0.
	 */
	public static function create( $page ) {
		// The texts of the layout are for visitors, so they are in the language of the site.
		$switched = switch_to_locale( get_locale() );
		$title    = Fictop_Layouts::get_pages()[ $page ]['label'];
		$content  = self::to_blocks( Fictop_Layouts::get_template( $page ) );
		if ( $switched ) {
			restore_previous_locale();
		}

		return self::save( $page, $title, $content, 'draft' );
	}

	/**
	 * Save the layout of a page, in the one that exists or in a new one.
	 *
	 * @param string $page    Page.
	 * @param string $title   Title.
	 * @param string $content Blocks.
	 * @param string $status  Post status.
	 * @return int Post ID, or 0.
	 */
	private static function save( $page, $title, $content, $status ) {
		$post    = self::get_post( $page );
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'ID'           => $post ? $post->ID : 0,
					'post_type'    => self::POST_TYPE,
					'post_status'  => $status,
					'post_title'   => $title,
					'post_content' => $content,
				)
			)
		);
		if ( $post_id ) {
			$ids          = get_option( self::OPTION_NAME, array() );
			$ids[ $page ] = $post_id;
			update_option( self::OPTION_NAME, $ids );
		}

		return $post_id;
	}

	/**
	 * Get the layouts that exist, to take them to another site.
	 *
	 * @return array<string,array{title:string,content:string,published:bool}>
	 */
	public static function export() {
		$layouts = array();
		foreach ( self::PAGES as $page ) {
			$post = self::get_post( $page );
			if ( $post ) {
				$layouts[ $page ] = array(
					'title'     => $post->post_title,
					'content'   => $post->post_content,
					'published' => 'publish' === $post->post_status,
				);
			}
		}

		return $layouts;
	}

	/**
	 * Save the layouts of another site. Pages without one in the file keep the layout of this site.
	 *
	 * @param mixed $layouts Layouts, from export().
	 * @return int Number of layouts saved.
	 */
	public static function import( $layouts ) {
		$count = 0;
		foreach ( self::PAGES as $page ) {
			if ( ! isset( $layouts[ $page ]['title'], $layouts[ $page ]['content'] ) || ! is_string( $layouts[ $page ]['title'] ) || ! is_string( $layouts[ $page ]['content'] ) ) {
				continue;
			}
			$content = wp_kses_post( $layouts[ $page ]['content'] );
			if ( self::is_complete( $page, $content ) && self::save( $page, sanitize_text_field( $layouts[ $page ]['title'] ), $content, empty( $layouts[ $page ]['published'] ) ? 'draft' : 'publish' ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Check that a chapter layout has the text of the chapter.
	 *
	 * @param string $page    Page.
	 * @param string $content Blocks.
	 * @return bool
	 */
	private static function is_complete( $page, $content ) {
		return 'chapter' !== $page || preg_match( '/\[fictopolis-chapter-content[\s\]]/', $content );
	}

	/**
	 * Use a layout from the moment it is published.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 * @return void
	 */
	public static function use_when_published( $new_status, $old_status, $post ) {
		if ( self::POST_TYPE === $post->post_type && 'publish' === $new_status && 'publish' !== $old_status && self::get_page( $post->ID ) ) {
			Fictop_Layouts::set( self::get_page( $post->ID ), 'custom' );
		}
	}

	/**
	 * Take the scripts out of a layout, and refuse a chapter layout without the text of the chapter.
	 *
	 * @param stdClass $prepared_post Post that the editor sends.
	 * @return stdClass|WP_Error
	 */
	public static function check_before_saving( $prepared_post ) {
		if ( ! isset( $prepared_post->post_content ) ) {
			return $prepared_post;
		}

		$prepared_post->post_content = wp_kses_post( $prepared_post->post_content );
		if ( isset( $prepared_post->ID ) && ! self::is_complete( self::get_page( $prepared_post->ID ), $prepared_post->post_content ) ) {
			return new WP_Error(
				'fictop_no_chapter_text',
				__( 'The layout was not saved, because it does not have the text of the chapter. Add the piece "Chapter text" with the + button.', 'fictopolis' ),
				array( 'status' => 400 )
			);
		}

		return $prepared_post;
	}

	/**
	 * Open the layouts in the block editor, also when a plugin turns it off.
	 *
	 * @param bool   $use_editor       Whether to use it.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function use_block_editor( $use_editor, $post_type ) {
		return self::POST_TYPE === $post_type ? true : $use_editor;
	}

	/**
	 * Get the page of the layout that is open in the editor.
	 *
	 * @param WP_Post|null $post Post in the editor.
	 * @return string Page, or an empty string.
	 */
	private static function get_edited_page( $post ) {
		return $post instanceof WP_Post && self::POST_TYPE === $post->post_type ? self::get_page( $post->ID ) : '';
	}

	/**
	 * Add the groups of pieces to the + button: before the ones of WordPress in a layout, and after them elsewhere.
	 *
	 * @param array[]                 $categories Groups of blocks.
	 * @param WP_Block_Editor_Context $context    Editor.
	 * @return array[]
	 */
	public static function add_categories( $categories, $context ) {
		$page   = self::get_edited_page( $context->post );
		$groups = array();
		foreach ( self::get_pieces( $page ) as $key => $group ) {
			$groups[] = array(
				'slug'  => 'fictop-' . $key,
				'title' => '' === $page ? 'Fictopolis: ' . $group['label'] : $group['label'],
			);
		}

		return '' === $page ? array_merge( $categories, $groups ) : array_merge( $groups, $categories );
	}

	/**
	 * Get the pieces that the editor offers: the ones of the page in a layout, and all of them elsewhere.
	 *
	 * @since 1.0.95
	 * @param string $page Page of the layout, or an empty string.
	 * @return array[] Groups.
	 */
	private static function get_pieces( $page ) {
		return '' === $page ? Fictop_Pieces::get_all_groups() : Fictop_Pieces::get_groups( $page );
	}

	/**
	 * Send the pieces to the editor.
	 *
	 * @return void
	 */
	public static function enqueue_pieces() {
		$pieces = array();
		foreach ( self::get_pieces( self::get_edited_page( get_post() ) ) as $key => $group ) {
			foreach ( $group['pieces'] as $shortcode => $texts ) {
				$pieces[] = array(
					'name'        => $shortcode,
					'title'       => $texts[0],
					'description' => $texts[1],
					'category'    => 'fictop-' . $key,
				);
			}
		}
		fictop_enqueue_script( 'admin/layout-pieces', array( 'wp-blocks' ), 'fictopPieces', $pieces );
	}

	/**
	 * Go from the list of layouts, where the editor sends people on the way out, to the Customizer.
	 *
	 * @return void
	 */
	public static function leave_list() {
		if ( self::POST_TYPE === get_current_screen()->post_type ) {
			wp_safe_redirect( Fictop_Customizer::get_url() );
			exit;
		}
	}

	/**
	 * Turn the HTML of a ready-made layout into blocks.
	 *
	 * It knows the elements that those templates have, not any HTML.
	 *
	 * @param string $html Template with shortcodes.
	 * @return string
	 */
	public static function to_blocks( $html ) {
		$open = array(
			array(
				'inner'    => '',
				'children' => array(),
			),
		);
		foreach ( wp_html_split( $html ) as $part ) {
			if ( '' === trim( $part ) ) {
				continue;
			}
			if ( 0 === strpos( $part, '</' ) ) {
				$element         = array_pop( $open );
				$element['html'] = $element['start'] . $element['inner'] . $part;

				$open[ count( $open ) - 1 ]['children'][] = $element;
				$open[ count( $open ) - 1 ]['inner']     .= $element['html'];
			} elseif ( preg_match( '/^<(\w+)/', $part, $tag ) ) {
				$open[] = array(
					'tag'      => $tag[1],
					'class'    => preg_match( '/ class="([^"]*)"/', $part, $match ) ? $match[1] : '',
					'id'       => preg_match( '/ id="([^"]*)"/', $part, $match ) ? $match[1] : '',
					'start'    => $part,
					'inner'    => '',
					'children' => array(),
				);
			} else {
				$open[ count( $open ) - 1 ]['children'][] = $part;
				$open[ count( $open ) - 1 ]['inner']     .= $part;
			}
		}

		return self::children_to_blocks( $open[0]['children'] );
	}

	/**
	 * Turn the elements and the shortcodes that are inside another element into blocks.
	 *
	 * @param array $children Elements, and texts that only have shortcodes.
	 * @return string
	 */
	private static function children_to_blocks( $children ) {
		$blocks = array();
		foreach ( $children as $child ) {
			if ( is_array( $child ) ) {
				$blocks[] = self::element_to_block( $child );
				continue;
			}
			preg_match_all( '/\[[^\]]+\]/', $child, $shortcodes );
			foreach ( $shortcodes[0] as $shortcode ) {
				$blocks[] = get_comment_delimited_block_content( 'shortcode', array(), "\n" . $shortcode . "\n" );
			}
		}

		return implode( "\n\n", $blocks );
	}

	/**
	 * Turn an element into a block: a title, a line of text, a part that opens or a group.
	 *
	 * @param array $element Element, from to_blocks().
	 * @return string
	 */
	private static function element_to_block( $element ) {
		$tag        = $element['tag'];
		$attributes = '' === $element['class'] ? array() : array( 'className' => $element['class'] );
		$text       = trim( preg_replace( '/\s+/', ' ', $element['inner'] ) );
		$get_start  = static function ( $tag, $block_class ) use ( $element ) {
			$id    = '' === $element['id'] ? '' : ' id="' . $element['id'] . '"';
			$class = trim( $block_class . ' ' . $element['class'] );
			return '<' . $tag . ( '' === $class ? '' : ' class="' . $class . '"' ) . $id . '>';
		};

		if ( preg_match( '/^h([1-6])$/', $tag, $level ) ) {
			return get_comment_delimited_block_content( 'heading', array( 'level' => (int) $level[1] ) + $attributes, "\n" . $get_start( $tag, 'wp-block-heading' ) . $text . "</$tag>\n" );
		}

		$own_text = implode( '', array_filter( $element['children'], 'is_string' ) );
		if ( '' !== trim( preg_replace( '/\[[^\]]+\]/', '', $own_text ) ) || 0 === strpos( $text, '<strong>' ) ) {
			return get_comment_delimited_block_content( 'paragraph', $attributes, "\n" . $get_start( 'p', '' ) . $text . "</p>\n" );
		}

		// The Details block is from WordPress 6.3. Before it, this part is a group that is always open.
		if ( 'details' === $tag && WP_Block_Type_Registry::get_instance()->is_registered( 'core/details' ) ) {
			$summary = array_shift( $element['children'] );
			return get_comment_delimited_block_content( 'details', $attributes, "\n" . $get_start( 'details', 'wp-block-details' ) . $summary['html'] . self::children_to_blocks( $element['children'] ) . "</details>\n" );
		}

		$names = array(
			'fictop-story-hero'          => __( 'Top', 'fictopolis' ),
			'fictop-chapter-header'      => __( 'Top', 'fictopolis' ),
			'fictop-profile-header'      => __( 'Top', 'fictopolis' ),
			'fictop-story-columns'       => __( 'Columns', 'fictopolis' ),
			'fictop-story-stats'         => __( 'Numbers', 'fictopolis' ),
			'fictop-story-comments'      => __( 'Comments', 'fictopolis' ),
			'fictopolis-chapter-content' => __( 'Chapter text', 'fictopolis' ),
			'fictop-chapter-comments'    => __( 'Comments', 'fictopolis' ),
		);
		if ( isset( $names[ $element['class'] ] ) ) {
			$attributes['metadata'] = array( 'name' => $names[ $element['class'] ] );
		}
		$tag = in_array( $tag, array( 'header', 'section' ), true ) ? $tag : 'div';
		if ( 'div' !== $tag ) {
			$attributes = array( 'tagName' => $tag ) + $attributes;
		}
		$attributes['layout'] = array( 'type' => 'default' );

		return get_comment_delimited_block_content( 'group', $attributes, "\n" . $get_start( $tag, 'wp-block-group' ) . self::children_to_blocks( $element['children'] ) . "</$tag>\n" );
	}
}
