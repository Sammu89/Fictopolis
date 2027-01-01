<?php
/**
 * Settings Transfer Class
 *
 * Copies the settings, the pages, the layouts and the classification lists of the plugin to another site.
 *
 * @package Fictopolis
 * @since 2.15.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Settings_Transfer
 *
 * The file is JSON. It never has the reCAPTCHA keys, which belong to one
 * domain, nor the addresses of the pages, which belong to each site.
 *
 * @since 2.15.0
 */
class Fictop_Settings_Transfer {

	/**
	 * Kind of file, in the manifest.
	 */
	const KIND = 'settings';

	/**
	 * Get everything that goes to the file
	 *
	 * @since 2.15.0
	 * @return array
	 */
	public static function export() {
		$settings = array();
		foreach ( array_keys( self::get_options() ) as $option ) {
			$value = get_option( $option, null );
			if ( null !== $value ) {
				$settings[ $option ] = $value;
			}
		}
		// Whether the site is closed for maintenance is about now, not a setting to copy.
		unset( $settings[ Fictop_Settings::OPTION_NAME ]['maintenance_mode'] );

		return Fictop_Export::get_manifest( self::KIND ) + array(
			'settings' => $settings,
			'pages'    => self::get_pages(),
			'layouts'  => Fictop_Own_Layouts::export(),
			'lists'    => self::get_lists(),
		);
	}

	/**
	 * Replace the settings of this site and complete its lists
	 *
	 * Nothing is deleted from the lists, because stories may use it.
	 *
	 * @since 2.15.0
	 * @param array $data Content of the file.
	 * @return array{settings:int,pages:int,layouts:int,added:int,updated:int}
	 */
	public static function import( $data ) {
		// Before the settings, which can only choose a layout that exists.
		$layouts = Fictop_Own_Layouts::import( isset( $data['layouts'] ) ? $data['layouts'] : array() );
		$pages   = self::import_pages( isset( $data['pages'] ) ? $data['pages'] : array() );

		$values = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		$count  = 0;

		foreach ( self::get_options() as $option => $sanitize ) {
			if ( ! array_key_exists( $option, $values ) ) {
				continue;
			}
			$value = call_user_func( $sanitize, $values[ $option ] );
			if ( null !== $value ) {
				update_option( $option, $value );
				++$count;
			}
		}

		$lists = self::import_lists( isset( $data['lists'] ) && is_array( $data['lists'] ) ? $data['lists'] : array(), true );
		Fictop_Cache::clear_all();

		return array(
			'settings' => $count,
			'pages'    => $pages,
			'layouts'  => $layouts,
		) + $lists;
	}

	/**
	 * Get the titles and the texts of the pages of the plugin
	 *
	 * @since 1.0.76
	 * @return array<string,array{title:string,content:string}>
	 */
	private static function get_pages() {
		$pages = array();
		foreach ( self::get_page_posts() as $key => $post ) {
			$pages[ $key ] = array(
				'title'   => $post->post_title,
				'content' => $post->post_content,
			);
		}

		return $pages;
	}

	/**
	 * Get the pages of the plugin on this site
	 *
	 * @since 1.0.76
	 * @return array<string,WP_Post>
	 */
	private static function get_page_posts() {
		$ids = array_intersect_key( (array) get_option( 'fictop_system_page_ids', array() ), array_flip( Fictop_Templates::REQUIRED_PAGES ) );

		return array_filter( array_map( 'get_post', array_filter( $ids ) ) );
	}

	/**
	 * Replace the titles and the texts of the pages of the plugin. Their addresses stay.
	 *
	 * @since 1.0.76
	 * @param mixed $pages Pages, from get_pages().
	 * @return int Number of pages changed.
	 */
	private static function import_pages( $pages ) {
		$count = 0;
		foreach ( self::get_page_posts() as $key => $post ) {
			if ( ! isset( $pages[ $key ]['title'], $pages[ $key ]['content'] ) || ! is_string( $pages[ $key ]['title'] ) || ! is_string( $pages[ $key ]['content'] ) ) {
				continue;
			}
			$title   = sanitize_text_field( $pages[ $key ]['title'] );
			$content = wp_kses_post( $pages[ $key ]['content'] );
			if ( '' === $title || ( $title === $post->post_title && $content === $post->post_content ) ) {
				continue;
			}
			$result = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_title'   => $title,
						'post_content' => $content,
					)
				)
			);
			$count += $result ? 1 : 0;
		}

		return $count;
	}

	/**
	 * Get the copied options, with the function that cleans each one
	 *
	 * The function returns null for a value to ignore.
	 *
	 * @since 2.15.0
	 * @return array<string,callable>
	 */
	private static function get_options() {
		$sanitize_switch = function ( $value ) {
			return $value && '0' !== $value ? '1' : '0';
		};

		return array(
			Fictop_Settings::OPTION_NAME        => function ( $value ) {
				if ( ! is_array( $value ) ) {
					return null;
				}
				$value['maintenance_mode'] = Fictop_Settings::get_setting( 'maintenance_mode', false );
				return Fictop_Settings::sanitize_settings( array_filter( $value, 'is_scalar' ) );
			},
			Fictop_Appearance::OPTION_NAME      => array( 'Fictop_Appearance', 'sanitize' ),
			Fictop_Home::OPTION_NAME            => array( 'Fictop_Home', 'sanitize' ),
			Fictop_Layouts::OPTION_NAME         => array( 'Fictop_Layouts', 'sanitize' ),
			Fictop_Display::OPTION_NAME         => array( __CLASS__, 'sanitize_display' ),
			Fictop_Email_Templates::OPTION_NAME => array( __CLASS__, 'sanitize_email_templates' ),
			Fictop_Email_Templates::OFF_OPTION  => array( 'Fictop_Email_Templates', 'sanitize_off' ),
			'fictop_show_sidebar'               => $sanitize_switch,
			'fictop_show_breadcrumbs'           => $sanitize_switch,
			Fictop_Columns::OPTION_NAME         => array( 'Fictop_Columns', 'sanitize' ),
			Fictop_Columns::SIDE_OPTION         => function ( $value ) {
				return 'left' === $value ? 'left' : 'right';
			},
			'fictop_page_width'                 => function ( $value ) {
				return is_string( $value ) && preg_match( '/^(automatic|theme-default|\d{1,4}(px|%))$/', $value ) ? $value : null;
			},
			'fictop_fandom_categories'          => function ( $value ) {
				$known = (array) get_option( 'fictop_fandom_categories', array() );
				$value = array_filter( is_array( $value ) ? $value : array(), 'is_string' );
				return array_values( array_unique( array_filter( array_merge( $known, array_map( 'sanitize_title', $value ) ) ) ) );
			},
		);
	}

	/**
	 * Keep the hidden items that this version of the plugin has
	 *
	 * @since 2.15.0
	 * @param mixed $value Hidden items by page.
	 * @return array<string,string[]>
	 */
	public static function sanitize_display( $value ) {
		$hidden = array();
		foreach ( array_keys( Fictop_Display::get_pages() ) as $page ) {
			$hidden[ $page ] = Fictop_Display::sanitize_items( $page, isset( $value[ $page ] ) ? $value[ $page ] : array() );
		}

		return $hidden;
	}

	/**
	 * Clean the email templates
	 *
	 * @since 2.15.0
	 * @param mixed $value Templates by type.
	 * @return array<string,array{subject:string,body:string}>
	 */
	public static function sanitize_email_templates( $value ) {
		$templates = array();
		foreach ( array_keys( Fictop_Email_Templates::get_types() ) as $type ) {
			if ( isset( $value[ $type ]['subject'], $value[ $type ]['body'] ) && is_string( $value[ $type ]['subject'] ) && is_string( $value[ $type ]['body'] ) ) {
				$templates[ $type ] = array(
					'subject' => sanitize_text_field( $value[ $type ]['subject'] ),
					'body'    => wp_kses_post( $value[ $type ]['body'] ),
				);
			}
		}

		return $templates;
	}

	/**
	 * Get the genres, statuses, fandoms, warnings, languages and custom taxonomies
	 *
	 * @since 2.15.0
	 * @param array<int>|null $story_ids Leave out the fandoms and languages that these stories do not use. Null for all.
	 * @return array
	 */
	public static function get_lists( $story_ids = null ) {
		global $wpdb;

		$fandoms   = $wpdb->get_results( "SELECT id, slug, name, category, is_active FROM {$wpdb->prefix}fictop_fandoms ORDER BY id", ARRAY_A );
		$languages = $wpdb->get_results( "SELECT id, slug, name, native_name, is_active FROM {$wpdb->prefix}fictop_languages ORDER BY id", ARRAY_A );
		if ( null !== $story_ids ) {
			$fandoms   = self::keep_used( $fandoms, 'story_fandoms', 'fandom_id', $story_ids );
			$languages = self::keep_used( $languages, 'story_languages', 'language_id', $story_ids );
		}

		$custom = $wpdb->get_results( "SELECT id, slug, name, selection_type, display_format, is_searchable, is_active FROM {$wpdb->prefix}fictop_custom_taxonomies ORDER BY sort_order, id", ARRAY_A );
		foreach ( $custom as $index => $taxonomy ) {
			$custom[ $index ]['terms'] = $wpdb->get_results( $wpdb->prepare( "SELECT slug, name, is_active FROM {$wpdb->prefix}fictop_custom_terms WHERE taxonomy_id = %d ORDER BY sort_order, id", $taxonomy['id'] ), ARRAY_A );
			unset( $custom[ $index ]['id'] );
		}

		return array(
			'genres'    => self::get_terms( 'fictopolis_genre' ),
			'statuses'  => self::get_terms( 'fictopolis_status' ),
			'fandoms'   => self::without_ids( $fandoms ),
			'warnings'  => $wpdb->get_results( "SELECT slug, name, min_age, description, is_sexual, is_pornographic, enabled FROM {$wpdb->prefix}fictop_warnings ORDER BY id", ARRAY_A ),
			'languages' => self::without_ids( $languages ),
			'custom'    => $custom,
		);
	}

	/**
	 * Get the terms of a taxonomy, parents before children
	 *
	 * @since 2.15.0
	 * @param string $taxonomy Taxonomy.
	 * @return array
	 */
	private static function get_terms( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'term_id',
			)
		);
		$slugs = wp_list_pluck( $terms, 'slug', 'term_id' );
		$data  = array();
		foreach ( $terms as $term ) {
			$data[ count( get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) ) ][] = array(
				'slug'        => $term->slug,
				'name'        => wp_specialchars_decode( $term->name, ENT_QUOTES ),
				'description' => $term->description,
				'parent'      => isset( $slugs[ $term->parent ] ) ? $slugs[ $term->parent ] : '',
				'key'         => self::get_status_key( $term->term_id ),
			);
		}
		ksort( $data );

		return $data ? array_merge( ...array_values( $data ) ) : array();
	}

	/**
	 * Get the name the plugin has for a status, whatever its language
	 *
	 * @since 2.15.0
	 * @param int $term_id Term ID.
	 * @return string For example "ongoing". Empty for other terms.
	 */
	public static function get_status_key( $term_id ) {
		$key = array_search( (int) $term_id, array_map( 'intval', (array) get_option( 'fictop_default_status_term_ids', array() ) ), true );

		return false === $key ? '' : (string) $key;
	}

	/**
	 * Keep the rows that some stories use
	 *
	 * @since 2.15.0
	 * @param array      $rows      Rows with an "id".
	 * @param string     $table     Table that links stories to them, without prefix.
	 * @param string     $column    Column with the ID.
	 * @param array<int> $story_ids Stories.
	 * @return array
	 */
	private static function keep_used( $rows, $table, $column, $story_ids ) {
		global $wpdb;

		$used = array();
		foreach ( array_chunk( array_map( 'absint', $story_ids ), 500 ) as $chunk ) {
			$used += array_flip( $wpdb->get_col( "SELECT DISTINCT {$column} FROM {$wpdb->prefix}fictop_{$table} WHERE story_id IN (" . implode( ',', $chunk ) . ')' ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- The table and the column are fixed names, and the IDs went through absint().
		}

		return array_filter(
			$rows,
			function ( $row ) use ( $used ) {
				return isset( $used[ $row['id'] ] );
			}
		);
	}

	/**
	 * Leave out the IDs, which differ between sites
	 *
	 * @since 2.15.0
	 * @param array $rows Rows.
	 * @return array
	 */
	private static function without_ids( $rows ) {
		return array_values(
			array_map(
				function ( $row ) {
					unset( $row['id'] );
					return $row;
				},
				$rows
			)
		);
	}

	/**
	 * Add the missing items to the lists of this site
	 *
	 * @since 2.15.0
	 * @param array $lists  Lists from a file.
	 * @param bool  $update Whether to change the items that already exist.
	 * @return array{added:int,updated:int}
	 */
	public static function import_lists( $lists, $update ) {
		$count = array(
			'added'   => 0,
			'updated' => 0,
		);

		self::import_terms( 'fictopolis_genre', self::get_rows( $lists, 'genres' ), $update, $count );
		self::import_terms( 'fictopolis_status', self::get_rows( $lists, 'statuses' ), $update, $count );

		self::import_table(
			'fandoms',
			array_map(
				function ( $row ) {
					return $row + array( 'category' => 'other' );
				},
				self::get_rows( $lists, 'fandoms' )
			),
			array(
				'name'      => 'sanitize_text_field',
				'category'  => 'sanitize_title',
				'is_active' => 'intval',
			),
			$update,
			$count,
			'fictop_fandom_updated'
		);
		self::import_table(
			'languages',
			self::get_rows( $lists, 'languages' ),
			array(
				'name'        => 'sanitize_text_field',
				'native_name' => 'sanitize_text_field',
				'is_active'   => 'intval',
			),
			$update,
			$count
		);

		self::import_warnings( self::get_rows( $lists, 'warnings' ), $update, $count );
		self::import_custom_taxonomies( self::get_rows( $lists, 'custom' ), $update, $count );

		return $count;
	}

	/**
	 * Get the rows of a list that have a slug and a name
	 *
	 * @since 2.15.0
	 * @param array  $lists Lists from a file.
	 * @param string $key   List.
	 * @return array<array>
	 */
	private static function get_rows( $lists, $key ) {
		$rows = array();
		foreach ( isset( $lists[ $key ] ) && is_array( $lists[ $key ] ) ? $lists[ $key ] : array() as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['slug'], $row['name'] ) || ! is_string( $row['slug'] ) || ! is_string( $row['name'] ) ) {
				continue;
			}
			$row['slug'] = substr( sanitize_title( $row['slug'] ), 0, 191 );
			if ( '' !== $row['slug'] && '' !== sanitize_text_field( $row['name'] ) ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * Add genres or statuses
	 *
	 * @since 2.15.0
	 * @param string $taxonomy Taxonomy.
	 * @param array  $rows     Terms, parents before children.
	 * @param bool   $update   Whether to change existing terms.
	 * @param array  $count    Counters to increase.
	 * @return void
	 */
	private static function import_terms( $taxonomy, $rows, $update, &$count ) {
		foreach ( $rows as $row ) {
			$parent = isset( $row['parent'] ) && is_string( $row['parent'] ) && '' !== $row['parent'] ? get_term_by( 'slug', $row['parent'], $taxonomy ) : null;
			$args   = array(
				'name'        => sanitize_text_field( $row['name'] ),
				'description' => isset( $row['description'] ) && is_string( $row['description'] ) ? sanitize_textarea_field( $row['description'] ) : '',
				'parent'      => $parent ? $parent->term_id : 0,
			);

			$term_id = self::find_term( $taxonomy, $row );
			if ( ! $term_id ) {
				$result          = wp_insert_term( wp_slash( $args['name'] ), $taxonomy, wp_slash( $args + array( 'slug' => $row['slug'] ) ) );
				$count['added'] += is_wp_error( $result ) ? 0 : 1;
				continue;
			}

			$term = get_term( $term_id, $taxonomy );
			if ( $update && $parent && (int) $parent->term_id === $term_id ) {
				$args['parent'] = $term->parent;
			}
			if ( $update && ( wp_specialchars_decode( $term->name, ENT_QUOTES ) !== $args['name'] || $term->description !== $args['description'] || $term->parent !== $args['parent'] ) ) {
				$result            = wp_update_term( $term_id, $taxonomy, wp_slash( $args ) );
				$count['updated'] += is_wp_error( $result ) ? 0 : 1;
			}
		}
	}

	/**
	 * Find the genre or status of this site for one of a file
	 *
	 * @since 2.15.0
	 * @param string $taxonomy Taxonomy.
	 * @param mixed  $row      Term with "slug" and "name", and "key" for a status.
	 * @return int Term ID, 0 when there is none.
	 */
	public static function find_term( $taxonomy, $row ) {
		if ( ! is_array( $row ) ) {
			return 0;
		}

		if ( 'fictopolis_status' === $taxonomy && ! empty( $row['key'] ) && is_string( $row['key'] ) ) {
			$statuses = (array) get_option( 'fictop_default_status_term_ids', array() );
			if ( ! empty( $statuses[ $row['key'] ] ) && term_exists( (int) $statuses[ $row['key'] ], $taxonomy ) ) {
				return (int) $statuses[ $row['key'] ];
			}
		}

		foreach ( array( 'slug', 'name' ) as $field ) {
			if ( ! empty( $row[ $field ] ) && is_string( $row[ $field ] ) ) {
				$term = get_term_by( $field, $row[ $field ], $taxonomy );
				if ( $term ) {
					return (int) $term->term_id;
				}
			}
		}

		return 0;
	}

	/**
	 * Find the row of this site for a fandom, warning, language or custom term of a file
	 *
	 * @since 2.15.0
	 * @param string $table Table, without prefix.
	 * @param mixed  $row   Item with "slug" and "name".
	 * @param string $where More SQL conditions, already safe.
	 * @return int ID, 0 when there is none.
	 */
	public static function find_row( $table, $row, $where = '' ) {
		global $wpdb;

		foreach ( array( 'slug', 'name' ) as $field ) {
			if ( is_array( $row ) && ! empty( $row[ $field ] ) && is_string( $row[ $field ] ) ) {
				$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}fictop_{$table} WHERE {$field} = %s {$where} ORDER BY id LIMIT 1", $row[ $field ] ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table, the columns and the condition are fixed in the code that calls it.
				if ( $id ) {
					return (int) $id;
				}
			}
		}

		return 0;
	}

	/**
	 * Add fandoms or languages
	 *
	 * @since 2.15.0
	 * @param string                 $table   Table, without prefix.
	 * @param array                  $rows    Items.
	 * @param array<string,callable> $columns Columns, with the function that cleans each one.
	 * @param bool                   $update  Whether to change existing items.
	 * @param array                  $count   Counters to increase.
	 * @param string                 $action  Action to run after a change, with the ID.
	 * @return void
	 */
	private static function import_table( $table, $rows, $columns, $update, &$count, $action = '' ) {
		global $wpdb;

		$table    = $wpdb->prefix . 'fictop_' . $table;
		$existing = array();
		foreach ( $wpdb->get_results( "SELECT * FROM {$table}", ARRAY_A ) as $row ) { // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table, the columns and the condition are fixed in the code that calls it.
			$existing[ $row['slug'] ] = $row;
		}

		foreach ( $rows as $row ) {
			$values = array();
			foreach ( $columns as $column => $sanitize ) {
				if ( isset( $row[ $column ] ) && is_scalar( $row[ $column ] ) ) {
					$values[ $column ] = call_user_func( $sanitize, $row[ $column ] );
				}
			}

			if ( ! isset( $existing[ $row['slug'] ] ) ) {
				if ( $wpdb->insert( $table, array( 'slug' => $row['slug'] ) + $values ) ) {
					$existing[ $row['slug'] ] = array( 'id' => $wpdb->insert_id ) + $values;
					++$count['added'];
				}
				continue;
			}

			$old = $existing[ $row['slug'] ];
			// The database gives every value as text.
			if ( $update && array_map( 'strval', $values ) !== array_map( 'strval', array_intersect_key( array_merge( $values, $old ), $values ) ) ) {
				$wpdb->update( $table, $values, array( 'id' => $old['id'] ) );
				++$count['updated'];
				if ( $action ) {
					do_action( $action, (int) $old['id'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- The plugin gives the name, with the prefix.
				}
			}
		}
	}

	/**
	 * Add warnings
	 *
	 * @since 2.15.0
	 * @param array $rows   Warnings.
	 * @param bool  $update Whether to change existing warnings.
	 * @param array $count  Counters to increase.
	 * @return void
	 */
	private static function import_warnings( $rows, $update, &$count ) {
		$has_updates = false;
		foreach ( $rows as $row ) {
			$data = array(
				'slug'            => $row['slug'],
				'name'            => sanitize_text_field( $row['name'] ),
				'min_age'         => max( Fictop_Warnings::MIN_WARNING_AGE, min( Fictop_Warnings::MAX_WARNING_AGE, isset( $row['min_age'] ) ? absint( $row['min_age'] ) : 0 ) ),
				'description'     => isset( $row['description'] ) && is_string( $row['description'] ) ? sanitize_textarea_field( $row['description'] ) : '',
				'is_sexual'       => empty( $row['is_sexual'] ) ? 0 : 1,
				'is_pornographic' => empty( $row['is_pornographic'] ) ? 0 : 1,
				'enabled'         => isset( $row['enabled'] ) && ! $row['enabled'] ? 0 : 1,
			);

			$old = Fictop_Warnings::get_by_slug( $row['slug'] );
			if ( ! $old ) {
				$id              = Fictop_Warnings::create_warning( $data );
				$count['added'] += $id ? 1 : 0;
				// A new one is always enabled.
				if ( $id && ! $data['enabled'] ) {
					Fictop_Warnings::update_warning( $id, $data );
				}
				continue;
			}

			// The database gives every value as text.
			if ( $update && array_map( 'strval', $data ) !== array_map( 'strval', array_merge( $data, array_intersect_key( $old, $data ) ) ) ) {
				Fictop_Warnings::update_warning( (int) $old['id'], $data );
				do_action( 'fictop_warning_updated', (int) $old['id'] );
				++$count['updated'];
				$has_updates = true;
			}
		}

		if ( $has_updates ) {
			Fictop_Warnings::sync_all_story_age_ratings();
		}
	}

	/**
	 * Add custom taxonomies and their terms
	 *
	 * @since 2.15.0
	 * @param array $rows   Taxonomies.
	 * @param bool  $update Whether to change existing items.
	 * @param array $count  Counters to increase.
	 * @return void
	 */
	private static function import_custom_taxonomies( $rows, $update, &$count ) {
		foreach ( $rows as $row ) {
			$data     = array_filter( array_intersect_key( $row, array_flip( array( 'slug', 'name', 'selection_type', 'display_format', 'is_searchable', 'is_active' ) ) ), 'is_scalar' );
			$taxonomy = Fictop_Custom_Taxonomies::get_taxonomy_by_slug( $row['slug'] );
			$is_new   = ! $taxonomy;
			$id       = $is_new ? Fictop_Custom_Taxonomies::create_taxonomy( $data ) : (int) $taxonomy['id'];
			if ( is_wp_error( $id ) ) {
				continue;
			}
			$count['added'] += $is_new ? 1 : 0;
			// A new one is always active, so an inactive one needs the update too.
			if ( $is_new ? empty( $data['is_active'] ) : $update ) {
				Fictop_Custom_Taxonomies::update_taxonomy( $id, $data );
			}

			foreach ( self::get_rows( $row, 'terms' ) as $term_row ) {
				$term_data = array_filter( array_intersect_key( $term_row, array_flip( array( 'slug', 'name', 'is_active' ) ) ), 'is_scalar' );
				$term      = Fictop_Custom_Taxonomies::get_term_by_slug( $id, $term_row['slug'] );
				$new_term  = ! $term;
				$term_id   = $new_term ? Fictop_Custom_Taxonomies::create_term( $id, $term_data ) : (int) $term['id'];
				if ( is_wp_error( $term_id ) ) {
					continue;
				}
				$count['added'] += $new_term ? 1 : 0;
				if ( $new_term ? empty( $term_data['is_active'] ) : $update ) {
					Fictop_Custom_Taxonomies::update_term( $term_id, $term_data );
				}
			}
		}
	}
}
