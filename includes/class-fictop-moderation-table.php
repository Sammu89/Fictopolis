<?php
/**
 * The list of reports, and the AJAX handlers of moderation
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load WP_List_Table if not already loaded
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * The reports, with one row for each story, chapter, collection or comment.
 *
 * @since 1.0.0
 */
class Fictop_Moderation_Table extends WP_List_Table {

	const PER_PAGE = 20;

	/** Reports to show of each content. The others are only counted. */
	const REPORTS_SHOWN = 20;

	/**
	 * Status on the screen: pending, blocked, dismissed or all.
	 *
	 * @var string
	 */
	private $status;

	/**
	 * Reports of the contents of this page, by the key of the row.
	 *
	 * @var array<string,array<int,array>>
	 */
	private $reports = array();

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'report',
				'plural'   => 'reports',
				'ajax'     => false,
			)
		);

		$status       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$this->status = isset( self::get_statuses()[ $status ] ) ? $status : 'pending';
	}

	/**
	 * Get the status of the reports on the screen.
	 *
	 * @since 1.0.78
	 * @return string
	 */
	public function get_status() {
		return $this->status;
	}

	/**
	 * Get the statuses that the screen can show, with their names.
	 *
	 * @since 1.0.78
	 * @return array<string,string>
	 */
	private static function get_statuses() {
		return array(
			'pending'   => _x( 'To review', 'reports', 'fictopolis' ),
			'blocked'   => _x( 'Blocked', 'reports', 'fictopolis' ),
			'dismissed' => _x( 'Ignored', 'reports', 'fictopolis' ),
			'all'       => _x( 'All', 'reports', 'fictopolis' ),
		);
	}

	/**
	 * Get the types of content that can be reported.
	 *
	 * @since 1.0.78
	 * @return array<string,string>
	 */
	private static function get_types() {
		return array(
			'fictopolis_story'            => __( 'Stories', 'fictopolis' ),
			'fictopolis_chapter'          => __( 'Chapters', 'fictopolis' ),
			Fictop_Collections::POST_TYPE => __( 'Collections', 'fictopolis' ),
			'comment'                     => __( 'Comments', 'fictopolis' ),
		);
	}

	/**
	 * Count the contents with reports, in each status.
	 *
	 * @since 1.0.78
	 * @return array{pending:int,blocked:int,dismissed:int,all:int}
	 */
	public static function count_contents() {
		global $wpdb;

		$counts = array_fill_keys( array( 'pending', 'blocked', 'dismissed', 'all' ), 0 );
		$rows   = $wpdb->get_results( "SELECT status, COUNT( DISTINCT reported_item_type, reported_item_id ) AS total FROM {$wpdb->prefix}fictop_reports GROUP BY status" );
		foreach ( $rows as $row ) {
			$counts[ $row->status ] = (int) $row->total;
			$counts['all']         += (int) $row->total;
		}

		return $counts;
	}

	public function get_columns() {
		return array(
			'cb'       => '<input type="checkbox" />',
			'content'  => __( 'What was reported', 'fictopolis' ),
			'reason'   => __( 'Reason', 'fictopolis' ),
			'reporter' => __( 'Who reported it', 'fictopolis' ),
			'last'     => _x( 'Last', 'date of the last report', 'fictopolis' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'content' => array( 'content', false ),
			'last'    => array( 'last', true ),
		);
	}

	protected function get_default_primary_column_name() {
		return 'content';
	}

	protected function get_table_classes() {
		// Each content has a second row, for its reports, so the stripes come from single_row().
		return array( 'widefat', 'fixed', 'fictop-reports' );
	}

	protected function get_views() {
		$views  = array();
		$counts = self::count_contents();
		foreach ( self::get_statuses() as $status => $label ) {
			$views[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( admin_url( 'admin.php?page=fictopolis-moderation&status=' . $status ) ),
				$status === $this->status ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $counts[ $status ] ) )
			);
		}

		return $views;
	}

	/**
	 * Get the actions, with their names.
	 *
	 * @since 1.0.78
	 * @return array<string,string>
	 */
	private static function get_action_names() {
		return array(
			'block'   => __( 'Block', 'fictopolis' ),
			'dismiss' => __( 'Ignore', 'fictopolis' ),
			'delete'  => __( 'Delete reports', 'fictopolis' ),
		);
	}

	protected function get_bulk_actions() {
		$actions = self::get_action_names();

		return 'pending' === $this->status ? $actions : array( 'delete' => $actions['delete'] );
	}

	public function no_items() {
		esc_html_e( 'No reports found.', 'fictopolis' );
	}

	public function prepare_items() {
		global $wpdb;

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'content' );

		$where  = array( '1=1' );
		$having = '';
		if ( 'all' !== $this->status ) {
			$where[] = $wpdb->prepare( 'r.status = %s', $this->status );
		}
		$type = isset( $_GET['report_type'] ) ? sanitize_key( wp_unslash( $_GET['report_type'] ) ) : '';
		if ( isset( self::get_types()[ $type ] ) ) {
			$where[] = $wpdb->prepare( 'r.reported_item_type = %s', $type );
		}
		$reason = isset( $_GET['report_reason'] ) ? sanitize_key( wp_unslash( $_GET['report_reason'] ) ) : '';
		if ( isset( fictop_get_report_reason_labels()[ $reason ] ) ) {
			$having = $wpdb->prepare( 'HAVING SUM( r.reason = %s ) > 0', $reason );
		}
		$search = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : '';
		if ( '' !== $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = $wpdb->prepare( '( p.post_title LIKE %s OR c.comment_content LIKE %s OR c.comment_author LIKE %s OR u.display_name LIKE %s )', $like, $like, $like, $like );
		}

		$from = "FROM {$wpdb->prefix}fictop_reports r
			LEFT JOIN {$wpdb->posts} p ON r.reported_item_type <> 'comment' AND p.ID = r.reported_item_id
			LEFT JOIN {$wpdb->comments} c ON r.reported_item_type = 'comment' AND c.comment_ID = r.reported_item_id
			LEFT JOIN {$wpdb->users} u ON u.ID = COALESCE( p.post_author, c.user_id )
			WHERE " . implode( ' AND ', $where ) . "
			GROUP BY r.reported_item_type, r.reported_item_id, r.status {$having}";

		$order   = isset( $_GET['order'] ) && 'asc' === sanitize_key( $_GET['order'] ) ? 'ASC' : 'DESC';
		$orderby = isset( $_GET['orderby'] ) && 'content' === sanitize_key( $_GET['orderby'] ) ? 'MAX( COALESCE( p.post_title, c.comment_content ) )' : 'MAX( r.created_at )';

		// phpcs:disable WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The values went through prepare() above, and the order is one of two fixed texts.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM ( SELECT 1 {$from} ) contents" );
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
			)
		);

		$this->items = $wpdb->get_results(
			"SELECT r.reported_item_type AS type, r.reported_item_id AS id, r.status, COUNT(*) AS total, MAX( r.created_at ) AS last_at
			{$from}
			ORDER BY {$orderby} {$order}, MAX( r.id ) {$order}
			" . $wpdb->prepare( 'LIMIT %d OFFSET %d', self::PER_PAGE, ( $this->get_pagenum() - 1 ) * self::PER_PAGE ),
			ARRAY_A
		);
		// phpcs:enable

		foreach ( $this->items as $item ) {
			$this->reports[ self::get_key( $item ) ] = self::get_reports( $item['type'], $item['id'], $item['status'] );
		}
	}

	/**
	 * Get the reports of a content, the newest first.
	 *
	 * @since 1.0.78
	 * @param string $type   Type of the content, as in reported_item_type.
	 * @param int    $id     Content ID.
	 * @param string $status Status of the reports.
	 * @return array<int,array>
	 */
	public static function get_reports( $type, $id, $status ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}fictop_reports WHERE reported_item_id = %d AND reported_item_type = %s AND status = %s ORDER BY created_at DESC, id DESC",
				$id,
				$type,
				$status
			),
			ARRAY_A
		);
	}

	/**
	 * Get the key of a row, which the actions send back.
	 *
	 * @since 1.0.78
	 * @param array $item Row, with type, id and status.
	 * @return string
	 */
	private static function get_key( $item ) {
		return $item['type'] . ':' . $item['id'] . ':' . $item['status'];
	}

	/**
	 * Get what is known about a reported content.
	 *
	 * @since 1.0.78
	 * @param string $type Type of the content, as in reported_item_type.
	 * @param int    $id   Content ID.
	 * @return array{target_type:string,target_id:int,title:string,text:string,url:string,edit_url:string,author_id:int}
	 */
	public static function get_content( $type, $id ) {
		$names   = array(
			'fictopolis_story'            => array( 'story', __( 'Story', 'fictopolis' ) ),
			'fictopolis_chapter'          => array( 'chapter', __( 'Chapter', 'fictopolis' ) ),
			Fictop_Collections::POST_TYPE => array( 'collection', __( 'Collection', 'fictopolis' ) ),
			'comment'                     => array( 'comment', __( 'Comment', 'fictopolis' ) ),
		);
		$content = array(
			'target_type' => $names[ $type ][0],
			'target_id'   => (int) $id,
			'title'       => __( '(Deleted)', 'fictopolis' ),
			'text'        => $names[ $type ][1],
			'url'         => '',
			'edit_url'    => '',
			'author_id'   => 0,
		);

		if ( 'comment' === $type ) {
			$comment = get_comment( $id );
			if ( $comment ) {
				$content['title']     = '“' . wp_trim_words( $comment->comment_content, 12 ) . '”';
				$content['url']       = 'spam' === wp_get_comment_status( $comment ) ? '' : get_comment_link( $comment );
				$content['author_id'] = (int) $comment->user_id;
				$content['text']      = sprintf(
					/* translators: 1: name of who wrote the comment, 2: title of the chapter or story */
					__( 'Comment by %1$s, on “%2$s”', 'fictopolis' ),
					$comment->comment_author,
					get_the_title( $comment->comment_post_ID )
				);
			}
			return $content;
		}

		$post = get_post( $id );
		if ( ! $post ) {
			return $content;
		}

		$author               = get_the_author_meta( 'display_name', $post->post_author );
		$content['title']     = '' !== $post->post_title ? $post->post_title : __( '(No Title)', 'fictopolis' );
		$content['url']       = get_permalink( $post );
		$content['author_id'] = (int) $post->post_author;

		if ( 'fictopolis_chapter' === $type ) {
			/* translators: 1: title of the story, 2: name of the author */
			$content['text'] = sprintf( __( 'Chapter of “%1$s”, by %2$s', 'fictopolis' ), get_the_title( $post->post_parent ), $author );
		} elseif ( 'fictopolis_story' === $type ) {
			/* translators: %s: name of the author */
			$content['text'] = sprintf( __( 'Story by %s', 'fictopolis' ), $author );
		} else {
			/* translators: %s: name of the owner */
			$content['text']     = sprintf( __( 'Collection by %s', 'fictopolis' ), $author );
			$content['edit_url'] = Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $id );
		}

		return $content;
	}

	public function single_row( $item ) {
		static $row = 0;

		++$row;
		$key     = self::get_key( $item );
		$content = self::get_content( $item['type'], $item['id'] );
		$class   = $row % 2 ? 'fictop-report-row alternate' : 'fictop-report-row';

		$item['content'] = $content;
		printf( '<tr class="%1$s" data-key="%2$s" data-title="%3$s">', esc_attr( $class ), esc_attr( $key ), esc_attr( $content['title'] ) );
		$this->single_row_columns( $item );
		echo '</tr>';

		printf( '<tr class="fictop-report-more %s" hidden><td colspan="%d">', $row % 2 ? 'alternate' : '', count( $this->get_columns() ) );
		$this->render_reports( $item );
		if ( 'pending' === $item['status'] ) {
			$this->render_block_form( $item, 'fictop-report-' . $row );
			$this->render_message_form( $content, 'fictop-report-' . $row );
		}
		echo '</td></tr>';
	}

	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="reports[]" value="%1$s" aria-label="%2$s" />',
			esc_attr( self::get_key( $item ) ),
			/* translators: %s: title of the content */
			esc_attr( sprintf( __( 'Choose %s', 'fictopolis' ), $item['content']['title'] ) )
		);
	}

	protected function column_content( $item ) {
		$content = $item['content'];
		$title   = '<strong>' . esc_html( $content['title'] ) . '</strong>';
		if ( $content['url'] ) {
			$title = sprintf( '<a class="row-title" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', esc_url( $content['url'] ), esc_html( $content['title'] ) );
		}

		return $title . '<p class="fictop-report-about">' . esc_html( $content['text'] ) . '</p>';
	}

	protected function handle_row_actions( $item, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}

		$content = $item['content'];
		$names   = self::get_action_names();
		$button  = static function ( $attribute, $name, $class = '' ) {
			return sprintf( '<button type="button" class="button-link %1$s" %2$s>%3$s</button>', $class, $attribute, esc_html( $name ) );
		};
		$actions = array();

		if ( 'pending' === $item['status'] ) {
			if ( 'collection' === $content['target_type'] ) {
				// Only the title and the description belong to a collection, so moderators edit or delete it.
				if ( $content['edit_url'] ) {
					$actions['edit'] = sprintf( '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', esc_url( $content['edit_url'] ), esc_html__( 'Edit Collection', 'fictopolis' ) );
				}
			} elseif ( $content['url'] ) {
				$actions['block'] = $button( 'comment' === $content['target_type'] ? 'data-fictop-do="block"' : 'data-fictop-panel="block" aria-expanded="false"', $names['block'] );
			}
			$actions['dismiss'] = $button( 'data-fictop-do="dismiss"', $names['dismiss'] );
			if ( $content['author_id'] && get_current_user_id() !== $content['author_id'] ) {
				$actions['write'] = $button( 'data-fictop-panel="write" aria-expanded="false"', __( 'Write to the author', 'fictopolis' ) );
			}
		} else {
			$actions['done'] = esc_html( self::get_decision( $this->reports[ self::get_key( $item ) ][0] ) );
		}
		$actions['delete'] = $button( 'data-fictop-do="delete"', $names['delete'], 'button-link-delete' );

		return $this->row_actions( $actions, true );
	}

	/**
	 * Say who closed a report.
	 *
	 * @since 1.0.78
	 * @param array $report Report.
	 * @return string
	 */
	private static function get_decision( $report ) {
		$moderator = get_userdata( (int) $report['moderator_id'] );
		$name      = $moderator ? $moderator->display_name : __( 'Unknown moderator', 'fictopolis' );

		return 'blocked' === $report['status']
			/* translators: %s: moderator name */
			? sprintf( __( 'Blocked by %s', 'fictopolis' ), $name )
			/* translators: %s: moderator name */
			: sprintf( __( 'Ignored by %s', 'fictopolis' ), $name );
	}

	protected function column_reason( $item ) {
		$reasons = array();
		foreach ( $this->reports[ self::get_key( $item ) ] as $report ) {
			$reasons[ $report['reason'] ] = fictop_get_block_reason_label( $report['reason'] );
		}

		return sprintf(
			'%1$s<br><button type="button" class="button-link" data-fictop-panel="reports" aria-expanded="false">%2$s</button>',
			esc_html( implode( ', ', $reasons ) ),
			/* translators: %s: number of reports */
			esc_html( sprintf( _n( 'Read %s report', 'Read %s reports', $item['total'], 'fictopolis' ), number_format_i18n( $item['total'] ) ) )
		);
	}

	protected function column_reporter( $item ) {
		$names    = array();
		$visitors = 0;
		foreach ( $this->reports[ self::get_key( $item ) ] as $report ) {
			if ( $report['reporter_id'] ) {
				$names[ $report['reporter_id'] ] = self::get_reporter_name( $report );
			} else {
				++$visitors;
			}
		}

		$people = array_slice( $names, 0, 2 );
		if ( count( $names ) > 2 ) {
			/* translators: %s: number of people */
			$people[] = sprintf( __( '%s more', 'fictopolis' ), number_format_i18n( count( $names ) - 2 ) );
		}
		if ( $visitors ) {
			/* translators: %s: number of visitors without an account */
			$people[] = sprintf( _n( '%s visitor', '%s visitors', $visitors, 'fictopolis' ), number_format_i18n( $visitors ) );
		}

		return esc_html( wp_sprintf( '%l', $people ) );
	}

	/**
	 * Get the name of who sent a report.
	 *
	 * @since 1.0.78
	 * @param array $report Report.
	 * @return string
	 */
	private static function get_reporter_name( $report ) {
		if ( ! $report['reporter_id'] ) {
			return __( 'Visitor', 'fictopolis' );
		}
		$user = get_userdata( (int) $report['reporter_id'] );

		return $user ? $user->display_name : __( '[Deleted User]', 'fictopolis' );
	}

	protected function column_last( $item ) {
		return self::get_time( $item['last_at'] );
	}

	/**
	 * Say how long ago something happened.
	 *
	 * @since 1.0.78
	 * @param string $date Date in the time of the site.
	 * @return string HTML.
	 */
	private static function get_time( $date ) {
		return sprintf(
			'<span title="%1$s">%2$s</span>',
			esc_attr( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date ) ),
			/* translators: %s: time difference, such as "2 hours" */
			esc_html( sprintf( __( '%s ago', 'fictopolis' ), human_time_diff( strtotime( $date ), strtotime( current_time( 'mysql' ) ) ) ) )
		);
	}

	/**
	 * Render the reports of a content.
	 *
	 * @since 1.0.78
	 * @param array $item Row.
	 * @return void
	 */
	private function render_reports( $item ) {
		$reports = $this->reports[ self::get_key( $item ) ];
		?>
		<div class="fictop-report-panel" data-panel="reports" hidden>
			<?php if ( 'comment' === $item['type'] && get_comment( $item['id'] ) ) : ?>
				<p><strong><?php esc_html_e( 'The comment:', 'fictopolis' ); ?></strong><br><?php echo nl2br( esc_html( get_comment( $item['id'] )->comment_content ) ); ?></p>
			<?php endif; ?>
			<?php foreach ( array_slice( $reports, 0, self::REPORTS_SHOWN ) as $report ) : ?>
				<p>
					<strong><?php echo esc_html( fictop_get_block_reason_label( $report['reason'] ) ); ?></strong>
					· <?php echo esc_html( self::get_reporter_name( $report ) ); ?>
					· <?php echo self::get_time( $report['created_at'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
					<?php $this->render_reporter_button( $report ); ?>
					<br>
					<?php echo '' !== trim( (string) $report['details'] ) ? nl2br( esc_html( $report['details'] ) ) : '<em>' . esc_html__( 'Wrote nothing.', 'fictopolis' ) . '</em>'; ?>
				</p>
			<?php endforeach; ?>
			<?php if ( count( $reports ) > self::REPORTS_SHOWN ) : ?>
				<p>
					<?php
					/* translators: %s: number of reports */
					echo esc_html( sprintf( __( 'And %s older reports.', 'fictopolis' ), number_format_i18n( count( $reports ) - self::REPORTS_SHOWN ) ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the button that stops accepting reports of a person.
	 *
	 * @since 1.0.78
	 * @param array $report Report.
	 * @return void
	 */
	private function render_reporter_button( $report ) {
		$user_id = (int) $report['reporter_id'];
		$ip      = (string) $report['reporter_ip'];
		if ( ! $user_id && '' === $ip ) {
			return;
		}

		if ( $user_id ? Fictop_Blacklist::is_reporter_blacklisted( $user_id ) : Fictop_Blacklist::is_reporter_blacklisted_by_ip( $ip ) ) {
			echo '· ' . esc_html__( 'Can no longer send reports', 'fictopolis' );
			return;
		}

		printf(
			'· <button type="button" class="button-link fictop-blacklist-reporter" data-user-id="%1$d" data-ip="%2$s">%3$s</button>',
			absint( $user_id ),
			esc_attr( $user_id ? '' : $ip ),
			/* translators: %s: name of who sent a report */
			esc_html( sprintf( __( 'Stop accepting reports from %s', 'fictopolis' ), $user_id ? self::get_reporter_name( $report ) : __( 'this visitor', 'fictopolis' ) ) )
		);
	}

	/**
	 * Render the form that blocks a story or a chapter.
	 *
	 * @since 1.0.78
	 * @param array  $item Row.
	 * @param string $id   Start of the IDs of the fields.
	 * @return void
	 */
	private function render_block_form( $item, $id ) {
		if ( ! in_array( $item['content']['target_type'], array( 'story', 'chapter' ), true ) ) {
			return;
		}
		$reason = self::get_main_reason( $this->reports[ self::get_key( $item ) ] );
		?>
		<div class="fictop-report-panel" data-panel="block" hidden>
			<p><?php esc_html_e( 'Readers stop seeing it. The author gets the reason, can correct it and ask for it to come back.', 'fictopolis' ); ?></p>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-reason"><?php esc_html_e( 'Reason', 'fictopolis' ); ?></label>
				<select id="<?php echo esc_attr( $id ); ?>-reason" data-name="block_reason">
					<?php foreach ( fictop_get_block_reason_labels() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $reason, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-author"><?php esc_html_e( 'Message to the author (optional)', 'fictopolis' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-author" data-name="author_message" rows="3"></textarea>
			</p>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-note"><?php esc_html_e( 'Note that only moderators see (optional)', 'fictopolis' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-note" data-name="internal_note" rows="2"></textarea>
			</p>
			<p>
				<button type="button" class="button button-primary" data-fictop-do="block"><?php esc_html_e( 'Block', 'fictopolis' ); ?></button>
				<button type="button" class="button" data-fictop-close><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Render the form that writes to the author.
	 *
	 * @since 1.0.78
	 * @param array  $content Content, from get_content().
	 * @param string $id      Start of the ID of the field.
	 * @return void
	 */
	private function render_message_form( $content, $id ) {
		if ( ! $content['author_id'] || get_current_user_id() === $content['author_id'] ) {
			return;
		}
		/* translators: %s: title of the content */
		$start = sprintf( __( 'About “%s”:', 'fictopolis' ), trim( $content['title'], '“”' ) ) . ' ';
		?>
		<div class="fictop-report-panel" data-panel="write" data-author="<?php echo absint( $content['author_id'] ); ?>" hidden>
			<p><?php esc_html_e( 'Nothing changes on the site, and the report stays open. The answer arrives in Author Messages. The author never knows who sent the report.', 'fictopolis' ); ?></p>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>-message"><?php esc_html_e( 'Message', 'fictopolis' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>-message" data-name="message" rows="4" maxlength="1000"><?php echo esc_textarea( $start ); ?></textarea>
			</p>
			<p>
				<button type="button" class="button button-primary" data-fictop-send><?php esc_html_e( 'Send', 'fictopolis' ); ?></button>
				<button type="button" class="button" data-fictop-close><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
			</p>
		</div>
		<?php
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$filters = array(
			'report_type'   => array( __( 'All types', 'fictopolis' ), self::get_types() ),
			'report_reason' => array( __( 'All reasons', 'fictopolis' ), fictop_get_report_reason_labels() ),
		);
		echo '<div class="alignleft actions">';
		foreach ( $filters as $name => list( $all, $options ) ) {
			$current = isset( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : '';
			printf( '<select name="%1$s" aria-label="%2$s"><option value="">%2$s</option>', esc_attr( $name ), esc_attr( $all ) );
			foreach ( $options as $value => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
			}
			echo '</select>';
		}
		submit_button( __( 'Filter', 'fictopolis' ), '', '', false );
		echo '</div>';
	}

	/**
	 * Get the reason that most reports give.
	 *
	 * @since 1.0.78
	 * @param array<int,array> $reports Reports.
	 * @return string Key of fictop_get_block_reason_labels().
	 */
	public static function get_main_reason( $reports ) {
		$reasons = array_count_values( wp_list_pluck( $reports, 'reason' ) );
		arsort( $reasons );

		return fictop_normalize_block_reason_code( (string) key( $reasons ) );
	}

	/**
	 * Add admin notice
	 *
	 * Stores notice in transient for display after redirect.
	 *
	 * @since 1.0.0
	 * @param string $type Notice type: 'success', 'error', 'warning', 'info'.
	 * @param string $message Notice message.
	 * @return void
	 */
	public static function add_admin_notice( $type, $message ) {
		set_transient( 'fictop_moderation_notice', array(
			'type'    => $type,
			'message' => $message,
		), 30 );
	}

	/**
	 * Display admin notices
	 *
	 * Shows notices stored in transients.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function display_notices() {
		$notice = get_transient( 'fictop_moderation_notice' );

		if ( $notice && is_array( $notice ) ) {
			$type = isset( $notice['type'] ) ? $notice['type'] : 'info';
			$message = isset( $notice['message'] ) ? $notice['message'] : '';

			if ( $message ) {
				printf(
					'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
					esc_attr( $type ),
					esc_html( $message )
				);
			}

			delete_transient( 'fictop_moderation_notice' );
		}
	}
}

class Fictop_Moderation_Ajax {

	public static function init() {
		add_action( 'wp_ajax_fictop_decide_reports', array( __CLASS__, 'ajax_decide_reports' ) );
		add_action( 'wp_ajax_fictop_blacklist_reporter', array( __CLASS__, 'ajax_blacklist_reporter' ) );
		add_action( 'wp_ajax_fictop_blacklist_message_sender', array( __CLASS__, 'ajax_blacklist_message_sender' ) );
		add_action( 'wp_ajax_fictop_remove_blacklist', array( __CLASS__, 'ajax_remove_blacklist' ) );
		add_action( 'wp_ajax_fictop_unblock_content', array( __CLASS__, 'ajax_unblock_content' ) );
	}

	private static function verify_request() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_moderation_action' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'fictopolis' ) ) );
		}
	}

	/**
	 * Say what happened, for the log.
	 *
	 * @param array  $reports        Reports of the same content.
	 * @param string $block_reason   Reason of the block.
	 * @param string $internal_note  Note for the moderators.
	 * @param string $author_message Message to the author.
	 * @return string
	 */
	private static function build_log_reason( $reports, $block_reason = '', $internal_note = '', $author_message = '' ) {
		$reasons = array_map( 'fictop_get_block_reason_label', array_unique( wp_list_pluck( $reports, 'reason' ) ) );
		/* translators: %s: report reason */
		$parts = array( sprintf( __( 'Report: %s.', 'fictopolis' ), implode( ', ', $reasons ) ) );
		if ( '' !== $block_reason ) {
			/* translators: %s: block reason */
			$parts[] = sprintf( __( 'Block: %s.', 'fictopolis' ), fictop_get_block_reason_label( $block_reason ) );
		}
		if ( '' !== $internal_note ) {
			/* translators: %s: note text */
			$parts[] = sprintf( __( 'Internal note: %s', 'fictopolis' ), $internal_note );
		}
		if ( '' !== $author_message ) {
			/* translators: %s: message text */
			$parts[] = sprintf( __( 'Author message: %s', 'fictopolis' ), $author_message );
		}
		return implode( ' ', $parts );
	}

	/**
	 * AJAX handler: block, close or delete all the reports of one or more contents.
	 *
	 * @since 1.0.78
	 * @return void
	 */
	public static function ajax_decide_reports() {
		self::verify_request();

		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$keys     = isset( $_POST['contents'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['contents'] ) ) : array();
		if ( ! in_array( $decision, array( 'block', 'dismiss', 'delete' ), true ) || ! $keys ) {
			wp_send_json_error( array( 'message' => __( 'Report not found.', 'fictopolis' ) ) );
		}

		$block = array(
			'reason'  => isset( $_POST['block_reason'] ) ? sanitize_key( wp_unslash( $_POST['block_reason'] ) ) : '',
			'note'    => isset( $_POST['internal_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['internal_note'] ) ) : '',
			'message' => isset( $_POST['author_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['author_message'] ) ) : '',
		);

		$done = 0;
		foreach ( $keys as $key ) {
			$done += (int) self::decide( $decision, $key, $block );
		}

		$texts = array(
			/* translators: %s: number of stories, chapters and comments */
			'block'   => _n( '%s item blocked.', '%s items blocked.', $done, 'fictopolis' ),
			/* translators: %s: number of stories, chapters, collections and comments */
			'dismiss' => _n( 'Reports of %s item ignored.', 'Reports of %s items ignored.', $done, 'fictopolis' ),
			/* translators: %s: number of stories, chapters, collections and comments */
			'delete'  => _n( 'Reports of %s item deleted.', 'Reports of %s items deleted.', $done, 'fictopolis' ),
		);
		$text   = $done ? sprintf( $texts[ $decision ], number_format_i18n( $done ) ) : '';
		$failed = count( $keys ) - $done;
		if ( $failed ) {
			/* translators: %s: number of stories, chapters, collections and comments */
			$text .= ' ' . sprintf( _n( '%s item did not change. Collections and deleted content cannot be blocked.', '%s items did not change. Collections and deleted content cannot be blocked.', $failed, 'fictopolis' ), number_format_i18n( $failed ) );
		}
		if ( ! $done ) {
			wp_send_json_error( array( 'message' => trim( $text ) ) );
		}

		Fictop_Moderation_Table::add_admin_notice( $failed ? 'warning' : 'success', $text );
		wp_send_json_success( array( 'message' => $text ) );
	}

	/**
	 * Do what the moderator decided about the reports of a content.
	 *
	 * @since 1.0.78
	 * @param string $decision block, dismiss or delete.
	 * @param string $key      Type, ID and status, from the row.
	 * @param array  $block    Reason, note and message of the block.
	 * @return bool Whether something changed.
	 */
	private static function decide( $decision, $key, $block ) {
		global $wpdb;

		$parts = explode( ':', $key );
		if ( 3 !== count( $parts ) ) {
			return false;
		}
		list( $type, $id, $status ) = $parts;

		$reports = Fictop_Moderation_Table::get_reports( $type, absint( $id ), $status );
		if ( ! $reports || ( 'delete' !== $decision && 'pending' !== $status ) ) {
			return false;
		}

		$content      = Fictop_Moderation_Table::get_content( $type, $id );
		$moderator_id = get_current_user_id();
		$notes        = self::build_log_reason( $reports );
		$where        = array(
			'reported_item_id'   => absint( $id ),
			'reported_item_type' => $type,
			'status'             => $status,
		);

		if ( 'delete' === $decision ) {
			$wpdb->delete( $wpdb->prefix . 'fictop_reports', $where );
			Fictop_Moderation_Log::insert( $moderator_id, 'report_deleted', $content['target_type'], $content['target_id'], $notes );
			return true;
		}

		if ( 'dismiss' === $decision ) {
			Fictop_Moderation_Log::insert( $moderator_id, 'report_dismissed', $content['target_type'], $content['target_id'], $notes );
		} else {
			$notes = self::block( $content, $reports, $block );
			if ( '' === $notes ) {
				return false;
			}
		}

		$wpdb->update(
			$wpdb->prefix . 'fictop_reports',
			array(
				'status'          => 'block' === $decision ? 'blocked' : 'dismissed',
				'moderator_id'    => $moderator_id,
				'moderator_notes' => $notes,
				'updated_at'      => current_time( 'mysql' ),
			),
			$where
		);

		return true;
	}

	/**
	 * Block a reported content.
	 *
	 * @since 1.0.78
	 * @param array $content Content, from Fictop_Moderation_Table::get_content().
	 * @param array $reports Reports of the content.
	 * @param array $block   Reason, note and message. Without a reason, the one of most reports.
	 * @return string Text for the log. Empty if it was not blocked.
	 */
	private static function block( $content, $reports, $block ) {
		$moderator_id = get_current_user_id();
		$target_type  = $content['target_type'];
		$target_id    = $content['target_id'];

		if ( 'comment' === $target_type ) {
			if ( ! wp_spam_comment( $target_id ) ) {
				return '';
			}
			update_comment_meta( $target_id, 'fictop_moderated_at', current_time( 'mysql' ) );
			update_comment_meta( $target_id, 'fictop_moderated_by', $moderator_id );
			update_comment_meta( $target_id, 'fictop_moderation_action', 'spam' );
			$notes = self::build_log_reason( $reports, '', $block['note'] );
			Fictop_Moderation_Log::insert( $moderator_id, 'comment_blocked', 'comment', $target_id, $notes );
			return $notes;
		}

		if ( ! in_array( $target_type, array( 'story', 'chapter' ), true ) || ! get_post( $target_id ) ) {
			return '';
		}

		$reason = fictop_normalize_block_reason_code( $block['reason'], Fictop_Moderation_Table::get_main_reason( $reports ) );
		$done   = 'story' === $target_type ? fictop_block_story( $target_id, $reason, $moderator_id, '' ) : fictop_block_chapter( $target_id, $reason, $moderator_id, '' );
		if ( ! $done ) {
			return '';
		}

		fictop_set_restriction_reply_message( $target_type, $target_id, $block['message'] );
		if ( '' !== $block['message'] && $content['author_id'] ) {
			Fictop_Notifications::create_notification(
				$content['author_id'],
				Fictop_Notifications::TYPE_MOD_CONTENT_BLOCKED,
				/* translators: 1: title of the story or chapter, 2: moderator message */
				sprintf( __( '"%1$s" was blocked. Moderator message: %2$s', 'fictopolis' ), $content['title'], $block['message'] ),
				array(),
				true
			);
		}

		$notes  = self::build_log_reason( $reports, $reason, $block['note'], $block['message'] );
		$action = 'story' === $target_type ? 'block_manual' : 'chapter_block_manual';
		if ( ! Fictop_Moderation_Log::update_latest_reason( $moderator_id, $action, $target_type, $target_id, $notes ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, $action, $target_type, $target_id, $notes );
		}

		return $notes;
	}

	public static function ajax_blacklist_reporter() {
		self::verify_request();

		$user_id      = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$ip_address   = isset( $_POST['ip'] ) ? sanitize_text_field( wp_unslash( $_POST['ip'] ) ) : '';
		$moderator_id = get_current_user_id();

		if ( ! $user_id && '' === trim( $ip_address ) ) {
			wp_send_json_error( array( 'message' => __( 'No reporter data was provided.', 'fictopolis' ) ) );
		}

		$result = Fictop_Blacklist::add( 'report', $user_id, $ip_address, $moderator_id, '' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$reason = $user_id
			? sprintf( /* translators: %d: user ID */ __( 'Reporter user ID: %d', 'fictopolis' ), $user_id )
			: sprintf( /* translators: %s: IP address */ __( 'Reporter IP: %s', 'fictopolis' ), $ip_address );
		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, 'reporter_blacklisted', 'user', $user_id, $reason );
		}

		$message = __( 'Reporter blacklisted successfully.', 'fictopolis' );
		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_blacklist_message_sender() {
		self::verify_request();

		$user_id      = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$moderator_id = get_current_user_id();

		if ( ! $user_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user.', 'fictopolis' ) ) );
		}

		$result = Fictop_Blacklist::add( 'message', $user_id, '', $moderator_id, '' );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert(
				$moderator_id,
				'message_sender_blacklisted',
				'user',
				$user_id,
				/* translators: %d: user ID */
				sprintf( __( 'Message sender user ID: %d', 'fictopolis' ), $user_id )
			);
		}

		$message = __( 'Author blacklisted successfully.', 'fictopolis' );
		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_remove_blacklist() {
		self::verify_request();

		$blacklist_id = isset( $_POST['blacklist_id'] ) ? absint( $_POST['blacklist_id'] ) : 0;
		$moderator_id = get_current_user_id();

		if ( ! $blacklist_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid blacklist entry.', 'fictopolis' ) ) );
		}

		$entry = Fictop_Blacklist::get_entry( $blacklist_id );
		if ( ! $entry ) {
			wp_send_json_error( array( 'message' => __( 'Blacklist entry not found.', 'fictopolis' ) ) );
		}

		if ( ! Fictop_Blacklist::remove( $blacklist_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to remove blacklist entry.', 'fictopolis' ) ) );
		}

		$entry_type = isset( $entry['blacklist_type'] ) ? sanitize_key( $entry['blacklist_type'] ) : '';
		$user_id    = isset( $entry['user_id'] ) ? absint( $entry['user_id'] ) : 0;
		$ip_address = isset( $entry['ip_address'] ) ? sanitize_text_field( $entry['ip_address'] ) : '';

		$log_action = 'report' === $entry_type ? 'reporter_unblacklisted' : 'message_sender_unblacklisted';
		$message    = 'report' === $entry_type
			? __( 'Reporter removed from blacklist.', 'fictopolis' )
			: __( 'Author removed from blacklist.', 'fictopolis' );
		$reason     = $user_id
			? sprintf( /* translators: %d: user ID */ __( 'User ID: %d', 'fictopolis' ), $user_id )
			: sprintf( /* translators: %s: IP address */ __( 'IP: %s', 'fictopolis' ), $ip_address );

		if ( class_exists( 'Fictop_Moderation_Log' ) ) {
			Fictop_Moderation_Log::insert( $moderator_id, $log_action, 'user', $user_id, $reason );
		}

		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}

	public static function ajax_unblock_content() {
		self::verify_request();

		$target_type  = isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : '';
		$target_id    = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
		$moderator_id = get_current_user_id();

		if ( ! $target_id || ! in_array( $target_type, array( 'story', 'chapter', 'comment' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid unblock target.', 'fictopolis' ) ) );
		}

		$message = '';
		if ( 'story' === $target_type ) {
			$post = get_post( $target_id );
			if ( ! $post || 'fictopolis_story' !== $post->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Story not found.', 'fictopolis' ) ) );
			}

			$result = function_exists( 'fictop_remove_post_block' )
				? fictop_remove_post_block(
					$target_id,
					array(
						'actor_id'       => $moderator_id,
						'restore_status' => false,
					)
				)
				: false;
			if ( ! $result ) {
				wp_send_json_error( array( 'message' => __( 'Failed to unblock story.', 'fictopolis' ) ) );
			}
			$message = __( 'Story unblocked successfully.', 'fictopolis' );
		} elseif ( 'chapter' === $target_type ) {
			$post = get_post( $target_id );
			if ( ! $post || 'fictopolis_chapter' !== $post->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Chapter not found.', 'fictopolis' ) ) );
			}

			$result = function_exists( 'fictop_remove_post_block' )
				? fictop_remove_post_block(
					$target_id,
					array(
						'actor_id'       => $moderator_id,
						'restore_status' => false,
					)
				)
				: false;
			if ( ! $result ) {
				wp_send_json_error( array( 'message' => __( 'Failed to unblock chapter.', 'fictopolis' ) ) );
			}
			$message = __( 'Chapter unblocked successfully.', 'fictopolis' );
		} else {
			$comment = get_comment( $target_id );
			// Other spam of the site is not a moderation block.
			if ( ! $comment || 'spam' !== get_comment_meta( $target_id, 'fictop_moderation_action', true ) ) {
				wp_send_json_error( array( 'message' => __( 'Comment not found.', 'fictopolis' ) ) );
			}

			wp_set_comment_status( $target_id, 'approve' );
			delete_comment_meta( $target_id, 'fictop_moderation_action' );
			Fictop_Moderation_Log::insert( $moderator_id, 'comment_unblocked', 'comment', $target_id );
			$message = __( 'Comment unblocked successfully.', 'fictopolis' );
		}

		Fictop_Moderation_Table::add_admin_notice( 'success', $message );
		wp_send_json_success( array( 'message' => $message ) );
	}
}

// Initialize AJAX handlers
Fictop_Moderation_Ajax::init();
