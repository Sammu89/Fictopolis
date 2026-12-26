<?php
/**
 * Chapter Shortcodes Class
 *
 * Handles all chapter display-related shortcodes.
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.13
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_Chapter
 *
 * Chapter information and display shortcodes.
 *
 * @since 1.0.13
 */
class Fictop_Shortcodes_Chapter {

	/**
	 * Register chapter shortcodes
	 *
	 * @since 1.0.13
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fic-story-title', array( __CLASS__, 'story_title' ) );
		add_shortcode( 'fic-chapter-title', array( __CLASS__, 'chapter_title' ) );
		add_shortcode( 'fic-chapter-published', array( __CLASS__, 'chapter_published' ) );
		add_shortcode( 'fic-chapter-updated', array( __CLASS__, 'chapter_updated' ) );
		add_shortcode( 'fic-chapter-content', array( __CLASS__, 'chapter_content' ) );
		add_shortcode( 'fic-chapter-image', array( __CLASS__, 'fictop_chapter_image' ) );
		add_shortcode( 'fic-chapter-label', array( __CLASS__, 'chapter_label' ) );
		add_shortcode( 'fic-chapter-length', array( __CLASS__, 'chapter_length' ) );
		add_shortcode( 'fic-chapter-translations', array( __CLASS__, 'chapter_translations' ) );
	}

	/**
	 * Custom Chapter Image shortcode
	 *
	 * [fic-chapter-image]
	 *
	 * @since 1.0.26
	 * @param array $atts Shortcode attributes.
	 * @return string Image HTML tag.
	 */
	public static function fictop_chapter_image( $atts ) {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		if ( ! $chapter_id ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'alt'   => get_the_title( $chapter_id ),
			),
			$atts,
			'fic-chapter-image'
		);

		// Sanitize attributes
		$class = 'fictop-chapter-image';
		$alt = esc_attr( $atts['alt'] );

		$image_url = get_post_meta( $chapter_id, '_fictop_chapter_image_url', true );

		if ( empty( $image_url ) ) {
			$cover = Fictop_Cover_Maker::get_html( $chapter_id );
			return $cover ? '<div class="fictop-drawn-cover">' . $cover . '</div>' : '';
		}

		wp_enqueue_style( 'fictop-glightbox' );
		wp_enqueue_script( 'fictop-glightbox' );

		return sprintf(
			'<a href="%1$s" class="fictop-lightbox-trigger" data-type="image"><img src="%1$s" class="%2$s" alt="%3$s" loading="lazy" /></a>',
			esc_url( $image_url ),
			esc_attr( $class ),
			esc_attr( $alt )
		);
	}

	/**
	 * Story title shortcode (for chapter view context)
	 *
	 * Displays the parent story title without a link.
	 * Pass `with-badge` attribute to prepend an inline follow-badge inside the <h1>.
	 *
	 * [fic-story-title]
	 * [fic-story-title with-badge]
	 * [fic-story-title dates="false"] leaves out the dates of the story.
	 *
	 * @since 1.0.13
	 * @param array $atts Shortcode attributes.
	 * @return string Story title.
	 */
	public static function story_title( $atts ) {
		$story_id = Fictop_Shortcodes::get_current_story_id();

		if ( ! $story_id ) {
			return '';
		}

		$story_title = get_the_title( $story_id );
		if ( empty( $story_title ) ) {
			return '';
		}

		// Detect `with-badge` as either a valueless attr ([shortcode with-badge])
		// or a keyed attr ([shortcode with-badge="1"]).
		$raw = (array) $atts;
		$show_badge = isset( $raw['with-badge'] ) || in_array( 'with-badge', $raw, true );

		$badge = '';
		if ( $show_badge ) {
			$badge = sprintf(
				'<span class="fictop-badge fictop-badge--icon" data-badge-type="icon" data-badge-icon="following" data-badge-story-id="%1$d" style="display:none;" aria-label="%2$s" title="%2$s"><span class="dashicons dashicons-heart" aria-hidden="true"></span><span class="screen-reader-text">%3$s</span></span>',
				absint( $story_id ),
				esc_attr__( 'Following', 'fictopolis' ),
				esc_html__( 'Following', 'fictopolis' )
			);
		}

		$is_story_view   = is_singular( 'fictopolis_story' );
		$is_chapter_view = is_singular( 'fictopolis_chapter' );

		$featured_badge = Fictop_Featured_Stories::render_star_badge( $story_id );
		$title_markup = $featured_badge . $badge . esc_html( $story_title );

		if ( $is_story_view || $is_chapter_view ) {
			$side_content = self::build_story_title_side_content( $story_id, $is_story_view, $is_chapter_view );

			$author_id_for_avatar = (int) get_post_field( 'post_author', $story_id );

			if ( $is_story_view ) {
				$author_link      = trim( (string) do_shortcode( '[fic-story-author]' ) );
				$publication_date = trim( (string) do_shortcode( '[fic-story-published]' ) );
				$avatar_html      = function_exists( 'fictop_get_author_avatar_or_icon' )
					? fictop_get_author_avatar_or_icon( $author_id_for_avatar, 20 )
					: '<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>';

				$meta_content = '<div class="fictop-story-meta"><span class="fictop-story-author">' . $avatar_html . ' ' . $author_link . '</span>';
				if ( ! isset( $raw['dates'] ) || 'false' !== $raw['dates'] ) {
					$meta_content .= '<span class="fictop-story-date">' .
						/* translators: %s: date */
						sprintf( esc_html__( 'Created on %s', 'fictopolis' ), $publication_date ) . '</span>' .
						'<span class="fictop-story-date">' .
						/* translators: %s: date */
						sprintf( esc_html__( 'Updated: %s', 'fictopolis' ), do_shortcode( '[fic-story-updated]' ) ) . '</span>';
				}
				$meta_content .= '</div>';

				return '<div class="fictop-story-title-row">' .
					'<div class="fictop-story-title-main">' .
						'<h1 class="fictop-title fictop-story-title">' . $title_markup . '</h1>' .
						$meta_content .
					'</div>' .
					$side_content .
				'</div>';
			}

			// In chapter view: render story title as a secondary element (no h1, no badges).
		// Story title becomes a clickable link back to the story page.
		$story_url      = get_permalink( $story_id );
		$author_link_ch = trim( (string) do_shortcode( '[fic-story-author]' ) );
			$avatar_html_ch = function_exists( 'fictop_get_author_avatar_or_icon' )
				? fictop_get_author_avatar_or_icon( $author_id_for_avatar, 20 )
				: '<span class="dashicons dashicons-admin-users" aria-hidden="true"></span>';

			$chapter_author_meta = '<div class="fictop-story-meta">' .
				'<span class="fictop-story-author">' . $avatar_html_ch . ' ' . $author_link_ch . '</span>' .
			'</div>';

			$story_title_link = '<a href="' . esc_url( $story_url ) . '" class="fictop-story-title-link">' . esc_html( $story_title ) . '</a>';

			return '<div class="fictop-story-title-row">' .
				'<div class="fictop-story-title-main">' .
					'<p class="fictop-chapter-story-context">' . $story_title_link . '</p>' .
					$chapter_author_meta .
				'</div>' .
				$side_content .
			'</div>';
		}

		return $title_markup;
	}

	/**
	 * Build status/actions container for story title row.
	 *
	 * @since 2.2.0
	 * @param int  $story_id Story ID.
	 * @param bool $is_story_view Whether current context is story view.
	 * @param bool $is_chapter_view Whether current context is chapter view.
	 * @return string HTML content.
	 */
	private static function build_story_title_side_content( $story_id, $is_story_view, $is_chapter_view ) {
		$actions = '';

		$status_badge = '';
		if ( $is_story_view ) {
			$statuses = get_the_terms( $story_id, 'fictopolis_status' );
			if ( $statuses && ! is_wp_error( $statuses ) ) {
				$status      = reset( $statuses );
				$status_slug = sanitize_html_class( $status->slug );
				$status_badge = sprintf(
					'<span class="fictop-botaozinho status status-%1$s" role="status" aria-label="%2$s"><strong>%3$s</strong></span>',
					esc_attr( $status_slug ),
					/* translators: %s: story status */
					esc_attr( sprintf( __( 'Story status: %s', 'fictopolis' ), $status->name ) ),
					esc_html( $status->name )
				);
			}
		}

		if ( '' === $status_badge && '' === $actions ) {
			return '';
		}

		return '<div class="fictop-story-title-side">' .
			$status_badge .
			( '' !== $actions ? '<div class="fictop-story-title-edit">' . $actions . '</div>' : '' ) .
		'</div>';
	}

	/**
	 * Chapter title shortcode
	 *
	 * Displays the chapter title without a link. If the chapter has no title,
	 * returns the chapter label instead (e.g., "Prologue", "Chapter 1").
	 * Pass `with-badge` attribute to prepend an inline bookmarked-badge before the title text.
	 *
	 * [fic-chapter-title]
	 * [fic-chapter-title with-badge]
	 *
	 * @since 1.0.13
	 * @param array $atts Shortcode attributes.
	 * @return string Chapter title or label.
	 */
	public static function chapter_title( $atts ) {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		// Detect `with-badge` as either a valueless attr or a keyed attr.
		$raw = (array) $atts;
		$show_badge = isset( $raw['with-badge'] ) || in_array( 'with-badge', $raw, true );

		$badges = '';
		if ( $show_badge ) {
			$story_id = Fictop_Shortcodes::get_current_story_id();
			if ( $story_id ) {
				// Bookmark badge — hidden by default, shown via JS localStorage
				$badges .= sprintf(
					'<span class="fictop-badge fictop-badge--icon" data-badge-type="icon" data-badge-icon="bookmarked" data-badge-story-id="%1$d" data-badge-chapter-id="%2$d" style="display:none;" aria-label="%3$s" title="%3$s"><span class="dashicons dashicons-heart" aria-hidden="true"></span><span class="screen-reader-text">%4$s</span></span>',
					absint( $story_id ),
					absint( $chapter_id ),
					esc_attr__( 'Bookmarked', 'fictopolis' ),
					esc_html__( 'Bookmarked', 'fictopolis' )
				);
				// Read indicator — same as chapter nav, opacity 0 until JS marks it read
				$badges .= sprintf(
					'<span class="fictop-read-indicator" data-story-id="%1$d" data-chapter-id="%2$d" data-read-revision="%3$s" aria-label="%4$s" title="%4$s"></span>',
					absint( $story_id ),
					absint( $chapter_id ),
					esc_attr( fictop_get_chapter_content_updated_date( $chapter_id ) ),
					esc_attr__( 'Read', 'fictopolis' )
				);
			}
		}

		$chapter_title = get_the_title( $chapter_id );

		// If no title, return chapter label instead
		if ( empty( $chapter_title ) ) {
			$chapter_type   = get_post_meta( $chapter_id, '_fictop_chapter_type', true );
			$chapter_number = get_post_meta( $chapter_id, '_fictop_chapter_number', true );

			if ( 'prologue' === $chapter_type ) {
				return $badges . esc_html__( 'Prologue', 'fictopolis' );
			} elseif ( 'epilogue' === $chapter_type ) {
				return $badges . esc_html__( 'Epilogue', 'fictopolis' );
			} else {
				/* translators: %s: chapter number */
				return $badges . esc_html( sprintf( __( 'Chapter %s', 'fictopolis' ), $chapter_number ) );
			}
		}

		return $badges . esc_html( $chapter_title );
	}

	/**
	 * Chapter label shortcode, such as "Chapter 1"
	 *
	 * A chapter without a title shows its label as the title, so there is nothing to add.
	 *
	 * [fic-chapter-label]
	 *
	 * @since 1.0.39
	 * @return string
	 */
	public static function chapter_label() {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		if ( ! $chapter_id || '' === get_the_title( $chapter_id ) ) {
			return '';
		}

		return '<p class="fictop-chapter-label">' . esc_html( Fictop_Shortcodes_Navigation::get_chapter_label( $chapter_id ) ) . '</p>';
	}

	/**
	 * Chapter length shortcode: words and reading time, at 200 words per minute
	 *
	 * [fic-chapter-length]
	 *
	 * @since 1.0.39
	 * @return string
	 */
	public static function chapter_length() {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		$words      = $chapter_id ? fictop_count_words( get_post_field( 'post_content', $chapter_id ) ) : 0;
		if ( ! $words ) {
			return '';
		}

		$minutes = (int) ceil( $words / 200 );

		return '<span class="fictop-chapter-words">' .
			/* translators: %s: number of words */
			esc_html( sprintf( _n( '%s word', '%s words', $words, 'fictopolis' ), number_format_i18n( $words ) ) ) .
			'</span><span class="fictop-chapter-reading-time">' .
			/* translators: %s: number of minutes */
			esc_html( sprintf( _n( '%s min read', '%s min read', $minutes, 'fictopolis' ), number_format_i18n( $minutes ) ) ) .
			'</span>';
	}

	/**
	 * Chapter published date shortcode
	 *
	 * Displays the chapter publication date (without time)
	 *
	 * [fic-chapter-published]
	 *
	 * @since 1.0.13
	 * @param array $atts Shortcode attributes.
	 * @return string Published date HTML.
	 */
	public static function chapter_published( $atts ) {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		$published_date = get_the_date( get_option( 'date_format' ), $chapter_id );
		$published_datetime = get_the_date( 'Y-m-d', $chapter_id );

		return sprintf(
			'<time class="fictop-published-date" datetime="%s" itemprop="datePublished">%s</time>',
			esc_attr( $published_datetime ),
			esc_html( $published_date )
		);
	}

	/**
	 * Chapter updated date shortcode
	 *
	 * Displays the chapter last modified date (only if different from published date)
	 *
	 * [fic-chapter-updated]
	 * [fic-chapter-updated with-label] adds "Updated" before the date.
	 *
	 * @since 1.0.13
	 * @param array $atts Shortcode attributes.
	 * @return string Updated date HTML or empty string.
	 */
	public static function chapter_updated( $atts ) {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		$published_timestamp = get_post_time( 'U', false, $chapter_id );
		$updated_datetime    = fictop_get_chapter_content_updated_date( $chapter_id );
		$modified_timestamp  = $updated_datetime ? strtotime( $updated_datetime ) : false;

		// Only show if modified date is different from published date (more than 1 day difference)
		if ( false === $modified_timestamp || abs( $modified_timestamp - $published_timestamp ) < DAY_IN_SECONDS ) {
			return '';
		}

		$modified_date = wp_date( get_option( 'date_format' ), $modified_timestamp );
		$modified_datetime = gmdate( 'Y-m-d', $modified_timestamp );

		// A shortcode attribute without a value comes as a value of the list.
		$with_label = in_array( 'with-label', (array) $atts, true );

		$time = sprintf(
			'<time class="fictop-updated-date" datetime="%s" itemprop="dateModified">%s</time>',
			esc_attr( $modified_datetime ),
			esc_html( $modified_date )
		);

		return $with_label
			? '<span class="fictop-updated">' . sprintf( /* translators: %s: date */ esc_html__( 'Updated %s', 'fictopolis' ), $time ) . '</span>'
			: $time;
	}

	/**
	 * Chapter content shortcode
	 *
	 * Displays the chapter content
	 *
	 * [fic-chapter-content]
	 *
	 * @since 1.0.13
	 * @param array $atts Shortcode attributes.
	 * @return string Chapter content.
	 */
	public static function chapter_content( $atts ) {
		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();

		if ( ! $chapter_id ) {
			return '';
		}

		$chapter = get_post( $chapter_id );

		if ( ! $chapter ) {
			return '';
		}

		// Apply the_content filters (including wpautop, embeds, etc.)
		$content = apply_filters( 'the_content', $chapter->post_content );

		// Author's Notes
		$notes_enabled  = get_post_meta( $chapter_id, '_fictop_author_notes_enabled', true );
		$notes_position = get_post_meta( $chapter_id, '_fictop_author_notes_position', true ) ?: 'below';
		$notes_raw      = get_post_meta( $chapter_id, '_fictop_author_notes', true );

		if ( '1' === $notes_enabled && ! empty( $notes_raw ) ) {
			$notes_html = '<aside class="fictop-author-notes">'
				. '<h4 class="fictop-author-notes-title">' . esc_html__( "Author's Notes", 'fictopolis' ) . '</h4>'
				. '<div class="fictop-author-notes-content">' . wp_kses_post( wpautop( $notes_raw ) ) . '</div>'
				. '</aside>';
			$content = ( 'above' === $notes_position ) ? $notes_html . $content : $content . $notes_html;
		}

		return self::add_reading_tools( $content );
	}

	/**
	 * Add the text size buttons and the reading mode to the chapter content.
	 *
	 * The small script applies the saved size before the browser draws the text,
	 * so the text does not jump.
	 *
	 * The reading mode window is a native dialog, which the browser draws above the whole
	 * page, so it hides everything else in any theme. While it is open, the
	 * script moves the chapter content into it.
	 *
	 * @since 1.0.26
	 * @param string $content Chapter content.
	 * @return string
	 */
	private static function add_reading_tools( $content ) {
		$has_reading_mode = Fictop_Settings::get_setting( 'enable_reading_mode', true );
		$title            = self::chapter_title( array() );

		ob_start();
		// Runs before the text is drawn, so the size that the reader chose does not make the page jump.
		wp_print_inline_script_tag( '(function(style){try{[["size","px"],["width","ch"]].forEach(function(item){var value=parseInt(localStorage.getItem("fictop_reading_"+item[0]),10);if(value){style.setProperty("--fictop-reading-"+item[0],value+item[1]);}});}catch(error){}})(document.documentElement.style);' );
		?>
		<div class="fictop-reading-tools">
			<?php self::render_reading_steps( 'size' ); ?>
			<?php if ( $has_reading_mode ) : ?>
			<button type="button" class="fictop-reading-mode-open" data-fictop-reading-mode-open aria-label="<?php esc_attr_e( 'Reading mode', 'fictopolis' ); ?>" title="<?php esc_attr_e( 'Reading mode', 'fictopolis' ); ?>">
				<span class="dashicons dashicons-book-alt" aria-hidden="true"></span>
			</button>
			<?php endif; ?>
		</div>
		<?php if ( ! $has_reading_mode ) : ?>
			<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php return ob_get_clean(); ?>
		<?php endif; ?>
		<div class="fictop-reading-mode-text"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<dialog class="fictop-reading-mode" data-story-id="<?php echo esc_attr( Fictop_Shortcodes::get_current_story_id() ); ?>" aria-label="<?php echo esc_attr( wp_strip_all_tags( $title ) ); ?>">
			<div class="fictop-reading-mode-bar">
				<?php self::render_reading_steps( 'size' ); ?>
				<?php self::render_reading_steps( 'width' ); ?>
				<button type="button" class="fictop-reading-mode-close" data-fictop-reading-mode-close aria-label="<?php esc_attr_e( 'Exit reading mode', 'fictopolis' ); ?>" title="<?php esc_attr_e( 'Exit reading mode', 'fictopolis' ); ?>">&times;</button>
			</div>
			<div class="fictop-reading-mode-page" tabindex="-1" autofocus>
				<h2 class="fictop-reading-mode-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<div class="fictop-chapter-navigation"><?php echo Fictop_Shortcodes_Navigation::chapters_nav( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			</div>
		</dialog>
		<?php
		return ob_get_clean();
	}

	/**
	 * Print the two buttons that change the size or the width of the text.
	 *
	 * @since 1.0.32
	 * @param string $property size or width.
	 * @return void
	 */
	private static function render_reading_steps( $property ) {
		$steps = array(
			'size'  => array(
				-1 => array( __( 'Smaller text', 'fictopolis' ), 'A&minus;' ),
				1  => array( __( 'Larger text', 'fictopolis' ), 'A+' ),
			),
			'width' => array(
				-1 => array( __( 'Narrower text', 'fictopolis' ), '&rarr;&#8239;&larr;' ),
				1  => array( __( 'Wider text', 'fictopolis' ), '&larr;&#8239;&rarr;' ),
			),
		);

		echo '<span class="fictop-reading-steps fictop-reading-steps-' . esc_attr( $property ) . '">';
		foreach ( $steps[ $property ] as $step => list( $label, $sign ) ) {
			printf(
				'<button type="button" class="fictop-reading-step" data-fictop-reading-%1$s="%2$d" aria-label="%3$s" title="%3$s">%4$s</button>',
				esc_attr( $property ),
				(int) $step,
				esc_attr( $label ),
				$sign // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed text above.
			);
		}
		echo '</span>';
	}

	/**
	 * Chapter translations shortcode
	 *
	 * [fic-chapter-translations]
	 *
	 * Displays links to translated sibling chapters matched by chapter structure
	 * (type + number) across translated sibling stories.
	 *
	 * Returns empty when language/translations are disabled or no matches exist.
	 *
	 * @since 1.5.1
	 * @return string
	 */
	public static function chapter_translations() {
		if ( ! class_exists( 'Fictop_Translations' ) || ! Fictop_Translations::is_enabled() ) {
			return '';
		}

		$chapter_id = Fictop_Shortcodes::get_current_chapter_id();
		if ( ! $chapter_id ) {
			return '';
		}

		$siblings = Fictop_Translations::get_chapter_translation_siblings( $chapter_id );
		if ( empty( $siblings ) ) {
			return '';
		}

		$count = count( $siblings );

		ob_start();
		?>
		<div class="fictop-story-translations fictop-chapter-translations" aria-label="<?php esc_attr_e( 'Available chapter translations', 'fictopolis' ); ?>">
			<span class="dashicons dashicons-translation" aria-hidden="true"></span>
			<strong><?php esc_html_e( 'This chapter is also available in:', 'fictopolis' ); ?></strong>
			<?php if ( 1 === $count ) : ?>
				<?php $sibling = $siblings[0]; ?>
				<a href="<?php echo esc_url( $sibling['permalink'] ); ?>" class="fictop-translation-link">
					<?php echo esc_html( $sibling['language_label'] ); ?>
				</a>
			<?php else : ?>
				<select class="fictop-translations-dropdown" onchange="if(this.value)window.location.href=this.value">
					<option value=""><?php esc_html_e( 'Select language...', 'fictopolis' ); ?></option>
					<?php foreach ( $siblings as $sibling ) : ?>
						<option value="<?php echo esc_url( $sibling['permalink'] ); ?>">
							<?php echo esc_html( $sibling['language_label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

}
