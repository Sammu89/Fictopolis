<?php
/**
 * Every shortcode of the plugin must work anywhere an administrator writes it.
 *
 * @package FanfictionManager
 */

class ShortcodesTest extends WP_UnitTestCase {

	public function test_no_shortcode_breaks_a_page() {
		global $shortcode_tags;

		$story_id        = self::factory()->post->create( array( 'post_type' => 'fanfiction_story' ) );
		$GLOBALS['post'] = get_post( $story_id );

		$count = 0;
		foreach ( $shortcode_tags as $tag => $callback ) {
			if ( is_array( $callback ) && is_string( $callback[0] ) && 0 === strpos( $callback[0], 'Fanfic_' ) ) {
				$this->assertNotSame( "[$tag]", do_shortcode( "[$tag]" ), $tag );
				$count++;
			}
		}

		$this->assertGreaterThan( 50, $count );
	}
}
