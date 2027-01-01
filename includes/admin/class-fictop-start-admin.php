<?php
/**
 * First screen of the plugin: numbers of the site, what waits for an answer, and closing the site
 *
 * @package Fictopolis
 * @since 1.0.58
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Start_Admin {

	/**
	 * Show the screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'moderate_fictopolis' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		Fictop_Settings::display_admin_notices();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p><?php esc_html_e( 'What happens on your site and what needs your attention.', 'fictopolis' ); ?></p>
			<?php
			if ( current_user_can( 'manage_fictopolis_settings' ) ) {
				Fictop_Health::render();
			}
			self::render_numbers();
			if ( ! Fictop_Individual_Mode::is_active() ) {
				self::render_pending();
			}
			self::render_own_pages();
			if ( current_user_can( 'manage_fictopolis_settings' ) ) {
				self::render_maintenance();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Show the numbers of the site.
	 *
	 * @return void
	 */
	private static function render_numbers() {
		$stats   = Fictop_Settings::get_statistics();
		$numbers = array(
			__( 'Stories', 'fictopolis' )  => $stats['total_stories'],
			__( 'Chapters', 'fictopolis' ) => $stats['total_chapters'],
		);
		if ( ! Fictop_Individual_Mode::is_active() ) {
			$numbers[ __( 'Authors', 'fictopolis' ) ] = $stats['total_authors'];
			$numbers[ __( 'Members', 'fictopolis' ) ] = $stats['total_members'];
		}
		?>
		<dl class="fictop-numbers">
			<?php foreach ( $numbers as $label => $number ) : ?>
				<div class="fictop-panel">
					<dt><?php echo esc_html( $label ); ?></dt>
					<dd><?php echo esc_html( number_format_i18n( (int) $number ) ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
		<?php
	}

	/**
	 * Show the reports and the messages that wait for a moderator.
	 *
	 * @return void
	 */
	private static function render_pending() {
		$counts = Fictop_Admin::get_pending_moderation_counts();
		$rows   = array(
			array(
				'count' => $counts['reports'],
				/* translators: %s: number of reports */
				'label' => _n( '%s report to see', '%s reports to see', $counts['reports'], 'fictopolis' ),
				'text'  => __( 'Readers say that this content may break the rules.', 'fictopolis' ),
				'link'  => __( 'See reports', 'fictopolis' ),
				'tab'   => 'queue',
			),
			array(
				'count' => $counts['comments'],
				/* translators: %s: number of comments */
				'label' => _n( '%s comment to approve', '%s comments to approve', $counts['comments'], 'fictopolis' ),
				'text'  => __( 'WordPress held it, and readers do not see it yet.', 'fictopolis' ),
				'link'  => __( 'See comments', 'fictopolis' ),
				'tab'   => 'comments',
			),
			array(
				'count' => $counts['messages'],
				/* translators: %s: number of messages */
				'label' => _n( '%s message from an author', '%s messages from authors', $counts['messages'], 'fictopolis' ),
				'text'  => __( 'An author wrote about something that was blocked.', 'fictopolis' ),
				'link'  => __( 'Read messages', 'fictopolis' ),
				'tab'   => 'messages',
			),
		);
		?>
		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'Needs your attention', 'fictopolis' ); ?></h2>
				<?php if ( ! $counts['total'] ) : ?>
					<p><?php esc_html_e( 'There are no reports, comments or messages to answer.', 'fictopolis' ); ?></p>
				<?php endif; ?>
			</div>
			<?php
			foreach ( array_filter(
				$rows,
				static function ( $row ) {
					return $row['count'] > 0; }
			) as $row ) :
				?>
				<div class="fictop-option">
					<div class="fictop-option-text">
						<strong><?php echo esc_html( sprintf( $row['label'], number_format_i18n( $row['count'] ) ) ); ?></strong>
						<p><?php echo esc_html( $row['text'] ); ?></p>
					</div>
					<div class="fictop-option-control">
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-moderation&tab=' . $row['tab'] ) ); ?>"><?php echo esc_html( $row['link'] ); ?></a>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Show the pages of the site where the person writes.
	 *
	 * @return void
	 */
	private static function render_own_pages() {
		$links = array_filter(
			array(
				__( 'My Dashboard', 'fictopolis' )  => fictop_get_dashboard_url(),
				__( 'My Profile', 'fictopolis' )    => fictop_get_user_profile_url( get_current_user_id() ),
				__( 'Write a story', 'fictopolis' ) => fictop_get_create_story_url(),
			)
		);
		?>
		<div class="fictop-panel">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'Do you write here too?', 'fictopolis' ); ?></h2>
				<p><?php esc_html_e( 'Your pages are on the site, like those of any author.', 'fictopolis' ); ?></p>
			</div>
			<div class="fictop-option fictop-option--buttons">
				<?php foreach ( $links as $label => $url ) : ?>
					<a class="button" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the button that closes and opens the site.
	 *
	 * @return void
	 */
	private static function render_maintenance() {
		$is_closed = (bool) Fictop_Settings::get_setting( 'maintenance_mode', false );
		?>
		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php echo $is_closed ? esc_html__( 'The site is closed for works', 'fictopolis' ) : esc_html__( 'Close the site for works', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'Visitors see a notice that the site will be back soon. Only administrators can still enter.', 'fictopolis' ); ?></p>
				</div>
				<form class="fictop-option-control" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php Fictop_Options_Admin::render_form_fields( 'home' ); ?>
					<input type="hidden" name="fictop_settings[maintenance_mode]" value="<?php echo $is_closed ? '0' : '1'; ?>">
					<button type="submit" class="button<?php echo $is_closed ? ' button-primary' : ''; ?>"><?php echo $is_closed ? esc_html__( 'Open the site', 'fictopolis' ) : esc_html__( 'Close the site', 'fictopolis' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}
}
