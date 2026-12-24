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
		$paged = ( get_query_var( 'paged' ) ) ? absint( get_query_var( 'paged' ) ) : 1;

		// Optimized WP_User_Query - only get users with plugin roles
		$load_more_key = 'members-directory';
		$args = array(
			'role__in' => array(
				'fictopolis_author',
				'fictopolis_moderator',
				'fictopolis_admin',
				'administrator', // WordPress admins
			),
			'orderby'  => 'display_name',
			'order'    => 'ASC',
			'number'   => 20, // Authors per page
			'paged'    => $paged,
			// Only fetch fields we need for performance
			'fields'   => array( 'ID', 'display_name', 'user_login' ),
		);

		$user_query = new WP_User_Query( $args );
		$authors    = $user_query->get_results();

		if ( ! empty( $authors ) ) :
			?>
			<div class="fictop-load-more-region" data-fictop-load-more-region data-fictop-load-more-key="<?php echo esc_attr( $load_more_key ); ?>">
			<div class="fictop-members-grid" data-fictop-load-more-list>
				<?php
				foreach ( $authors as $author ) :
					// Get user object with roles (fields parameter above doesn't include roles)
					$user_obj = get_userdata( $author->ID );

					// Get published story count (optimized query)
					$story_count = count_user_posts( $author->ID, 'fictopolis_story', true );

					// Determine special role
					$special_role = '';
					if ( in_array( 'administrator', (array) $user_obj->roles, true ) ) {
						$special_role = __( 'Admin', 'fictopolis' );
					} elseif ( in_array( 'fictopolis_admin', (array) $user_obj->roles, true ) ) {
						$special_role = __( 'Admin', 'fictopolis' );
					} elseif ( in_array( 'fictopolis_moderator', (array) $user_obj->roles, true ) ) {
						$special_role = __( 'Moderator', 'fictopolis' );
					}

					// Get profile URL
					$url_manager = Fictop_URL_Manager::get_instance();
					$profile_url = $url_manager->get_page_url( 'members', array( 'member_name' => $author->user_login ) );
					?>
					<div class="fictop-member-card">
						<div class="fictop-member-avatar">
							<a href="<?php echo esc_url( $profile_url ); ?>" aria-hidden="true" tabindex="-1">
								<?php echo get_avatar( $author->ID, 80, '', $author->display_name ); ?>
							</a>
						</div>
						<div class="fictop-member-info">
							<h2 class="fictop-member-name">
								<a href="<?php echo esc_url( $profile_url ); ?>">
									<?php echo esc_html( $author->display_name ); ?>
								</a>
								<?php if ( $special_role ) : ?>
									<span class="fictop-badge is-info fictop-role-<?php echo esc_attr( strtolower( $special_role ) ); ?>" data-badge-type="status" data-badge-scope="user-role">
										<?php echo esc_html( $special_role ); ?>
									</span>
								<?php endif; ?>
							</h2>
							<p class="fictop-member-stats">
								<?php
								printf(
									/* translators: %d: number of stories */
									esc_html( _n( '%d visible story', '%d visible stories', $story_count, 'fictopolis' ) ),
									absint( $story_count )
								);
								?>
							</p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php
			// Pagination
			$total_users = $user_query->get_total();
			$total_pages = ceil( $total_users / 20 );

			if ( $total_pages > 1 ) :
				?>
				<nav class="fictop-pagination" role="navigation" aria-label="<?php esc_attr_e( 'Authors pagination', 'fictopolis' ); ?>" data-fictop-load-more-pagination data-fictop-load-more-key="<?php echo esc_attr( $load_more_key ); ?>">
					<?php
					echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
						array(
							'base'      => get_pagenum_link( 1 ) . '%_%',
							'format'    => 'page/%#%/',
							'current'   => $paged,
							'total'     => $total_pages,
							'prev_text' => __( '&laquo; Previous', 'fictopolis' ),
							'next_text' => __( 'Next &raquo;', 'fictopolis' ),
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
