<?php
/**
 * Fanfiction Page Template
 *
 * Captures and analyzes header output to detect semantic tags (<main>, <article>, <h1>).
 * Ensures proper HTML5 semantics without duplicates.
 * Caches detections per theme and version with proper invalidation.
 *
 * @package Fictopolis
 * @subpackage Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get current theme and version for caching
$fictop_current_theme = get_template();
$fictop_theme_version = wp_get_theme()->get( 'Version' );
$fictop_transient_key = 'fictop_theme_detections_' . md5( $fictop_current_theme . $fictop_theme_version );
$fictop_is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
$fictop_block_header_markup = '';
$fictop_block_footer_markup = '';
$fictop_use_block_shell = false;

if ( $fictop_is_block_theme ) {
	$fictop_block_header_markup = trim( (string) do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ) );
	$fictop_block_footer_markup = trim( (string) do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ) );
	$fictop_use_block_shell = ( '' !== $fictop_block_header_markup && '' !== $fictop_block_footer_markup );
}

// Render theme header/footer in a way that works for both classic and block themes.
$fictop_render_theme_header = static function() use ( $fictop_use_block_shell, $fictop_block_header_markup ) {
	if ( $fictop_use_block_shell ) {
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<?php wp_head(); ?>
		</head>
		<body <?php body_class(); ?>>
		<?php
		if ( function_exists( 'wp_body_open' ) ) {
			wp_body_open();
		}
		// WordPress puts the templates of block themes in this element, and the themes give it the side margins
		echo '<div class="wp-site-blocks">';
		echo $fictop_block_header_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}

	get_header();
};

$fictop_render_theme_footer = static function() use ( $fictop_use_block_shell, $fictop_block_footer_markup ) {
	if ( $fictop_use_block_shell ) {
		echo $fictop_block_footer_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
		wp_footer();
		?>
		</body>
		</html>
		<?php
		return;
	}

	get_footer();
};

$fictop_has_main = false;
$fictop_has_article = false;
$fictop_has_h1 = false;
$fictop_need_header_modification = false;
$fictop_header_output = null;

if ( $fictop_use_block_shell ) {
	// For block themes, render once with proper document shell.
	$fictop_render_theme_header();
} else {
	// Check for cached detections
	$fictop_detections = get_transient( $fictop_transient_key );

	if ( false === $fictop_detections ) {
		// Capture header output for detection
		ob_start();
		$fictop_render_theme_header();
		$fictop_header_output = ob_get_clean();

		// Detect tags in header using proper regex
		$fictop_has_main    = (bool) preg_match( '/<main\b/i', $fictop_header_output );
		$fictop_has_article = (bool) preg_match( '/<article\b/i', $fictop_header_output );
		$fictop_has_h1      = (bool) preg_match( '/<h1\b/i', $fictop_header_output );

		// Cache detections
		$fictop_detections = array(
			'has_main'    => $fictop_has_main,
			'has_article' => $fictop_has_article,
			'has_h1'      => $fictop_has_h1,
		);
		set_transient( $fictop_transient_key, $fictop_detections, YEAR_IN_SECONDS );

		// Store the transient key for invalidation
		$fictop_all_keys = get_option( 'fictop_detection_transients', array() );
		if ( ! in_array( $fictop_transient_key, $fictop_all_keys, true ) ) {
			$fictop_all_keys[] = $fictop_transient_key;
			update_option( 'fictop_detection_transients', $fictop_all_keys );
		}

		$fictop_need_header_modification = $fictop_has_h1;
	} else {
		// Use cached detections
		$fictop_has_main    = $fictop_detections['has_main'];
		$fictop_has_article = $fictop_detections['has_article'];
		$fictop_has_h1      = $fictop_detections['has_h1'];

		$fictop_need_header_modification = $fictop_has_h1;
		$fictop_header_output = null; // Will capture if needed
	}

	// Only capture and modify header if we need to strip H1s
	if ( $fictop_need_header_modification ) {
		if ( null === $fictop_header_output ) {
			ob_start();
			$fictop_render_theme_header();
			$fictop_header_output = ob_get_clean();
		}

		// Remove H1 tags that match the page title (fast regex approach)
		$fictop_page_title = preg_quote( get_the_title(), '/' );
		$fictop_header_output = preg_replace(
			'/<h1[^>]*>\s*' . $fictop_page_title . '\s*<\/h1>/i',
			'',
			$fictop_header_output
		);

		echo $fictop_header_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} elseif ( null !== $fictop_header_output ) {
		// WordPress loads header.php only once, so print the header captured for detection
		echo $fictop_header_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		// No modification needed, just output header directly
		$fictop_render_theme_header();
	}
}

$fictop_content_template = apply_filters( 'fictop_content_template', '' );
$fictop_column_area      = Fictop_Columns::get_current_area( $fictop_content_template );
$fictop_layout_class     = '' === $fictop_column_area ? 'fictop-without-column' : 'fictop-with-column fictop-column-' . Fictop_Columns::get_side();

// Decide main tag and attributes
$fictop_main_tag = $fictop_has_main ? 'div' : 'main';
if ( $fictop_has_main ) {
    $fictop_main_id = 'primary';
    $fictop_main_class = 'fictopolis-page-content';
    $fictop_main_role = '';
} else {
    $fictop_main_id = 'primary';
    $fictop_main_class = 'fictopolis-page-content';
    $fictop_main_role = ' role="main"';
}
?>
<<?php echo esc_html( $fictop_main_tag ); ?> id="<?php echo esc_attr( $fictop_main_id ); ?>" class="<?php echo esc_attr( $fictop_main_class ); ?>"<?php echo $fictop_main_role; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
    <div id="fictopolis-wrapper" class="fictopolis-page-wrapper <?php echo esc_attr( $fictop_layout_class ); ?>">
        <div class="fictopolis-page-main">
            <?php
            while ( have_posts() ) :
                the_post();

                // Open article if not in header
                if ( ! $fictop_has_article ) :
            ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class( 'fictopolis-page' ); ?>>
            <?php
                endif;
            ?>
                <div class="entry-content">
                    <?php
                    if ( ! empty( $fictop_content_template ) ) {
                        $fictop_content_template_path = '';

                        // Check theme first
                        $fictop_theme_template = locate_template( array(
                            'fictopolis/' . $fictop_content_template,
                            $fictop_content_template,
                        ) );

                        if ( $fictop_theme_template ) {
                            $fictop_content_template_path = $fictop_theme_template;
                        } else {
                            // Check plugin directory
                            $fictop_plugin_template = FICTOP_PLUGIN_DIR . 'templates/' . $fictop_content_template;
                            if ( file_exists( $fictop_plugin_template ) ) {
                                $fictop_content_template_path = $fictop_plugin_template;
                            }
                        }

                        if ( $fictop_content_template_path ) {
                            // Set flag to allow template to load its content
                            $fictop_load_template = true;
                            include $fictop_content_template_path;
                        } else {
                            the_content();
                        }
                    } else {
                        // The theme does not print the title here, so print it when the content has none.
                        $fictop_page_content = apply_filters( 'the_content', get_the_content() );
                        $fictop_page_content = str_replace( ']]>', ']]&gt;', $fictop_page_content );
                        if ( ! is_front_page() && ! preg_match( '/<h1\b|class="fictop-home/', $fictop_page_content ) ) {
                            the_title( '<header class="fictop-page-header"><h1 class="fictop-title fictop-page-title">', '</h1></header>' );
                        }
                        echo $fictop_page_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        wp_link_pages(
                            array(
                                'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'fictopolis' ),
                                'after'  => '</div>',
                            )
                        );
                    }
                    ?>
                </div>
            <?php
                // Close article if we opened it
                if ( ! $fictop_has_article ) :
            ?>
            </article>
            <?php
                endif;
            endwhile;
            ?>
        </div>
        
        <?php if ( '' !== $fictop_column_area ) : ?>
        <aside class="fictop-column">
            <?php dynamic_sidebar( $fictop_column_area ); ?>
        </aside>
        <?php endif; ?>
    </div>
</<?php echo esc_html( $fictop_main_tag ); ?>>
<?php
$fictop_render_theme_footer();
