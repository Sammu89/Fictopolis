<?php
/**
 * Taxonomy Shortcodes Class
 *
 * Handles taxonomy-related shortcodes.
 *
 * @package Fictopolis
 * @subpackage Shortcodes
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Shortcodes_Taxonomy
 *
 * Taxonomy display shortcodes.
 *
 * @since 1.0.0
 */
class Fictop_Shortcodes_Taxonomy {

	/**
	 * Register taxonomy shortcodes.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		add_shortcode( 'fictopolis-story-classifications', array( __CLASS__, 'story_taxonomies' ) );
	}

	/**
	 * Global taxonomy shortcode.
	 *
	 * [fictopolis-story-classifications]
	 * [fictopolis-story-classifications exclude="fandoms"] for a template that shows the fandoms in another place.
	 *
	 * Outputs a combined list of warnings, fandoms, languages, and custom taxonomies.
	 *
	 * @since 1.0.0
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public static function story_taxonomies( $atts ) {
		$story_id = Fictop_Shortcodes::get_current_story_id();
		if ( ! $story_id ) {
			return '';
		}

		$atts = shortcode_atts( array( 'exclude' => '' ), $atts, 'fictopolis-story-classifications' ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- An attribute of the shortcode, not a query.
		$rows = array();

		// Warnings.
		$warnings = array();
		if ( ! Fictop_Display::shows( 'story', 'warnings' ) || ( class_exists( 'Fictop_Settings' ) && ! Fictop_Settings::get_setting( 'enable_warnings', true ) ) ) {
			$warnings = array();
		} elseif ( class_exists( 'Fictop_Warnings' ) ) {
			$warnings = Fictop_Warnings::get_story_warnings( $story_id );
		}
		if ( ! empty( $warnings ) ) {
			$warning_items = array();
			foreach ( (array) $warnings as $warning ) {
				$warning_name = trim( sanitize_text_field( (string) ( $warning['name'] ?? '' ) ) );
				if ( '' === $warning_name ) {
					continue;
				}

				$warning_slug = sanitize_title( (string) ( $warning['slug'] ?? '' ) );
				$warning_url  = '';
				if ( '' !== $warning_slug && function_exists( 'fictop_story_card_build_clean_filter_url' ) ) {
					$warning_url = fictop_story_card_build_clean_filter_url( 'warning', $warning_slug );
				}

				$warning_items[] = array(
					'label' => $warning_name,
					'url'   => $warning_url,
				);
			}

			if ( ! empty( $warning_items ) ) {
				$rows[] = array(
					'label'  => __( 'Warnings', 'fictopolis' ),
					'values' => $warning_items,
				);
			}
		}

		// Fandoms.
		if ( 'fandoms' !== $atts['exclude'] && Fictop_Display::shows( 'story', 'fandoms' ) && class_exists( 'Fictop_Fandoms' ) && Fictop_Fandoms::is_enabled() ) {
			$fandoms = Fictop_Fandoms::get_story_fandom_labels( $story_id );
			if ( ! empty( $fandoms ) ) {
				$fandom_items = array();
				foreach ( (array) $fandoms as $fandom ) {
					$fandom_name = trim( sanitize_text_field( (string) ( $fandom['label'] ?? '' ) ) );
					if ( '' === $fandom_name ) {
						continue;
					}

					$fandom_slug = sanitize_title( (string) ( $fandom['slug'] ?? '' ) );
					$fandom_url  = '';
					if ( '' !== $fandom_slug && function_exists( 'fictop_story_card_build_clean_filter_url' ) ) {
						$fandom_url = fictop_story_card_build_clean_filter_url( 'fandom', $fandom_slug );
					}

					$fandom_items[] = array(
						'label' => $fandom_name,
						'url'   => $fandom_url,
					);
				}

				if ( ! empty( $fandom_items ) ) {
					$rows[] = array(
						'label'  => __( 'Fandoms', 'fictopolis' ),
						'values' => $fandom_items,
					);
				}
			}
		}

		// Languages.
		if ( Fictop_Display::shows( 'story', 'language' ) && class_exists( 'Fictop_Languages' ) && Fictop_Languages::is_enabled() ) {
			$language = Fictop_Languages::get_story_language( $story_id );
			if ( ! empty( $language['name'] ) ) {
				$language_label = trim( sanitize_text_field( (string) $language['name'] ) );
				if ( ! empty( $language['native_name'] ) && $language['native_name'] !== $language['name'] ) {
					$language_label .= ' (' . trim( sanitize_text_field( (string) $language['native_name'] ) ) . ')';
				}

				$language_slug = sanitize_title( (string) ( $language['slug'] ?? '' ) );
				$language_url  = '';
				if ( '' !== $language_slug && function_exists( 'fictop_story_card_build_clean_filter_url' ) ) {
					$language_url = fictop_story_card_build_clean_filter_url( 'language', $language_slug );
				}

				$rows[] = array(
					'label'  => __( 'Language', 'fictopolis' ),
					'values' => array(
						array(
							'label' => $language_label,
							'url'   => $language_url,
						),
					),
				);
			}
		}

		// Custom taxonomies (all active taxonomies shown; non-searchable rendered as plain text).
		if ( Fictop_Display::shows( 'story', 'custom' ) && class_exists( 'Fictop_Custom_Taxonomies' ) ) {
			$custom_taxonomies = Fictop_Custom_Taxonomies::get_active_taxonomies();
			foreach ( $custom_taxonomies as $taxonomy ) {
				$terms = Fictop_Custom_Taxonomies::get_story_terms( $story_id, $taxonomy['id'] );
				if ( empty( $terms ) ) {
					continue;
				}
				$term_names = array_map(
					function ( $term ) {
						return $term['name'] ?? '';
					},
					$terms
				);
				$term_names = array_filter( array_map( 'trim', $term_names ) );
				if ( empty( $term_names ) ) {
					continue;
				}

				$term_items = array();
				foreach ( (array) $terms as $term ) {
					$term_name = trim( sanitize_text_field( (string) ( $term['name'] ?? '' ) ) );
					if ( '' === $term_name ) {
						continue;
					}

					$term_slug = sanitize_title( (string) ( $term['slug'] ?? '' ) );
					$term_url  = '';
					if ( ! empty( $taxonomy['is_searchable'] ) && '' !== $term_slug && function_exists( 'fictop_story_card_build_clean_filter_url' ) ) {
						$term_url = fictop_story_card_build_clean_filter_url( 'custom', $term_slug, (string) $taxonomy['slug'] );
					}

					$term_items[] = array(
						'label' => $term_name,
						'url'   => $term_url,
					);
				}

				if ( empty( $term_items ) ) {
					continue;
				}

				$rows[] = array(
					'label'         => $taxonomy['name'],
					'values'        => $term_items,
					'is_searchable' => ! empty( $taxonomy['is_searchable'] ),
				);
			}
		}

		// Licence.
		if ( Fictop_Display::shows( 'story', 'licence' ) && class_exists( 'Fictop_Licence' ) && Fictop_Licence::is_enabled() ) {
			$licence_slug  = Fictop_Licence::get_story_licence( $story_id );
			$licence_label = Fictop_Licence::get_label( $licence_slug );
			$licence_desc  = Fictop_Licence::get_description( $licence_slug );

			if ( ! empty( $licence_label ) ) {
				$rows[] = array(
					'label'         => __( 'Licence', 'fictopolis' ),
					'values'        => array(
						array(
							'label'   => $licence_label,
							'url'     => '',
							'tooltip' => $licence_desc,
						),
					),
					'is_searchable' => false,
				);
			}
		}

		if ( empty( $rows ) ) {
			return '';
		}

		$output = '<div class="fictop-story-taxonomies-group">';
		foreach ( $rows as $row ) {
			$searchable_class = isset( $row['is_searchable'] ) && ! $row['is_searchable'] ? ' fictop-taxonomy-not-searchable' : '';
			$value_markup     = array();
			foreach ( (array) ( $row['values'] ?? array() ) as $value_item ) {
				$value_label = trim( sanitize_text_field( (string) ( $value_item['label'] ?? '' ) ) );
				if ( '' === $value_label ) {
					continue;
				}

				$value_url    = trim( (string) ( $value_item['url'] ?? '' ) );
				$tooltip_attr = '';
				if ( ! empty( $value_item['tooltip'] ) ) {
					$tooltip_attr = ' title="' . esc_attr( $value_item['tooltip'] ) . '"';
				}
				if ( '' !== $value_url ) {
					$value_markup[] = '<a href="' . esc_url( $value_url ) . '" class="fictop-story-taxonomy-link"' . $tooltip_attr . '>' . esc_html( $value_label ) . '</a>';
				} else {
					$value_markup[] = '<span class="fictop-story-taxonomy-value"' . $tooltip_attr . '>' . esc_html( $value_label ) . '</span>';
				}
			}

			if ( empty( $value_markup ) ) {
				continue;
			}

			$output .= '<div class="fictop-story-taxonomy-row' . $searchable_class . '">';
			$output .= '<strong>' . esc_html( $row['label'] ) . ':</strong> ';
			$output .= '<span>' . implode( ', ', $value_markup ) . '</span>';
			$output .= '</div>';
		}
		$output .= '</div>';

		return $output;
	}
}
