<?php
/**
 * Controls of the Customizer that WordPress does not have
 *
 * @package Fictopolis
 * @since 1.0.69
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Customize_Control
 *
 * WordPress keeps each value in one field. The width, the blocks and the items have several,
 * so a hidden field keeps the value as text, and assets/js/admin/customizer.js fills it in.
 */
class Fictop_Customize_Control extends WP_Customize_Control {

	/**
	 * Page of a control of type 'fictop_own_layout'.
	 *
	 * @var string
	 */
	public $page = '';

	/**
	 * Show the control.
	 *
	 * @return void
	 */
	protected function render_content() {
		?>
		<fieldset>
			<legend class="customize-control-title"><?php echo esc_html( $this->label ); ?></legend>
			<?php if ( '' !== $this->description ) : ?>
				<p class="description customize-control-description"><?php echo esc_html( $this->description ); ?></p>
			<?php endif; ?>
			<?php call_user_func( array( $this, 'render_' . substr( $this->type, 7 ) ) ); ?>
		</fieldset>
		<?php
	}

	/**
	 * Show the pictures of the layouts.
	 *
	 * @return void
	 */
	private function render_layouts() {
		?>
		<div class="fictop-layouts">
			<?php foreach ( $this->choices as $key => $layout ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( '_customize-radio-' . $this->id ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php $this->link(); ?> <?php checked( $this->value(), $key ); ?>>
					<span class="fictop-layout-picture fictop-layout-picture--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
					<strong><?php echo esc_html( $layout['label'] ); ?></strong>
					<span class="description"><?php echo esc_html( $layout['description'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Show the link that opens the administrator's own layout, and what it can have.
	 *
	 * @return void
	 */
	private function render_own_layout() {
		$post = Fictop_Own_Layouts::get_post( $this->page );
		if ( ! $post ) {
			$text = __( 'Opens a copy of the ready-made layout in the WordPress editor, the same one as for pages. Move the pieces, take out the ones you do not want and write your text. You do not need to know HTML. You can go back to a ready-made layout at any time, and yours stays saved.', 'fictopolis' );
		} elseif ( ! Fictop_Own_Layouts::is_ready( $this->page ) ) {
			$text = __( 'Your layout is still a draft, and visitors do not see it. Open it and publish it to use it.', 'fictopolis' );
		} else {
			$text = __( 'Your layout is saved. Choose it above to use it, or choose a ready-made one. Yours stays saved.', 'fictopolis' );
		}
		$cannot = 'chapter' === $this->page
			? __( 'take out the text of the chapter (the plugin warns you and does not save), or add programs (JavaScript).', 'fictopolis' )
			: __( 'add programs (JavaScript) to the layout. They are taken out when you save, for safety.', 'fictopolis' );
		?>
		<p><?php echo esc_html( $text ); ?></p>
		<p><a class="button" target="_blank" href="<?php echo esc_url( Fictop_Own_Layouts::get_open_url( $this->page ) ); ?>"><?php esc_html_e( 'Open in the WordPress editor', 'fictopolis' ); ?></a></p>
		<p><strong><?php esc_html_e( 'You can:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'change the order of the pieces, take pieces out and add others, text or pictures.', 'fictopolis' ); ?></p>
		<p><strong><?php esc_html_e( 'You cannot:', 'fictopolis' ); ?></strong> <?php echo esc_html( $cannot ); ?></p>
		<?php
	}

	/**
	 * Show the information that the page can hide. The field has the hidden items.
	 *
	 * @return void
	 */
	private function render_items() {
		$hidden = (array) $this->value();
		?>
		<div class="fictop-items">
			<?php foreach ( $this->choices as $key => $label ) : ?>
				<label>
					<input type="checkbox" value="<?php echo esc_attr( $key ); ?>" <?php checked( ! in_array( $key, $hidden, true ) ); ?>>
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
			<input type="hidden" <?php $this->link(); ?>>
		</div>
		<?php
	}

	/**
	 * Show the blocks of the home page. The field has the blocks in order, with "-" before the hidden ones.
	 *
	 * @return void
	 */
	private function render_blocks() {
		if ( ! Fictop_Home::is_in_main_page() ) :
			?>
			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'The home page of this site has other content, so these blocks do not show yet.', 'fictopolis' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=general' ) ); ?>" target="_blank"><?php esc_html_e( 'Change it in the settings', 'fictopolis' ); ?></a>
				</p>
			</div>
			<?php
		endif;
		$blocks = Fictop_Home::get_blocks();
		?>
		<ol class="fictop-blocks">
			<?php foreach ( Fictop_Home::sanitize_blocks( $this->value() ) as $key => $is_shown ) : ?>
				<li>
					<label>
						<input type="checkbox" value="<?php echo esc_attr( $key ); ?>" <?php checked( $is_shown ); ?>>
						<span>
							<strong><?php echo esc_html( $blocks[ $key ]['label'] ); ?></strong>
							<span class="description"><?php echo esc_html( $blocks[ $key ]['description'] ); ?></span>
						</span>
					</label>
					<?php /* translators: %s: name of a block of the home page */ ?>
					<button type="button" class="button" data-fictop-move="up" aria-label="<?php echo esc_attr( sprintf( __( 'Move up: %s', 'fictopolis' ), $blocks[ $key ]['label'] ) ); ?>">↑</button>
					<?php /* translators: %s: name of a block of the home page */ ?>
					<button type="button" class="button" data-fictop-move="down" aria-label="<?php echo esc_attr( sprintf( __( 'Move down: %s', 'fictopolis' ), $blocks[ $key ]['label'] ) ); ?>">↓</button>
				</li>
			<?php endforeach; ?>
		</ol>
		<input type="hidden" <?php $this->link(); ?>>
		<?php
	}

	/**
	 * Show the width of the pages. The field has "automatic", or the number with its unit.
	 *
	 * @return void
	 */
	private function render_width() {
		$has_width = (bool) preg_match( '/^(\d+)(px|%)$/', (string) $this->value(), $parts );
		$unit      = $has_width ? $parts[2] : 'automatic';
		$units     = array(
			'automatic' => __( 'Same as the theme', 'fictopolis' ),
			'px'        => __( 'In pixels', 'fictopolis' ),
			'%'         => __( 'Part of the screen (%)', 'fictopolis' ),
		);
		?>
		<div class="fictop-width">
			<select aria-label="<?php esc_attr_e( 'Unit', 'fictopolis' ); ?>">
				<?php foreach ( $units as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $unit, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="number" min="1" aria-label="<?php esc_attr_e( 'Largest width', 'fictopolis' ); ?>" value="<?php echo esc_attr( $has_width ? $parts[1] : '1200' ); ?>" <?php echo $has_width ? '' : 'hidden'; ?>>
			<input type="hidden" <?php $this->link(); ?>>
		</div>
		<?php
	}
}
