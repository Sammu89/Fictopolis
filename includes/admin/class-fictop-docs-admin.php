<?php
/**
 * Help: short answers with a button to the right place, and the list of shortcodes
 *
 * @package Fictopolis
 * @subpackage Admin
 * @since 2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Docs_Admin {

	/**
	 * Where people ask questions to the author of the plugin.
	 */
	const QUESTIONS_URL = 'https://github.com/Sammu89/fictopolis/issues';

	/**
	 * Get the address of the page.
	 *
	 * @param string $view Empty for the questions, or shortcodes.
	 * @return string
	 */
	public static function get_url( $view = '' ) {
		return admin_url( 'admin.php?page=fictopolis-docs' . ( '' === $view ? '' : '&view=' . $view ) );
	}

	/**
	 * Show the page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ) );
		}

		$is_shortcodes = isset( $_GET['view'] ) && 'shortcodes' === $_GET['view']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what shows.
		$search_label  = $is_shortcodes ? __( 'Search the shortcodes', 'fictopolis' ) : __( 'What do you want to do?', 'fictopolis' );
		?>
		<div class="wrap">
			<h1><?php echo $is_shortcodes ? esc_html__( 'Shortcodes', 'fictopolis' ) : esc_html( get_admin_page_title() ); ?></h1>
			<?php if ( $is_shortcodes ) : ?>
				<p><a href="<?php echo esc_url( self::get_url() ); ?>"><?php esc_html_e( 'Back to Help', 'fictopolis' ); ?></a></p>
				<p><?php esc_html_e( 'Codes to write in the text of a page. In their place, the plugin shows what the second column says. Click on a code to select it.', 'fictopolis' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Short answers, with a button that opens the right place.', 'fictopolis' ); ?></p>
			<?php endif; ?>

			<div class="fictop-help">
				<input type="search" id="fictop-help-search" placeholder="<?php echo esc_attr( $search_label ); ?>" aria-label="<?php echo esc_attr( $search_label ); ?>">
				<p id="fictop-help-empty" role="status" hidden><?php esc_html_e( 'Nothing found. Try other words.', 'fictopolis' ); ?></p>
				<?php
				if ( $is_shortcodes ) {
					self::render_shortcodes();
				} else {
					self::render_questions();
				}
				?>
			</div>
		</div>
		<?php
		fictop_enqueue_script( 'admin/docs' );
	}

	/**
	 * Get the questions, by group. Each one has the question, the paragraphs or steps of the answer, and a link.
	 *
	 * @return array<string,array[]>
	 */
	private static function get_questions() {
		$settings = admin_url( 'admin.php?page=fictopolis-settings&tab=' );

		$groups = array(
			__( 'Start', 'fictopolis' )    => array(
				array(
					'question' => __( 'How do I show the stories in the menu of the site?', 'fictopolis' ),
					'steps'    => array(
						__( 'Open Settings > General and go down to "Menu".', 'fictopolis' ),
						__( 'Choose a menu that you already have and click "Add to the menu".', 'fictopolis' ),
						__( 'The links show and hide by themselves. For example, "Login" is only for people who are not logged in.', 'fictopolis' ),
					),
					'link'     => array( $settings . 'general#fictop-menu', __( 'Open the menu options', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'How do I choose what shows on the home page?', 'fictopolis' ),
					'answer'   => __( 'The home page is made of blocks, such as the featured stories or the last updates. In Appearance, choose the blocks and their order. Visitors only see the changes after you publish them.', 'fictopolis' ),
					'link'     => array( Fictop_Customizer::get_url( 'home' ), __( 'Choose the blocks of the home page', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'How do I change the colors and the letters?', 'fictopolis' ),
					'answer'   => __( 'In Appearance, with the site next to the options, so that you see each change before you publish it. The choices apply to all the pages of the stories.', 'fictopolis' ),
					'link'     => array( Fictop_Customizer::get_url( 'colors' ), __( 'Change the colors', 'fictopolis' ) ),
				),
			),
			__( 'Stories', 'fictopolis' )  => array(
				array(
					'question' => __( 'When does a story become "On Hiatus" or "Abandoned"?', 'fictopolis' ),
					'answer'   => __( 'When it goes a long time without new chapters or big changes to the text. You choose how long. When the author publishes a chapter, the story is ongoing again.', 'fictopolis' ),
					'link'     => array( $settings . 'general', __( 'Choose the times', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'Why did the date not change when I corrected a word?', 'fictopolis' ),
					'answer'   => __( 'The date of a story only changes with a new chapter, or when a good part of a chapter changes: about 10% in a long one. This way, nobody goes back to the top of the list by correcting a comma.', 'fictopolis' ),
				),
				array(
					'question' => __( 'How do people write a story together?', 'fictopolis' ),
					'answer'   => __( 'The author edits the story and invites the others in "Co-Authors". Each person has to accept. After that, they can change the story and the chapters, but the story stays with its author.', 'fictopolis' ),
					'link'     => array( $settings . 'authors', __( 'Allow it in the settings', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'How do I link a translation to the original story?', 'fictopolis' ),
					'answer'   => __( 'The same author publishes both stories, each one with its language, and links them in "Linked Translations", in the page that edits the story. Genres, warnings and fandoms become the same in both. The site needs the languages, which you turn on in Classifications.', 'fictopolis' ),
					'link'     => array( Fictop_Taxonomies_Admin::get_url(), __( 'Open Classifications', 'fictopolis' ) ),
				),
			),
			__( 'People', 'fictopolis' )   => array(
				array(
					'question' => __( 'What is the difference between blocking a story and suspending a person?', 'fictopolis' ),
					'answer'   => __( 'Blocking hides one story or chapter. The author sees the reason, can correct it and ask for a new review, and can write to the moderators. Readers only see it again after you unblock it. Suspending is for the whole account: the person can log in, but cannot write or comment, and all their stories are blocked.', 'fictopolis' ),
					'link'     => array( admin_url( 'admin.php?page=fictopolis-moderation' ), __( 'See reports', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'What can a moderator do?', 'fictopolis' ),
					'answer'   => __( 'Answer the reports and the messages of the authors, edit, hide and block stories, and suspend people. A moderator does not delete stories forever and does not see the settings.', 'fictopolis' ),
					'link'     => array( admin_url( 'admin.php?page=fictopolis-users' ), __( 'Choose moderators', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'How do I stop the robots?', 'fictopolis' ),
					'answer'   => __( 'With reCAPTCHA, a free service of Google. You ask Google for two keys and paste them in the settings.', 'fictopolis' ),
					'link'     => array( $settings . 'recaptcha', __( 'Open reCAPTCHA', 'fictopolis' ) ),
				),
			),
			__( 'The site', 'fictopolis' ) => array(
				array(
					'question' => __( 'A page does not open. What do I do?', 'fictopolis' ),
					'answer'   => __( 'Click "Repair". The plugin clears its temporary copies and puts back the pages that are missing. Your stories do not change. If it does not work, ask a question at the end of this page.', 'fictopolis' ),
					'link'     => array( $settings . 'advanced', __( 'Open the repair', 'fictopolis' ) ),
				),
				array(
					'question' => __( 'How do I take everything to another site?', 'fictopolis' ),
					'answer'   => __( 'Export the stories and the settings. In the other site, install the plugin and import the files in the same place.', 'fictopolis' ),
					'link'     => array( $settings . 'import-export', __( 'Export and import', 'fictopolis' ) ),
				),
			),
		);

		// Only the owner publishes, so there is nobody to block or to appoint.
		if ( Fictop_Individual_Mode::is_active() ) {
			array_splice( $groups[ __( 'People', 'fictopolis' ) ], 0, 2 );
		}

		return $groups;
	}

	/**
	 * Show the questions, and where to find more.
	 *
	 * @return void
	 */
	private static function render_questions() {
		foreach ( self::get_questions() as $title => $questions ) :
			?>
			<section data-fictop-help-group>
				<h2><?php echo esc_html( $title ); ?></h2>
				<?php foreach ( $questions as $item ) : ?>
					<details class="fictop-panel" data-fictop-help-item>
						<summary><?php echo esc_html( $item['question'] ); ?></summary>
						<div class="fictop-panel-body">
							<?php if ( isset( $item['steps'] ) ) : ?>
								<ol>
									<?php foreach ( $item['steps'] as $step ) : ?>
										<li><?php echo esc_html( $step ); ?></li>
									<?php endforeach; ?>
								</ol>
							<?php else : ?>
								<p><?php echo esc_html( $item['answer'] ); ?></p>
							<?php endif; ?>
							<?php if ( isset( $item['link'] ) ) : ?>
								<p><a class="button" href="<?php echo esc_url( $item['link'][0] ); ?>"><?php echo esc_html( $item['link'][1] ); ?></a></p>
							<?php endif; ?>
						</div>
					</details>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>

		<div class="fictop-panel">
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'For programmers', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'The shortcodes, to show parts of the plugin in any page. In English.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<a class="button" href="<?php echo esc_url( self::get_url( 'shortcodes' ) ); ?>"><?php esc_html_e( 'See the list', 'fictopolis' ); ?></a>
				</div>
			</div>
			<div class="fictop-option">
				<div class="fictop-option-text">
					<strong><?php esc_html_e( 'Did not find it?', 'fictopolis' ); ?></strong>
					<p><?php esc_html_e( 'Write to the author of the plugin on GitHub. You need an account there, and anyone can read what you write.', 'fictopolis' ); ?></p>
				</div>
				<div class="fictop-option-control">
					<a class="button" href="<?php echo esc_url( self::QUESTIONS_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask a question', 'fictopolis' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the shortcodes and what each one shows, by group, from docs/backend/shortcodes.md.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function get_shortcodes() {
		$groups = array();
		$title  = '';
		foreach ( file( FICTOP_PLUGIN_DIR . 'docs/backend/shortcodes.md', FILE_IGNORE_NEW_LINES ) as $line ) {
			if ( 0 === strpos( $line, '## ' ) ) {
				$title = substr( $line, 3 );
			} elseif ( preg_match( '/^\| (\[.+?\]) \| (.+) \|$/', $line, $row ) ) {
				$groups[ $title ][ $row[1] ] = $row[2];
			}
		}

		return $groups;
	}

	/**
	 * Show the shortcodes.
	 *
	 * @return void
	 */
	private static function render_shortcodes() {
		foreach ( self::get_shortcodes() as $title => $shortcodes ) :
			?>
			<section data-fictop-help-group lang="en">
				<h2><?php echo esc_html( $title ); ?></h2>
				<div class="fictop-panel">
					<?php foreach ( $shortcodes as $shortcode => $text ) : ?>
						<div class="fictop-help-shortcode" data-fictop-help-item>
							<code><?php echo esc_html( $shortcode ); ?></code>
							<span><?php echo esc_html( $text ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</section>
			<?php
		endforeach;
	}
}
