<?php
/**
 * Covers that people draw for their stories, chapters and series
 *
 * @package Fictopolis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Cover_Maker
 *
 * The site never receives an SVG: only names of a list, numbers and colours, which
 * Fictop_Auto_Cover draws. A cover is either a picture or a drawing. Saving one
 * removes the other.
 *
 * @since 1.0.93
 */
class Fictop_Cover_Maker {

	/**
	 * Post meta with the design.
	 */
	const META_KEY = '_fictop_cover_design';

	/**
	 * Field of the forms with the design in JSON. Empty when there is none.
	 */
	const FIELD = 'fictop_cover_design';

	/**
	 * How many figures a cover can have.
	 */
	const MAX_FIGURES = 5;

	/**
	 * How many versions of each background people can choose from.
	 */
	const VARIANTS = 12;

	/**
	 * Smallest and largest size of a figure.
	 */
	const FIGURE_SIZES = array( 20, 180 );

	/**
	 * Register the hooks.
	 *
	 * @return void
	 */
	public static function init() {
		Fictop_AJAX_Security::register_ajax_handler( 'fictop_cover_backgrounds', array( __CLASS__, 'send_backgrounds' ), true, array( 'rate_limit' => false ) );
	}

	/**
	 * Get the design of a story, chapter or series.
	 *
	 * @param int $post_id Post ID.
	 * @return array Empty when it has none.
	 */
	public static function get_design( $post_id ) {
		$design = get_post_meta( $post_id, self::META_KEY, true );

		return is_array( $design ) ? $design : array();
	}

	/**
	 * Get the drawn cover of a chapter or series.
	 *
	 * @param int $post_id Post ID.
	 * @return string Empty when it has none.
	 */
	public static function get_html( $post_id ) {
		$design = self::get_design( $post_id );

		return $design ? Fictop_Auto_Cover::draw_design( $design, get_post_field( 'post_title', $post_id, 'raw' ) ) : '';
	}

	/**
	 * Keep only what the plugin knows how to draw.
	 *
	 * @param mixed $data Design from a form or from an import file.
	 * @return array Empty when it is not a design.
	 */
	public static function sanitize( $data ) {
		if ( ! is_array( $data ) || ! isset( $data['background'], $data['colors'] ) || ! is_string( $data['background'] ) || ! is_array( $data['colors'] ) || ! isset( Fictop_Auto_Cover::get_backgrounds()[ $data['background'] ] ) ) {
			return array();
		}

		$colors = array();
		foreach ( array_keys( Fictop_Auto_Cover::COLORS ) as $index ) {
			$color = isset( $data['colors'][ $index ] ) && is_string( $data['colors'][ $index ] ) ? sanitize_hex_color( $data['colors'][ $index ] ) : '';
			if ( ! $color ) {
				return array();
			}
			$colors[] = $color;
		}

		$figures = array();
		foreach ( isset( $data['figures'] ) && is_array( $data['figures'] ) ? $data['figures'] : array() as $figure ) {
			if ( ! is_array( $figure ) || ! isset( $figure['figure'] ) || ! is_string( $figure['figure'] ) || ! isset( Fictop_Auto_Cover::FIGURES[ $figure['figure'] ] ) ) {
				continue;
			}
			$figures[] = array(
				'figure' => $figure['figure'],
				'x'      => self::get_number( $figure, 'x', 0, 200 ),
				'y'      => self::get_number( $figure, 'y', 0, 300 ),
				'size'   => self::get_number( $figure, 'size', self::FIGURE_SIZES[0], self::FIGURE_SIZES[1] ),
				'color'  => self::get_number( $figure, 'color', 0, count( $colors ) - 1 ),
			);
			if ( self::MAX_FIGURES === count( $figures ) ) {
				break;
			}
		}

		return array(
			'background' => $data['background'],
			'variant'    => self::get_number( $data, 'variant', 0, self::VARIANTS - 1 ),
			'title'      => ! empty( $data['title'] ),
			'colors'     => $colors,
			'figures'    => $figures,
		);
	}

	/**
	 * Get a whole number between two limits.
	 *
	 * @param array  $data Data.
	 * @param string $key  Key of the number.
	 * @param int    $min  Lowest result.
	 * @param int    $max  Highest result.
	 * @return int
	 */
	private static function get_number( $data, $key, $min, $max ) {
		$number = isset( $data[ $key ] ) && is_numeric( $data[ $key ] ) ? (int) $data[ $key ] : $min;

		return max( $min, min( $max, $number ) );
	}

	/**
	 * Get the design that a form sent.
	 *
	 * @return array Empty when there is none.
	 */
	private static function get_submitted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The form handlers verify the nonce, and sanitize() keeps only known values.
		$json = isset( $_POST[ self::FIELD ] ) && is_string( $_POST[ self::FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) ) : '';

		return strlen( $json ) > 5000 ? array() : self::sanitize( json_decode( $json, true ) );
	}

	/**
	 * Save the design that a form sent, or remove it when the cover is a picture.
	 *
	 * @param int    $post_id   Story, chapter or series ID.
	 * @param string $image_url Picture that the form sent.
	 * @return void
	 */
	public static function save_submitted( $post_id, $image_url ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The form handlers verify it.
		if ( '' !== $image_url || isset( $_POST[ self::FIELD ] ) ) {
			self::save( $post_id, '' === $image_url ? self::get_submitted() : array() );
		}
	}

	/**
	 * Save a design, or remove the one that exists.
	 *
	 * @param int   $post_id Story, chapter or series ID.
	 * @param array $design  Design from sanitize().
	 * @return void
	 */
	public static function save( $post_id, $design ) {
		if ( $design ) {
			update_post_meta( $post_id, self::META_KEY, $design );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	/**
	 * Send one version of all the backgrounds to the cover maker.
	 *
	 * @return void
	 */
	public static function send_backgrounds() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fictop_AJAX_Security verifies it.
		$variant = isset( $_POST['variant'] ) ? min( self::VARIANTS - 1, absint( $_POST['variant'] ) ) : 0;
		$shapes  = array();
		foreach ( array_keys( Fictop_Auto_Cover::get_backgrounds() ) as $background ) {
			$shapes[ $background ] = Fictop_Auto_Cover::get_background( $background, $variant );
		}

		Fictop_AJAX_Security::send_success_response( $shapes );
	}

	/**
	 * Load the script of the field and of the cover maker.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_script( 'fictopolis-cover-maker', FICTOP_PLUGIN_URL . 'assets/js/fictopolis-cover-maker.js', array( 'jquery', 'wp-i18n' ), FICTOP_VERSION, true );
		wp_set_script_translations( 'fictopolis-cover-maker', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );
		wp_localize_script(
			'fictopolis-cover-maker',
			'fictopCoverMaker',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'fictop_cover_backgrounds' ),
				'properties'  => Fictop_Auto_Cover::COLORS,
				'palettes'    => Fictop_Auto_Cover::PALETTES,
				'backgrounds' => Fictop_Auto_Cover::get_backgrounds(),
				'figures'     => Fictop_Auto_Cover::FIGURES,
				'figureNames' => Fictop_Auto_Cover::get_figure_names(),
				'maxFigures'  => self::MAX_FIGURES,
				'variants'    => self::VARIANTS,
			)
		);
	}

	/**
	 * Show the field where people send a picture or draw a cover.
	 *
	 * @param array $args {
	 *     Options.
	 *
	 *     @type string $field       ID and name of the field with the address of the picture.
	 *     @type string $label       Label.
	 *     @type string $image_url   Picture.
	 *     @type int    $post_id     Story, chapter or series ID. 0 for a new one.
	 *     @type string $title_field ID of the field with the title.
	 *     @type string $plain_cover Cover to show when there is no picture and no drawing.
	 *     @type string $empty_text  Text to show when there is no plain cover either.
	 * }
	 * @return void
	 */
	public static function render_field( $args ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only shows again what the person sent.
		$design     = isset( $_POST[ self::FIELD ] ) ? self::get_submitted() : self::get_design( $args['post_id'] );
		$title      = $args['post_id'] ? get_post_field( 'post_title', $args['post_id'], 'raw' ) : '';
		$can_upload = fictop_current_user_can_add_images();
		$field      = $args['field'];
		$hint_id    = $field . '_hint';
		?>
		<div class="fictop-form-field fictop-cover-field" data-title-field="<?php echo esc_attr( $args['title_field'] ); ?>">
			<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $args['label'] ); ?></label>
			<div class="fictop-cover-field-row">
				<div
					id="<?php echo esc_attr( $field ); ?>_preview"
					class="fictop-cover-field-preview<?php echo $can_upload ? ' fictop-image-dropzone' : ''; ?>"
					data-target="#<?php echo esc_attr( $field ); ?>"
					data-hint="#<?php echo esc_attr( $hint_id ); ?>"
					data-title="<?php esc_attr_e( 'Select a cover image', 'fictopolis' ); ?>"
				>
					<img class="fictop-cover-field-image" src="<?php echo esc_url( $args['image_url'] ); ?>" alt="" hidden>
					<div class="fictop-dropzone-placeholder">
						<div class="fictop-cover-field-drawing"><?php echo $design ? Fictop_Auto_Cover::draw_design( $design, $title ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when drawn. ?></div>
						<div class="fictop-cover-field-plain">
							<?php if ( '' !== $args['plain_cover'] ) : ?>
								<?php echo $args['plain_cover']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when drawn. ?>
							<?php else : ?>
								<span><?php echo esc_html( $args['empty_text'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="fictop-cover-field-choices">
					<p class="fictop-cover-field-state" role="status"></p>
					<div class="fictop-buttons">
						<?php if ( $can_upload ) : ?>
							<button type="button" class="fictop-button secondary" data-cover-action="upload"><?php esc_html_e( 'Send an image', 'fictopolis' ); ?></button>
						<?php endif; ?>
						<button type="button" class="fictop-button secondary" data-cover-action="draw"><?php esc_html_e( 'Draw the cover', 'fictopolis' ); ?></button>
						<button type="button" class="fictop-cover-field-remove" data-cover-action="remove" hidden><?php esc_html_e( 'Remove', 'fictopolis' ); ?></button>
					</div>
					<p class="description" id="<?php echo esc_attr( $hint_id ); ?>"><?php echo $can_upload ? esc_html__( 'You can also drop an image on the cover.', 'fictopolis' ) : ''; ?></p>
					<details<?php echo $can_upload ? '' : ' open'; ?>>
						<summary><?php esc_html_e( 'Use the address of an image', 'fictopolis' ); ?></summary>
						<input type="url" id="<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $field ); ?>" class="fictop-input" value="<?php echo esc_attr( $args['image_url'] ); ?>" placeholder="https://">
					</details>
				</div>
			</div>
			<input type="hidden" name="<?php echo esc_attr( self::FIELD ); ?>" value="<?php echo $design ? esc_attr( wp_json_encode( $design ) ) : ''; ?>">
		</div>
		<?php
		// Outside the form, so that its fields are not sent with the story.
		add_action( 'wp_footer', array( __CLASS__, 'render_maker' ) );
	}

	/**
	 * Show the window where people draw. The script fills in the lists.
	 *
	 * @return void
	 */
	public static function render_maker() {
		$tabs   = array(
			'background' => __( 'Background', 'fictopolis' ),
			'figures'    => __( 'Figures', 'fictopolis' ),
			'colors'     => __( 'Colors', 'fictopolis' ),
		);
		$colors = array(
			__( 'Background', 'fictopolis' ),
			__( 'Title', 'fictopolis' ),
			__( 'First color', 'fictopolis' ),
			__( 'Second color', 'fictopolis' ),
		);
		?>
		<dialog class="fictop-cover-maker" aria-labelledby="fictop-cover-maker-heading">
			<div class="fictop-cover-maker-head">
				<h2 id="fictop-cover-maker-heading"><?php esc_html_e( 'Draw the cover', 'fictopolis' ); ?></h2>
				<button type="button" class="fictop-button secondary" data-maker-action="close"><?php esc_html_e( 'Cancel', 'fictopolis' ); ?></button>
			</div>
			<div class="fictop-cover-maker-body">
				<div class="fictop-cover-maker-side">
					<div class="fictop-cover-maker-stage"></div>
					<div class="fictop-buttons">
						<button type="button" class="fictop-button" data-maker-action="use"><?php esc_html_e( 'Use this cover', 'fictopolis' ); ?></button>
						<button type="button" class="fictop-button secondary" data-maker-action="undo"><?php esc_html_e( 'Undo', 'fictopolis' ); ?></button>
						<button type="button" class="fictop-cover-field-remove" data-maker-action="random"><?php esc_html_e( 'Surprise me', 'fictopolis' ); ?></button>
					</div>
				</div>
				<div class="fictop-cover-maker-tools">
					<div class="fictop-cover-maker-tabs" role="tablist">
						<?php foreach ( $tabs as $tab => $label ) : ?>
							<button type="button" role="tab" id="fictop-cover-tab-<?php echo esc_attr( $tab ); ?>" aria-controls="fictop-cover-panel-<?php echo esc_attr( $tab ); ?>" data-maker-tab="<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
					</div>

					<div id="fictop-cover-panel-background" role="tabpanel" aria-labelledby="fictop-cover-tab-background">
						<div class="fictop-cover-maker-grid" data-maker-list="background"></div>
						<p><button type="button" class="fictop-button secondary" data-maker-action="variant"><?php esc_html_e( 'Change the shapes of this background', 'fictopolis' ); ?></button></p>
						<label><input type="checkbox" data-maker-field="title"> <?php esc_html_e( 'Show the title on the cover', 'fictopolis' ); ?></label>
					</div>

					<div id="fictop-cover-panel-figures" role="tabpanel" aria-labelledby="fictop-cover-tab-figures" hidden>
						<p class="description" data-maker-text="figures"></p>
						<div class="fictop-cover-maker-grid fictop-cover-maker-grid--figures" data-maker-list="figures"></div>
						<div class="fictop-cover-maker-figure" hidden>
							<h3 data-maker-text="figure"></h3>
							<label class="fictop-cover-maker-line"><?php esc_html_e( 'Size', 'fictopolis' ); ?> <input type="range" min="<?php echo esc_attr( (string) self::FIGURE_SIZES[0] ); ?>" max="<?php echo esc_attr( (string) self::FIGURE_SIZES[1] ); ?>" data-maker-field="size"></label>
							<div class="fictop-cover-maker-line">
								<span><?php esc_html_e( 'Color', 'fictopolis' ); ?></span>
								<?php foreach ( array( 2, 3, 1, 0 ) as $index ) : ?>
									<button type="button" class="fictop-cover-maker-swatch" style="background:var(<?php echo esc_attr( Fictop_Auto_Cover::COLORS[ $index ] ); ?>)" aria-label="<?php echo esc_attr( $colors[ $index ] ); ?>" data-maker-color="<?php echo esc_attr( (string) $index ); ?>"></button>
								<?php endforeach; ?>
							</div>
							<div class="fictop-buttons">
								<button type="button" class="fictop-button secondary" data-maker-action="front"><?php esc_html_e( 'Bring to the front', 'fictopolis' ); ?></button>
								<button type="button" class="fictop-button secondary" data-maker-action="delete"><?php esc_html_e( 'Take off the cover', 'fictopolis' ); ?></button>
							</div>
						</div>
					</div>

					<div id="fictop-cover-panel-colors" role="tabpanel" aria-labelledby="fictop-cover-tab-colors" hidden>
						<div class="fictop-cover-maker-grid" data-maker-list="palettes"></div>
						<div class="fictop-cover-maker-own">
							<?php foreach ( $colors as $index => $label ) : ?>
								<label><input type="color" data-maker-own="<?php echo esc_attr( (string) $index ); ?>"> <?php echo esc_html( $label ); ?></label>
							<?php endforeach; ?>
						</div>
						<p class="description" role="status" data-maker-text="contrast"></p>
					</div>
				</div>
			</div>
		</dialog>
		<?php
	}
}
