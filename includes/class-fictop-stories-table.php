<?php
/**
 * Stories Table Class
 *
 * Extends WP_List_Table to display and manage all fanfiction stories in the admin interface.
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load WP_List_Table if not loaded
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Fictop_Stories_Table
 *
 * Handles the display and management of fanfiction stories using WP_List_Table.
 *
 * @since 1.0.0
 */
class Fictop_Stories_Table extends WP_List_Table {

	/**
	 * A cached list of potential authors.
	 * @var array|null
	 */
	protected $potential_authors = null;

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'story',
				'plural'   => 'stories',
				'ajax'     => true,
			)
		);

		// Handle bulk actions
		$this->process_bulk_action();

		// Handle individual actions
		$this->process_single_action();
	}

	/**
	 * Get table columns
	 *
	 * @since 1.0.0
	 * @return array Column names and labels
	 */
	public function get_columns() {
		return array(
			'cb'             => '<input type="checkbox" />',
			'title'          => __( 'Story Title', 'fictopolis' ),
			'author'         => __( 'Author', 'fictopolis' ),
			'chapter_count'  => __( 'Chapter Count', 'fictopolis' ),
			'status'         => __( 'Status', 'fictopolis' ),
			'publication'    => __( 'Visibility', 'fictopolis' ),
			'views'          => __( 'Views', 'fictopolis' ),
			'genre'          => __( 'Genre', 'fictopolis' ),
			'average_rating' => __( 'Average Rating', 'fictopolis' ),
			'last_updated'   => __( 'Last Updated', 'fictopolis' ),
		);
	}

	/**
	 * Get sortable columns
	 *
	 * @since 1.0.0
	 * @return array Sortable columns
	 */
	public function get_sortable_columns() {
		return array(
			'title'          => array( 'title', false ),
			'author'         => array( 'author', false ),
			'chapter_count'  => array( 'chapter_count', false ),
			'publication'    => array( 'publication', false ),
			'status'         => array( 'status', false ),
			'views'          => array( 'views', false ),
			'average_rating' => array( 'average_rating', false ),
			'last_updated'   => array( 'last_updated', true ), // Default sort
		);
	}

	/**
	 * Get bulk actions
	 *
	 * @since 1.0.0
	 * @return array Bulk actions
	 */
	public function get_bulk_actions() {
		$actions = array(
			'delete'        => __( 'Delete', 'fictopolis' ),
			'publish'       => __( 'Make Visible', 'fictopolis' ),
			'set_draft'     => __( 'Hide', 'fictopolis' ),
			'feature'       => __( 'Feature', 'fictopolis' ),
			'block'         => __( 'Block', 'fictopolis' ),
			'unblock'       => __( 'Unblock', 'fictopolis' ),
			'apply_genre'   => __( 'Change Genre', 'fictopolis' ),
			'change_status' => __( 'Change Status', 'fictopolis' ),
			'change_author' => __( 'Change Author', 'fictopolis' ),
		);
		if ( ! current_user_can( 'delete_others_fictopolis_stories' ) ) {
			unset( $actions['delete'] );
		}
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			unset( $actions['change_author'] );
		}

		return $actions;
	}

	/**
	 * Render checkbox column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Checkbox HTML
	 */
	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="story[]" value="%d" />',
			absint( $item->ID )
		);
	}

	/**
	 * Render Title column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Title HTML with link and row actions
	 */
	public function column_title( $item ) {
		$story_id = absint( $item->ID );
		$title    = esc_html( $item->post_title );

		if ( empty( $title ) ) {
			$title = __( '(no title)', 'fictopolis' );
		}

		// Get dashboard URL for editing (frontend dashboard)
		$edit_url = fictop_get_edit_story_url( $story_id );
		$view_url = get_permalink( $story_id );

		$output = sprintf(
			'<strong><a href="%s" target="_blank">%s</a></strong>',
			esc_url( $edit_url ),
			$title
		);

		// Add row actions
		$actions = array(
			'edit'   => sprintf(
				'<a href="%s" target="_blank">%s</a>',
				esc_url( $edit_url ),
				esc_html__( 'Edit', 'fictopolis' )
			),
			'view'   => sprintf(
				'<a href="%s" target="_blank">%s</a>',
				esc_url( $view_url ),
				esc_html__( 'View', 'fictopolis' )
			),
			'delete' => sprintf(
				'<a href="%s" class="submitdelete" onclick="return confirm(\'%s\');">%s</a>',
				esc_url(
					wp_nonce_url(
						add_query_arg(
							array(
								'page'     => 'fictopolis-stories',
								'action'   => 'delete',
								'story_id' => $story_id,
							),
							admin_url( 'admin.php' )
						),
						'fictop_story_action'
					)
				),
				esc_js( __( 'Are you sure you want to delete this story and all its chapters?', 'fictopolis' ) ),
				esc_html__( 'Delete', 'fictopolis' )
			),
		);

		if ( ! current_user_can( 'delete_others_fictopolis_stories' ) ) {
			unset( $actions['delete'] );
		}

		$output .= $this->row_actions( $actions );

		return $output;
	}

	/**
	 * Render Author column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Author HTML with link to profile
	 */
	public function column_author( $item ) {
		$author_id = absint( $item->post_author );
		$author    = get_user_by( 'id', $author_id );

		if ( ! $author ) {
			return sprintf(
				'<span class="deleted-user">%s</span>',
				esc_html__( '[Deleted User]', 'fictopolis' )
			);
		}

		// Link to author's frontend profile
		$author_url = fictop_get_user_profile_url( $author );

		return sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( $author_url ),
			esc_html( $author->display_name )
		);
	}

	/**
	 * Render Chapter Count column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Chapter count (including prologue/epilogue)
	 */
	public function column_chapter_count( $item ) {
		return absint( $item->chapter_count );
	}

	/**
	 * Count all child chapter posts for a story, including prologues and epilogues.
	 *
	 * @since 1.0.0
	 * @param int $story_id Story post ID.
	 * @return int
	 */
	private function get_story_chapter_count( $story_id ) {
		$chapter_ids = get_posts(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => absint( $story_id ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		return count( $chapter_ids );
	}

	/**
	 * Get a sortable visibility rank for a story row.
	 *
	 * Visible stories sort above hidden ones, while blocked stories sort last.
	 *
	 * @since 1.0.0
	 * @param object $story Story post object.
	 * @return int
	 */
	private function get_story_visibility_rank( $story ) {
		$story_id = isset( $story->ID ) ? absint( $story->ID ) : 0;
		if ( $story_id && get_post_meta( $story_id, '_fictop_story_blocked', true ) ) {
			return 0;
		}

		$post_status = isset( $story->post_status ) ? (string) $story->post_status : '';
		if ( 'publish' === $post_status ) {
			return 2;
		}

		return 1;
	}

	/**
	 * Render Status column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Status label from taxonomy
	 */
	public function column_status( $item ) {
		$story_id = absint( $item->ID );
		$statuses = get_the_terms( $story_id, 'fictopolis_status' );

		if ( empty( $statuses ) || is_wp_error( $statuses ) ) {
			return '<span class="status-unknown">' . esc_html__( 'Unknown', 'fictopolis' ) . '</span>';
		}

		$status = reset( $statuses );
		return esc_html( $status->name );
	}

	/**
	 * Render Publication Status column
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Added block reason display
	 * @param object $item Story item
	 * @return string Visible, Hidden, or Blocked with the reason
	 */
	public function column_publication( $item ) {
		$post_status = $item->post_status;
		$is_blocked  = fictop_is_story_blocked( $item->ID );

		if ( $is_blocked ) {
			$block_reason  = get_post_meta( $item->ID, '_fictop_block_reason', true );
			$reason_labels = self::get_block_reason_labels();
			$reason_label  = isset( $reason_labels[ $block_reason ] ) ? $reason_labels[ $block_reason ] : $block_reason;

			$output = self::get_visibility_html( 'blocked', 'lock', __( 'Blocked', 'fictopolis' ) );
			if ( $block_reason ) {
				$output .= '<span class="fictop-visibility-reason">' . esc_html( $reason_label ) . '</span>';
			}
			return $output;
		}

		if ( 'publish' === $post_status ) {
			return self::get_visibility_html( 'visible', 'visibility', __( 'Visible', 'fictopolis' ) );
		}

		return self::get_visibility_html( 'hidden', 'hidden', __( 'Hidden', 'fictopolis' ) );
	}

	/**
	 * Get a state of visibility, with its icon.
	 *
	 * @since 1.0.90
	 * @param string $state Visible, hidden or blocked.
	 * @param string $icon  Name of the Dashicon.
	 * @param string $label Text.
	 * @return string HTML.
	 */
	private static function get_visibility_html( $state, $icon, $label ) {
		return '<strong class="fictop-visibility is-' . $state . '"><span class="dashicons dashicons-' . $icon . '" aria-hidden="true"></span>' . esc_html( $label ) . '</strong>';
	}

	/**
	 * Get block reason labels
	 *
	 * @since 1.2.0
	 * @return array Associative array of reason codes to labels
	 */
	public static function get_block_reason_labels() {
		return fictop_get_block_reason_labels();
	}

	/**
	 * Render Views column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Total view count
	 */
	public function column_views( $item ) {
		$story_id = absint( $item->ID );
		$views    = Fictop_Interactions::get_story_views( $story_id );
		return number_format_i18n( $views );
	}

	/**
	 * Render Genre column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Comma-separated list of genres
	 */
	public function column_genre( $item ) {
		$story_id = absint( $item->ID );
		$genres   = get_the_terms( $story_id, 'fictopolis_genre' );

		if ( empty( $genres ) || is_wp_error( $genres ) ) {
			return '<span class="genre-none">' . esc_html__( 'None', 'fictopolis' ) . '</span>';
		}

		$genre_names = array_map(
			function ( $genre ) {
				return esc_html( $genre->name );
			},
			$genres
		);

		return implode( ', ', $genre_names );
	}

	/**
	 * Render Average Rating column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Average rating (mean of all chapter ratings)
	 */
	public function column_average_rating( $item ) {
		$story_id    = absint( $item->ID );
		$rating_data = Fictop_Interactions::get_story_rating( $story_id );

		if ( ! $rating_data || 0 === $rating_data->total_votes ) {
			return '<span class="rating-none">' . esc_html__( 'No ratings', 'fictopolis' ) . '</span>';
		}

		$rating = $rating_data->average_rating;
		$count  = $rating_data->total_votes;

		return sprintf(
			'<span class="rating-display" title="%s">%.1f (%d)</span>',
			/* translators: %d: Number of ratings */
			esc_attr( sprintf( _n( '%d rating', '%d ratings', $count, 'fictopolis' ), $count ) ),
			$rating,
			$count
		);
	}

	/**
	 * Render Last Updated column
	 *
	 * @since 1.0.0
	 * @param object $item Story item
	 * @return string Last updated date
	 */
	public function column_last_updated( $item ) {
		$date      = strtotime( fictop_get_story_content_updated_date( $item->ID ) );
		$time_diff = human_time_diff( $date, strtotime( current_time( 'mysql' ) ) );

		return sprintf(
			'<abbr title="%s">%s</abbr>',
			esc_attr( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date ) ),
			/* translators: %s: time difference, such as "2 hours" */
			esc_html( sprintf( __( '%s ago', 'fictopolis' ), $time_diff ) )
		);
	}

	/**
	 * Default column renderer
	 *
	 * @since 1.0.0
	 * @param object $item        Story item
	 * @param string $column_name Column name
	 * @return string Column content
	 */
	public function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
	}

	/**
	 * Prepare table items
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		// Pre-fetch potential authors to avoid repeated queries
		if ( null === $this->potential_authors ) {
			$this->potential_authors = get_users(
				array(
					'role__in' => Fictop_Roles_Caps::WRITER_ROLES,
					'orderby'  => 'display_name',
					'order'    => 'ASC',
				)
			);
		}

		// Set column headers
		$this->_column_headers = array(
			$this->get_columns(),
			array(), // Hidden columns
			$this->get_sortable_columns(),
		);

		// Get current page
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;

		// Build query arguments
		$args = array(
			'post_type'      => 'fictopolis_story',
			'posts_per_page' => $per_page,
			'offset'         => $offset,
			'fields'         => 'all',
		);

		// Handle search
		if ( isset( $_REQUEST['s'] ) && ! empty( $_REQUEST['s'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
			$args['s'] = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		}

		// Filter by author
		if ( isset( $_REQUEST['author_filter'] ) && ! empty( $_REQUEST['author_filter'] ) && 'all' !== $_REQUEST['author_filter'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
			$args['author'] = absint( $_REQUEST['author_filter'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		}

		// Filter by status taxonomy
		if ( isset( $_REQUEST['status_filter'] ) && ! empty( $_REQUEST['status_filter'] ) && 'all' !== $_REQUEST['status_filter'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- A list of the admin screens, with pages.
				array(
					'taxonomy' => 'fictopolis_status',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( wp_unslash( $_REQUEST['status_filter'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
				),
			);
		}

		// Filter by publication status
		if ( isset( $_REQUEST['publication_filter'] ) && 'published_only' === $_REQUEST['publication_filter'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
			$args['post_status'] = 'publish';
		} else {
			$args['post_status'] = array( 'publish', 'draft' );
		}

		// Handle sorting
		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'last_updated'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		$order   = isset( $_REQUEST['order'] ) && 'asc' === sanitize_key( $_REQUEST['order'] ) ? 'ASC' : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.

		// Map sortable columns to WP_Query parameters
		switch ( $orderby ) {
			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = $order;
				break;

			case 'author':
				$args['orderby'] = 'author';
				$args['order']   = $order;
				break;

			case 'last_updated':
			default:
				$args['meta_key'] = '_fictop_content_updated_date'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A list of the admin screens, with pages.
				$args['orderby']  = 'meta_value';
				$args['order']    = $order;
				break;
		}

		// Get stories (without special sorting first)
		if ( ! in_array( $orderby, array( 'chapter_count', 'status', 'publication', 'views', 'average_rating' ), true ) ) {
			$query       = new WP_Query( $args );
			$stories     = $query->posts;
			$total_items = $query->found_posts;
		} else {
			// For special sorting (chapter_count, status, publication, views, average_rating), we need custom logic
			// First, get all matching stories
			$args['posts_per_page'] = -1;
			$args['offset']         = 0;
			unset( $args['orderby'] );
			unset( $args['order'] );

			$query       = new WP_Query( $args );
			$all_stories = $query->posts;
			$total_items = $query->found_posts;

			// Add computed data for sorting
			foreach ( $all_stories as $story ) {
				$story_id = $story->ID;

				$story->chapter_count   = $this->get_story_chapter_count( $story_id );
				$story->visibility_rank = $this->get_story_visibility_rank( $story );

				if ( 'views' === $orderby ) {
					$story->views_count = Fictop_Interactions::get_story_views( $story_id );
				}

				if ( 'average_rating' === $orderby ) {
					$rating_data   = Fictop_Interactions::get_story_rating( $story_id );
					$story->rating = $rating_data ? $rating_data->average_rating : 0;
				}
			}

			// Sort based on computed values
			if ( 'chapter_count' === $orderby ) {
				usort(
					$all_stories,
					function ( $a, $b ) use ( $order ) {
						return 'ASC' === $order ? $a->chapter_count - $b->chapter_count : $b->chapter_count - $a->chapter_count;
					}
				);
			} elseif ( 'status' === $orderby ) {
				usort(
					$all_stories,
					function ( $a, $b ) use ( $order ) {
						$result = strcasecmp( remove_accents( $this->column_status( $a ) ), remove_accents( $this->column_status( $b ) ) );
						return 'ASC' === $order ? $result : -$result;
					}
				);
			} elseif ( 'publication' === $orderby ) {
				usort(
					$all_stories,
					function ( $a, $b ) use ( $order ) {
						return 'ASC' === $order ? $a->visibility_rank - $b->visibility_rank : $b->visibility_rank - $a->visibility_rank;
					}
				);
			} elseif ( 'views' === $orderby ) {
				usort(
					$all_stories,
					function ( $a, $b ) use ( $order ) {
						return 'ASC' === $order ? $a->views_count - $b->views_count : $b->views_count - $a->views_count;
					}
				);
			} elseif ( 'average_rating' === $orderby ) {
				usort(
					$all_stories,
					function ( $a, $b ) use ( $order ) {
						$diff = $a->rating - $b->rating;
						return 'ASC' === $order ? ( $diff > 0 ? 1 : -1 ) : ( $diff > 0 ? -1 : 1 );
					}
				);
			}

			// Apply pagination
			$stories = array_slice( $all_stories, $offset, $per_page );
		}

		// Add chapter count to all stories
		foreach ( $stories as $story ) {
			if ( ! isset( $story->chapter_count ) ) {
				$story->chapter_count = $this->get_story_chapter_count( $story->ID );
			}
		}

		$this->items = $stories;

		// Set pagination
		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Display extra table navigation (filters)
	 *
	 * @since 1.0.0
	 * @param string $which Top or bottom navigation
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		$can_feature_manually = class_exists( 'Fictop_Featured_Stories' )
			&& Fictop_Featured_Stories::can_user_feature()
			&& 'automatic' !== Fictop_Settings::get_setting( 'featured_mode', 'manual' );
		?>
		<div class="alignleft actions">
			<button type="button" id="bulk-publish-<?php echo esc_attr( $which ); ?>" class="button bulk-publish"><?php esc_html_e( 'Make Visible', 'fictopolis' ); ?></button>
			<button type="button" id="bulk-set-draft-<?php echo esc_attr( $which ); ?>" class="button bulk-set-draft"><?php esc_html_e( 'Hide', 'fictopolis' ); ?></button>
			<?php if ( $can_feature_manually ) : ?>
				<button type="button" id="bulk-feature-<?php echo esc_attr( $which ); ?>" class="button bulk-feature"><?php esc_html_e( 'Feature', 'fictopolis' ); ?></button>
			<?php endif; ?>
			<button type="button" id="bulk-block-<?php echo esc_attr( $which ); ?>" class="button bulk-block"><?php esc_html_e( 'Block', 'fictopolis' ); ?></button>
			<button type="button" id="bulk-unblock-<?php echo esc_attr( $which ); ?>" class="button bulk-unblock"><?php esc_html_e( 'Unblock', 'fictopolis' ); ?></button>
			<?php if ( current_user_can( 'manage_fictopolis_settings' ) ) : ?>
				<button type="button" id="bulk-change-author-<?php echo esc_attr( $which ); ?>" class="button bulk-change-author"><?php esc_html_e( 'Change Author', 'fictopolis' ); ?></button>
			<?php endif; ?>
			<button type="button" id="bulk-apply-genre-<?php echo esc_attr( $which ); ?>" class="button bulk-apply-genre"><?php esc_html_e( 'Change Genre', 'fictopolis' ); ?></button>
			<button type="button" id="bulk-change-status-<?php echo esc_attr( $which ); ?>" class="button bulk-change-status"><?php esc_html_e( 'Change Status', 'fictopolis' ); ?></button>
			<?php if ( current_user_can( 'delete_others_fictopolis_stories' ) ) : ?>
				<button type="button" id="bulk-delete-<?php echo esc_attr( $which ); ?>" class="button button-link-delete bulk-delete"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
			<?php endif; ?>
		</div>
		<div class="alignleft actions" style="display:none;">
			<?php $this->bulk_actions( $which ); ?>
		</div>
		<?php
		if ( 'top' === $which ) {
			// Display dropdowns for legacy bulk actions that need additional input
			$this->genre_bulk_dropdown();
			$this->status_bulk_dropdown();
			// Render the modals
			if ( current_user_can( 'manage_fictopolis_settings' ) ) {
				$this->render_change_author_modal();
			}
			$this->render_apply_genre_modal();
			$this->render_change_status_modal();
			$this->render_block_reason_modal();
		}
	}

	/**
	 * Display genre bulk action dropdown (hidden, shown via JS)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function genre_bulk_dropdown() {
		// Get all genre terms
		$genres = get_terms(
			array(
				'taxonomy'   => 'fictopolis_genre',
				'hide_empty' => false,
			)
		);

		if ( empty( $genres ) || is_wp_error( $genres ) ) {
			return;
		}

		?>
		<div id="genre-bulk-dropdown" style="display: none; margin-top: 10px;">
			<label for="bulk-genre-select"><?php esc_html_e( 'Select Genre:', 'fictopolis' ); ?></label>
			<select name="bulk_genre" id="bulk-genre-select">
				<option value=""><?php esc_html_e( '-- Select Genre --', 'fictopolis' ); ?></option>
				<?php foreach ( $genres as $genre ) : ?>
					<option value="<?php echo esc_attr( $genre->term_id ); ?>">
						<?php echo esc_html( $genre->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	/**
	 * Render the modal for the bulk change author action.
	 *
	 * @since 1.2.0
	 */
	public function render_change_author_modal() {
		?>
		<div id="fictop-change-author-modal" style="display:none;" class="fictop-admin-modal">
			<div class="fictop-admin-modal-overlay"></div>
			<div class="fictop-admin-modal-content">
				<h2><?php esc_html_e( 'Change Story Author', 'fictopolis' ); ?></h2>
				<p class="fictop-modal-warning"><?php esc_html_e( 'Warning: Changing the author will remove the original author\'s access to edit this story.', 'fictopolis' ); ?></p>

				<div class="fictop-admin-modal-form">
					<label for="fictop-author-search-input"><?php esc_html_e( 'Search for an author:', 'fictopolis' ); ?></label>
					<input type="text" id="fictop-author-search-input" placeholder="<?php esc_attr_e( 'Type to search...', 'fictopolis' ); ?>" style="width: 100%; margin-bottom: 10px;">
					<div class="fictop-author-suggestions" style="display:none;"></div>

					<label for="fictop-new-author-select"><?php esc_html_e( 'Or select a new author from the list:', 'fictopolis' ); ?></label>
					<select id="fictop-new-author-select" style="width: 100%;">
						<option value=""><?php esc_html_e( '-- Select Author --', 'fictopolis' ); ?></option>
						<?php if ( ! empty( $this->potential_authors ) ) : ?>
							<?php foreach ( $this->potential_authors as $author ) : ?>
								<option value="<?php echo esc_attr( $author->ID ); ?>" data-name="<?php echo esc_attr( strtolower( $author->display_name ) ); ?>">
									<?php echo esc_html( $author->display_name ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
					<div class="fictop-admin-modal-message" style="margin-top:10px;"></div>
				</div>

				<div class="fictop-admin-modal-actions">
					<button type="button" class="button fictop-admin-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
					<button type="button" class="button button-primary" id="fictop-confirm-author-change"><?php esc_html_e( 'OK', 'fictopolis' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the modal for the bulk apply genre action.
	 *
	 * @since 1.2.0
	 */
	public function render_apply_genre_modal() {
		$genres = get_terms(
			array(
				'taxonomy'   => 'fictopolis_genre',
				'hide_empty' => false,
			)
		);
		?>
		<div id="fictop-apply-genre-modal" style="display:none;" class="fictop-admin-modal">
			<div class="fictop-admin-modal-overlay"></div>
			<div class="fictop-admin-modal-content">
				<h2><?php esc_html_e( 'Change Genre for Stories', 'fictopolis' ); ?></h2>

				<div class="fictop-admin-modal-form">
					<label for="fictop-genre-select"><?php esc_html_e( 'Select one or more genres:', 'fictopolis' ); ?></label>
					<select id="fictop-genre-select" style="width: 100%;" multiple size="6">
						<?php if ( ! is_wp_error( $genres ) && ! empty( $genres ) ) : ?>
							<?php foreach ( $genres as $genre ) : ?>
								<option value="<?php echo esc_attr( $genre->term_id ); ?>">
									<?php echo esc_html( $genre->name ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
					<div class="fictop-admin-modal-message" style="margin-top:10px;"></div>
				</div>

				<div class="fictop-admin-modal-actions">
					<button type="button" class="button fictop-admin-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
					<button type="button" class="button button-primary" id="fictop-confirm-apply-genre"><?php esc_html_e( 'Change Genre', 'fictopolis' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the modal for the bulk change status action.
	 *
	 * @since 1.2.0
	 */
	public function render_change_status_modal() {
		$statuses = get_terms(
			array(
				'taxonomy'   => 'fictopolis_status',
				'hide_empty' => false,
			)
		);
		?>
		<div id="fictop-change-status-modal" style="display:none;" class="fictop-admin-modal">
			<div class="fictop-admin-modal-overlay"></div>
			<div class="fictop-admin-modal-content">
				<h2><?php esc_html_e( 'Change Story Status', 'fictopolis' ); ?></h2>

				<div class="fictop-admin-modal-form">
					<label for="fictop-status-select"><?php esc_html_e( 'Select a new status:', 'fictopolis' ); ?></label>
					<select id="fictop-status-select" style="width: 100%;">
						<option value=""><?php esc_html_e( '-- Select Status --', 'fictopolis' ); ?></option>
						<?php if ( ! is_wp_error( $statuses ) && ! empty( $statuses ) ) : ?>
							<?php foreach ( $statuses as $status ) : ?>
								<option value="<?php echo esc_attr( $status->term_id ); ?>">
									<?php echo esc_html( $status->name ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
					<div class="fictop-admin-modal-message" style="margin-top:10px;"></div>
				</div>

				<div class="fictop-admin-modal-actions">
					<button type="button" class="button fictop-admin-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
					<button type="button" class="button button-primary" id="fictop-confirm-change-status"><?php esc_html_e( 'Change Status', 'fictopolis' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the modal for the bulk block action with reason selection.
	 *
	 * @since 1.2.0
	 */
	public function render_block_reason_modal() {
		$reasons = self::get_block_reason_labels();
		?>
		<div id="fictop-block-reason-modal" style="display:none;" class="fictop-admin-modal">
			<div class="fictop-admin-modal-overlay"></div>
			<div class="fictop-admin-modal-content">
				<h2><?php esc_html_e( 'Block Stories', 'fictopolis' ); ?></h2>
				<p class="fictop-modal-warning"><?php esc_html_e( 'Warning: Blocking stories will hide them from the public and prevent authors from editing. This action logs to the moderation log.', 'fictopolis' ); ?></p>

				<div class="fictop-admin-modal-form">
					<label for="fictop-block-reason-select"><?php esc_html_e( 'Select a reason for blocking:', 'fictopolis' ); ?></label>
					<select id="fictop-block-reason-select" style="width: 100%;">
						<option value=""><?php esc_html_e( '-- Select Reason --', 'fictopolis' ); ?></option>
						<?php foreach ( $reasons as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>">
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<div class="fictop-admin-modal-message" style="margin-top:10px;"></div>
				</div>

				<div class="fictop-admin-modal-actions">
					<button type="button" class="button fictop-admin-modal-cancel"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
					<button type="button" class="button button-primary" id="fictop-confirm-block"><?php esc_html_e( 'Block Stories', 'fictopolis' ); ?></button>
				</div>
			</div>
		</div>
		<input type="hidden" name="block_reason" id="fictop-block-reason-value" value="">
		<?php
	}

	/**
	 * Display status bulk action dropdown (hidden, shown via JS)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function status_bulk_dropdown() {
		// Get all status terms
		$statuses = get_terms(
			array(
				'taxonomy'   => 'fictopolis_status',
				'hide_empty' => false,
			)
		);

		if ( empty( $statuses ) || is_wp_error( $statuses ) ) {
			return;
		}

		?>
				<div id="status-bulk-dropdown" style="display: none; margin-top: 10px;">
					<label for="bulk-status-select"><?php esc_html_e( 'Select Status:', 'fictopolis' ); ?></label>
					<select name="bulk_status" id="bulk-status-select">
						<option value=""><?php esc_html_e( '-- Select Status --', 'fictopolis' ); ?></option>
						<?php foreach ( $statuses as $status ) : ?>
							<option value="<?php echo esc_attr( $status->term_id ); ?>">
								<?php echo esc_html( $status->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
		<?php
		fictop_enqueue_script(
			'admin/stories',
			array( 'jquery', 'wp-i18n' ),
			'fictopStoriesAdmin',
			array(
				'nonceBulkChangeAuthor' => wp_create_nonce( 'fictop_bulk_change_author' ),
				'nonceBulkApplyGenre'   => wp_create_nonce( 'fictop_bulk_apply_genre' ),
				'nonceBulkChangeStatus' => wp_create_nonce( 'fictop_bulk_change_status' ),
			)
		);
	}

	/**
	 * Process single actions
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function process_single_action() {
		// Check if action is set
		if ( ! isset( $_REQUEST['action'] ) || 'delete' !== $_REQUEST['action'] ) {
			return;
		}

		$story_id = isset( $_REQUEST['story_id'] ) ? absint( $_REQUEST['story_id'] ) : 0;

		if ( 'fictopolis_story' !== get_post_type( $story_id ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'fictop_story_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		// Check user capabilities
		if ( ! current_user_can( 'delete_others_fictopolis_stories' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
		}

		// Delete story and all chapters
		$this->delete_story( $story_id );

		$this->add_notice( __( 'Story deleted successfully.', 'fictopolis' ), 'success' );

		// Redirect to clean URL
		wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-stories' ) );
		exit;
	}

	/**
	 * Process bulk actions
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function process_bulk_action() {
		$action = $this->current_action();

		if ( ! $action ) {
			return;
		}

		// Check if stories are selected
		if ( ! isset( $_REQUEST['story'] ) || ! is_array( $_REQUEST['story'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'bulk-stories' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'fictopolis' ) );
		}

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
		}

		$story_ids = array_filter(
			array_map( 'absint', wp_unslash( $_REQUEST['story'] ) ),
			static function ( $story_id ) {
				return 'fictopolis_story' === get_post_type( $story_id );
			}
		);

		switch ( $action ) {
			case 'delete':
				if ( ! current_user_can( 'delete_others_fictopolis_stories' ) ) {
					wp_die( esc_html__( 'You do not have permission to perform this action.', 'fictopolis' ) );
				}

				foreach ( $story_ids as $story_id ) {
					$this->delete_story( $story_id );
				}
				$this->add_notice(
					sprintf(
						/* translators: %d: Number of stories */
						_n( '%d story deleted.', '%d stories deleted.', count( $story_ids ), 'fictopolis' ),
						count( $story_ids )
					),
					'success'
				);
				break;

			case 'block':
				// Get block reason from form
				$block_reason  = isset( $_REQUEST['block_reason'] ) ? sanitize_key( $_REQUEST['block_reason'] ) : 'other';
				$valid_reasons = array_keys( self::get_block_reason_labels() );
				if ( ! in_array( $block_reason, $valid_reasons, true ) ) {
					$block_reason = 'other';
				}

				foreach ( $story_ids as $story_id ) {
					fictop_block_story( $story_id, $block_reason, get_current_user_id() );
				}
				$this->add_notice(
					sprintf(
						/* translators: %d: Number of stories */
						_n( '%d story blocked.', '%d stories blocked.', count( $story_ids ), 'fictopolis' ),
						count( $story_ids )
					),
					'success'
				);
				break;

			case 'unblock':
				foreach ( $story_ids as $story_id ) {
					fictop_unblock_story( $story_id, get_current_user_id() );
				}
				$this->add_notice(
					sprintf(
						/* translators: %d: Number of stories */
						_n( '%d story unblocked.', '%d stories unblocked.', count( $story_ids ), 'fictopolis' ),
						count( $story_ids )
					),
					'success'
				);
				break;

			case 'publish':
				$published_count        = 0;
				$failed_stories_details = array();

				foreach ( $story_ids as $story_id ) {
					$story = get_post( $story_id );
					if ( ! $story || 'fictopolis_story' !== $story->post_type ) {
						$failed_stories_details[] = sprintf( '%s (ID: %d) - %s', __( 'Story not found or invalid type', 'fictopolis' ), $story_id, __( 'Skipped', 'fictopolis' ) );
						continue;
					}

					// Use the existing validation function
					$validation_result = Fictop_Validation::can_publish_story( $story_id );

					if ( $validation_result['can_publish'] ) {
						wp_update_post(
							array(
								'ID'          => $story_id,
								'post_status' => 'publish',
							)
						);
						++$published_count;
					} else {
						$missing_reasons          = implode( ', ', $validation_result['missing_fields'] );
						$failed_stories_details[] = sprintf( '%s (%s)', esc_html( $story->post_title ), $missing_reasons );
					}
				}

				if ( $published_count > 0 ) {
					$this->add_notice(
						sprintf(
							/* translators: %d: Number of stories */
							_n( '%d story made visible.', '%d stories made visible.', $published_count, 'fictopolis' ),
							$published_count
						),
						'success'
					);
				}

				if ( ! empty( $failed_stories_details ) ) {
					$error_message = sprintf(
						/* translators: %s: Comma-separated list of failed story titles and reasons */
						__( 'The following stories could not be made visible because they do not meet the requirements: %s', 'fictopolis' ),
						implode( '; ', $failed_stories_details )
					);
					$this->add_notice( $error_message, 'error' );
				}
				break;

			case 'set_draft':
				foreach ( $story_ids as $story_id ) {
					wp_update_post(
						array(
							'ID'          => $story_id,
							'post_status' => 'draft',
						)
					);
				}
				$this->add_notice(
					sprintf(
							/* translators: %d: Number of stories */
						_n( '%d story hidden.', '%d stories hidden.', count( $story_ids ), 'fictopolis' ),
						count( $story_ids )
					),
					'success'
				);
				break;

			case 'feature':
				if ( ! class_exists( 'Fictop_Featured_Stories' ) || 'automatic' === Fictop_Settings::get_setting( 'featured_mode', 'manual' ) ) {
					$this->add_notice( __( 'Manual featuring is not available in automatic mode.', 'fictopolis' ), 'error' );
					break;
				}

				foreach ( $story_ids as $story_id ) {
					Fictop_Featured_Stories::set_manual_featured( $story_id );
				}

				$this->add_notice(
					sprintf(
						/* translators: %d: Number of stories */
						_n( '%d story featured.', '%d stories featured.', count( $story_ids ), 'fictopolis' ),
						count( $story_ids )
					),
					'success'
				);
				break;

			case 'apply_genre':
				$genre_id = isset( $_REQUEST['bulk_genre'] ) ? absint( $_REQUEST['bulk_genre'] ) : 0;
				if ( $genre_id ) {
					foreach ( $story_ids as $story_id ) {
						wp_set_post_terms( $story_id, array( $genre_id ), 'fictopolis_genre', true );
						if ( class_exists( 'Fictop_Translations' ) && Fictop_Translations::is_enabled() ) {
							Fictop_Translations::sync_story_classification( $story_id );
						}
						if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
							Fictop_Search_Index::update_index( $story_id );
						}
						if ( class_exists( 'Fictop_Cache' ) && method_exists( 'Fictop_Cache', 'invalidate_story' ) ) {
							Fictop_Cache::invalidate_story( $story_id );
						}
					}
					$this->add_notice(
						sprintf(
							/* translators: %d: Number of stories */
							_n( 'Genre applied to %d story.', 'Genre applied to %d stories.', count( $story_ids ), 'fictopolis' ),
							count( $story_ids )
						),
						'success'
					);
				} else {
					$this->add_notice( __( 'Please select a genre.', 'fictopolis' ), 'error' );
				}
				break;

			case 'change_status':
				$status_id = isset( $_REQUEST['bulk_status'] ) ? absint( $_REQUEST['bulk_status'] ) : 0;
				if ( $status_id ) {
					foreach ( $story_ids as $story_id ) {
						wp_set_post_terms( $story_id, array( $status_id ), 'fictopolis_status', false );
						if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
							Fictop_Search_Index::update_index( $story_id );
						}
						if ( class_exists( 'Fictop_Cache' ) && method_exists( 'Fictop_Cache', 'invalidate_story' ) ) {
							Fictop_Cache::invalidate_story( $story_id );
						}
					}
					$this->add_notice(
						sprintf(
							/* translators: %d: Number of stories */
							_n( 'Status changed for %d story.', 'Status changed for %d stories.', count( $story_ids ), 'fictopolis' ),
							count( $story_ids )
						),
						'success'
					);
				} else {
					$this->add_notice( __( 'Please select a status.', 'fictopolis' ), 'error' );
				}
				break;
		}

		// No redirect is needed as the page will reload and show the notices.
	}

	/**
	 * Delete a story and all its chapters
	 *
	 * @since 1.0.0
	 * @param int $story_id Story ID
	 * @return void
	 */
	private function delete_story( $story_id ) {
		global $wpdb;

		$story_id = absint( $story_id );
		Fictop_Moderation_Log::log_content_deleted( $story_id );

		// Get all chapters
		$chapters = get_posts(
			array(
				'post_type'      => 'fictopolis_chapter',
				'post_parent'    => $story_id,
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
			)
		);

		// Delete all chapters (and their interactions)
		foreach ( $chapters as $chapter_id ) {
			// Delete all interactions for this chapter (likes, dislikes, ratings, views, reads, follows)
			$wpdb->delete(
				$wpdb->prefix . 'fictop_interactions',
				array( 'chapter_id' => $chapter_id ),
				array( '%d' )
			);

			// Delete chapter post
			wp_delete_post( $chapter_id, true );
		}

		// Delete follow interactions for this story
		$wpdb->delete(
			$wpdb->prefix . 'fictop_interactions',
			array(
				'chapter_id'       => $story_id,
				'interaction_type' => 'follow',
			),
			array( '%d', '%s' )
		);

		// Delete story post
		wp_delete_post( $story_id, true );

		// Clear caches
		delete_transient( 'fictop_story_views_' . $story_id );
		delete_transient( 'fictop_story_rating_' . $story_id );
		delete_transient( 'fictop_story_rating_count_' . $story_id );
	}

	/**
	 * Add admin notice
	 *
	 * @since 1.0.0
	 * @param string $message Notice message
	 * @param string $type    Notice type (success, error, warning, info)
	 * @return void
	 */
	private function add_notice( $message, $type = 'info' ) {
		$notices = get_transient( 'fictop_stories_notices' );
		if ( ! is_array( $notices ) ) {
			$notices = array();
		}

		$notices[] = array(
			'message' => $message,
			'type'    => $type,
		);

		set_transient( 'fictop_stories_notices', $notices, 60 );
	}

	/**
	 * Display admin notices
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function display_notices() {
		$notices = get_transient( 'fictop_stories_notices' );

		if ( ! is_array( $notices ) ) {
			return;
		}

		foreach ( $notices as $notice ) {
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				esc_attr( $notice['type'] ),
				esc_html( $notice['message'] )
			);
		}

		delete_transient( 'fictop_stories_notices' );
	}
}
