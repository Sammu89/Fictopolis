<?php
/**
 * Dashboard: the stories and series of the member
 *
 * @package Fictopolis
 * @since 1.0.81
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fictop_coauthored_ids = $fictop_coauthors_enabled ? array_map( 'absint', Fictop_Coauthors::get_user_coauthored_stories( $fictop_user_id, 'accepted' ) ) : array();
$fictop_paged          = max( 1, absint( get_query_var( 'paged' ) ) );
$fictop_per_page       = 10;

// The most read stories go first.
global $wpdb;
$fictop_included  = $fictop_coauthored_ids ? 'OR p.ID IN (' . implode( ',', $fictop_coauthored_ids ) . ')' : '';
$fictop_story_ids = array_map(
	'absint',
	$wpdb->get_col( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only whole numbers are joined to the query, all through absint().
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $included only has numbers.
			"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->prefix}fictop_story_search_index i ON i.story_id = p.ID WHERE p.post_type = 'fictopolis_story' AND p.post_status IN ( 'publish', 'draft', 'pending' ) AND ( p.post_author = %d {$fictop_included} ) ORDER BY COALESCE( i.view_count, 0 ) DESC, p.post_date DESC, p.ID DESC",
			$fictop_user_id
		)
	)
);

$fictop_followers_paged    = isset( $_GET['followers'] ) ? max( 1, absint( wp_unslash( $_GET['followers'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
$fictop_followers_per_page = 20;
$fictop_followers          = Fictop_Follows::get_followers( $fictop_user_id, $fictop_story_ids, $fictop_followers_per_page, ( $fictop_followers_paged - 1 ) * $fictop_followers_per_page );

$fictop_pages     = (int) ceil( count( $fictop_story_ids ) / $fictop_per_page );
$fictop_story_ids = array_slice( $fictop_story_ids, ( $fictop_paged - 1 ) * $fictop_per_page, $fictop_per_page );

$fictop_chapter_counts = array();
if ( $fictop_story_ids ) {
	_prime_post_caches( $fictop_story_ids );
	fictop_preload_story_card_index_data( $fictop_story_ids );
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only whole numbers are joined to the query, all through absint().
	$fictop_chapter_counts = $wpdb->get_results( "SELECT p.post_parent, COUNT(*) AS chapters FROM {$wpdb->posts} p WHERE p.post_type = 'fictopolis_chapter' AND p.post_status IN ( 'publish', 'draft', 'pending', 'future' ) AND p.post_parent IN (" . implode( ',', $fictop_story_ids ) . ') GROUP BY p.post_parent', OBJECT_K );
}
$fictop_totals = Fictop_Member_Stats::get_writing_totals( $fictop_user_id );
?>
<?php if ( $fictop_coauthors_enabled && ! empty( $fictop_pending_invitations ) ) : ?>
	<section class="fictop-dashboard-invitations" aria-labelledby="coauthor-invitations-heading">
		<h2 id="coauthor-invitations-heading"><?php esc_html_e( 'Pending Co-Author Invitations', 'fictopolis' ); ?></h2>
		<div class="fictop-invitations-list">
			<?php foreach ( $fictop_pending_invitations as $fictop_invitation ) : ?>
				<?php
				$fictop_story_id = isset( $fictop_invitation->story_id ) ? absint( $fictop_invitation->story_id ) : 0;
				if ( ! $fictop_story_id ) {
					continue;
				}
				$fictop_story_link   = get_permalink( $fictop_story_id );
				$fictop_story_title  = isset( $fictop_invitation->story_title ) ? (string) $fictop_invitation->story_title : '';
				$fictop_inviter_name = isset( $fictop_invitation->inviter_name ) ? (string) $fictop_invitation->inviter_name : '';
				?>
				<div class="fictop-invitation-item">
					<p class="fictop-invitation-text">
						<?php
						printf(
							/* translators: 1: inviter display name, 2: story title with link. */
							esc_html__( '%1$s invited you to co-author %2$s.', 'fictopolis' ),
							esc_html( $fictop_inviter_name ),
							'"' . esc_html( $fictop_story_title ) . '"'
						);
						?>
						<?php if ( $fictop_story_link ) : ?>
							<a href="<?php echo esc_url( $fictop_story_link ); ?>" class="fictop-invitation-story-link"><?php esc_html_e( 'View Story', 'fictopolis' ); ?></a>
						<?php endif; ?>
					</p>
					<div class="fictop-invitation-actions">
						<button type="button" class="fictop-button fictop-accept-invitation" data-story-id="<?php echo esc_attr( $fictop_story_id ); ?>">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Accept', 'fictopolis' ), 'dashicons-yes' ) ); ?>
						</button>
						<button type="button" class="fictop-button danger fictop-refuse-invitation" data-story-id="<?php echo esc_attr( $fictop_story_id ); ?>">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Refuse', 'fictopolis' ), 'dashicons-no-alt' ) ); ?>
						</button>
						<button type="button" class="fictop-button danger fictop-block-invitation" data-story-id="<?php echo esc_attr( $fictop_story_id ); ?>">
							<?php echo wp_kses_post( fictop_get_button_content_markup( __( 'Refuse & Block', 'fictopolis' ), 'dashicons-lock' ) ); ?>
						</button>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $fictop_series_invitations ) : ?>
	<section class="fictop-dashboard-invitations" id="series-invitations" aria-labelledby="series-invitations-heading">
		<h2 id="series-invitations-heading"><?php esc_html_e( 'Pending Series Invitations', 'fictopolis' ); ?></h2>
		<div class="fictop-invitations-list">
			<?php foreach ( $fictop_series_invitations as $fictop_invitation ) : ?>
				<?php
				$fictop_inviter = get_userdata( $fictop_invitation->invited_by );
				?>
				<div class="fictop-invitation-item">
					<p class="fictop-invitation-text">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: user name, 2: story title, 3: series title */
								__( '%1$s is asking to add "%2$s" to the series "%3$s".', 'fictopolis' ),
								$fictop_inviter ? $fictop_inviter->display_name : __( 'Someone', 'fictopolis' ),
								get_post_field( 'post_title', $fictop_invitation->story_id ),
								get_post_field( 'post_title', $fictop_invitation->series_id )
							)
						);
						?>
						<?php if ( Fictop_Series::get_visible_story_ids( $fictop_invitation->series_id ) ) : ?>
							<a href="<?php echo esc_url( get_permalink( $fictop_invitation->series_id ) ); ?>" class="fictop-invitation-story-link"><?php esc_html_e( 'View Series', 'fictopolis' ); ?></a>
						<?php endif; ?>
					</p>
					<form method="post" class="fictop-invitation-actions">
						<?php
						Fictop_Series::render_form_fields( $fictop_invitation->series_id, $fictop_invitation->story_id );
						Fictop_Series::render_form_button( 'accept', __( 'Accept', 'fictopolis' ), 'dashicons-yes' );
						Fictop_Series::render_form_button( 'refuse', __( 'Refuse', 'fictopolis' ), 'dashicons-no-alt', 'danger' );
						Fictop_Series::render_form_button( 'block', __( 'Refuse & Block', 'fictopolis' ), 'dashicons-lock', 'danger' );
						?>
					</form>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<section id="my-stories" aria-labelledby="stories-heading">
	<h2 id="stories-heading"><?php esc_html_e( 'My stories', 'fictopolis' ); ?></h2>

	<?php if ( $fictop_story_ids ) : ?>
		<ul class="fictop-rows">
			<?php foreach ( $fictop_story_ids as $fictop_story_id ) : ?>
				<?php
				$fictop_story_title        = get_the_title( $fictop_story_id );
				$fictop_is_visible         = 'publish' === get_post_status( $fictop_story_id );
				$fictop_is_blocked         = fictop_is_story_blocked( $fictop_story_id );
				$fictop_is_original_author = (int) get_post_field( 'post_author', $fictop_story_id ) === (int) $fictop_user_id;
				$fictop_chapter_count      = isset( $fictop_chapter_counts[ $fictop_story_id ] ) ? (int) $fictop_chapter_counts[ $fictop_story_id ]->chapters : 0;
				$fictop_views              = (int) Fictop_Interactions::get_story_views( $fictop_story_id );
				$fictop_story_followers    = absint( fictop_get_story_card_index_data( $fictop_story_id )['follow_count'] );
				$fictop_status_terms       = get_the_terms( $fictop_story_id, 'fictopolis_status' );
				$fictop_updated            = fictop_get_story_content_updated_date( $fictop_story_id );
				$fictop_details            = array_filter(
					array(
						$fictop_status_terms && ! is_wp_error( $fictop_status_terms ) ? $fictop_status_terms[0]->name : '',
						/* translators: %s: number of chapters */
						sprintf( _n( '%s chapter', '%s chapters', $fictop_chapter_count, 'fictopolis' ), number_format_i18n( $fictop_chapter_count ) ),
						/* translators: %s: number of views */
						sprintf( _n( '%s view', '%s views', $fictop_views, 'fictopolis' ), number_format_i18n( $fictop_views ) ),
						/* translators: %s: number of followers */
						$fictop_story_followers ? sprintf( _n( '%s follower', '%s followers', $fictop_story_followers, 'fictopolis' ), number_format_i18n( $fictop_story_followers ) ) : '',
						/* translators: %s: date */
						$fictop_updated ? sprintf( __( 'updated on %s', 'fictopolis' ), wp_date( get_option( 'date_format' ), strtotime( $fictop_updated ) ) ) : '',
					)
				);
				?>
				<li class="fictop-row">
					<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_story_cover_html( $fictop_story_id, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
					<div class="fictop-row-text">
						<?php if ( $fictop_is_blocked ) : ?>
							<strong><?php echo esc_html( $fictop_story_title ); ?></strong>
							<span class="fictop-badge is-danger fictop-badge-blocked"><?php esc_html_e( 'Blocked', 'fictopolis' ); ?></span>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>"><?php echo esc_html( $fictop_story_title ); ?></a>
							<?php if ( ! $fictop_is_visible ) : ?>
								<span class="fictop-badge is-warning fictop-badge-draft"><?php esc_html_e( 'Hidden', 'fictopolis' ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( ! $fictop_is_original_author ) : ?>
							<span class="fictop-badge is-info fictop-badge-coauthor"><?php esc_html_e( 'Co-author', 'fictopolis' ); ?></span>
						<?php endif; ?>
						<p><?php echo esc_html( $fictop_is_blocked ? Fictop_Block_Review::get_summary( $fictop_story_id ) : implode( ' · ', $fictop_details ) ); ?></p>
					</div>
					<?php if ( ! $fictop_is_banned_user ) : ?>
						<div class="fictop-row-actions">
							<?php if ( $fictop_is_blocked ) : ?>
								<?php if ( Fictop_Block_Review::can_correct( $fictop_story_id ) ) : ?>
									<a href="<?php echo esc_url( fictop_get_edit_story_url( $fictop_story_id ) ); ?>" class="fictop-button small"><?php esc_html_e( 'Correct', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_story_title ); ?></span></a>
									<details class="fictop-more">
										<summary class="fictop-button small secondary"><?php esc_html_e( 'More', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_story_title ); ?></span></summary>
										<div class="fictop-actions-menu-items">
											<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>"><?php esc_html_e( 'View', 'fictopolis' ); ?></a>
											<?php echo Fictop_Block_Review::get_chat_button( $fictop_story_id, '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
										</div>
									</details>
								<?php elseif ( $fictop_is_original_author ) : ?>
									<?php echo Fictop_Block_Review::get_chat_button( $fictop_story_id, 'fictop-button small secondary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>
								<?php endif; ?>
							<?php else : ?>
								<a href="<?php echo esc_url( fictop_get_edit_chapter_url( 0, $fictop_story_id ) ); ?>" class="fictop-button small"><?php esc_html_e( 'New chapter', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_story_title ); ?></span></a>
								<details class="fictop-more">
									<summary class="fictop-button small secondary"><?php esc_html_e( 'More', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_story_title ); ?></span></summary>
									<div class="fictop-actions-menu-items">
										<a href="<?php echo esc_url( get_permalink( $fictop_story_id ) ); ?>"><?php esc_html_e( 'View', 'fictopolis' ); ?></a>
										<a href="<?php echo esc_url( fictop_get_edit_story_url( $fictop_story_id ) ); ?>"><?php esc_html_e( 'Edit', 'fictopolis' ); ?></a>
										<form method="post">
											<?php wp_nonce_field( 'fictop_story_visibility_' . $fictop_story_id, 'fictop_story_visibility_nonce' ); ?>
											<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $fictop_story_id ); ?>">
											<button type="submit" name="fictop_story_visibility" value="<?php echo $fictop_is_visible ? 'draft' : 'publish'; ?>"><?php echo $fictop_is_visible ? esc_html__( 'Hide', 'fictopolis' ) : esc_html__( 'Make visible', 'fictopolis' ); ?></button>
										</form>
										<?php if ( $fictop_is_original_author && current_user_can( 'delete_fictopolis_story', $fictop_story_id ) ) : ?>
											<form method="post" data-fictop-confirm="<?php echo esc_attr( __( 'Are you sure you want to delete this story and all its chapters? This action cannot be undone.', 'fictopolis' ) ); ?>" data-fictop-confirm-label="<?php esc_attr_e( 'Delete', 'fictopolis' ); ?>">
												<?php wp_nonce_field( 'fictop_delete_story_' . $fictop_story_id, 'fictop_delete_story_nonce' ); ?>
												<input type="hidden" name="fictop_story_id" value="<?php echo esc_attr( $fictop_story_id ); ?>">
												<button type="submit" name="fictop_delete_story_submit" value="1" class="fictop-more-danger"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
											</form>
										<?php endif; ?>
									</div>
								</details>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $fictop_pages > 1 ) : ?>
			<div class="fictop-pagination">
				<?php
				echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
					array(
						'base'      => add_query_arg( 'paged', '%#%', fictop_get_dashboard_url( 'write' ) ),
						'format'    => '',
						'total'     => $fictop_pages,
						'current'   => $fictop_paged,
						'prev_text' => esc_html__( '&laquo; Previous', 'fictopolis' ),
						'next_text' => esc_html__( 'Next &raquo;', 'fictopolis' ),
					)
				);
				?>
			</div>
		<?php endif; ?>
	<?php else : ?>
		<div class="fictop-empty-state">
			<p><?php esc_html_e( 'You have not created any stories yet.', 'fictopolis' ); ?></p>
			<?php if ( ! $fictop_is_banned_user ) : ?>
				<a href="<?php echo esc_url( fictop_get_create_story_url() ); ?>" class="fictop-button"><?php esc_html_e( 'Create Your First Story', 'fictopolis' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>

<?php if ( $fictop_totals['stories'] ) : ?>
	<section aria-labelledby="numbers-heading">
		<h2 id="numbers-heading"><?php esc_html_e( 'My numbers', 'fictopolis' ); ?></h2>
		<dl class="fictop-dashboard-numbers">
			<div><dt><?php esc_html_e( 'visible stories', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_totals['stories'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'chapters', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_totals['chapters'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'views', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_totals['views'] ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'comments', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_totals['comments'] ) ); ?></dd></div>
			<?php if ( $fictop_followers['total'] ) : ?>
				<div><dt><?php esc_html_e( 'followers', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_followers['total'] ) ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $fictop_totals['rating'] > 0 ) : ?>
				<div><dt><?php esc_html_e( 'average rating', 'fictopolis' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $fictop_totals['rating'], 1 ) ); ?></dd></div>
			<?php endif; ?>
		</dl>
	</section>
<?php endif; ?>

<?php if ( $fictop_followers['people'] ) : ?>
	<section id="my-followers" aria-labelledby="followers-heading">
		<h2 id="followers-heading"><?php esc_html_e( 'My followers', 'fictopolis' ); ?></h2>
		<ul class="fictop-rows">
			<?php
			cache_users( array_keys( $fictop_followers['people'] ) );
			foreach ( $fictop_followers['people'] as $fictop_follower_id => $fictop_followed_ids ) :
				$fictop_follower = get_userdata( $fictop_follower_id );
				$fictop_followed = array();
				foreach ( $fictop_followed_ids as $fictop_followed_id ) {
					$fictop_followed[] = $fictop_followed_id ? get_the_title( $fictop_followed_id ) : __( 'Follows you', 'fictopolis' );
				}
				?>
				<li class="fictop-row">
					<?php echo get_avatar( $fictop_follower_id, 44, '', '', array( 'class' => 'fictop-row-avatar' ) ); ?>
					<div class="fictop-row-text">
						<a href="<?php echo esc_url( fictop_get_user_profile_url( $fictop_follower ) ); ?>"><?php echo esc_html( $fictop_follower->display_name ); ?></a>
						<p><?php echo wp_kses_post( implode( ' · ', $fictop_followed ) ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $fictop_followers['total'] > $fictop_followers_per_page ) : ?>
			<div class="fictop-pagination">
				<?php
				echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
					array(
						'base'         => add_query_arg( 'followers', '%#%', fictop_get_dashboard_url( 'write' ) ),
						'format'       => '',
						'total'        => (int) ceil( $fictop_followers['total'] / $fictop_followers_per_page ),
						'current'      => $fictop_followers_paged,
						'add_fragment' => '#my-followers',
						'prev_text'    => esc_html__( '&laquo; Previous', 'fictopolis' ),
						'next_text'    => esc_html__( 'Next &raquo;', 'fictopolis' ),
					)
				);
				?>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ( $fictop_series_enabled ) : ?>
	<?php $fictop_other_entries = Fictop_Series::get_author_entries( $fictop_user_id, Fictop_Series::STATUS_ACCEPTED ); ?>
	<section id="my-series" aria-labelledby="series-heading">
		<h2 id="series-heading"><?php esc_html_e( 'My series', 'fictopolis' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Different stories that are read in order. For the universe, use the fandom.', 'fictopolis' ); ?></p>
		<ul class="fictop-rows">
			<?php foreach ( Fictop_Series::get_user_series( $fictop_user_id ) as $fictop_series ) : ?>
				<?php $fictop_series_story_ids = Fictop_Series::get_visible_story_ids( $fictop_series->ID ); ?>
				<li class="fictop-row">
					<span class="fictop-row-cover" aria-hidden="true"><?php echo fictop_get_list_cover_html( $fictop_series->ID, $fictop_series_story_ids, '44px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></span>
					<div class="fictop-row-text">
						<a href="<?php echo esc_url( get_permalink( $fictop_series ) ); ?>"><?php echo esc_html( $fictop_series->post_title ); ?></a>
						<p>
							<?php
							/* translators: %s: number of stories */
							echo esc_html( sprintf( _n( '%s story', '%s stories', count( $fictop_series_story_ids ), 'fictopolis' ), number_format_i18n( count( $fictop_series_story_ids ) ) ) );
							?>
						</p>
					</div>
					<?php if ( ! $fictop_is_banned_user ) : ?>
						<a href="<?php echo esc_url( Fictop_URL_Manager::get_instance()->get_edit_url( 'series', $fictop_series->ID ) ); ?>" class="fictop-button small secondary"><?php esc_html_e( 'Edit', 'fictopolis' ); ?><span class="screen-reader-text">: <?php echo esc_html( $fictop_series->post_title ); ?></span></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( Fictop_Series::can_create( $fictop_user_id ) ) : ?>
			<details class="fictop-dashboard-new">
				<summary><?php esc_html_e( 'Create a series', 'fictopolis' ); ?></summary>
				<form method="post" class="fictop-form-field fictop-inline-form">
					<?php Fictop_Series::render_form_fields(); ?>
					<label for="fictop_new_series_title"><?php esc_html_e( 'Title of the new series', 'fictopolis' ); ?></label>
					<input type="text" id="fictop_new_series_title" name="fictop_series_title" class="fictop-input" maxlength="200" required>
					<?php Fictop_Series::render_form_button( 'create', __( 'Create Series', 'fictopolis' ), 'dashicons-plus-alt' ); ?>
				</form>
			</details>
		<?php endif; ?>

		<?php if ( $fictop_other_entries ) : ?>
			<h3><?php esc_html_e( 'Your stories in series of other people', 'fictopolis' ); ?></h3>
			<ul class="fictop-rows">
				<?php foreach ( $fictop_other_entries as $fictop_entry ) : ?>
					<li class="fictop-row">
						<div class="fictop-row-text">
							<strong><?php echo esc_html( get_post_field( 'post_title', $fictop_entry->story_id ) ); ?></strong>
							<p><?php echo esc_html( get_post_field( 'post_title', $fictop_entry->series_id ) ); ?></p>
						</div>
						<form method="post">
							<?php
							Fictop_Series::render_form_fields( $fictop_entry->series_id, $fictop_entry->story_id );
							Fictop_Series::render_form_button( 'withdraw', __( 'Withdraw Story', 'fictopolis' ), 'dashicons-no-alt', 'small danger' );
							?>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
<?php endif; ?>
