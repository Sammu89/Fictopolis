<?php
/**
 * Most Followed Stories Widget
 *
 * Displays a list of most followed stories.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Widget_Most_Followed
 *
 * Widget for displaying most followed stories.
 *
 * @since 1.0.0
 */
class Fictop_Widget_Most_Followed extends WP_Widget {

	/**
	 * Constructor
	 *
	 * Registers the widget with WordPress.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_most_followed',
			__( 'Most Followed Stories', 'fictopolis' ),
			array(
				'description' => __( 'Display most followed fanfiction stories', 'fictopolis' ),
				'classname'   => 'fictop-widget fictop-widget--followed',
			)
		);
	}

	/**
	 * Display widget output
	 *
	 * @since 1.0.0
	 * @param array $args     Widget arguments.
	 * @param array $instance Widget instance settings.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		// Get settings with defaults
		$title = ! empty( $instance['title'] ) ? $instance['title'] : __( 'Most Followed', 'fictopolis' );
		$count = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 5;
		$min_follows = ! empty( $instance['min_follows'] ) ? absint( $instance['min_follows'] ) : 1;
		$show_author = isset( $instance['show_author'] ) ? (bool) $instance['show_author'] : true;
		$show_count = isset( $instance['show_count'] ) ? (bool) $instance['show_count'] : true;

		// Sanitize inputs
		$count = Fictop_Widgets::sanitize_count( $count, 5, 20, 5 );
		$min_follows = max( 1, min( 10, $min_follows ) );

		// Get most followed stories (uses cache from Follows class)
		$stories = Fictop_Follows::get_most_followed_stories( $count, $min_follows );

		// Output widget
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from the theme.

		if ( ! empty( $title ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $title ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from the theme.
		}

		if ( ! empty( $stories ) ) {
			echo '<ul class="fictop-widget-list">';

			foreach ( $stories as $story_data ) {
				$this->render_story_item( $story_data, $show_author, $show_count );
			}

			echo '</ul>';
		} else {
			Fictop_Widgets::render_empty_state( __( 'No followed stories found.', 'fictopolis' ) );
		}

		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from the theme.
	}

	/**
	 * Render individual story item
	 *
	 * @since 1.0.0
	 * @param object $story_data  Story data with follow count.
	 * @param bool   $show_author Whether to show author.
	 * @param bool   $show_count  Whether to show follow count.
	 * @return void
	 */
	private function render_story_item( $story_data, $show_author, $show_count ) {
		$story = get_post( $story_data->story_id );
		if ( ! $story || ! fictop_is_story_publicly_visible( $story->ID ) ) {
			return;
		}

		echo '<li class="fictop-widget-item">';

		// Story title and link
		printf(
			'<a href="%s" class="fictop-widget-link">%s</a>',
			esc_url( get_permalink( $story->ID ) ),
			esc_html( get_the_title( $story->ID ) )
		);

		// Meta information
		if ( $show_author || $show_count ) {
			echo '<div class="fictop-widget-meta">';

			if ( $show_author ) {
				$author = get_userdata( $story->post_author );
				if ( $author ) {
					printf(
						'<span class="fictop-widget-author">%s %s</span>',
						/* translators: %s: author name */
						esc_html__( 'by', 'fictopolis' ),
						esc_html( $author->display_name )
					);
				}
			}

			if ( $show_count ) {
				echo wp_kses_post( Fictop_Widgets::get_follow_count_badge( $story_data->follow_count ) );
			}

			echo '</div>';
		}

		echo '</li>';
	}

	/**
	 * Display widget settings form
	 *
	 * @since 1.0.0
	 * @param array $instance Widget instance settings.
	 * @return void
	 */
	public function form( $instance ) {
		// Default values
		$title = ! empty( $instance['title'] ) ? $instance['title'] : __( 'Most Followed', 'fictopolis' );
		$count = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 5;
		$min_follows = ! empty( $instance['min_follows'] ) ? absint( $instance['min_follows'] ) : 1;
		$show_author = isset( $instance['show_author'] ) ? (bool) $instance['show_author'] : true;
		$show_count = isset( $instance['show_count'] ) ? (bool) $instance['show_count'] : true;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title:', 'fictopolis' ); ?>
			</label>
			<input
				type="text"
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				value="<?php echo esc_attr( $title ); ?>"
			>
		</p>

		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>">
				<?php esc_html_e( 'Number of stories to show:', 'fictopolis' ); ?>
			</label>
			<input
				type="number"
				class="tiny-text"
				id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>"
				value="<?php echo esc_attr( $count ); ?>"
				min="5"
				max="20"
				step="1"
			>
			<span class="description"><?php esc_html_e( '(5-20)', 'fictopolis' ); ?></span>
		</p>

		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'min_follows' ) ); ?>">
				<?php esc_html_e( 'Minimum follows:', 'fictopolis' ); ?>
			</label>
			<input
				type="number"
				class="tiny-text"
				id="<?php echo esc_attr( $this->get_field_id( 'min_follows' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'min_follows' ) ); ?>"
				value="<?php echo esc_attr( $min_follows ); ?>"
				min="1"
				max="10"
				step="1"
			>
			<span class="description"><?php esc_html_e( '(1-10)', 'fictopolis' ); ?></span>
		</p>

		<p>
			<input
				type="checkbox"
				class="checkbox"
				id="<?php echo esc_attr( $this->get_field_id( 'show_author' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'show_author' ) ); ?>"
				<?php checked( $show_author ); ?>
			>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_author' ) ); ?>">
				<?php esc_html_e( 'Show author name', 'fictopolis' ); ?>
			</label>
		</p>

		<p>
			<input
				type="checkbox"
				class="checkbox"
				id="<?php echo esc_attr( $this->get_field_id( 'show_count' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'show_count' ) ); ?>"
				<?php checked( $show_count ); ?>
			>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_count' ) ); ?>">
				<?php esc_html_e( 'Show follow count', 'fictopolis' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Update widget settings
	 *
	 * @since 1.0.0
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array Updated settings.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance = array();

		// Sanitize inputs
		$instance['title'] = ! empty( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['count'] = ! empty( $new_instance['count'] ) ? absint( $new_instance['count'] ) : 5;
		$instance['min_follows'] = ! empty( $new_instance['min_follows'] ) ? absint( $new_instance['min_follows'] ) : 1;
		$instance['show_author'] = isset( $new_instance['show_author'] ) ? 1 : 0;
		$instance['show_count'] = isset( $new_instance['show_count'] ) ? 1 : 0;

		// Sanitize ranges
		$instance['count'] = Fictop_Widgets::sanitize_count( $instance['count'], 5, 20, 5 );
		$instance['min_follows'] = max( 1, min( 10, $instance['min_follows'] ) );

		// Note: Cache is managed by Follows class, no need to clear here

		return $instance;
	}
}
