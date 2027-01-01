<?php
/**
 * Base of the widgets: the title, the form of the settings and the box
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Fictop_Widget extends WP_Widget {

	/**
	 * Title that shows when the administrator writes none.
	 *
	 * @var string
	 */
	private $default_title;

	/**
	 * Settings besides the title. Each one has a label and a default value. A list of options makes it a choice.
	 *
	 * @var array[]
	 */
	protected $fields;

	/**
	 * Set up the widget.
	 *
	 * @param string  $id            ID.
	 * @param string  $name          Name in the list of widgets.
	 * @param string  $description   What it shows.
	 * @param string  $default_title Title.
	 * @param array[] $fields        Settings: 'label', 'default' and, for a choice, 'options'.
	 */
	public function __construct( $id, $name, $description, $default_title, $fields = array() ) {
		$this->default_title = $default_title;
		$this->fields        = $fields;
		parent::__construct(
			$id,
			$name,
			array(
				'description'           => $description,
				'classname'             => 'fictop-widget',
				'show_instance_in_rest' => true,
			)
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML. An empty string hides the widget.
	 */
	abstract protected function get_content( $settings );

	/**
	 * Get the title that shows when the administrator writes none.
	 *
	 * @param array $settings Settings.
	 * @return string
	 */
	protected function get_default_title( $settings ) {
		return $this->default_title;
	}

	/**
	 * Setting for the number of stories.
	 *
	 * @param int $default_count Number.
	 * @return array[]
	 */
	protected static function count_field( $default_count ) {
		return array(
			'count' => array(
				'label'   => __( 'How many stories, from 1 to 20', 'fictopolis' ),
				'default' => $default_count,
			),
		);
	}

	/**
	 * Keep only known settings, with the default ones where one is missing.
	 *
	 * @param mixed $input Settings.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$settings = array( 'title' => isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '' );
		foreach ( $this->fields as $key => $field ) {
			$value = isset( $input[ $key ] ) ? $input[ $key ] : $field['default'];
			if ( isset( $field['options'] ) ) {
				$settings[ $key ] = is_string( $value ) && isset( $field['options'][ $value ] ) ? $value : $field['default'];
			} else {
				$settings[ $key ] = min( 20, max( 1, absint( $value ) ) );
			}
		}

		return $settings;
	}

	/**
	 * Show the widget.
	 *
	 * @param array $args     Markup of the area.
	 * @param array $instance Settings.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$settings = $this->sanitize( $instance );
		$content  = $this->get_content( $settings );
		if ( '' === $content ) {
			return;
		}

		$title = apply_filters( 'widget_title', '' === $settings['title'] ? $this->get_default_title( $settings ) : $settings['title'], $instance, $this->id_base );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup that the theme gives for its widgets.
		echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup that the theme gives for its widgets.
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each widget escapes its content where it is built.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup that the theme gives for its widgets.
	}

	/**
	 * Show the form of the settings.
	 *
	 * @param array $instance Settings.
	 * @return void
	 */
	public function form( $instance ) {
		$settings = $this->sanitize( $instance );
		$fields   = array( 'title' => array( 'label' => __( 'Title', 'fictopolis' ) ) ) + $this->fields;
		foreach ( $fields as $key => $field ) {
			$id   = $this->get_field_id( $key );
			$name = $this->get_field_name( $key );
			?>
			<p>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<?php if ( isset( $field['options'] ) ) : ?>
					<select class="widefat" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
						<?php foreach ( $field['options'] as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $settings[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php elseif ( 'title' === $key ) : ?>
					<input type="text" class="widefat" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $settings['title'] ); ?>" placeholder="<?php echo esc_attr( $this->get_default_title( $settings ) ); ?>">
				<?php else : ?>
					<input type="number" class="tiny-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>" min="1" max="20">
				<?php endif; ?>
			</p>
			<?php
		}
	}

	/**
	 * Save the settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return $this->sanitize( $new_instance );
	}
}
