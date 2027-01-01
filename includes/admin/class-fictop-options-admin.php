<?php
/**
 * Settings of readers, authors, protection and advanced options
 *
 * Each option is described once, in get_sections(). The same description draws the
 * screen and says which fields a form may change.
 *
 * @package Fictopolis
 * @since 1.0.58
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Options_Admin {

	/**
	 * Get the tabs, with their names.
	 *
	 * @return array<string,string>
	 */
	public static function get_tabs() {
		return array(
			'general'   => __( 'General', 'fictopolis' ),
			'readers'   => __( 'Readers', 'fictopolis' ),
			'authors'   => __( 'Authors', 'fictopolis' ),
			'recaptcha' => __( 'reCAPTCHA', 'fictopolis' ),
			'advanced'  => __( 'Advanced', 'fictopolis' ),
		);
	}

	/**
	 * Get the sections of a tab, with their options.
	 *
	 * Keys of an option:
	 * - type:     switch, numbers, duration, size, text, password, hour, choice, page or consent.
	 * - label, text, example: what the person reads.
	 * - parent:   option that must be on for this one to show.
	 * - fields:   for numbers, the name after each one.
	 * - choices:  for choice, the name of each one, and a sentence below it when there is one.
	 * - value:    for choice, the current one, if it is not stored as it is.
	 * - option:   WordPress option where the value is, if not in fictop_settings.
	 * - disabled: whether it cannot be turned on.
	 *
	 * @param string $tab Tab.
	 * @return array[]
	 */
	public static function get_sections( $tab ) {
		$is_individual = Fictop_Individual_Mode::is_active();
		$no_recaptcha  = ! get_option( 'fictop_recaptcha_site_key', '' ) || ! get_option( 'fictop_recaptcha_secret_key', '' );

		switch ( $tab ) {
			case 'home':
				return array(
					array(
						'options' => array(
							'maintenance_mode' => array( 'type' => 'switch' ),
						),
					),
				);

			case 'classifications':
				return array(
					array(
						'options' => array_fill_keys( array( 'enable_warnings', 'enable_fandom_classification', 'enable_language_classification' ), array( 'type' => 'switch' ) ),
					),
				);

			case 'general':
				$first_page = array(
					'first_page' => array(
						'type'   => 'page',
						'label'  => __( 'The first page that visitors see', 'fictopolis' ),
						'render' => array( 'Fictop_URL_Config', 'render_first_page_address' ),
					),
				);
				if ( ! Fictop_Home::is_in_main_page() ) {
					$first_page['use_home_blocks'] = array(
						'type'   => 'switch',
						'option' => '',
						'label'  => __( 'Use the blocks as the home page', 'fictopolis' ),
						'text'   => __( 'The home page of this site has other content. The blocks, such as the featured stories, replace it. WordPress keeps the previous content in the revisions of the page.', 'fictopolis' ),
					);
				}
				$sections = array(
					'first'    => array(
						'title'   => __( 'Home page', 'fictopolis' ),
						'link'    => array( Fictop_Customizer::get_url( 'home' ), __( 'Choose the blocks of the home page', 'fictopolis' ) ),
						'options' => $first_page,
					),
					'pages'    => array(
						'title'   => __( 'On all the pages', 'fictopolis' ),
						'options' => array(
							'fictop_show_breadcrumbs'   => array(
								'type'    => 'switch',
								'option'  => 'fictop_show_breadcrumbs',
								'default' => '1',
								'label'   => __( 'Breadcrumbs', 'fictopolis' ),
								'text'    => __( 'A line at the top of the page, with links to go back.', 'fictopolis' ),
								'example' => __( 'Example: Home > Stories > My story', 'fictopolis' ),
							),
							'fictop_show_sidebar'       => array(
								'type'    => 'switch',
								'option'  => 'fictop_show_sidebar',
								'default' => '1',
								'label'   => __( 'Show a sidebar', 'fictopolis' ),
								'text'    => __( 'It shows the widgets that you choose in WordPress, in Appearance > Widgets. In the Customizer, each page can have another choice. On phones, the sidebar goes below the text.', 'fictopolis' ),
							),
							Fictop_Columns::SIDE_OPTION => array(
								'type'    => 'choice',
								'option'  => Fictop_Columns::SIDE_OPTION,
								'default' => 'right',
								'label'   => __( 'Side of the sidebar', 'fictopolis' ),
								'choices' => array(
									'left'  => array( __( 'Left', 'fictopolis' ) ),
									'right' => array( __( 'Right', 'fictopolis' ) ),
								),
							),
						),
					),
					'featured' => array(
						'title'   => __( 'Featured stories', 'fictopolis' ),
						'options' => array(
							'featured_mode'  => array(
								'type'    => 'choice',
								'label'   => __( 'Who chooses them', 'fictopolis' ),
								'choices' => array(
									'manual'    => array( __( 'People', 'fictopolis' ), __( 'Administrators and moderators choose, with a button on the page of the story.', 'fictopolis' ) ),
									'automatic' => array( __( 'The plugin', 'fictopolis' ), __( 'Every day it chooses the stories with the most comments, votes, likes, views and followers in the last 30 days. What they had before counts a little.', 'fictopolis' ) ),
									'both'      => array( __( 'Both', 'fictopolis' ), __( 'The choices of people always show, and the plugin adds others.', 'fictopolis' ) ),
								),
							),
							'featured_count' => array(
								'type'   => 'numbers',
								'label'  => __( 'How many the plugin chooses', 'fictopolis' ),
								'text'   => __( 'At most two stories of the same author. If the last ones are tied, all of them show. The choices of people do not count.', 'fictopolis' ),
								'fields' => array(
									'featured_max_count' => __( 'featured stories', 'fictopolis' ),
								),
							),
						),
					),
					'adult'    => self::get_adult_section(),
					'accounts' => array(
						'title'   => __( 'Accounts', 'fictopolis' ),
						'options' => array(
							'accounts'            => array(
								'type'    => 'choice',
								'label'   => __( 'Who can have an account on this site?', 'fictopolis' ),
								'choices' => Fictop_Individual_Mode::get_accounts_choices(),
								'value'   => Fictop_Individual_Mode::get_accounts(),
							),
							'new_users_can_write' => array(
								'type'  => 'switch',
								'label' => __( 'Allow new users to write', 'fictopolis' ),
								'text'  => __( 'When it is off, people who register can read, but cannot write stories. You can let each one write in Fictopolis > Members.', 'fictopolis' ),
							),
						),
					),
					'share'    => array(
						'title'   => __( 'Share', 'fictopolis' ),
						'options' => self::get_share_options(),
					),
					'images'   => array(
						'title'   => __( 'Images', 'fictopolis' ),
						'options' => array(
							'enable_image_uploads' => array(
								'type'  => 'switch',
								'label' => __( 'Keep images on this site', 'fictopolis' ),
								'text'  => __( 'People can send covers and profile pictures from their device, and they take space on your server. When it is off, they can only give the address of an image that is on another site.', 'fictopolis' ),
							),
							'image_upload_max'     => array(
								'type'   => 'size',
								'parent' => 'enable_image_uploads',
								'label'  => __( 'Maximum image size', 'fictopolis' ),
								/* translators: %s: server upload limit, e.g. "8 MB" */
								'text'   => sprintf( __( 'Larger images are refused. Your server accepts files up to %s.', 'fictopolis' ), size_format( wp_max_upload_size() ) ),
								'units'  => array(
									'kb' => 'KB',
									'mb' => 'MB',
								),
							),
						),
					),
					'inactive' => array(
						'title'   => __( 'Stories without new chapters', 'fictopolis' ),
						'text'    => __( 'The plugin changes the status of these stories by itself, once a day.', 'fictopolis' ),
						'options' => array(
							'hiatus_threshold'    => array(
								'type'  => 'duration',
								'label' => __( 'Mark as "On Hiatus"', 'fictopolis' ),
								'text'  => __( 'How long an ongoing story can go without changes.', 'fictopolis' ),
								'units' => self::get_time_units(),
							),
							'abandoned_threshold' => array(
								'type'  => 'duration',
								'label' => __( 'Mark as "Abandoned"', 'fictopolis' ),
								'text'  => __( 'How long a story on hiatus can go without changes.', 'fictopolis' ),
								'units' => self::get_time_units(),
							),
						),
					),
				);

				// Nobody else can register on a personal site.
				if ( $is_individual ) {
					unset( $sections['accounts']['options']['new_users_can_write'] );
				}
				return $sections;

			case 'readers':
				$sections = array(
					'react'  => array(
						'title'   => __( 'React to stories', 'fictopolis' ),
						'options' => array(
							'enable_comments'          => array(
								'type'   => 'switch',
								'label'  => __( 'Comments', 'fictopolis' ),
								'text'   => __( 'Allow comments on stories and chapters.', 'fictopolis' ),
								'render' => array( 'Fictop_Comments', 'render_words_option' ),
							),
							'allow_anonymous_comments' => array(
								'type'     => 'switch',
								'parent'   => 'enable_comments',
								'label'    => __( 'Comments from visitors', 'fictopolis' ),
								'text'     => __( 'People without an account can comment too.', 'fictopolis' ),
								'disabled' => $no_recaptcha,
							),
							'enable_likes'             => array(
								'type'  => 'switch',
								'label' => __( 'Likes', 'fictopolis' ),
								'text'  => __( 'Allow users to like stories and chapters.', 'fictopolis' ),
							),
							'enable_dislikes'          => array(
								'type'   => 'switch',
								'parent' => 'enable_likes',
								'label'  => __( 'Dislikes', 'fictopolis' ),
								'text'   => __( 'Add a button to say that you did not like it.', 'fictopolis' ),
							),
							'vote_limits'              => array(
								'type'     => 'numbers',
								'label'    => __( 'Votes of visitors without an account', 'fictopolis' ),
								'text'     => __( 'How many different visitors without an account can rate or like the same chapter per day from one internet connection. Use 0 for no limit.', 'fictopolis' ),
								'fields'   => array(
									'anonymous_votes_per_network' => __( 'visitors per day', 'fictopolis' ),
								),
								'disabled' => $no_recaptcha,
							),
						),
					),
					'keep'   => array(
						'title'   => __( 'Advanced features', 'fictopolis' ),
						'options' => array(
							'enable_collections'         => array(
								'type'    => 'switch',
								'label'   => __( 'Collections', 'fictopolis' ),
								'text'    => __( 'Lists that each person makes with the stories they like, from any author. They can be public or private.', 'fictopolis' ) . ' ' . __( 'When disabled, collections are hidden but not deleted.', 'fictopolis' ),
								'example' => __( 'Example: "To read on holiday"', 'fictopolis' ),
							),
							'collection_limits'          => array(
								'type'   => 'numbers',
								'parent' => 'enable_collections',
								'label'  => __( 'Collection Limits', 'fictopolis' ),
								'text'   => __( 'Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_collections_per_user'   => __( 'collections per user', 'fictopolis' ),
									'max_stories_per_collection' => __( 'stories per collection', 'fictopolis' ),
								),
							),
							'enable_reading_mode'        => array(
								'type'  => 'switch',
								'label' => __( 'Reading mode', 'fictopolis' ),
								'text'  => __( 'A button on the chapters that hides the menus, the sidebar and the comments. Only the title, the text and the links between chapters stay. Each reader chooses the size of the letters and the width of the text.', 'fictopolis' ),
							),
							'enable_feeds'               => array(
								'type'    => 'switch',
								'label'   => __( 'News by RSS', 'fictopolis' ),
								'text'    => __( 'Let readers follow new chapters in a feed reader, for the whole site or for one story.', 'fictopolis' ),
								/* translators: %s: address of the feed */
								'example' => sprintf( __( 'Feed of the site: %s', 'fictopolis' ), Fictop_Feeds::get_url() ),
							),
							'enable_chapter_text_search' => array(
								'type'    => 'switch',
								'label'   => __( 'Search inside the chapters', 'fictopolis' ),
								'text'    => __( 'The search always looks at titles, summaries, authors, tags and names of chapters. When this is on, it also looks inside the text of all the chapters. On a site with many stories and chapters, a simple search then makes the server search the text of the whole site, and a slow server can take long to answer. Turn it off if your hosting is small, slow or shared with other sites. It also takes about 30 MB of the database for each 1,000 chapters.', 'fictopolis' ),
								'example' => self::get_text_search_example(),
							),
						),
					),
					'safety' => array(
						'title'   => __( 'Reports', 'fictopolis' ),
						'options' => array(
							'enable_report'           => array(
								'type'  => 'switch',
								'label' => __( 'Accept reports', 'fictopolis' ),
								'text'  => __( 'Readers tell you about content that breaks the rules. Keep it on: you cannot read everything, and they are the first to notice.', 'fictopolis' ),
							),
							'allow_anonymous_reports' => array(
								'type'     => 'switch',
								'parent'   => 'enable_report',
								'label'    => __( 'Reports from visitors', 'fictopolis' ),
								'text'     => __( 'People without an account can report too.', 'fictopolis' ),
								'disabled' => $no_recaptcha,
							),
						),
					),
				);

				// What is hidden is not in the form either, so its value comes back with the community.
				if ( $is_individual ) {
					unset( $sections['safety'] );
				}
				return $sections;

			case 'authors':
				$sections = array(
					'write'  => array(
						'title'   => __( 'Write', 'fictopolis' ),
						'options' => array(
							'enable_coauthors' => array(
								'type'  => 'switch',
								'label' => __( 'Write with other people', 'fictopolis' ),
								'text'  => __( 'An author can invite other people to write the same story. Each person has to accept.', 'fictopolis' ),
							),
							'coauthor_limits'  => array(
								'type'   => 'numbers',
								'parent' => 'enable_coauthors',
								'label'  => __( 'Co-author Limit', 'fictopolis' ),
								'text'   => __( 'How many co-authors each story can have. Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_coauthors_per_story' => __( 'co-authors per story', 'fictopolis' ),
								),
							),
							'enable_series'    => array(
								'type'    => 'switch',
								'label'   => __( 'Series', 'fictopolis' ),
								'text'    => __( 'A series is a saga: stories about the same subject that should be read in a certain order. Not to be confused with collections, which are only custom reading lists and not necessarily a saga.', 'fictopolis' ) . ' ' . __( 'When disabled, series are hidden but not deleted.', 'fictopolis' ),
								'example' => __( 'Example: the three books of a trilogy', 'fictopolis' ),
							),
							'series_limits'    => array(
								'type'   => 'numbers',
								'parent' => 'enable_series',
								'label'  => __( 'Series Limits', 'fictopolis' ),
								'text'   => __( 'Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_series_per_author'  => __( 'series per author', 'fictopolis' ),
									'max_stories_per_series' => __( 'stories per series', 'fictopolis' ),
								),
							),
							'enable_tags'      => array(
								'type'    => 'switch',
								'label'   => __( 'Tags', 'fictopolis' ),
								'text'    => __( 'Each author can give a story visible tags, which show on its page, and invisible tags, which nobody sees but also help the search to find it.', 'fictopolis' ),
								'example' => __( 'Example: a story about magic has the visible tag "magic", the most obvious one, and the invisible tag "magic wand". Whoever searches for "magic wand" also finds the story.', 'fictopolis' ),
							),
							'tag_limits'       => array(
								'type'   => 'numbers',
								'parent' => 'enable_tags',
								'label'  => __( 'Tag Limits', 'fictopolis' ),
								'text'   => __( 'Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_visible_tags'   => __( 'visible tags per story', 'fictopolis' ),
									'max_invisible_tags' => __( 'search tags per story', 'fictopolis' ),
								),
							),
							'fandom_limits'    => array(
								'type'   => 'numbers',
								'label'  => __( 'Fandom Limit', 'fictopolis' ),
								'text'   => __( 'Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_fandoms_per_story' => __( 'fandoms per story', 'fictopolis' ),
								),
							),
							'warning_limits'   => array(
								'type'   => 'numbers',
								'label'  => __( 'Content Warning Limit', 'fictopolis' ),
								'text'   => __( 'How many content warnings each story can have. Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_warnings_per_story' => __( 'warnings per story', 'fictopolis' ),
								),
							),
							'enable_licence'   => array(
								'type'    => 'switch',
								'label'   => __( 'Licence', 'fictopolis' ),
								'text'    => __( 'Allow authors to set a licence for their stories.', 'fictopolis' ),
								'example' => __( 'Example: anyone can translate the story, if they name the author', 'fictopolis' ),
							),
						),
					),
					'import' => array(
						'title'   => __( 'Import', 'fictopolis' ),
						'options' => array(
							'import_limits' => array(
								'type'   => 'numbers',
								'label'  => __( 'Import Limits', 'fictopolis' ),
								'text'   => __( 'For the files that authors import. Use 0 for no limit.', 'fictopolis' ),
								'fields' => array(
									'max_import_chapters' => __( 'chapters per story', 'fictopolis' ),
									'max_import_images'   => __( 'images per file', 'fictopolis' ),
								),
							),
						),
					),
				);

				if ( $is_individual ) {
					unset( $sections['write']['options']['enable_coauthors'], $sections['write']['options']['coauthor_limits'] );
				}
				if ( ! Fictop_Fandoms::is_enabled() ) {
					unset( $sections['write']['options']['fandom_limits'] );
				}
				if ( ! Fictop_Settings::get_setting( 'enable_warnings', true ) ) {
					unset( $sections['write']['options']['warning_limits'] );
				}
				return $sections;

			case 'recaptcha':
				return array(
					'keys'  => array(
						'title'   => __( 'Protection against robots', 'fictopolis' ),
						'text'    => __( 'Robots create false accounts, and fill sites with advertising and false votes. Google reCAPTCHA stops them. It is free up to 10,000 checks a month, and Google receives data about the browser of your visitors. Visitors without an account can only comment, vote and report with it. It also checks new accounts.', 'fictopolis' ),
						'link'    => array( 'https://www.google.com/recaptcha/admin', __( 'Get the keys from Google', 'fictopolis' ) ),
						'options' => array(
							'fictop_recaptcha_site_key'   => array(
								'type'   => 'text',
								'option' => 'fictop_recaptcha_site_key',
								'label'  => __( 'First key', 'fictopolis' ),
								'text'   => __( 'Google calls it "Site key".', 'fictopolis' ),
							),
							'fictop_recaptcha_secret_key' => array(
								'type'   => 'password',
								'option' => 'fictop_recaptcha_secret_key',
								'label'  => __( 'Second key', 'fictopolis' ),
								'text'   => __( 'Google calls it "Secret key". Do not show it to anyone.', 'fictopolis' ),
							),
						),
					),
					'check' => array(
						'title'   => __( 'How people are checked', 'fictopolis' ),
						'options' => array(
							'recaptcha_type'              => array(
								'type'    => 'choice',
								'label'   => __( 'Type of reCAPTCHA', 'fictopolis' ),
								'text'    => __( 'Choose the same type that you chose in Google when you created the keys. If you choose a different type here, it gives an error.', 'fictopolis' ),
								'choices' => array(
									'visible'   => array( __( 'Always visible', 'fictopolis' ), __( 'People tick the box "I\'m not a robot". In Google: version 2, checkbox.', 'fictopolis' ) ),
									'invisible' => array( __( 'Invisible', 'fictopolis' ), __( 'Google decides alone, and only shows a test when it has doubts. In Google: version 2, invisible. New accounts of Google may no longer have it.', 'fictopolis' ) ),
								),
							),
							'recaptcha_require_logged_in' => array(
								'type'         => 'switch',
								'parent'       => 'recaptcha_type',
								'parent_value' => 'visible',
								'label'        => __( 'Ask people with an account too', 'fictopolis' ),
								'text'         => __( 'They also tick the box before they report something. Safer, but less comfortable for your readers.', 'fictopolis' ),
							),
						),
					),
				);

			case 'advanced':
				$options = array(
					'cron_hour' => array(
						'type'  => 'hour',
						'label' => __( 'Time of the heaviest scripts', 'fictopolis' ),
						'text'  => __( 'Once a day, the plugin deletes old data and unused images, and updates the featured stories and the stories without new chapters. Choose a time with few visits.', 'fictopolis' ),
					),
				);
				if ( '' !== Fictop_Usage_Statistics::get_endpoint() ) {
					$options['usage_statistics'] = array(
						'type'   => 'consent',
						'label'  => __( 'Help to improve the plugin', 'fictopolis' ),
						'render' => array( 'Fictop_Usage_Statistics', 'render_explanation' ),
					);
				}
				return array(
					'advanced' => array(
						'title'   => __( 'Advanced', 'fictopolis' ),
						'text'    => __( 'Options for programmers. The plugin works well without changing anything here.', 'fictopolis' ),
						'options' => $options,
					),
				);
		}

		return array();
	}

	/**
	 * Get the section about sexual content. It works with the warnings, so it needs them.
	 *
	 * @return array
	 */
	private static function get_adult_section() {
		$section = array(
			'id'      => 'fictop-adult',
			'title'   => __( 'Content for adults', 'fictopolis' ),
			'options' => array(),
		);
		if ( ! Fictop_Settings::get_setting( 'enable_warnings', true ) ) {
			$section['text'] = __( 'These options need the warnings, which are off.', 'fictopolis' );
			$section['link'] = array( Fictop_Taxonomies_Admin::get_url(), __( 'Turn on the warnings in Classifications', 'fictopolis' ) );
			return $section;
		}

		$section['text']    = __( 'Authors say what the story has with the warnings. They can only choose the ones about content that you accept here.', 'fictopolis' );
		$section['options'] = array(
			'allow_sexual_content'          => array(
				'type'    => 'switch',
				'label'   => __( 'Accept sexual content', 'fictopolis' ),
				'text'    => __( 'Stories with some eroticism, where sex is only a part of the story.', 'fictopolis' ),
				'example' => __( 'Example: a romance with love scenes', 'fictopolis' ),
			),
			'allow_pornographic_content'    => array(
				'type'    => 'switch',
				'parent'  => 'allow_sexual_content',
				'label'   => __( 'Accept pornographic content', 'fictopolis' ),
				'text'    => __( 'Stories with quite graphic sexual passages.', 'fictopolis' ),
				'example' => __( 'Check if your hosting company allows it.', 'fictopolis' ),
			),
			'enable_story_age_confirmation' => array(
				'type'  => 'switch',
				'label' => __( 'Ask the age of the reader', 'fictopolis' ),
				'text'  => __( 'A window opens before the story, for readers to confirm their age.', 'fictopolis' ),
			),
			'story_age_confirmation'        => array(
				'type'   => 'numbers',
				'parent' => 'enable_story_age_confirmation',
				'label'  => __( 'From which age', 'fictopolis' ),
				'text'   => __( 'Choose any age. For example, with 14, the window appears in all the stories for 14 years or more.', 'fictopolis' ),
				'fields' => array(
					'story_age_confirmation_minimum' => __( 'years or more', 'fictopolis' ),
				),
			),
		);
		return $section;
	}

	/**
	 * Get the units of a duration.
	 *
	 * @return array<string,string>
	 */
	private static function get_time_units() {
		return array(
			'days'   => __( 'Days', 'fictopolis' ),
			'weeks'  => __( 'Weeks', 'fictopolis' ),
			'months' => __( 'Months', 'fictopolis' ),
		);
	}

	/**
	 * Get the example of the search in the chapters, or how many are ready while it is on.
	 *
	 * @return string
	 */
	private static function get_text_search_example() {
		if ( ! Fictop_Chapter_Text_Index::is_enabled() ) {
			return __( 'Example: searching for "dragon" finds the chapters that speak of dragons', 'fictopolis' );
		}

		$progress = Fictop_Chapter_Text_Index::get_progress();
		/* translators: 1: number of chapters ready, 2: number of visible chapters */
		return sprintf( __( 'Chapters ready to search: %1$s of %2$s.', 'fictopolis' ), number_format_i18n( $progress['indexed'] ), number_format_i18n( $progress['total'] ) );
	}

	/**
	 * Get the options of a tab, without the sections.
	 *
	 * @param string $tab Tab.
	 * @return array<string,array>
	 */
	private static function get_options( $tab ) {
		$options = array();
		foreach ( self::get_sections( $tab ) as $section ) {
			$options += $section['options'];
		}
		return $options;
	}

	/**
	 * Get the settings after a form of one tab. The other tabs keep their values.
	 *
	 * @param string $tab       Tab.
	 * @param array  $submitted Fields of the form.
	 * @param array  $settings  Settings before.
	 * @return array
	 */
	public static function merge_submission( $tab, $submitted, $settings ) {
		foreach ( self::get_options( $tab ) as $key => $option ) {
			if ( isset( $option['option'] ) || in_array( $option['type'], array( 'consent', 'page' ), true ) ) {
				continue;
			}

			// The registrations are saved in save_other_options().
			if ( 'accounts' === $key ) {
				if ( isset( $submitted[ $key ] ) && is_string( $submitted[ $key ] ) && isset( $option['choices'][ $submitted[ $key ] ] ) ) {
					$settings['individual_mode'] = 'me' === $submitted[ $key ];
				}
				continue;
			}

			if ( 'switch' === $option['type'] ) {
				$settings[ $key ] = ! empty( $submitted[ $key ] );
				continue;
			}

			$names = array( $key );
			if ( 'numbers' === $option['type'] ) {
				$names = array_keys( $option['fields'] );
			} elseif ( isset( $option['units'] ) ) {
				$names = array( $key . '_value', $key . '_unit' );
			}
			foreach ( $names as $name ) {
				if ( isset( $submitted[ $name ] ) && is_scalar( $submitted[ $name ] ) ) {
					$settings[ $name ] = $submitted[ $name ];
				}
			}
		}

		return $settings;
	}

	/**
	 * Save the options of a tab that are not in fictop_settings.
	 *
	 * @param string $tab       Tab.
	 * @param array  $submitted Fields of the form.
	 * @return void
	 */
	public static function save_other_options( $tab, $submitted ) {
		foreach ( self::get_options( $tab ) as $key => $option ) {
			if ( 'consent' === $option['type'] ) {
				Fictop_Usage_Statistics::set_allowed( ! empty( $submitted[ $key ] ) );
			} elseif ( 'page' === $option['type'] ) {
				if ( isset( $submitted[ $key ] ) && is_string( $submitted[ $key ] ) ) {
					Fictop_URL_Config::save_first_page( sanitize_text_field( $submitted[ $key ] ), isset( $submitted['first_page_id'] ) && is_scalar( $submitted['first_page_id'] ) ? absint( $submitted['first_page_id'] ) : 0 );
				}
			} elseif ( 'accounts' === $key ) {
				if ( isset( $submitted[ $key ] ) && is_string( $submitted[ $key ] ) ) {
					Fictop_Individual_Mode::save_registration( $submitted[ $key ] );
				}
			} elseif ( 'use_home_blocks' === $key ) {
				// It comes after the first page, so it wins over it.
				if ( ! empty( $submitted[ $key ] ) ) {
					Fictop_Home::use_in_main_page();
				}
			} elseif ( isset( $option['option'] ) && 'switch' === $option['type'] ) {
				update_option( $option['option'], empty( $submitted[ $key ] ) ? '0' : '1' );
			} elseif ( isset( $option['option'] ) && 'choice' === $option['type'] ) {
				if ( isset( $submitted[ $key ] ) && is_string( $submitted[ $key ] ) && isset( $option['choices'][ $submitted[ $key ] ] ) ) {
					update_option( $option['option'], $submitted[ $key ] );
				}
			} elseif ( isset( $option['option'], $submitted[ $key ] ) && is_scalar( $submitted[ $key ] ) ) {
				update_option( $option['option'], sanitize_text_field( $submitted[ $key ] ) );
			}
		}
	}

	/**
	 * Show a tab.
	 *
	 * @param string $tab Tab.
	 * @return void
	 */
	public static function render( $tab ) {
		$settings = wp_parse_args( get_option( Fictop_Settings::OPTION_NAME, array() ), Fictop_Settings::get_default_settings() );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-settings-form">
			<?php self::render_form_fields( $tab ); ?>
			<?php foreach ( self::get_sections( $tab ) as $section ) : ?>
				<div class="fictop-panel"<?php echo isset( $section['id'] ) ? ' id="' . esc_attr( $section['id'] ) . '"' : ''; ?>>
					<div class="fictop-panel-title">
						<h2><?php echo esc_html( $section['title'] ); ?></h2>
						<?php if ( isset( $section['text'] ) ) : ?>
							<p><?php echo esc_html( $section['text'] ); ?></p>
						<?php endif; ?>
						<?php if ( isset( $section['link'] ) ) : ?>
							<p><a href="<?php echo esc_url( $section['link'][0] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $section['link'][1] ); ?></a></p>
						<?php endif; ?>
					</div>
					<?php
					foreach ( $section['options'] as $key => $option ) {
						self::render_option( $key, $option, $settings );
					}
					?>
				</div>
			<?php endforeach; ?>
			<?php
			if ( 'general' === $tab ) {
				self::render_menu();
				self::render_wizard();
			}
			?>
		</form>
		<?php
		if ( 'advanced' === $tab ) {
			self::render_actions();
		}
		// The actions have forms of their own, so the button is outside the form to stay at the end of the page.
		submit_button( __( 'Save', 'fictopolis' ), 'primary', 'submit', true, array( 'form' => 'fictop-settings-form' ) );
		fictop_enqueue_script( 'admin/options', array( 'jquery', 'wp-i18n' ) );
	}

	/**
	 * Show the hidden fields that every form of settings needs.
	 *
	 * @param string $tab Tab.
	 * @return void
	 */
	public static function render_form_fields( $tab ) {
		?>
		<input type="hidden" name="action" value="fictop_save_general_settings">
		<input type="hidden" name="fictop_tab" value="<?php echo esc_attr( $tab ); ?>">
		<?php
		wp_nonce_field( 'fictop_general_settings_nonce', 'fictop_general_settings_nonce' );
	}

	/**
	 * Show one option.
	 *
	 * @param string $key      Option.
	 * @param array  $option   Description of the option.
	 * @param array  $settings Settings.
	 * @return void
	 */
	private static function render_option( $key, $option, $settings ) {
		$is_disabled = ! empty( $option['disabled'] );
		$has_group   = in_array( $option['type'], array( 'numbers', 'choice', 'page' ), true );
		?>
		<div class="fictop-option<?php echo isset( $option['parent'] ) ? ' fictop-option--child' : ''; ?>"<?php echo isset( $option['parent'] ) ? ' data-fictop-parent="' . esc_attr( $option['parent'] ) . '" data-fictop-parent-value="' . esc_attr( $option['parent_value'] ?? '1' ) . '"' : ''; ?>>
			<div class="fictop-option-text">
				<?php if ( $has_group ) : ?>
					<strong><?php echo esc_html( $option['label'] ); ?></strong>
				<?php else : ?>
					<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $option['label'] ); ?></label>
				<?php endif; ?>
				<?php if ( isset( $option['text'] ) ) : ?>
					<p><?php echo esc_html( $option['text'] ); ?></p>
				<?php endif; ?>
				<?php if ( isset( $option['example'] ) ) : ?>
					<p class="fictop-option-example"><?php echo esc_html( $option['example'] ); ?></p>
				<?php endif; ?>
				<?php if ( $is_disabled ) : ?>
					<p>
						<?php esc_html_e( 'It needs Google reCAPTCHA, against robots.', 'fictopolis' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings&tab=recaptcha' ) ); ?>"><?php esc_html_e( 'Open reCAPTCHA', 'fictopolis' ); ?></a>
					</p>
				<?php endif; ?>
				<?php
				if ( isset( $option['render'] ) ) {
					call_user_func( $option['render'] );
				}
				?>
			</div>
			<div class="fictop-option-control">
				<?php self::render_control( $key, $option, $settings ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the options of the share button.
	 *
	 * @return array[]
	 */
	private static function get_share_options() {
		$options = array(
			'enable_share' => array(
				'type'  => 'switch',
				'label' => __( 'Show the Share button', 'fictopolis' ),
			),
		);

		if ( Fictop_Share::has_jetpack_buttons() ) {
			$options['enable_share']['text'] = __( 'Using the buttons of Jetpack.', 'fictopolis' );
			return $options;
		}

		$plugin = Fictop_Share::get_plugin_name();

		$options['share_buttons'] = array(
			'type'    => 'choice',
			'parent'  => 'enable_share',
			'label'   => __( 'Which button', 'fictopolis' ),
			'choices' => array(
				'fictopolis' => array( __( 'Button of Fictopolis', 'fictopolis' ) ),
				'plugin'     => array( __( 'Button of my sharing plugin', 'fictopolis' ) ),
			),
		);

		if ( '' !== $plugin ) {
			/* translators: %s: name of a plugin */
			$options['share_buttons']['choices']['plugin'][] = sprintf( __( 'Found: %s', 'fictopolis' ), $plugin );
			return $options;
		}

		$options['share_code'] = array(
			'type'         => 'text',
			'parent'       => 'share_buttons',
			'parent_value' => 'plugin',
			'label'        => __( 'Paste here the shortcode of your plugin', 'fictopolis' ),
		);

		return $options;
	}

	/**
	 * Show choices, one below the other.
	 *
	 * @since 1.0.112
	 * @param string  $name    Name of the field.
	 * @param string  $label   Question, for screen readers.
	 * @param array[] $choices Name of each choice, and a sentence below it when there is one.
	 * @param string  $current Current choice.
	 * @return void
	 */
	public static function render_choices( $name, $label, $choices, $current ) {
		?>
		<fieldset class="fictop-choices">
			<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
			<?php foreach ( $choices as $value => $texts ) : ?>
				<label>
					<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
					<span>
						<?php echo esc_html( $texts[0] ); ?>
						<?php if ( isset( $texts[1] ) ) : ?>
							<span class="description"><?php echo esc_html( $texts[1] ); ?></span>
						<?php endif; ?>
					</span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	/**
	 * Show the control of an option.
	 *
	 * @param string $key      Option.
	 * @param array  $option   Description of the option.
	 * @param array  $settings Settings.
	 * @return void
	 */
	private static function render_control( $key, $option, $settings ) {
		$name = "fictop_settings[$key]";

		switch ( $option['type'] ) {
			case 'switch':
			case 'consent':
				if ( 'consent' === $option['type'] ) {
					$is_on = Fictop_Usage_Statistics::is_allowed();
				} else {
					$is_on = isset( $option['option'] ) ? get_option( $option['option'], isset( $option['default'] ) ? $option['default'] : false ) : $settings[ $key ];
				}
				?>
				<input type="checkbox" role="switch" class="fictop-switch" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $is_on && empty( $option['disabled'] ) ); ?> <?php disabled( ! empty( $option['disabled'] ) ); ?>>
				<?php
				break;

			case 'numbers':
				foreach ( $option['fields'] as $field => $label ) :
					?>
					<label>
						<input type="number" name="fictop_settings[<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $settings[ $field ] ); ?>" min="0" <?php disabled( ! empty( $option['disabled'] ) ); ?>>
						<?php echo esc_html( $label ); ?>
					</label>
					<?php
				endforeach;
				break;

			case 'duration':
			case 'size':
				?>
				<input type="number" id="<?php echo esc_attr( $key ); ?>" name="fictop_settings[<?php echo esc_attr( $key ); ?>_value]" value="<?php echo esc_attr( $settings[ $key . '_value' ] ); ?>" min="1">
				<select name="fictop_settings[<?php echo esc_attr( $key ); ?>_unit]" aria-label="<?php esc_attr_e( 'Unit', 'fictopolis' ); ?>">
					<?php foreach ( $option['units'] as $unit => $label ) : ?>
						<option value="<?php echo esc_attr( $unit ); ?>" <?php selected( $settings[ $key . '_unit' ], $unit ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php
				break;

			case 'choice':
				$current = $option['value'] ?? ( isset( $option['option'] ) ? get_option( $option['option'], $option['default'] ) : $settings[ $key ] );
				self::render_choices( $name, $option['label'], $option['choices'], $current );
				break;

			case 'page':
				Fictop_URL_Config::render_first_page_choice( $name, 'fictop_settings[first_page_id]' );
				break;

			case 'hour':
				?>
				<select id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<?php for ( $hour = 0; $hour < 24; $hour++ ) : ?>
						<option value="<?php echo esc_attr( $hour ); ?>" <?php selected( (int) $settings[ $key ], $hour ); ?>><?php echo esc_html( sprintf( '%02d:00', $hour ) ); ?></option>
					<?php endfor; ?>
				</select>
				<?php
				break;

			default:
				?>
				<input type="<?php echo esc_attr( $option['type'] ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( isset( $option['option'] ) ? get_option( $option['option'], '' ) : $settings[ $key ] ); ?>" autocomplete="off">
				<?php
		}
	}

	/**
	 * Show the menu of the plugin, and add its links to another menu of the site.
	 *
	 * @return void
	 */
	private static function render_menu() {
		$is_block_theme = wp_is_block_theme();
		$menus_url      = $is_block_theme ? admin_url( 'site-editor.php?path=/navigation' ) : admin_url( 'nav-menus.php' );
		?>
		<div class="fictop-panel" id="fictop-menu">
			<div class="fictop-panel-title">
				<h2><?php esc_html_e( 'Menu', 'fictopolis' ); ?></h2>
				<p><?php esc_html_e( 'The links show and hide by themselves. For example, "Login" is only for people who are not logged in.', 'fictopolis' ); ?></p>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Use the menu of the plugin', 'fictopolis' ); ?></strong>
					<p>
						<?php
						if ( $is_block_theme ) {
							/* translators: %s: name of the menu */
							$text = __( 'It is called "%s". In WordPress, open Appearance > Editor, click on the menu of the site and choose it.', 'fictopolis' );
						} else {
							/* translators: %s: name of the menu */
							$text = __( 'It is called "%s". In WordPress, open Appearance > Menus, choose it and say where your theme shows it.', 'fictopolis' );
						}
						echo esc_html( sprintf( $text, Fictop_Menu::NAME ) );
						?>
					</p>
				</div>
				<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
					<div class="fictop-option-control">
						<a href="<?php echo esc_url( $menus_url ); ?>" class="button"><?php esc_html_e( 'Open the menus', 'fictopolis' ); ?></a>
					</div>
				<?php endif; ?>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Join it to a menu that you already have', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'Your menu gets a new item, "Fanfiction", with the links of the plugin inside. You can move or remove it in WordPress.', 'fictopolis' ); ?></p>
					<?php if ( ! Fictop_Menu::get_site_menus() ) : ?>
						<p><?php esc_html_e( 'This site has no other menus.', 'fictopolis' ); ?></p>
					<?php elseif ( ! Fictop_Menu::get_available_menus() ) : ?>
						<p><?php esc_html_e( 'All the menus of this site already have the Fanfiction items.', 'fictopolis' ); ?></p>
					<?php endif; ?>
				</div>
				<?php if ( Fictop_Menu::get_available_menus() ) : ?>
					<div class="fictop-option-control">
						<label class="screen-reader-text" for="fictop_menu_id"><?php esc_html_e( 'Menu', 'fictopolis' ); ?></label>
						<?php Fictop_Menu::render_menu_select(); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the way back to the wizard. Only WordPress administrators repeat it.
	 *
	 * @return void
	 */
	private static function render_wizard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Go back to the setup wizard', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'Repeats the questions of the installation. Your stories are not deleted.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictop-setup-wizard' ) ); ?>" class="button"><?php esc_html_e( 'Open the wizard', 'fictopolis' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Show the actions of the advanced tab. Only WordPress administrators delete everything.
	 *
	 * @return void
	 */
	private static function render_actions() {
		?>
		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Repair the site', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'Clears the cache, the copies of lists and numbers that the plugin keeps to open the pages faster. Try it when a page does not open or shows old information. It also puts back the pages that are missing. Your stories do not change.', 'fictopolis' ); ?></p>
				</div>
				<?php Fictop_Health::render_button( __( 'Repair', 'fictopolis' ) ); ?>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<div class="fictop-option fictop-option--danger">
					<div class="fictop-option-text">
						<strong><?php esc_html_e( 'Delete everything', 'fictopolis' ); ?></strong>
						<p><?php esc_html_e( 'Deletes the stories, the chapters, the pages of the plugin and the settings. Accounts stay. There is no way back.', 'fictopolis' ); ?></p>
					</div>
					<form class="fictop-option-control" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete all fanfiction data? This cannot be undone.', 'fictopolis' ) ); ?>')">
						<input type="hidden" name="action" value="fictop_delete_data">
						<?php wp_nonce_field( 'fictop_delete_data_nonce', 'fictop_delete_data_nonce' ); ?>
						<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete', 'fictopolis' ); ?></button>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
