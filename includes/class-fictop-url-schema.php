<?php
/**
 * Fictopolis - URL Schema Configuration
 *
 * Centralized URL slug configuration and management.
 * This file contains the single source of truth for all URL slugs,
 * validation rules, and preview templates. Shared by URL Config page and Setup Wizard.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Fictop_URL_Schema
 *
 * Centralized URL schema configuration and helper methods.
 * Provides a unified registry for all URL slugs with their metadata.
 *
 * @since 1.0.0
 */
class Fictop_URL_Schema {

    /**
     * Get the parts of the addresses that can change
     *
     * The preview has {home}, which is the address of the site with the main address of the plugin, and the
     * keys of other parts.
     *
     * @since 1.0.0
     * @return array[] Label, default and preview of each part.
     */
    public static function get_slug_config() {
        /* translators: title of an example story, shown in its address */
        $title = sanitize_title( __( 'My story', 'fictopolis' ) );
        return array(
            'base'           => array(
                'default' => 'fanfiction',
                'label'   => __( 'Main address', 'fictopolis' ),
                'preview' => '{home}',
            ),
            'story_path'     => array(
                'default' => 'stories',
                'label'   => __( 'Stories', 'fictopolis' ),
                'preview' => '{home}{story_path}/' . $title . '/',
            ),
            'series'         => array(
                'default' => 'series',
                'label'   => __( 'Series', 'fictopolis' ),
                'preview' => '{home}{series}/' . $title . '/',
            ),
            'collection'     => array(
                'default' => 'collections',
                'label'   => __( 'Collections', 'fictopolis' ),
                'preview' => '{home}{collection}/' . $title . '/',
            ),
            'prologue'       => array(
                'default' => 'prologue',
                'label'   => __( 'Prologue', 'fictopolis' ),
                'preview' => '{home}{story_path}/' . $title . '/{prologue}/',
            ),
            'chapter'        => array(
                'default' => 'chapter',
                'label'   => __( 'Chapter', 'fictopolis' ),
                'preview' => '{home}{story_path}/' . $title . '/{chapter}-1/',
            ),
            'epilogue'       => array(
                'default' => 'epilogue',
                'label'   => __( 'Epilogue', 'fictopolis' ),
                'preview' => '{home}{story_path}/' . $title . '/{epilogue}/',
            ),
            'dashboard'      => array(
                'default' => 'dashboard',
                'label'   => __( "Author's dashboard", 'fictopolis' ),
                'preview' => '{home}{dashboard}/',
            ),
            'members'        => array(
                'default' => 'members',
                'label'   => __( 'Member profiles', 'fictopolis' ),
                'preview' => '{home}{members}/username/',
            ),
            'login'          => array(
                'default' => 'login',
                'label'   => __( 'Login', 'fictopolis' ),
                'preview' => '{home}{login}/',
            ),
            'register'       => array(
                'default' => 'register',
                'label'   => __( 'Register', 'fictopolis' ),
                'preview' => '{home}{register}/',
            ),
            'password-reset' => array(
                'default' => 'password-reset',
                'label'   => __( 'Password Reset', 'fictopolis' ),
                'preview' => '{home}{password-reset}/',
            ),
            'error'          => array(
                'default' => 'error',
                'label'   => __( 'Error Page', 'fictopolis' ),
                'preview' => '{home}{error}/',
            ),
            'maintenance'    => array(
                'default' => 'maintenance',
                'label'   => __( 'Maintenance Page', 'fictopolis' ),
                'preview' => '{home}{maintenance}/',
            ),
        );
    }

    /**
     * Options that have one part each. Chapters and system pages share an option.
     */
    const OWN_OPTIONS = array(
        'base'       => 'fictop_base_slug',
        'story_path' => 'fictop_story_path',
        'series'     => 'fictop_series_slug',
        'collection' => 'fictop_collections_slug',
        'dashboard'  => 'fictop_dashboard_slug',
        'members'    => 'fictop_members_slug',
    );

    const CHAPTER_KEYS = array( 'prologue', 'chapter', 'epilogue' );

    /**
     * Get the current value of each part
     *
     * @since 1.0.0
     * @return array<string,string>
     */
    public static function get_current_slugs() {
        $stored = array_merge(
            (array) get_option( 'fictop_system_page_slugs', array() ),
            (array) get_option( 'fictop_chapter_slugs', array() ),
            array_map( 'get_option', self::OWN_OPTIONS )
        );

        $slugs = array();
        foreach ( self::get_slug_config() as $key => $config ) {
            $slugs[ $key ] = ! empty( $stored[ $key ] ) ? $stored[ $key ] : $config['default'];
        }
        return $slugs;
    }

    /**
     * Clean the parts sent by a form. A part that is missing keeps its value.
     *
     * @since 1.0.59
     * @param mixed $submitted Fields of the form.
     * @return array<string,string>
     */
    public static function from_form( $submitted ) {
        $slugs = self::get_current_slugs();
        foreach ( is_array( $submitted ) ? $submitted : array() as $key => $value ) {
            if ( isset( $slugs[ $key ] ) && is_string( $value ) ) {
                $slugs[ $key ] = sanitize_title( $value );
            }
        }
        return $slugs;
    }

    /**
     * Find what is wrong with a set of parts
     *
     * @since 1.0.59
     * @param array<string,string> $slugs         Parts.
     * @param bool                 $use_base_slug Whether the pages are inside a main address.
     * @return string[] Messages. Empty when all is right.
     */
    public static function get_errors( $slugs, $use_base_slug ) {
        $reserved = array(
            'wp-admin', 'wp-content', 'wp-includes', 'wp-login', 'admin', 'login', 'register',
            'page', 'post', 'tag', 'category', 'attachment', 'feed', 'rss', 'rdf', 'atom', 'trackback', 'comments', 'embed',
        );
        if ( ! $use_base_slug ) {
            unset( $slugs['base'] );
        }

        $errors = array();
        $seen   = array();
        foreach ( self::get_slug_config() as $key => $config ) {
            if ( ! isset( $slugs[ $key ] ) ) {
                continue;
            }

            $slug = $slugs[ $key ];
            if ( strlen( $slug ) > 50 || ! preg_match( '/^[a-z0-9\-]+$/', $slug ) ) {
                /* translators: %s: name of a page, such as "Stories" */
                $errors[] = sprintf( __( '%s: write 1 to 50 letters, numbers or hyphens, without other characters.', 'fictopolis' ), $config['label'] );
            } elseif ( isset( $seen[ $slug ] ) ) {
                /* translators: 1 and 2: names of pages, such as "Stories" and "Series" */
                $errors[] = sprintf( __( '%1$s and %2$s cannot have the same address.', 'fictopolis' ), $seen[ $slug ], $config['label'] );
            } elseif ( $slug !== $config['default'] && in_array( $slug, $reserved, true ) ) {
                /* translators: 1: name of a page, such as "Stories", 2: address */
                $errors[] = sprintf( __( '%1$s: WordPress already uses "%2$s". Choose another word.', 'fictopolis' ), $config['label'], $slug );
            }
            $seen[ $slug ] = $config['label'];
        }
        return $errors;
    }

    /**
     * Store a set of parts that has no errors. Old addresses go to the new ones.
     *
     * The caller creates the pages again and flushes the rewrite rules.
     *
     * @since 1.0.59
     * @param array<string,string> $slugs         Parts.
     * @param bool                 $use_base_slug Whether the pages are inside a main address.
     * @return void
     */
    public static function save( $slugs, $use_base_slug ) {
        foreach ( self::get_current_slugs() as $key => $old_slug ) {
            Fictop_Slug_Tracker::add_manual_redirect( $old_slug, 'base' === $key && ! $use_base_slug ? $old_slug : $slugs[ $key ] );
        }

        // An integer, because update_option() does not store false when the option does not exist.
        update_option( 'fictop_use_base_slug', $use_base_slug ? 1 : 0 );
        foreach ( self::OWN_OPTIONS as $key => $option ) {
            update_option( $option, 'base' === $key && ! $use_base_slug ? '' : $slugs[ $key ] );
        }
        update_option( 'fictop_chapter_slugs', array_intersect_key( $slugs, array_flip( self::CHAPTER_KEYS ) ) );
        update_option( 'fictop_system_page_slugs', array_diff_key( $slugs, self::OWN_OPTIONS, array_flip( self::CHAPTER_KEYS ) ) );
        Fictop_URL_Manager::get_instance()->flush_cache();
    }
}
