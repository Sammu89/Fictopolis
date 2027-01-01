<?php
/**
 * Template: list of all the stories
 *
 * @package Fictopolis
 * @since 1.0.69
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

fictop_render_breadcrumb( 'stories' );
?>
<header class="fictop-page-header">
	<h1 class="fictop-title fictop-page-title"><?php echo esc_html( get_the_title() ); ?></h1>
</header>
<?php
echo do_shortcode( '[fictopolis-search-bar][fictopolis-search-results]' );
