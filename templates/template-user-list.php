<?php
/**
 * Template: Members Directory (Authors List)
 *
 * Displays a list of all authors with:
 * - Author display name with link to profile
 * - Published story count
 * - Special roles (Admin, Moderator)
 *
 * Uses optimized WP_User_Query for performance
 *
 * @package Fictopolis
 * @since 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="fictop-template-wrapper">
	<!-- Breadcrumb Navigation -->
	<?php fictop_render_breadcrumb( 'members' ); ?>

	<!-- Page Header -->
	<header class="fictop-page-header" id="fictop-main-content">
		<h1 class="fictop-title  fictop-page-title"><?php esc_html_e( 'Authors Directory', 'fictopolis' ); ?></h1>
		<p class="fictop-page-description"><?php esc_html_e( 'Browse all authors and discover their stories', 'fictopolis' ); ?></p>
	</header>

	<!-- Authors List -->
	<section class="fictop-content-section fictop-members-directory" aria-labelledby="fictop-main-content">
		<?php
		// Get current page for pagination
		$fictop_paged = ( get_query_var( 'paged' ) ) ? absint( get_query_var( 'paged' ) ) : 1;

		// Optimized WP_User_Query - only people with a published story
		$fictop_load_more_key = 'members-directory';
		$fictop_args          = array(
			'has_published_posts' => array( 'fictopolis_story' ),
			'role__not_in'        => array( 'fictopolis_banned_user' ),
			'orderby'             => 'display_name',
			'order'               => 'ASC',
			'number'              => 20, // Authors per page
			'paged'               => $fictop_paged,
			// Only fetch fields we need for performance
			'fields'              => array( 'ID', 'display_name', 'user_login' ),
		);

		$fictop_user_query = new WP_User_Query( $fictop_args );
		$fictop_authors    = $fictop_user_query->get_results();

		if ( ! empty( $fictop_authors ) ) :
			?>
			<div class="fictop-load-more-region" data-fictop-load-more-region data-fictop-load-more-key="<?php echo esc_attr( $fictop_load_more_key ); ?>">
			<div class="fictop-members-grid" data-fictop-load-more-list>
				<?php
				foreach ( $fictop_authors as $fictop_author ) :
					// Get user object with roles (fields parameter above doesn't include roles)
					$fictop_user_obj = get_userdata( $fictop_author->ID );

					// Get published story count (optimized query)
					$fictop_story_count = count_user_posts( $fictop_author->ID, 'fictopolis_story', true );

					// Determine special role
					$fictop_special_role = '';
					if ( in_array( 'administrator', (array) $fictop_user_obj->roles, true ) ) {
						$fictop_special_role = __( 'Admin', 'fictopolis' );
					} elseif ( in_array( 'fictopolis_admin', (array) $fictop_user_obj->roles, true ) ) {
						$fictop_special_role = __( 'Admin', 'fictopolis' );
					} elseif ( in_array( 'fictopolis_moderator', (array) $fictop_user_obj->roles, true ) ) {
						$fictop_special_role = __( 'Moderator', 'fictopolis' );
					}

					// Get profile URL
					$fictop_url_manager = Fictop_URL_Manager::get_instance();
					$fictop_profile_url = $fictop_url_manager->get_page_url( 'members', array( 'member_name' => $fictop_author->user_login ) );
					?>
					<div class="fictop-member-card">
						<div class="fictop-member-avatar">
							<a href="<?php echo esc_url( $fictop_profile_url ); ?>" aria-hidden="true" tabindex="-1">
								<?php echo get_avatar( $fictop_author->ID, 80, '', $fictop_author->display_name ); ?>
							</a>
						</div>
						<div class="fictop-member-info">
							<h2 class="fictop-member-name">
								<a href="<?php echo esc_url( $fictop_profile_url ); ?>">
									<?php echo esc_html( $fictop_author->display_name ); ?>
								</a>
								<?php if ( $fictop_special_role ) : ?>
									<span class="fictop-badge is-info fictop-role-<?php echo esc_attr( strtolower( $fictop_special_role ) ); ?>" data-badge-type="status" data-badge-scope="user-role">
										<?php echo esc_html( $fictop_special_role ); ?>
									</span>
								<?php endif; ?>
							</h2>
							<p class="fictop-member-stats">
								<?php
								printf(
									/* translators: %d: number of stories */
									esc_html( _n( '%d visible story', '%d visible stories', $fictop_story_count, 'fictopolis' ) ),
									absint( $fictop_story_count )
								);
								?>
							</p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php
			// Pagination
			$fictop_total_users = $fictop_user_query->get_total();
			$fictop_total_pages = ceil( $fictop_total_users / 20 );

			if ( $fictop_total_pages > 1 ) :
				?>
				<nav class="fictop-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Authors pagination', 'fictopolis' ); ?>" data-fictop-load-more-pagination data-fictop-load-more-key="<?php echo esc_attr( $fictop_load_more_key ); ?>">
					<?php
					echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						array(
							'base'      => get_pagenum_link( 1 ) . '%_%',
							'format'    => 'page/%#%/',
							'current'   => $fictop_paged,
							'total'     => $fictop_total_pages,
							'prev_text' => esc_html__( '&laquo; Previous', 'fictopolis' ),
							'next_text' => esc_html__( 'Next &raquo;', 'fictopolis' ),
							'mid_size'  => 2,
							'end_size'  => 1,
						)
					);
					?>
				</nav>
				<?php
			endif;
			?>
			</div>
			<?php
		else :
			?>
			<div class="fictop-empty-state" role="status">
				<span class="dashicons dashicons-groups" aria-hidden="true"></span>
				<p><?php esc_html_e( 'No authors found.', 'fictopolis' ); ?></p>
			</div>
			<?php
		endif;
		?>
	</section>

	<!-- Breadcrumb Navigation (Bottom) -->
	<?php fictop_render_breadcrumb( 'members', array( 'position' => 'bottom' ) ); ?>
</div>
