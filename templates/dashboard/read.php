<?php
/**
 * Dashboard: what the member is reading
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_unfinished     = Fictop_Member_Stats::get_unfinished( $fictop_user_id, 6 );
$fictop_reading_totals = Fictop_Member_Stats::get_reading_totals( $fictop_user_id );
$fictop_shown_chapters = array_slice( $fictop_new_chapters, 0, 10 );
fictop_preload_story_card_index_data( array_merge( wp_list_pluck( $fictop_unfinished, 'story_id' ), array_map( 'wp_get_post_parent_id', $fictop_shown_chapters ) ) );
?>
<section aria-labelledby="continue-heading">
	<h2 id="continue-heading"><?php esc_html_e( 'Continue reading', 'fictopolis' ); ?></h2>
	<?php if ( $fictop_unfinished ) : ?>
		<div class="fictop-dashboard-continue">
			<?php
			foreach ( $fictop_unfinished as $fictop_next ) {
				echo Fictop_Home::get_continue_html( $fictop_next ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
			}
			?>
		</div>
	<?php else : ?>
		<div class="fictop-empty-state">
			<p><?php esc_html_e( 'The stories that you start show here, at the chapter where you stopped.', 'fictopolis' ); ?></p>
			<a href="<?php echo esc_url( fictop_get_story_archive_url() ); ?>" class="fictop-button"><?php esc_html_e( 'Find stories', 'fictopolis' ); ?></a>
		</div>
	<?php endif; ?>
</section>

<section aria-labelledby="new-chapters-heading">
	<h2 id="new-chapters-heading"><?php esc_html_e( 'New chapters', 'fictopolis' ); ?></h2>
	<?php if ( $fictop_shown_chapters ) : ?>
		<ul class="fictop-rows">
			<?php foreach ( $fictop_shown_chapters as $fictop_chapter_id ) : ?>
				<?php $fictop_story_id = wp_get_post_parent_id( $fictop_chapter_id ); ?>
				<li class="fictop-row">
					<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_story_cover_html( $fictop_story_id, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
					<div class="fictop-row-text">
						<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>"><?php echo esc_html( get_the_title( $fictop_story_id ) ); ?></a>
						<p>
							<?php
							echo esc_html(
								implode(
									' · ',
									array(
										fictop_get_chapter_notification_label( get_post( $fictop_chapter_id ) ),
										get_the_author_meta( 'display_name', get_post_field( 'post_author', $fictop_story_id ) ),
										/* translators: %s: time, such as "2 days" */
										sprintf( __( '%s ago', 'fictopolis' ), human_time_diff( get_post_timestamp( $fictop_chapter_id ) ) ),
									)
								)
							);
							?>
						</p>
					</div>
					<a href="<?php echo esc_url( get_permalink( $fictop_chapter_id ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Read', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $fictop_story_id ) ); ?></span></a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'When a story or an author that you follow has a new chapter, it shows here.', 'fictopolis' ); ?></p>
	<?php endif; ?>
</section>

<?php if ( $fictop_reading_totals['chapters'] ) : ?>
	<section aria-labelledby="readings-heading">
		<h2 id="readings-heading"><?php esc_html_e( 'My readings', 'fictopolis' ); ?></h2>
		<dl class="fictop-dashboard-numbers">
			<div><dt><?php esc_html_e( 'chapters read', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_reading_totals['chapters'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'stories read to the end', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_reading_totals['stories'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'words read', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_reading_totals['words'] ) ); ?></dd></div>
		</dl>
	</section>
<?php endif; ?>

<?php if ( Fictop_Collections::is_enabled() ) : ?>
	<section id="my-collections" aria-labelledby="collections-heading">
		<h2 id="collections-heading"><?php esc_html_e( 'My collections', 'fictopolis' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Lists of stories you like, by any author.', 'fictopolis' ); ?></p>
		<ul class="fictop-rows">
			<?php foreach ( Fictop_Collections::get_user_collections( $fictop_user_id ) as $fictop_collection ) : ?>
				<?php $fictop_story_ids = Fictop_Collections::get_visible_story_ids( $fictop_collection->ID ); ?>
				<li class="fictop-row">
					<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_list_cover_html( $fictop_collection->ID, $fictop_story_ids, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
					<div class="fictop-row-text">
						<a href="<?php echo esc_url( get_permalink( $fictop_collection ) ); ?>"><?php echo esc_html( $fictop_collection->post_title ); ?></a>
						<p>
							<?php
							/* translators: %s: number of stories */
							echo esc_html( sprintf( _n( '%s story', '%s stories', count( $fictop_story_ids ), 'fictopolis' ), number_format_i18n( count( $fictop_story_ids ) ) ) . ' · ' . ( 'private' === $fictop_collection->post_status ? __( 'only you see it', 'fictopolis' ) : __( 'everyone can see it', 'fictopolis' ) ) );
							?>
						</p>
					</div>
					<?php if ( ! $fictop_is_banned_user ) : ?>
						<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'collection', $fictop_collection->ID ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Edit', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_collection->post_title ); ?></span></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( Fictop_Collections::can_create( $fictop_user_id ) ) : ?>
			<details class="fictop-dashboard-new">
				<summary><?php esc_html_e( 'Create a collection', 'fictopolis' ); ?></summary>
				<form method="post" class="fictop-form-field fictop-inline-form">
					<?php
					Fictop_Collections::render_form_fields();
					Fictop_Collections::render_create_fields();
					Fictop_Collections::render_form_button( 'create', __( 'Create Collection', 'fictopolis' ), 'dashicons-plus-alt' );
					?>
				</form>
			</details>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php require __DIR__ . '/follows.php'; ?>
