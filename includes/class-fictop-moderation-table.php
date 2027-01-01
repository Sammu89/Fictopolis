<?php
/**
 * The list of reports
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

		$status       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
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
		$rows   = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM ( SELECT DISTINCT status, reported_item_type, reported_item_id FROM {$wpdb->prefix}fictop_reports ) AS contents GROUP BY status" );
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
		$type = isset( $_GET['report_type'] ) ? sanitize_key( wp_unslash( $_GET['report_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		if ( isset( self::get_types()[ $type ] ) ) {
			$where[] = $wpdb->prepare( 'r.reported_item_type = %s', $type );
		}
		$reason = isset( $_GET['report_reason'] ) ? sanitize_key( wp_unslash( $_GET['report_reason'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		if ( isset( fictop_get_report_reason_labels()[ $reason ] ) ) {
			$having = $wpdb->prepare( 'HAVING SUM( r.reason = %s ) > 0', $reason );
		}
		$search = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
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

		$order   = isset( $_GET['order'] ) && 'asc' === sanitize_key( $_GET['order'] ) ? 'ASC' : 'DESC'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
		$orderby = isset( $_GET['orderby'] ) && 'content' === sanitize_key( $_GET['orderby'] ) ? 'MAX( COALESCE( p.post_title, c.comment_content ) )' : 'MAX( r.created_at )'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.

		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM ( SELECT 1 {$from} ) contents" ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The values went through prepare() above, and the order is one of two fixed texts.
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
			)
		);

		$sql  = "SELECT r.reported_item_type AS type, r.reported_item_id AS id, r.status, COUNT(*) AS total, MAX( r.created_at ) AS last_at
			{$from}
			ORDER BY {$orderby} {$order}, MAX( r.id ) {$order} ";
		$sql .= $wpdb->prepare( 'LIMIT %d OFFSET %d', self::PER_PAGE, ( $this->get_pagenum() - 1 ) * self::PER_PAGE );

		$this->items = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- The values went through prepare() above, and the order is one of two fixed texts.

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
		$button  = static function ( $attribute, $name, $css_class = '' ) {
			return sprintf( '<button type="button" class="button-link %1$s" %2$s>%3$s</button>', $css_class, $attribute, esc_html( $name ) );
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
			$current = isset( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only filters and sorts the list.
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
		set_transient(
			'fictop_moderation_notice',
			array(
				'type'    => $type,
				'message' => $message,
			),
			30
		);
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
			$type    = isset( $notice['type'] ) ? $notice['type'] : 'info';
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
