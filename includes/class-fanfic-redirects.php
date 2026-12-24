<?php
/**
 * 301 Redirect Handler
 *
 * Handles 301 redirects for renamed system pages
 *
 * @package Fanfiction_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Fanfic_Redirects {

    /**
     * Initialize the class
     */
    public static function init() {
        add_action( 'template_redirect', array( __CLASS__, 'handle_redirects' ), 1 );
    }

    /**
     * Redirect a page that does not exist to its new address.
     */
    public static function handle_redirects() {
        if ( ! is_404() ) {
            return;
        }

        $new_url = self::get_new_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) );
        if ( $new_url ) {
            wp_safe_redirect( $new_url, 301 );
            exit;
        }
    }

    /**
     * Get the current address of a URL that has old slugs.
     *
     * @param string $request_uri Path and query of the request.
     * @return string New URL, or an empty string when no slug changed.
     */
    public static function get_new_url( $request_uri ) {
        $redirects = get_option( 'fanfic_slug_redirects', array() );
        $home_path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
        $path      = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );

        // The site can be in a subdirectory.
        if ( '' !== $home_path && 0 === strpos( $path . '/', $home_path . '/' ) ) {
            $path = trim( substr( $path, strlen( $home_path ) ), '/' );
        }

        $segments = explode( '/', $path );
        foreach ( $segments as $index => $segment ) {
            if ( isset( $redirects[ $segment ]['new_slug'] ) ) {
                $segments[ $index ] = $redirects[ $segment ]['new_slug'];
            }
        }

        $new_path = implode( '/', $segments );
        if ( $new_path === $path ) {
            return '';
        }

        $query = (string) wp_parse_url( $request_uri, PHP_URL_QUERY );
        return home_url( user_trailingslashit( '/' . $new_path ) ) . ( '' === $query ? '' : '?' . $query );
    }

    /**
     * Get count of active redirects
     *
     * @return int Number of active redirects
     */
    public static function get_redirect_count() {
        $redirects = get_option( 'fanfic_slug_redirects', array() );
        return count( $redirects );
    }

    /**
     * Get all redirects with formatted info
     *
     * @return array Formatted redirect info
     */
    public static function get_redirect_info() {
        $redirects = get_option( 'fanfic_slug_redirects', array() );
        $info = array();

        foreach ( $redirects as $old_slug => $data ) {
            $new_slug = isset( $data['new_slug'] ) ? $data['new_slug'] : $data;
            $timestamp = isset( $data['timestamp'] ) ? $data['timestamp'] : 0;
            $expires = $timestamp ? wp_date( 'Y-m-d', strtotime( '+3 months', $timestamp ) ) : __( 'Unknown', 'fanfiction-manager' );

            $info[] = array(
                'old_slug' => $old_slug,
                'new_slug' => $new_slug,
                'created'  => $timestamp ? wp_date( 'Y-m-d H:i:s', $timestamp ) : __( 'Unknown', 'fanfiction-manager' ),
                'expires'  => $expires,
            );
        }

        return $info;
    }
}
