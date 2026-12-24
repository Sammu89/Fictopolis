<?php
/**
 * Setup Wizard Class
 *
 * Handles the initial setup wizard for the Fictopolis plugin.
 * Runs on first activation to configure base settings, paths, and create system pages.
 *
 * @package Fictopolis
 * @subpackage Wizard
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Fictop_Wizard
 *
 * Manages the setup wizard flow with step management, validation, and configuration.
 *
 * @since 1.0.0
 */
class Fictop_Wizard {

	/**
	 * Single instance of the class
	 *
	 * @var Fictop_Wizard
	 */
	private static $instance = null;

	/**
	 * Current wizard step
	 *
	 * @var int
	 */
	private $current_step = 1;

	/**
	 * Total number of wizard steps
	 *
	 * @var int
	 */
	private $total_steps = 5;

	/**
	 * Wizard steps configuration
	 *
	 * @var array
	 */
	private $steps = array();

	/**
	 * Get singleton instance
	 *
	 * @since 1.0.0
	 * @return Fictop_Wizard
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->define_steps();
		$this->init_hooks();
	}

	/**
	 * Define wizard steps
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function define_steps() {
		$this->steps = array(
			1 => array(
				'id'          => 'welcome',
				'title'       => __( 'Welcome to Fictopolis!', 'fictopolis' ),
				'description' => __( 'This wizard will help you set up your fanfiction platform in just a few steps.', 'fictopolis' ),
			),
			2 => array(
				'id'          => 'url_settings',
				'title'       => __( 'URL Settings', 'fictopolis' ),
				'description' => __( 'Configure your plugin URLs and paths', 'fictopolis' ),
			),
			3 => array(
				'id'          => 'user_roles',
				'title'       => __( 'User Roles', 'fictopolis' ),
				'description' => __( 'Assign moderators and administrators', 'fictopolis' ),
			),
			4 => array(
				'id'          => 'taxonomy_terms',
				'title'       => __( 'Taxonomy and Classification', 'fictopolis' ),
				'description' => __( 'Configure how stories are organized', 'fictopolis' ),
			),
			5 => array(
				'id'          => 'complete',
				'title'       => __( 'Complete', 'fictopolis' ),
				'description' => __( 'Finish setup and create pages', 'fictopolis' ),
			),
		);
	}

	/**
	 * Initialize hooks
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		// Set title VERY EARLY - even before admin_menu
		add_action( 'admin_init', array( $this, 'set_wizard_page_title_very_early' ), 1 );

		// Add admin menu for wizard
		add_action( 'admin_menu', array( $this, 'add_wizard_menu' ) );

		// Check if wizard should be shown
		add_action( 'admin_init', array( $this, 'check_wizard_redirect' ), 10 );

		// Set page title EARLY before admin-header.php runs
		add_action( 'current_screen', array( $this, 'set_wizard_page_title_early' ) );

		// Set admin page title for wizard to prevent deprecation warnings
		add_filter( 'admin_title', array( $this, 'set_wizard_admin_title' ), 10, 2 );

		// AJAX handlers
		add_action( 'wp_ajax_fictop_wizard_save_step', array( $this, 'ajax_save_step' ) );
		add_action( 'wp_ajax_fictop_wizard_complete', array( $this, 'ajax_complete_wizard' ) );

		// Enqueue wizard assets
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_wizard_assets' ) );
	}

	/**
	 * Add wizard menu page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_wizard_menu() {
		// Don't register wizard if Pretty Permalinks are disabled
		if ( Fictop_Permalinks_Check::should_disable_plugin() ) {
			return;
		}

		// Use empty string instead of null to avoid deprecation warnings
		// Empty string makes it hidden just like null, but doesn't trigger wp_normalize_path(null)
		$hook = add_submenu_page(
			'', // Empty string - hidden page (avoids NULL deprecation)
			__( 'Setup Wizard', 'fictopolis' ),
			__( 'Setup Wizard', 'fictopolis' ),
			'manage_options',
			'fictop-setup-wizard',
			array( $this, 'render_wizard_page' )
		);

		// Set title immediately when registering the page
		if ( isset( $_GET['page'] ) && 'fictop-setup-wizard' === $_GET['page'] ) {
			global $title;
			$title = __( 'Setup Wizard', 'fictopolis' );
		}
	}

	/**
	 * Set page title VERY early on admin_init (priority 1)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function set_wizard_page_title_very_early() {
		if ( isset( $_GET['page'] ) && 'fictop-setup-wizard' === $_GET['page'] ) {
			global $title, $parent_file, $submenu_file;
			$title = __( 'Setup Wizard', 'fictopolis' );
			$parent_file = '';
			$submenu_file = 'fictop-setup-wizard';
		}
	}

	/**
	 * Set page title early before admin-header.php runs
	 *
	 * @since 1.0.0
	 * @param object $screen Current screen object.
	 * @return void
	 */
	public function set_wizard_page_title_early( $screen ) {
		if ( isset( $_GET['page'] ) && 'fictop-setup-wizard' === $_GET['page'] ) {
			global $title, $parent_file, $submenu_file;
			$title = __( 'Setup Wizard', 'fictopolis' );
			$parent_file = '';
			$submenu_file = 'fictop-setup-wizard';
		}
	}

	/**
	 * Set wizard admin page title to prevent deprecation warnings
	 *
	 * @since 1.0.0
	 * @param string $admin_title The page title.
	 * @param string $title The title tag content.
	 * @return string Modified admin title.
	 */
	public function set_wizard_admin_title( $admin_title, $title ) {
		if ( isset( $_GET['page'] ) && 'fictop-setup-wizard' === $_GET['page'] ) {
			return __( 'Setup Wizard', 'fictopolis' ) . ' - ' . get_bloginfo( 'name' );
		}
		return $admin_title;
	}

	/**
	 * Check if wizard should redirect on admin load
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function check_wizard_redirect() {
		// Skip if not admin or doing AJAX
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		// Don't redirect to wizard if Pretty Permalinks are disabled
		if ( Fictop_Permalinks_Check::should_disable_plugin() ) {
			return;
		}

		// Skip if current page is already the wizard
		if ( isset( $_GET['page'] ) && 'fictop-setup-wizard' === $_GET['page'] ) {
			return;
		}
	}

	/**
	 * Enqueue wizard assets
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_wizard_assets( $hook ) {
		// Only load on wizard page
		if ( 'admin_page_fictop-setup-wizard' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'fictop-url-config', FICTOP_PLUGIN_URL . 'assets/css/fictop-url-config.css', array(), FICTOP_VERSION );

		// Enqueue wizard CSS
		wp_enqueue_style(
			'fictop-wizard',
			FICTOP_PLUGIN_URL . 'assets/css/fictop-wizard.css',
			array(),
			FICTOP_VERSION
		);

		// Enqueue wizard JavaScript
		wp_enqueue_script(
			'fictop-wizard',
			FICTOP_PLUGIN_URL . 'assets/js/fictop-wizard.js',
			array( 'jquery' ),
			time(), // Force cache bust for debugging
			true
		);
		wp_set_script_translations( 'fictop-wizard', 'fictopolis', FICTOP_PLUGIN_DIR . 'languages' );

		// Localize script with AJAX URL and nonces
		wp_localize_script(
			'fictop-wizard',
			'fictopWizard',
			array(
				'ajax_url'                    => admin_url( 'admin-ajax.php' ),
				'admin_url'                   => admin_url(),
				'home_url'                    => home_url(),
				'nonce'                       => wp_create_nonce( 'fictop_wizard_nonce' ),
				'current_step'                => $this->get_current_step(),
				'total_steps'                 => $this->total_steps,
				'completion_stages'           => $this->get_completion_stages(),
				'strings'                     => array(
					'error'           => __( 'An error occurred. Please try again.', 'fictopolis' ),
					'saving'          => __( 'Saving...', 'fictopolis' ),
					'completing'      => __( 'Completing setup...', 'fictopolis' ),
					'success'         => __( 'Settings saved successfully!', 'fictopolis' ),
					'complete_setup'  => __( 'Complete Setup', 'fictopolis' ),
				),
			)
		);
	}

	/**
	 * Get current wizard step
	 *
	 * @since 1.0.0
	 * @return int Current step number.
	 */
	private function get_current_step() {
		if ( isset( $_GET['step'] ) ) {
			$step = absint( $_GET['step'] );
			return ( $step >= 1 && $step <= $this->total_steps ) ? $step : 1;
		}
		return 1;
	}

	/**
	 * Check whether the site is for individual use, by the choice in step 1 or by the settings.
	 *
	 * @since 1.0.51
	 * @return bool
	 */
	private function is_individual() {
		$draft = get_option( 'fictop_wizard_draft', array() );

		return isset( $draft['step_1']['individual_mode'] ) ? (bool) $draft['step_1']['individual_mode'] : Fictop_Individual_Mode::is_active();
	}

	/**
	 * Check if all required system pages exist
	 *
	 * @since 1.0.0
	 * @return bool True if all pages exist, false otherwise.
	 */
	private function all_pages_exist() {
		$page_ids = get_option( 'fictop_system_page_ids', array() );

		// Only check physical WordPress pages (not dynamic pages)
		// Main page is always required — it is created in every scenario
		$required_pages = array(
			'main',
			'login',
			'register',
			'password-reset',
			'error',
			'maintenance',
		);

		// Check if all required pages exist and are published
		foreach ( $required_pages as $page_key ) {
			if ( empty( $page_ids[ $page_key ] ) ) {
				return false;
			}

			$page = get_post( $page_ids[ $page_key ] );
			if ( ! $page || 'publish' !== $page->post_status ) {
				return false;
			}
		}

		// Also verify dynamic page slugs are configured
		$dynamic_slugs = Fictop_URL_Manager::get_instance()->get_slugs();
		$dynamic_pages = Fictop_URL_Manager::get_instance()->get_dynamic_pages();

		foreach ( $dynamic_pages as $page_key ) {
			if ( empty( $dynamic_slugs[ $page_key ] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Render wizard page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_wizard_page() {
		// Set WordPress page title to prevent deprecation warnings
		global $title, $parent_file, $admin_title, $hook_suffix;

		// Set all possible WordPress admin page variables
		$title = __( 'Setup Wizard', 'fictopolis' );
		$admin_title = __( 'Setup Wizard', 'fictopolis' );
		$parent_file = '';
		$hook_suffix = 'admin_page_fictop-setup-wizard';

		// Check if wizard already completed and pages exist
		$wizard_completed = get_option( 'fictop_wizard_completed', false );
		$all_pages_exist = $this->all_pages_exist();
		$force_run = isset( $_GET['force'] ) && 'true' === $_GET['force'];

		// Show choice screen if wizard was completed and pages exist, unless forced
		if ( $wizard_completed && $all_pages_exist && ! $force_run ) {
			$this->render_choice_screen();
			return;
		}

		$this->current_step = $this->get_current_step();
		?>
		<div class="wrap fictop-wizard-wrap">
			<h1><?php esc_html_e( 'Fictopolis Setup Wizard', 'fictopolis' ); ?></h1>

			<!-- Progress Bar -->
			<div class="fictop-wizard-progress">
				<div class="fictop-wizard-progress-bar" style="width: <?php echo esc_attr( ( $this->current_step / $this->total_steps ) * 100 ); ?>%;"></div>
			</div>

			<!-- Step Indicator -->
			<div class="fictop-wizard-steps">
				<?php $step_label = 0; ?>
				<?php foreach ( $this->steps as $step_num => $step_data ) : ?>
					<?php
					if ( 3 === $step_num && $this->is_individual() ) {
						continue;
					}
					?>
					<div class="fictop-wizard-step <?php echo $step_num === $this->current_step ? 'active' : ''; ?> <?php echo $step_num < $this->current_step ? 'completed' : ''; ?>">
						<div class="fictop-wizard-step-number"><?php echo esc_html( ++$step_label ); ?></div>
						<div class="fictop-wizard-step-title"><?php echo esc_html( $step_data['title'] ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Wizard Content -->
			<div class="fictop-wizard-content">
				<?php $this->render_step_content( $this->current_step ); ?>
			</div>

			<!-- Navigation Buttons -->
			<div class="fictop-wizard-navigation">
				<?php if ( $this->current_step > 1 && $this->current_step < $this->total_steps ) : ?>
					<?php
					$prev_url = admin_url( 'admin.php?page=fictop-setup-wizard&step=' . ( 4 === $this->current_step && $this->is_individual() ? 2 : $this->current_step - 1 ) );
					if ( $force_run ) {
						$prev_url .= '&force=true';
					}
					?>
					<a href="<?php echo esc_url( $prev_url ); ?>" class="button button-secondary fictop-wizard-prev">
						<?php esc_html_e( 'Previous', 'fictopolis' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( $this->current_step < $this->total_steps ) : ?>
					<button type="button" class="button button-primary fictop-wizard-next">
						<?php esc_html_e( 'Next', 'fictopolis' ); ?>
					</button>
				<?php endif; ?>

				<?php if ( $this->current_step === $this->total_steps ) : ?>
					<p class="fictop-wizard-status" role="status"></p>
					<button type="button" class="button button-primary fictop-wizard-complete">
						<?php esc_html_e( 'Complete Setup', 'fictopolis' ); ?>
					</button>
				<?php endif; ?>
			</div>

			<!-- Messages -->
			<div class="fictop-wizard-messages"></div>
		</div>
		<?php
	}
/**
 * Render choice screen for re-activation
 *
 * @since 1.0.0
 * @return void
 */
	private function render_choice_screen() {
	?>
	<div class="wrap fictop-wizard-wrap">
		<h1><?php esc_html_e( 'Setup Wizard', 'fictopolis' ); ?></h1>
			<div class="fictop-wizard-choice" style="max-width: 600px; margin: 40px auto; text-align: center;">
			<div class="fictop-wizard-choice-icon"><span class="dashicons dashicons-admin-tools" style="font-size: 80px; width: 80px; height: 80px; color: #2271b1;"></span></div>
			<h2><?php esc_html_e( 'Wizard Already Completed', 'fictopolis' ); ?></h2>
			<p style="font-size: 16px;"><?php esc_html_e( 'The setup wizard has already been completed and all required pages exist.', 'fictopolis' ); ?></p>
			<p style="font-size: 16px;"><?php esc_html_e( 'Would you like to run the wizard again or go to the plugin settings?', 'fictopolis' ); ?></p>
			<div class="notice notice-warning inline" style="margin: 20px 0; text-align: left;"><p><strong><?php esc_html_e( 'Warning:', 'fictopolis' ); ?></strong> <?php esc_html_e( 'Running the wizard again is not recommended. If you change URL settings, 301 redirects will be created from old URLs to new ones.', 'fictopolis' ); ?></p></div>
			<div class="fictop-wizard-choice-buttons" style="margin-top: 30px;"><a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings' ) ); ?>" class="button button-primary button-hero"><?php esc_html_e( 'Go to Settings', 'fictopolis' ); ?></a> <a href="<?php echo esc_url( admin_url( 'admin.php?page=fictop-setup-wizard&force=true&step=1' ) ); ?>" class="button button-secondary button-hero"><?php esc_html_e( 'Run Wizard Again', 'fictopolis' ); ?></a></div>
		</div>
	</div>
	<?php
}

	/**
	 * Render step content
	 *
	 * @since 1.0.0
	 * @param int $step Step number.
	 * @return void
	 */
	private function render_step_content( $step ) {
		$step_data = $this->steps[ $step ];
		?>
		<div class="fictop-wizard-step-content" data-step="<?php echo esc_attr( $step ); ?>">
			<h2><?php echo esc_html( $step_data['title'] ); ?></h2>
			<p class="description"><?php echo esc_html( $step_data['description'] ); ?></p>

			<?php
			switch ( $step ) {
				case 1:
					$this->render_welcome_step();
					break;
				case 2:
					$this->render_url_settings_step();
					break;
				case 3:
					$this->render_user_roles_step();
					break;
				case 4:
					$this->render_taxonomy_terms_step();
					break;
				case 5:
					$this->render_complete_step();
					break;
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render welcome step
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_welcome_step() {
		?>
		<form id="fictop-wizard-form-step-1" class="fictop-wizard-form">
			<?php
			if ( class_exists( 'Fictop_URL_Config' ) ) {
				Fictop_URL_Config::render_homepage_settings( true );
			}
			?>
			<?php if ( Fictop_Menu::get_available_menus() ) : ?>
				<?php $draft = get_option( 'fictop_wizard_draft', array() ); ?>
				<h3><label for="fictop_menu_id"><?php esc_html_e( 'Add Fanfiction to a menu', 'fictopolis' ); ?></label></h3>
				<?php Fictop_Menu::render_menu_select( isset( $draft['step_1']['menu_id'] ) ? $draft['step_1']['menu_id'] : 0 ); ?>
			<?php endif; ?>
			<?php $is_individual = $this->is_individual(); ?>
			<h3><?php esc_html_e( 'Who publishes on this site?', 'fictopolis' ); ?></h3>
			<fieldset class="fictop-wizard-use">
				<legend class="screen-reader-text"><?php esc_html_e( 'Who publishes on this site?', 'fictopolis' ); ?></legend>
				<label>
					<input type="radio" name="fictop_individual_mode" value="0" <?php checked( ! $is_individual ); ?>>
					<strong><?php esc_html_e( 'A community', 'fictopolis' ); ?></strong>
				</label>
				<div class="fictop-wizard-use-details" data-individual="0">
					<p class="description"><?php esc_html_e( 'Different people publish stories, follow each other and work together, and moderators help you.', 'fictopolis' ); ?></p>
					<?php if ( ! is_multisite() ) : ?>
						<?php $draft = get_option( 'fictop_wizard_draft', array() ); ?>
						<label>
							<input type="checkbox" name="fictop_users_can_register" value="1" <?php checked( isset( $draft['step_1']['users_can_register'] ) ? $draft['step_1']['users_can_register'] : true ); ?>>
							<?php esc_html_e( 'Let visitors create an account', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Readers need an account to follow stories, and authors to publish. This is the "Membership" option in the general settings of WordPress.', 'fictopolis' ); ?></p>
					<?php endif; ?>
				</div>
				<label>
					<input type="radio" name="fictop_individual_mode" value="1" <?php checked( $is_individual ); ?>>
					<strong><?php esc_html_e( 'Only me (individual use)', 'fictopolis' ); ?></strong>
				</label>
				<div class="fictop-wizard-use-details" data-individual="1">
					<?php Fictop_Individual_Mode::render_explanation(); ?>
				</div>
			</fieldset>
			<?php if ( '' !== Fictop_Usage_Statistics::get_endpoint() ) : ?>
				<h3><?php esc_html_e( 'Usage statistics', 'fictopolis' ); ?></h3>
				<?php
				$draft = get_option( 'fictop_wizard_draft', array() );
				Fictop_Usage_Statistics::render_consent( isset( $draft['step_1']['usage_statistics'] ) ? $draft['step_1']['usage_statistics'] : Fictop_Usage_Statistics::is_allowed() );
				?>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Render URL settings step
	 *
	 * Uses the same form fields as the URL Configuration admin page
	 * to ensure consistency and maintainability.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_url_settings_step() {
		?>
		<form id="fictop-wizard-form-step-2" class="fictop-wizard-form">
			<?php
			if ( class_exists( 'Fictop_URL_Config' ) ) {
				// Render the radio buttons for URL mode
				Fictop_URL_Config::render_url_mode_selection( true );
				// Render the rest of the URL slug fields
				Fictop_URL_Config::render_form_fields( true );
			}
			?>
		</form>
		<?php
		// Scripts and styles are still needed for the previews
		if ( class_exists( 'Fictop_URL_Config' ) ) {
			Fictop_URL_Config::render_scripts();
		}
	}

	/**
	 * Render user roles step
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_user_roles_step() {
		// Get all WordPress users (excluding current user)
		$current_user_id = get_current_user_id();
		$users = get_users( array(
			'exclude' => array( $current_user_id ),
			'orderby' => 'display_name',
		) );

		$assigned_moderators = get_option( 'fictop_wizard_moderators', array() );
		$assigned_admins = get_option( 'fictop_wizard_admins', array() );
		?>
		<form id="fictop-wizard-form-step-3" class="fictop-wizard-form">
			<?php wp_nonce_field( 'fictop_wizard_step_3', 'fictop_wizard_nonce_step_3' ); ?>

			<div class="fictop-wizard-roles-info">
				<h3><?php esc_html_e( 'Assign User Roles', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'You can assign existing WordPress users to fanfiction-specific roles:', 'fictopolis' ); ?></p>

				<div class="fictop-wizard-role-descriptions">
					<div class="fictop-role-description">
						<h4><?php esc_html_e( 'Fanfiction Moderator', 'fictopolis' ); ?></h4>
						<ul style="list-style: disc; margin-left: 2em;">
							<li><?php esc_html_e( 'Can moderate all content (approve, reject, delete)', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Can manage reports and user suspensions', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Has access to moderation queue', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Cannot change plugin settings', 'fictopolis' ); ?></li>
						</ul>
					</div>

					<div class="fictop-role-description">
						<h4><?php esc_html_e( 'Fanfiction Administrator', 'fictopolis' ); ?></h4>
						<ul style="list-style: disc; margin-left: 2em;">
							<li><?php esc_html_e( 'Has all moderator capabilities', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Can configure plugin settings', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Can manage taxonomies and URL rules', 'fictopolis' ); ?></li>
							<li><?php esc_html_e( 'Full access to all plugin features', 'fictopolis' ); ?></li>
						</ul>
					</div>
				</div>
			</div>

			<?php if ( empty( $users ) ) : ?>
				<p class="description"><?php esc_html_e( 'No other users found. You can assign roles later from the Users page.', 'fictopolis' ); ?></p>
			<?php else : ?>
				<div class="fictop-wizard-role-table-wrap">
					<table class="widefat striped fictop-wizard-role-matrix">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'User', 'fictopolis' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Administrator', 'fictopolis' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Moderator', 'fictopolis' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $users as $user ) : ?>
								<?php
								$is_admin_choice = in_array( $user->ID, $assigned_admins, true );
								$is_moderator_choice = ! $is_admin_choice && in_array( $user->ID, $assigned_moderators, true );
								?>
								<tr>
									<th scope="row" class="fictop-wizard-role-user">
										<?php echo esc_html( $user->display_name . ' (' . $user->user_login . ')' ); ?>
									</th>
									<td class="fictop-wizard-role-cell">
										<label for="fictop_admin_user_<?php echo esc_attr( $user->ID ); ?>" class="fictop-wizard-role-choice-label">
											<input
												type="checkbox"
												id="fictop_admin_user_<?php echo esc_attr( $user->ID ); ?>"
												class="fictop-role-toggle"
												data-role="admin"
												data-user-id="<?php echo esc_attr( $user->ID ); ?>"
												name="fictop_admins[]"
												value="<?php echo esc_attr( $user->ID ); ?>"
												<?php checked( $is_admin_choice ); ?>
											>
											<span class="screen-reader-text"><?php esc_html_e( 'Assign as administrator', 'fictopolis' ); ?></span>
										</label>
									</td>
									<td class="fictop-wizard-role-cell">
										<label for="fictop_moderator_user_<?php echo esc_attr( $user->ID ); ?>" class="fictop-wizard-role-choice-label">
											<input
												type="checkbox"
												id="fictop_moderator_user_<?php echo esc_attr( $user->ID ); ?>"
												class="fictop-role-toggle"
												data-role="moderator"
												data-user-id="<?php echo esc_attr( $user->ID ); ?>"
												name="fictop_moderators[]"
												value="<?php echo esc_attr( $user->ID ); ?>"
												<?php checked( $is_moderator_choice ); ?>
											>
											<span class="screen-reader-text"><?php esc_html_e( 'Assign as moderator', 'fictopolis' ); ?></span>
										</label>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="description"><?php esc_html_e( 'Choose at most one role per user. Leave both unchecked to skip that user.', 'fictopolis' ); ?></p>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Render taxonomy terms step
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_taxonomy_terms_step() {
		$settings = get_option( Fictop_Settings::OPTION_NAME, array() );
		$draft = get_option( 'fictop_wizard_draft', array() );
		$step_4 = isset( $draft['step_4'] ) && is_array( $draft['step_4'] ) ? $draft['step_4'] : array();
		$enable_fandoms = isset( $settings['enable_fandom_classification'] ) ? (bool) $settings['enable_fandom_classification'] : true;
		$enable_warnings = isset( $settings['enable_warnings'] ) ? (bool) $settings['enable_warnings'] : true;
		$enable_languages = isset( $settings['enable_language_classification'] ) ? (bool) $settings['enable_language_classification'] : true;
		$enable_coauthors = array_key_exists( 'enable_coauthors', $step_4 )
			? (bool) $step_4['enable_coauthors']
			: true;
		$enable_licence = array_key_exists( 'enable_licence', $step_4 )
			? (bool) $step_4['enable_licence']
			: ( isset( $settings['enable_licence'] ) ? (bool) $settings['enable_licence'] : false );
		$enable_dislikes = array_key_exists( 'enable_dislikes', $step_4 )
			? (bool) $step_4['enable_dislikes']
			: ( isset( $settings['enable_dislikes'] ) ? (bool) $settings['enable_dislikes'] : false );
		$create_samples = array_key_exists( 'create_samples', $step_4 )
			? (bool) $step_4['create_samples']
			: true;
		$allow_sexual = isset( $settings['allow_sexual_content'] ) ? (bool) $settings['allow_sexual_content'] : false;
		$allow_pornographic = isset( $settings['allow_pornographic_content'] ) ? (bool) $settings['allow_pornographic_content'] : false;
		?>
		<form id="fictop-wizard-form-step-4" class="fictop-wizard-form">
			<?php wp_nonce_field( 'fictop_wizard_step_4', 'fictop_wizard_nonce_step_4' ); ?>

			<div class="fictop-wizard-taxonomy-info">
				<h3 style="margin: 0 0 8px;"><?php esc_html_e( 'Taxonomy and Classification', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'Select the options that will help you organize your stories.', 'fictopolis' ); ?></p>
				<p class="description"><?php esc_html_e( 'You can individually manage each term later in the Taxonomy menu.', 'fictopolis' ); ?></p>
			</div>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_genres"><?php esc_html_e( 'Genre Terms', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_genres" checked disabled>
							<?php esc_html_e( 'Enabled (mandatory)', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Classifies stories by genre, such as Romance, Adventure, Drama, etc.', 'fictopolis' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_status"><?php esc_html_e( 'Status Terms', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_status" checked disabled>
							<?php esc_html_e( 'Enabled (mandatory)', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Lets users know if the story is ongoing, finished, on hiatus, etc.', 'fictopolis' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_fandoms"><?php esc_html_e( 'Fandom Classification', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_fandoms" name="fictop_enable_fandom_classification" value="1" <?php checked( $enable_fandoms, true ); ?>>
							<?php esc_html_e( 'Enabled', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Lets users choose from several pre-filled fandoms to classify their story.', 'fictopolis' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_warnings"><?php esc_html_e( 'Warnings/Age System', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_warnings" name="fictop_enable_warnings" value="1" <?php checked( $enable_warnings, true ); ?>>
							<?php esc_html_e( 'Enabled', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Lets users choose warnings for story content, enabling the auto age-rating system.', 'fictopolis' ); ?></p>
						<div id="fictop-wizard-warning-suboptions" style="margin-top: 10px; margin-left: 22px;">
							<label style="display: block; margin-bottom: 8px;">
								<input type="checkbox" id="fictop_wizard_allow_sexual_content" name="fictop_allow_sexual_content" value="1" <?php checked( $allow_sexual, true ); ?>>
								<?php esc_html_e( 'Allow sexual content', 'fictopolis' ); ?>
							</label>
							<label style="display: block;">
								<input type="checkbox" id="fictop_wizard_allow_pornographic_content" name="fictop_allow_pornographic_content" value="1" <?php checked( $allow_pornographic, true ); ?>>
								<?php esc_html_e( 'Allow pornographic content', 'fictopolis' ); ?>
							</label>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_languages"><?php esc_html_e( 'Languages', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_languages" name="fictop_enable_language_classification" value="1" <?php checked( $enable_languages, true ); ?>>
							<?php esc_html_e( 'Enabled', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Lets users choose story language and enables linking between versions of the same story in different languages.', 'fictopolis' ); ?></p>
					</td>
				</tr>
				<?php // Hidden, not removed, in individual use: the choice counts if the site becomes a community. ?>
				<tr<?php echo $this->is_individual() ? ' hidden' : ''; ?>>
					<th scope="row">
						<label for="fictop_wizard_enable_coauthors"><?php esc_html_e( 'Co-author Functionality', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_coauthors" name="fictop_enable_coauthors" value="1" <?php checked( $enable_coauthors, true ); ?>>
							<?php esc_html_e( 'Enable co-author functionality', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Allow authors to invite co-authors to collaborate on stories.', 'fictopolis' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fictop_wizard_enable_licence"><?php esc_html_e( 'Licence System', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_licence" name="fictop_enable_licence" value="1" <?php checked( $enable_licence, true ); ?>>
							<?php esc_html_e( 'Enable licence selection', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Lets authors set a licence (All Rights Reserved, Creative Commons, or Public Domain) for their stories.', 'fictopolis' ); ?></p>
					</td>
				</tr>
				<tr<?php echo $this->is_individual() ? ' hidden' : ''; ?>>
					<th scope="row">
						<label for="fictop_wizard_enable_dislikes"><?php esc_html_e( 'Dislikes', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_enable_dislikes" name="fictop_enable_dislikes" value="1" <?php checked( $enable_dislikes, true ); ?>>
							<?php esc_html_e( 'Enable dislike interactions', 'fictopolis' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Adds a dislike action for chapters. Likes and dislikes are mutually exclusive.', 'fictopolis' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="fictop_wizard_create_samples"><?php esc_html_e( 'Sample Stories', 'fictopolis' ); ?></label>
					</th>
					<td>
						<label>
							<input type="checkbox" id="fictop_wizard_create_samples" name="fictop_create_samples" value="1" <?php checked( $create_samples, true ); ?>>
							<?php esc_html_e( 'Create sample stories for testing', 'fictopolis' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</form>

		<?php
	}

	/**
	 * Render configuration synthesis table
	 *
	 * Shows a summary of all configuration settings from the wizard draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_configuration_synthesis() {
		// Get draft data
		$draft = get_option( 'fictop_wizard_draft', array() );
		$step_1 = isset( $draft['step_1'] ) ? $draft['step_1'] : array();
		$step_2 = isset( $draft['step_2'] ) ? $draft['step_2'] : array();
		$step_4 = isset( $draft['step_4'] ) ? $draft['step_4'] : array();

		// Extract key settings early so they're available to all sections
		$use_base_slug = isset( $step_2['use_base_slug'] ) ? $step_2['use_base_slug'] : 1;

		// Get saved role data (step 3 saves directly)
		$moderators = get_option( 'fictop_wizard_moderators', array() );
		$admins = get_option( 'fictop_wizard_admins', array() );
		?>
		<div class="fictop-wizard-synthesis">
			<p class="description" style="margin-bottom: 15px;">
				<?php esc_html_e( 'Please review your configuration carefully before proceeding.', 'fictopolis' ); ?>
			</p>

			<table class="widefat">
				<colgroup>
					<col style="width: 30%;">
					<col>
				</colgroup>
				<tbody>
					<!-- Step 1: Homepage Settings -->
					<tr>
						<td colspan="2" style="background: #f9f9f9; font-weight: bold;">
							<?php esc_html_e( 'Homepage Settings', 'fictopolis' ); ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Main Page Mode', 'fictopolis' ); ?></td>
						<td>
							<?php
							$main_page_mode = isset( $step_1['main_page_mode'] ) ? $step_1['main_page_mode'] : 'custom_homepage';
							if ( 'stories_homepage' === $main_page_mode ) {
								esc_html_e( 'Stories as Homepage', 'fictopolis' );
							} else {
								esc_html_e( 'Custom Homepage', 'fictopolis' );
							}
							?>
						</td>
					</tr>
					<?php if ( 'custom_homepage' === $main_page_mode ) : ?>
						<tr>
							<td><?php esc_html_e( 'Homepage Source', 'fictopolis' ); ?></td>
							<td>
								<?php
								$homepage_source = isset( $step_1['homepage_source'] ) ? $step_1['homepage_source'] : 'fictopolis_page';
								switch ( $homepage_source ) {
									case 'fictopolis_page':
										esc_html_e( 'Fanfiction Custom Page', 'fictopolis' );
										break;
									case 'existing_page':
										$page_id = isset( $step_1['homepage_source_id'] ) ? $step_1['homepage_source_id'] : 0;
										if ( $page_id > 0 ) {
											$page = get_post( $page_id );
											/* translators: %s: page title */
											printf( esc_html__( 'Existing Page: %s', 'fictopolis' ), $page ? esc_html( $page->post_title ) : esc_html__( 'Unknown', 'fictopolis' ) );
										} else {
											esc_html_e( 'Existing Page (Not Selected)', 'fictopolis' );
										}
										break;
									case 'wordpress_archive':
										esc_html_e( 'WordPress Posts Archive', 'fictopolis' );
										break;
									default:
										echo esc_html( $homepage_source );
								}
								?>
							</td>
						</tr>
					<?php endif; ?>
					<tr>
						<td><?php esc_html_e( 'Who publishes on this site?', 'fictopolis' ); ?></td>
						<td><?php echo $this->is_individual() ? esc_html__( 'Only me (individual use)', 'fictopolis' ) : esc_html__( 'A community', 'fictopolis' ); ?></td>
					</tr>
					<?php if ( isset( $step_1['users_can_register'] ) ) : ?>
						<tr>
							<td><?php esc_html_e( 'Let visitors create an account', 'fictopolis' ); ?></td>
							<td><?php echo $step_1['users_can_register'] ? esc_html__( 'Yes', 'fictopolis' ) : esc_html__( 'No', 'fictopolis' ); ?></td>
						</tr>
					<?php endif; ?>
					<?php if ( isset( $step_1['usage_statistics'] ) ) : ?>
						<tr>
							<td><?php esc_html_e( 'Usage statistics', 'fictopolis' ); ?></td>
							<td><?php echo $step_1['usage_statistics'] ? esc_html__( 'Yes', 'fictopolis' ) : esc_html__( 'No', 'fictopolis' ); ?></td>
						</tr>
					<?php endif; ?>
					<?php if ( ! $use_base_slug ) : ?>
						<tr>
							<td><?php esc_html_e( 'Expected WordPress Settings', 'fictopolis' ); ?></td>
							<td>
								<?php
								// Resolve expected WP homepage settings
								$expected_state = array(
									'use_base_slug'      => $use_base_slug,
									'main_page_mode'     => $main_page_mode,
									'homepage_source'    => isset( $step_1['homepage_source'] ) ? $step_1['homepage_source'] : 'fictopolis_page',
									'homepage_source_id' => isset( $step_1['homepage_source_id'] ) ? $step_1['homepage_source_id'] : 0,
									'main_page_id'       => 0, // Will be set after page creation
									'stories_page_id'    => 0, // Will be set after page creation
								);

								if ( class_exists( 'Fictop_Homepage_State' ) ) {
									$target = Fictop_Homepage_State::resolve_wp_front_page_target( $expected_state );
									if ( $target ) {
										printf(
											'<code>show_on_front = %s</code>, <code>page_on_front = %d</code>',
											esc_html( $target['show_on_front'] ),
											(int) $target['page_on_front']
										);
									} else {
										esc_html_e( 'Not applicable (Base Slug Mode enabled)', 'fictopolis' );
									}
								} else {
									esc_html_e( 'Unable to resolve (Homepage State class not loaded)', 'fictopolis' );
								}
								?>
							</td>
						</tr>
					<?php endif; ?>

					<?php $menus = Fictop_Menu::get_available_menus(); ?>
					<?php if ( $menus ) : ?>
						<tr>
							<td><?php esc_html_e( 'Add Fanfiction to a menu', 'fictopolis' ); ?></td>
							<td><?php echo esc_html( isset( $step_1['menu_id'], $menus[ $step_1['menu_id'] ] ) ? $menus[ $step_1['menu_id'] ] : __( 'Do not change my menus', 'fictopolis' ) ); ?></td>
						</tr>
					<?php endif; ?>

					<!-- Step 2: URL Settings -->
					<tr>
						<td colspan="2" style="background: #f9f9f9; font-weight: bold;">
							<?php esc_html_e( 'URL Settings', 'fictopolis' ); ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Base Slug Mode', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo $use_base_slug ? esc_html__( 'Enabled', 'fictopolis' ) : esc_html__( 'Disabled (Root URL Mode)', 'fictopolis' );
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Base Slug', 'fictopolis' ); ?></td>
						<td>
							<?php if ( ! $use_base_slug ) : ?>
								<?php esc_html_e( 'N/A (Root URL Mode)', 'fictopolis' ); ?>
							<?php else : ?>
								<code><?php echo esc_html( array_key_exists( 'base_slug', $step_2 ) ? ( $step_2['base_slug'] !== '' ? $step_2['base_slug'] : '(none)' ) : 'fanfiction' ); ?></code>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Story Path', 'fictopolis' ); ?></td>
						<td><code><?php echo esc_html( isset( $step_2['story_path'] ) ? $step_2['story_path'] : 'story' ); ?></code></td>
					</tr>

					<!-- Step 4: Feature Toggles -->
					<tr>
						<td colspan="2" style="background: #f9f9f9; font-weight: bold;">
							<?php esc_html_e( 'Feature Toggles', 'fictopolis' ); ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Fandom Classification', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_fandoms'] ) && $step_4['enable_fandoms']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Warnings/Age System', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_warnings'] ) && $step_4['enable_warnings']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Language Classification', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_languages'] ) && $step_4['enable_languages']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>

					<tr<?php echo $this->is_individual() ? ' hidden' : ''; ?>>
						<td><?php esc_html_e( 'Co-author Functionality', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_coauthors'] ) && $step_4['enable_coauthors']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Licence System', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_licence'] ) && $step_4['enable_licence']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>
					<tr<?php echo $this->is_individual() ? ' hidden' : ''; ?>>
						<td><?php esc_html_e( 'Dislikes', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo isset( $step_4['enable_dislikes'] ) && $step_4['enable_dislikes']
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Enabled', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'Disabled', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Sample Stories', 'fictopolis' ); ?></td>
						<td>
							<?php
							echo ! empty( $step_4['create_samples'] )
								? '<span style="color: #46b450;">&#10004; ' . esc_html__( 'Yes', 'fictopolis' ) . '</span>'
								: '<span style="color: #999;">&#10006; ' . esc_html__( 'No', 'fictopolis' ) . '</span>';
							?>
						</td>
					</tr>

					<!-- Step 3: User Roles -->
					<tr>
						<td colspan="2" style="background: #f9f9f9; font-weight: bold;">
							<?php esc_html_e( 'User Roles', 'fictopolis' ); ?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Moderators', 'fictopolis' ); ?></td>
						<td>
							<?php
							if ( ! empty( $moderators ) ) {
								$mod_names = array();
								foreach ( $moderators as $user_id ) {
									$user = get_user_by( 'id', $user_id );
									if ( $user ) {
										$mod_names[] = esc_html( $user->display_name );
									}
								}
								echo esc_html( implode( ', ', $mod_names ) );
							} else {
								esc_html_e( 'None', 'fictopolis' );
							}
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Administrators', 'fictopolis' ); ?></td>
						<td>
							<?php
							if ( ! empty( $admins ) ) {
								$admin_names = array();
								foreach ( $admins as $user_id ) {
									$user = get_user_by( 'id', $user_id );
									if ( $user ) {
										$admin_names[] = esc_html( $user->display_name );
									}
								}
								echo esc_html( implode( ', ', $admin_names ) );
							} else {
								esc_html_e( 'None', 'fictopolis' );
							}
							?>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render complete step
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_complete_step() {
		$wizard_completed = get_option( 'fictop_wizard_completed', false );

		if ( $wizard_completed ) :
			?>
			<div class="fictop-wizard-complete fictop-wizard-success">
				<div class="fictop-wizard-complete-icon">
					<span class="dashicons dashicons-yes-alt" style="font-size: 80px; width: 80px; height: 80px; color: #46b450;"></span>
				</div>
				<h3><?php esc_html_e( 'Setup Already Completed!', 'fictopolis' ); ?></h3>
				<p><?php esc_html_e( 'The wizard has already been completed for this installation.', 'fictopolis' ); ?></p>
				<p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fictopolis-settings' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Go to Settings', 'fictopolis' ); ?>
					</a>
				</p>
			</div>
		<?php else : ?>
			<div class="fictop-wizard-complete">
				<div class="fictop-wizard-complete-icon">
					<span class="dashicons dashicons-admin-tools" style="font-size: 80px; width: 80px; height: 80px;"></span>
				</div>
				<h3><?php esc_html_e( 'Ready to Complete Setup', 'fictopolis' ); ?></h3>

				<?php
				// Display configuration synthesis
				$this->render_configuration_synthesis();
				?>
			</div>

		<?php endif;
	}

	/**
	 * AJAX handler for saving wizard steps
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_save_step() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_wizard_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Get step number
		$step = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 0;

		if ( $step < 1 || $step > $this->total_steps ) {
			wp_send_json_error( array( 'message' => __( 'Invalid step.', 'fictopolis' ) ) );
		}

		// Save step data based on step number
		switch ( $step ) {
			case 1:
				$this->save_welcome_step();
				break;
			case 2:
				$this->save_url_settings_step();
				break;
			case 3:
				$this->save_user_roles_step();
				break;
			case 4:
				$this->save_taxonomy_terms_step();
				break;
			default:
				// Step 5 doesn't require saving
				break;
		}

		// Build next URL and preserve force parameter if present
		$next_url = admin_url( 'admin.php?page=fictop-setup-wizard&step=' . ( 2 === $step && $this->is_individual() ? 4 : $step + 1 ) );
		// Check for force parameter in POST data (from AJAX request)
		if ( isset( $_POST['force'] ) && 'true' === $_POST['force'] ) {
			$next_url .= '&force=true';
		}

		wp_send_json_success( array(
			'message'  => __( 'Settings saved successfully!', 'fictopolis' ),
			'next_url' => $next_url,
		) );
	}

	/**
	 * Save welcome step data
	 *
	 * Saves the main page mode and base slug choice from step 1 to draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function save_welcome_step() {
		// Get draft
		$draft = get_option( 'fictop_wizard_draft', array() );

		// Collect step 1 data
		$step_data = array();

		// Main page mode
		if ( isset( $_POST['fictop_main_page_mode'] ) ) {
			$main_page_mode = sanitize_text_field( wp_unslash( $_POST['fictop_main_page_mode'] ) );
			if ( in_array( $main_page_mode, array( 'stories_homepage', 'custom_homepage' ), true ) ) {
				$step_data['main_page_mode'] = $main_page_mode;
			}
		}

		// Homepage source (for custom_homepage mode)
		// The form uses fictop_homepage_source_select
		if ( isset( $_POST['fictop_main_page_mode'] ) && 'custom_homepage' === $_POST['fictop_main_page_mode'] ) {
			if ( isset( $_POST['fictop_homepage_source_select'] ) ) {
				$source = sanitize_text_field( wp_unslash( $_POST['fictop_homepage_source_select'] ) );
				if ( 'fictopolis_page' === $source ) {
					$step_data['homepage_source'] = 'fictopolis_page';
					$step_data['homepage_source_id'] = 0;
				} elseif ( 'wordpress_archive' === $source ) {
					$step_data['homepage_source'] = 'wordpress_archive';
					$step_data['homepage_source_id'] = 0;
				} elseif ( preg_match( '/^page:(\d+)$/', $source, $matches ) ) {
					$post_id = (int) $matches[1];
					$post = get_post( $post_id );
					if ( $post && 'publish' === $post->post_status && 'page' === $post->post_type ) {
						$step_data['homepage_source'] = 'existing_page';
						$step_data['homepage_source_id'] = $post_id;
					}
				}
			}
		} elseif ( isset( $_POST['fictop_main_page_mode'] ) && 'stories_homepage' === $_POST['fictop_main_page_mode'] ) {
			// If stories_homepage, set source to fictopolis_page
			$step_data['homepage_source'] = 'fictopolis_page';
			$step_data['homepage_source_id'] = 0;
		}

		// Menu that receives the Fanfiction submenu
		if ( ! empty( $_POST['fictop_menu_id'] ) ) {
			$step_data['menu_id'] = absint( $_POST['fictop_menu_id'] );
		}

		$step_data['individual_mode'] = isset( $_POST['fictop_individual_mode'] ) && '1' === $_POST['fictop_individual_mode'];

		if ( ! is_multisite() && ! $step_data['individual_mode'] ) {
			$step_data['users_can_register'] = ! empty( $_POST['fictop_users_can_register'] );
		}

		if ( '' !== Fictop_Usage_Statistics::get_endpoint() ) {
			$step_data['usage_statistics'] = ! empty( $_POST[ Fictop_Usage_Statistics::FIELD ] );
		}

		// Save to draft
		$draft['step_1'] = $step_data;
		update_option( 'fictop_wizard_draft', $draft );
	}

	/**
	 * Save URL settings step data
	 *
	 * Saves all URL slug configuration from step 2 to draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function save_url_settings_step() {
		// Get draft
		$draft = get_option( 'fictop_wizard_draft', array() );

		// Collect step 2 data
		$step_data = array();

		// Use base slug (radio button: 1 = use base slug, 0 = no base slug)
		if ( isset( $_POST['fictop_use_base_slug'] ) ) {
			$step_data['use_base_slug'] = '1' === $_POST['fictop_use_base_slug'] ? 1 : 0;
		}

		// Base slug value (only relevant when use_base_slug = 1)
		if ( isset( $_POST['fictop_base_slug'] ) ) {
			$step_data['base_slug'] = sanitize_title( wp_unslash( $_POST['fictop_base_slug'] ) );
		}

		// Story path
		if ( isset( $_POST['fictop_story_path'] ) ) {
			$step_data['story_path'] = sanitize_title( wp_unslash( $_POST['fictop_story_path'] ) );
		}

		// Chapter slugs
		$chapter_slugs = array();
		if ( isset( $_POST['fictop_chapter_slug_prologue'] ) ) {
			$chapter_slugs['prologue'] = sanitize_title( wp_unslash( $_POST['fictop_chapter_slug_prologue'] ) );
		}
		if ( isset( $_POST['fictop_chapter_slug_chapter'] ) ) {
			$chapter_slugs['chapter'] = sanitize_title( wp_unslash( $_POST['fictop_chapter_slug_chapter'] ) );
		}
		if ( isset( $_POST['fictop_chapter_slug_epilogue'] ) ) {
			$chapter_slugs['epilogue'] = sanitize_title( wp_unslash( $_POST['fictop_chapter_slug_epilogue'] ) );
		}
		if ( ! empty( $chapter_slugs ) ) {
			$step_data['chapter_slugs'] = $chapter_slugs;
		}

		// System page slugs
		$system_page_slugs = array();
		$system_page_keys = array( 'login', 'register', 'password-reset', 'search', 'error', 'maintenance' );
		foreach ( $system_page_keys as $key ) {
			$post_key = 'fictop_page_slug_' . str_replace( '-', '_', $key );
			if ( isset( $_POST[ $post_key ] ) ) {
				$system_page_slugs[ $key ] = sanitize_title( wp_unslash( $_POST[ $post_key ] ) );
			}
		}
		if ( ! empty( $system_page_slugs ) ) {
			$step_data['system_page_slugs'] = $system_page_slugs;
		}

		// Dynamic page slugs
		if ( isset( $_POST['fictop_dashboard_slug'] ) ) {
			$step_data['dashboard_slug'] = sanitize_title( wp_unslash( $_POST['fictop_dashboard_slug'] ) );
		}
		if ( isset( $_POST['fictop_members_slug'] ) ) {
			$step_data['members_slug'] = sanitize_title( wp_unslash( $_POST['fictop_members_slug'] ) );
		}
		if ( isset( $_POST['fictop_series_slug'] ) ) {
			$step_data['series_slug'] = sanitize_title( wp_unslash( $_POST['fictop_series_slug'] ) );
		}
		if ( isset( $_POST['fictop_collections_slug'] ) ) {
			$step_data['collections_slug'] = sanitize_title( wp_unslash( $_POST['fictop_collections_slug'] ) );
		}

		// Save to draft
		$draft['step_2'] = $step_data;
		update_option( 'fictop_wizard_draft', $draft );
	}

	/**
	 * Flush all rewrite rules
	 *
	 * Helper method to register and flush rewrite rules.
	 * Shared logic to avoid duplication.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function flush_rewrite_rules() {
		// Flush URL Manager cache first to ensure fresh slugs
		if ( class_exists( 'Fictop_URL_Manager' ) ) {
			Fictop_URL_Manager::get_instance()->flush_cache();
		}

		// Register all rewrite rules before flushing
		if ( class_exists( 'Fictop_Post_Types' ) ) {
			Fictop_Post_Types::register();
		}
		if ( class_exists( 'Fictop_Taxonomies' ) ) {
			Fictop_Taxonomies::register();
		}
		if ( class_exists( 'Fictop_URL_Manager' ) ) {
			Fictop_URL_Manager::get_instance()->register_rewrite_rules();
		}

		flush_rewrite_rules();
	}

	/**
	 * Save user roles step data
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function save_user_roles_step() {
		// Save moderators
		$moderators = array();
		if ( isset( $_POST['fictop_moderators'] ) && is_array( $_POST['fictop_moderators'] ) ) {
			$moderators = array_map( 'absint', wp_unslash( $_POST['fictop_moderators'] ) );
		}

		// Save admins
		$admins = array();
		if ( isset( $_POST['fictop_admins'] ) && is_array( $_POST['fictop_admins'] ) ) {
			$admins = array_map( 'absint', wp_unslash( $_POST['fictop_admins'] ) );
		}

		$moderators = array_values( array_unique( array_filter( $moderators ) ) );
		$admins = array_values( array_unique( array_filter( $admins ) ) );
		$moderators = array_values( array_diff( $moderators, $admins ) );

		update_option( 'fictop_wizard_moderators', $moderators );
		update_option( 'fictop_wizard_admins', $admins );
	}

	/**
	 * Save taxonomy terms step data
	 *
	 * Saves taxonomy configuration from step 4 to draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function save_taxonomy_terms_step() {
		// Get draft
		$draft = get_option( 'fictop_wizard_draft', array() );

		// Collect step 4 data
		$step_data = array();

		// Feature toggles
		$step_data['enable_fandoms'] = isset( $_POST['fictop_enable_fandom_classification'] ) && '1' === $_POST['fictop_enable_fandom_classification'];
		$step_data['enable_warnings'] = isset( $_POST['fictop_enable_warnings'] ) && '1' === $_POST['fictop_enable_warnings'];
		$step_data['enable_languages'] = isset( $_POST['fictop_enable_language_classification'] ) && '1' === $_POST['fictop_enable_language_classification'];
		$step_data['enable_coauthors'] = isset( $_POST['fictop_enable_coauthors'] ) && '1' === $_POST['fictop_enable_coauthors'];
		$step_data['enable_dislikes'] = isset( $_POST['fictop_enable_dislikes'] ) && '1' === $_POST['fictop_enable_dislikes'];
		$step_data['enable_licence'] = isset( $_POST['fictop_enable_licence'] ) && '1' === $_POST['fictop_enable_licence'];
		$step_data['allow_sexual'] = $step_data['enable_warnings'] && isset( $_POST['fictop_allow_sexual_content'] ) && '1' === $_POST['fictop_allow_sexual_content'];
		$step_data['allow_pornographic'] = $step_data['enable_warnings'] && isset( $_POST['fictop_allow_pornographic_content'] ) && '1' === $_POST['fictop_allow_pornographic_content'];

		// Pornographic content requires sexual content
		if ( $step_data['allow_pornographic'] ) {
			$step_data['allow_sexual'] = true;
		}

		// Sample stories toggle
		$step_data['create_samples'] = isset( $_POST['fictop_create_samples'] ) && '1' === $_POST['fictop_create_samples'];

		// Save to draft
		$draft['step_4'] = $step_data;
		update_option( 'fictop_wizard_draft', $draft );
	}

	/**
	 * Get the stages that complete the setup, in the order they must run
	 *
	 * The browser requests one stage at a time, so the message on screen
	 * always matches the work in progress.
	 *
	 * @since 1.0.37
	 * @return array List of stages, each with an id and a message.
	 */
	private function get_completion_stages() {
		$draft  = get_option( 'fictop_wizard_draft', array() );
		$stages = array(
			array(
				'id'      => 'settings',
				'message' => __( 'Saving your choices...', 'fictopolis' ),
			),
			array(
				'id'      => 'classification',
				'message' => __( 'Preparing fandoms, warnings and languages...', 'fictopolis' ),
			),
			array(
				'id'      => 'pages',
				'message' => __( 'Creating the pages of your site...', 'fictopolis' ),
			),
			array(
				'id'      => 'terms',
				'message' => __( 'Adding genres and story statuses...', 'fictopolis' ),
			),
			array(
				'id'      => 'roles',
				'message' => __( 'Giving moderators and administrators their roles...', 'fictopolis' ),
			),
		);

		if ( ! empty( $draft['step_4']['create_samples'] ) ) {
			$stages[] = array(
				'id'      => 'samples',
				'message' => __( 'Writing the sample stories...', 'fictopolis' ),
			);
		}

		$stages[] = array(
			'id'      => 'finish',
			'message' => __( 'Checking that everything is in place...', 'fictopolis' ),
		);

		return $stages;
	}

	/**
	 * AJAX handler for completing the wizard
	 *
	 * Runs one completion stage per request. The last one validates the setup
	 * and marks the wizard as completed.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_complete_wizard() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'fictop_wizard_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'fictopolis' ) ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'fictopolis' ) ) );
		}

		// Idempotency guard: if completion already succeeded, return success.
		// This prevents retries/double-clicks from re-running completion with an empty draft.
		$wizard_completed = (bool) get_option( 'fictop_wizard_completed', false );
		if ( $wizard_completed && $this->all_pages_exist() ) {
			wp_send_json_success(
				array(
					'message'      => __( 'Setup already completed. Redirecting...', 'fictopolis' ),
					'redirect_url' => admin_url( 'admin.php?page=fictopolis-settings&tab=general' ),
				)
			);
		}

		$stage = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';
		if ( ! in_array( $stage, wp_list_pluck( $this->get_completion_stages(), 'id' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid step.', 'fictopolis' ) ) );
		}

		try {
			$draft = get_option( 'fictop_wizard_draft', array() );

			switch ( $stage ) {
				case 'settings':
					$this->commit_draft( $draft );
					break;
				case 'classification':
					$this->complete_classification( $draft );
					break;
				case 'pages':
					$this->complete_pages( $draft );
					break;
				case 'terms':
					$this->create_taxonomy_terms();
					break;
				case 'roles':
					$this->assign_user_roles();
					break;
				case 'samples':
					// Marked before the work, so a retry cannot write the stories twice.
					if ( empty( $draft['samples_started'] ) ) {
						$draft['samples_started'] = true;
						update_option( 'fictop_wizard_draft', $draft );
						$this->create_sample_stories();
					}
					break;
				case 'finish':
					$this->complete_finish( $draft );
					break;
			}

			wp_send_json_success();

		} catch ( Exception $e ) {
			wp_send_json_error( array(
				'message' => sprintf(
					/* translators: %s: error message */
					__( 'Wizard completion failed: %s', 'fictopolis' ),
					$e->getMessage()
				),
				'details' => array(
					__( 'Check the WordPress debug log for more details.', 'fictopolis' ),
					$e->getFile() . ' on line ' . $e->getLine(),
				),
			) );
		}
	}

	/**
	 * Prepare the classification tables and data, or send the error
	 *
	 * @since 1.0.37
	 * @param array $draft Wizard draft configuration.
	 * @return void
	 */
	private function complete_classification( $draft ) {
		$classification_result = $this->prepare_classification_for_completion( $draft );
		if ( is_wp_error( $classification_result ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Failed to prepare classification data.', 'fictopolis' ),
					'details' => array( $classification_result->get_error_message() ),
				)
			);
		}
	}

	/**
	 * Create the system pages, set the homepage and the menu, or send the errors
	 *
	 * @since 1.0.37
	 * @param array $draft Wizard draft configuration.
	 * @return void
	 */
	private function complete_pages( $draft ) {
		if ( class_exists( 'Fictop_Homepage_State' ) ) {
			Fictop_Homepage_State::sync_homepage_settings();
		}

		$base_slug = get_option( 'fictop_base_slug', 'fanfiction' );

		$page_result = Fictop_Templates::create_system_pages( $base_slug );

		// Check if page creation was successful
		if ( ! $page_result['success'] ) {
			$error_details = array();
			if ( ! empty( $page_result['failed'] ) ) {
				foreach ( $page_result['failed'] as $failed_page ) {
					$error_details[] = sprintf(
						/* translators: 1: page title, 2: error message */
						__( '%1$s: %2$s', 'fictopolis' ),
						$failed_page['title'],
						$failed_page['message']
					);
				}
			}

			wp_send_json_error( array(
				'message' => $page_result['message'],
				'details' => $error_details,
			) );
		}

		if ( class_exists( 'Fictop_Homepage_State' ) ) {
			Fictop_Homepage_State::sync_homepage_settings();
		}

		// A menu that already has the items is no longer available, so a retry adds nothing.
		if ( isset( $draft['step_1']['menu_id'], Fictop_Menu::get_available_menus()[ $draft['step_1']['menu_id'] ] ) ) {
			$menu_result = Fictop_Menu::add_submenu( $draft['step_1']['menu_id'] );
			if ( is_wp_error( $menu_result ) ) {
				wp_send_json_error( array( 'message' => $menu_result->get_error_message() ) );
			}
		}
	}

	/**
	 * Validate the setup and mark the wizard as completed, or send the errors
	 *
	 * @since 1.0.37
	 * @param array $draft Wizard draft configuration.
	 * @return void
	 */
	private function complete_finish( $draft ) {
		$this->flush_rewrite_rules();

		$gates_passed = true;
		$gate_errors = array();

		// Check if user chose "no base slug" mode in step 2 (use_base_slug is set in URL settings step)
		$step_2 = isset( $draft['step_2'] ) && is_array( $draft['step_2'] ) ? $draft['step_2'] : array();
		$use_base_slug = isset( $step_2['use_base_slug'] )
			? (int) $step_2['use_base_slug']
			: (int) get_option( 'fictop_use_base_slug', 1 );

		if ( 0 === $use_base_slug ) {
			// No base slug mode - expect empty string
			$expected_base_slug = '';
		} else {
			// Base slug mode - prefer step 2 value, fallback to persisted option.
			$expected_base_slug = isset( $step_2['base_slug'] )
				? sanitize_title( (string) $step_2['base_slug'] )
				: sanitize_title( (string) get_option( 'fictop_base_slug', 'fanfiction' ) );
		}

		$actual_base_slug = sanitize_title( (string) get_option( 'fictop_base_slug', '' ) );
		if ( $expected_base_slug !== $actual_base_slug ) {
			$gates_passed = false;
			$gate_errors[] = sprintf(
				/* translators: 1: expected slug, 2: current slug */
				__( 'Base slug mismatch: expected "%1$s", got "%2$s"', 'fictopolis' ),
				$expected_base_slug,
				$actual_base_slug
			);
		}

		if ( class_exists( 'Fictop_Homepage_State' ) ) {
			$is_in_sync = Fictop_Homepage_State::is_wp_front_page_in_sync();
			$state = Fictop_Homepage_State::get_current_state();
			$target = Fictop_Homepage_State::resolve_wp_front_page_target( $state );

			if ( ! $is_in_sync && $state['use_base_slug'] == 0 ) {
				$gates_passed = false;
				$gate_errors[] = __( 'Homepage settings do not match expected configuration', 'fictopolis' );
			}
		}

		if ( ! $this->all_pages_exist() ) {
			$gates_passed = false;
			$gate_errors[] = __( 'Some required pages are missing or not visible', 'fictopolis' );
		}

		// Check if all gates passed
		if ( ! $gates_passed ) {
			wp_send_json_error( array(
				'message' => __( 'Setup verification failed. Please review the configuration.', 'fictopolis' ),
				'details' => $gate_errors,
			) );
		}

		update_option( 'fictop_wizard_completed', true );
		delete_option( 'fictop_show_wizard' );

		// Clean up temporary wizard data
		delete_option( 'fictop_wizard_moderators' );
		delete_option( 'fictop_wizard_admins' );

		// Clear stale admin notice transients that may have been set before wizard ran
		delete_transient( 'fictop_homepage_changed' );
		delete_transient( 'fictop_homepage_sync_check_throttle' );
		delete_transient( 'fictop_slug_conflict' );

		delete_option( 'fictop_wizard_draft' );

		// Log completion timestamp
		$completion_time = current_time( 'mysql' );
		update_option( 'fictop_wizard_completed_at', $completion_time );

		wp_send_json_success( array(
			'message'      => __( 'Setup completed successfully! Redirecting...', 'fictopolis' ),
			'redirect_url' => admin_url( 'admin.php?page=fictopolis-settings&tab=general' ),
		) );
	}

	/**
	 * Create classification tables and seed enabled datasets during wizard completion.
	 *
	 * @since 1.0.0
	 * @param array $draft Wizard draft configuration.
	 * @return true|WP_Error
	 */
	private function prepare_classification_for_completion( $draft ) {
		if ( ! class_exists( 'Fictop_Database_Setup' ) ) {
			return new WP_Error( 'fictop_missing_db_setup', __( 'Database setup class is unavailable.', 'fictopolis' ) );
		}

		$step_4 = isset( $draft['step_4'] ) && is_array( $draft['step_4'] ) ? $draft['step_4'] : array();

		$enable_fandoms = array_key_exists( 'enable_fandoms', $step_4 )
			? (bool) $step_4['enable_fandoms']
			: ( class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_fandom_classification', true ) : true );
		$enable_warnings = array_key_exists( 'enable_warnings', $step_4 )
			? (bool) $step_4['enable_warnings']
			: ( class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_warnings', true ) : true );
		$enable_languages = array_key_exists( 'enable_languages', $step_4 )
			? (bool) $step_4['enable_languages']
			: ( class_exists( 'Fictop_Settings' ) ? (bool) Fictop_Settings::get_setting( 'enable_language_classification', true ) : true );

		if ( ! Fictop_Database_Setup::classification_tables_exist() ) {
			$result = Fictop_Database_Setup::create_classification_tables();
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		// Wizard is completing now; allow normal DB bootstrap behavior after this point.
		delete_transient( 'fictop_skip_classification' );

		if ( ! Fictop_Database_Setup::classification_tables_exist() ) {
			return new WP_Error( 'fictop_classification_tables_missing', __( 'Classification tables are still missing after creation attempt.', 'fictopolis' ) );
		}

		if ( $enable_fandoms && class_exists( 'Fictop_Fandoms' ) ) {
			Fictop_Fandoms::maybe_seed_fandoms();
		}

		if ( $enable_warnings && class_exists( 'Fictop_Warnings' ) ) {
			Fictop_Warnings::maybe_seed_warnings();
		}

		if ( $enable_languages && class_exists( 'Fictop_Languages' ) ) {
			Fictop_Languages::maybe_seed_languages();
		}

		return true;
	}

	/**
	 * Commit draft configuration to WordPress options
	 *
	 * Writes all draft data atomically to their respective options.
	 *
	 * @since 1.0.0
	 * @param array $draft Draft data from fictop_wizard_draft option.
	 * @return void
	 */
	private function commit_draft( $draft ) {
		// Commit Step 1: Homepage settings
		if ( isset( $draft['step_1'] ) ) {
			$step_1 = $draft['step_1'];

			if ( isset( $step_1['main_page_mode'] ) ) {
				update_option( 'fictop_main_page_mode', $step_1['main_page_mode'] );
			}

			if ( isset( $step_1['homepage_source'] ) ) {
				update_option( 'fictop_homepage_source', $step_1['homepage_source'] );
			}

			if ( isset( $step_1['homepage_source_id'] ) ) {
				update_option( 'fictop_homepage_source_id', $step_1['homepage_source_id'] );
			}

			if ( isset( $step_1['individual_mode'] ) ) {
				Fictop_Individual_Mode::set_active( $step_1['individual_mode'] );
			}

			if ( isset( $step_1['users_can_register'] ) ) {
				update_option( 'users_can_register', $step_1['users_can_register'] ? 1 : 0 );
			}

			if ( isset( $step_1['usage_statistics'] ) ) {
				Fictop_Usage_Statistics::set_allowed( $step_1['usage_statistics'] );
			}
		}

		// Commit Step 2: URL settings
		if ( isset( $draft['step_2'] ) ) {
			$step_2 = $draft['step_2'];

			// Save use_base_slug setting (set in step 2 URL settings)
			if ( isset( $step_2['use_base_slug'] ) ) {
				update_option( 'fictop_use_base_slug', $step_2['use_base_slug'] );
			}

			// Check if user chose "no base slug" mode
			$use_base_slug = isset( $step_2['use_base_slug'] ) ? (int) $step_2['use_base_slug'] : 1;

			if ( 0 === $use_base_slug ) {
				// No base slug mode - explicitly set base_slug to empty string
				update_option( 'fictop_base_slug', '' );
			} elseif ( array_key_exists( 'base_slug', $step_2 ) ) {
				// Base slug mode - use the value from step 2
				update_option( 'fictop_base_slug', $step_2['base_slug'] );
			}

			if ( isset( $step_2['story_path'] ) ) {
				update_option( 'fictop_story_path', $step_2['story_path'] );
			}

			if ( isset( $step_2['chapter_slugs'] ) ) {
				update_option( 'fictop_chapter_slugs', $step_2['chapter_slugs'] );
			}

			if ( isset( $step_2['system_page_slugs'] ) ) {
				$new_system_page_slugs = is_array( $step_2['system_page_slugs'] ) ? $step_2['system_page_slugs'] : array();
				if ( isset( $step_2['story_path'] ) ) {
					$new_system_page_slugs['story_path'] = $step_2['story_path'];
				}
				update_option( 'fictop_system_page_slugs', $new_system_page_slugs );
			} elseif ( isset( $step_2['story_path'] ) ) {
				$existing_system_page_slugs = get_option( 'fictop_system_page_slugs', array() );
				if ( ! is_array( $existing_system_page_slugs ) ) {
					$existing_system_page_slugs = array();
				}
				$existing_system_page_slugs['story_path'] = $step_2['story_path'];
				update_option( 'fictop_system_page_slugs', $existing_system_page_slugs );
			}

			if ( isset( $step_2['dashboard_slug'] ) ) {
				update_option( 'fictop_dashboard_slug', $step_2['dashboard_slug'] );
			}

			if ( ! empty( $step_2['series_slug'] ) ) {
				update_option( 'fictop_series_slug', $step_2['series_slug'] );
			}

			if ( ! empty( $step_2['collections_slug'] ) ) {
				update_option( 'fictop_collections_slug', $step_2['collections_slug'] );
			}

			if ( isset( $step_2['members_slug'] ) ) {
				update_option( 'fictop_members_slug', $step_2['members_slug'] );
			}
		}

		// Commit Step 4: Taxonomy settings
		if ( isset( $draft['step_4'] ) ) {
			$step_4 = $draft['step_4'];

			// Feature toggles
			if ( isset( $step_4['enable_fandoms'] ) ) {
				Fictop_Settings::update_setting( 'enable_fandom_classification', $step_4['enable_fandoms'] );
			}

			if ( isset( $step_4['enable_warnings'] ) ) {
				Fictop_Settings::update_setting( 'enable_warnings', $step_4['enable_warnings'] );
			}

			if ( isset( $step_4['enable_languages'] ) ) {
				Fictop_Settings::update_setting( 'enable_language_classification', $step_4['enable_languages'] );
			}

			if ( isset( $step_4['enable_coauthors'] ) ) {
				Fictop_Settings::update_setting( 'enable_coauthors', $step_4['enable_coauthors'] );
			}

			if ( isset( $step_4['enable_dislikes'] ) && ! Fictop_Individual_Mode::is_active() ) {
				Fictop_Settings::update_setting( 'enable_dislikes', $step_4['enable_dislikes'] );
			}

			if ( isset( $step_4['enable_licence'] ) ) {
				Fictop_Settings::update_setting( 'enable_licence', $step_4['enable_licence'] );
			}

			if ( isset( $step_4['allow_sexual'] ) ) {
				Fictop_Settings::update_setting( 'allow_sexual_content', $step_4['allow_sexual'] );
			}

			if ( isset( $step_4['allow_pornographic'] ) ) {
				Fictop_Settings::update_setting( 'allow_pornographic_content', $step_4['allow_pornographic'] );
			}
		}
	}

	/**
	 * Create the default genres and statuses that are missing
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function create_taxonomy_terms() {
		Fictop_Taxonomies::ensure_default_terms();
	}

	/**
	 * Assign user roles based on wizard selections
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function assign_user_roles() {
		if ( Fictop_Individual_Mode::is_active() ) {
			return;
		}

		// Get selected users
		$moderators = get_option( 'fictop_wizard_moderators', array() );
		$admins = get_option( 'fictop_wizard_admins', array() );

		// Assign moderator role
		foreach ( $moderators as $user_id ) {
			$user = get_user_by( 'id', $user_id );
			if ( $user && ! in_array( $user_id, $admins, true ) ) { // Don't assign moderator if also admin
				$user->add_role( 'fictopolis_moderator' );
			} elseif ( ! $user ) {
			} elseif ( in_array( $user_id, $admins, true ) ) {
			}
		}

		// Assign admin role (also gets moderator capabilities)
		foreach ( $admins as $user_id ) {
			$user = get_user_by( 'id', $user_id );
			if ( $user ) {
				// Add fanfiction capabilities to their existing role
				$user->add_cap( 'manage_fictopolis' );
				$user->add_cap( 'moderate_fictopolis' );
			}
		}
	}

	/**
	 * Create sample stories for testing
	 *
	 * Creates 3 sample stories with chapters, including a linked translation.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function get_sample_story_tag_pool() {
		return array(
			'Lorem Ipsum',
			'Dolor Sit Amet',
			'Consectetur Adipiscing',
			'Elit Sed Do',
			'Eiusmod Tempor',
			'Incididunt Ut Labore',
			'Et Dolore Magna',
			'Aliqua Ut Enim',
			'Ad Minim Veniam',
			'Quis Nostrud Exercitation',
			'Ullamco Laboris',
			'Nisi Ut Aliquip',
			'Ex Ea Commodo',
			'Consequat Duis',
			'Aute Irure Dolor',
		);
	}

	/**
	 * Build randomized visible/invisible tags for sample stories.
	 *
	 * Selects 1-5 visible and 1-5 invisible tags without repetition.
	 *
	 * @since 1.0.0
	 * @return array{visible: string[], invisible: string[]}
	 */
	private function build_random_sample_story_tags() {
		$pool = $this->get_sample_story_tag_pool();
		$pool = array_values( array_unique( array_filter( array_map( 'trim', (array) $pool ) ) ) );

		if ( empty( $pool ) ) {
			return array(
				'visible'   => array(),
				'invisible' => array(),
			);
		}

		shuffle( $pool );
		$visible_count = wp_rand( 1, min( 5, count( $pool ) ) );
		$visible_tags  = array_slice( $pool, 0, $visible_count );
		$remaining     = array_slice( $pool, $visible_count );

		if ( empty( $remaining ) ) {
			$remaining = $pool;
		}

		shuffle( $remaining );
		$invisible_count = wp_rand( 1, min( 5, count( $remaining ) ) );
		$invisible_tags  = array_slice( $remaining, 0, $invisible_count );

		return array(
			'visible'   => array_values( $visible_tags ),
			'invisible' => array_values( $invisible_tags ),
		);
	}

	/**
	 * Save sample story tags and trigger tag sync hooks.
	 *
	 * @since 1.0.0
	 * @param int      $story_id        Story ID.
	 * @param string[] $visible_tags    Visible tags.
	 * @param string[] $invisible_tags  Invisible tags.
	 * @return void
	 */
	private function apply_sample_story_tags( $story_id, $visible_tags, $invisible_tags ) {
		$story_id = absint( $story_id );
		if ( ! $story_id ) {
			return;
		}

		if ( function_exists( 'fictop_save_all_tags' ) ) {
			fictop_save_all_tags( $story_id, (array) $visible_tags, (array) $invisible_tags );
			return;
		}

		update_post_meta( $story_id, '_fictop_visible_tags', (array) $visible_tags );
		update_post_meta( $story_id, '_fictop_invisible_tags', (array) $invisible_tags );
		do_action( 'fictop_tags_updated', $story_id );
	}

	/**
	 * Import a bundled sample image into the WordPress media library.
	 *
	 * @since 1.0.0
	 * @param string $relative_asset_path Relative path from plugin root.
	 * @param int    $parent_post_id      Parent post ID for the attachment.
	 * @param int    $author_id           Attachment author ID.
	 * @return int Attachment ID or 0 on failure.
	 */
	private function import_sample_image_attachment( $relative_asset_path, $parent_post_id, $author_id ) {
		$relative_asset_path = ltrim( (string) $relative_asset_path, '/\\' );
		$parent_post_id      = absint( $parent_post_id );
		$author_id           = absint( $author_id );
		$source_path         = trailingslashit( FICTOP_PLUGIN_DIR ) . $relative_asset_path;

		if ( empty( $relative_asset_path ) || ! file_exists( $source_path ) || ! is_readable( $source_path ) ) {
			return 0;
		}

		$file_contents = file_get_contents( $source_path );
		if ( false === $file_contents ) {
			return 0;
		}

		if ( ! function_exists( 'wp_upload_bits' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$uploaded = wp_upload_bits( wp_basename( $source_path ), null, $file_contents );
		if ( ! empty( $uploaded['error'] ) || empty( $uploaded['file'] ) ) {
			return 0;
		}

		$filetype = wp_check_filetype( wp_basename( $uploaded['file'] ), null );
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/jpeg',
				'post_title'     => sanitize_text_field( pathinfo( wp_basename( $uploaded['file'] ), PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_author'    => $author_id,
			),
			$uploaded['file'],
			$parent_post_id,
			true
		);

		if ( is_wp_error( $attachment_id ) || $attachment_id <= 0 ) {
			return 0;
		}

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$metadata = wp_generate_attachment_metadata( $attachment_id, $uploaded['file'] );
		if ( ! is_wp_error( $metadata ) && ! empty( $metadata ) ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}

		return absint( $attachment_id );
	}

	/**
	 * Assign an attachment as featured image for a sample story/chapter post.
	 *
	 * @since 1.0.0
	 * @param int $post_id       Target post ID.
	 * @param int $attachment_id Attachment ID.
	 * @return void
	 */
	private function assign_sample_featured_image( $post_id, $attachment_id ) {
		$post_id       = absint( $post_id );
		$attachment_id = absint( $attachment_id );

		if ( ! $post_id || ! $attachment_id ) {
			return;
		}

		$post_type = get_post_type( $post_id );
		if ( 'fictopolis_story' === $post_type ) {
			if ( post_type_supports( $post_type, 'thumbnail' ) ) {
				set_post_thumbnail( $post_id, $attachment_id );
			}

			$attachment_url = wp_get_attachment_url( $attachment_id );
			if ( ! empty( $attachment_url ) ) {
				update_post_meta( $post_id, '_fictop_featured_image', esc_url_raw( $attachment_url ) );
			}
		}

		if ( 'fictopolis_chapter' === $post_type ) {
			delete_post_meta( $post_id, '_thumbnail_id' );

			$attachment_url = wp_get_attachment_url( $attachment_id );
			if ( ! empty( $attachment_url ) ) {
				update_post_meta( $post_id, '_fictop_chapter_image_url', esc_url_raw( $attachment_url ) );
			}
		}
	}

	private function create_sample_stories() {
		$current_user_id = get_current_user_id();

		// --- Get available terms/items ---

		// Genres (WordPress taxonomy)
		$genre_terms = get_terms( array(
			'taxonomy'   => 'fictopolis_genre',
			'hide_empty' => false,
		) );
		if ( empty( $genre_terms ) || is_wp_error( $genre_terms ) ) {
			return;
		}

		// Statuses (WordPress taxonomy) - Filter to only 'ongoing', 'abandoned', 'hiatus'
		$all_status_terms = get_terms( array(
			'taxonomy'   => 'fictopolis_status',
			'hide_empty' => false,
		) );
		$filtered_status_terms = array();
		if ( ! empty( $all_status_terms ) && ! is_wp_error( $all_status_terms ) ) {
			foreach ( $all_status_terms as $term ) {
				if ( in_array( $term->slug, array( 'ongoing', 'abandoned', 'on-hiatus' ), true ) ) {
					$filtered_status_terms[] = $term;
				}
			}
		}
		if ( empty( $filtered_status_terms ) ) {
			return;
		}

		// Warnings (Custom table)
		// Check if Fictop_Warnings class exists and get_all method is callable
		$warnings_available = array();
		if ( class_exists( 'Fictop_Warnings' ) && method_exists( 'Fictop_Warnings', 'get_all' ) ) {
			$warnings_all = Fictop_Warnings::get_all( true ); // Get all enabled warnings.
			$warnings_available = array_values(
				array_filter(
					(array) $warnings_all,
					function( $warning ) {
						$is_sexual = ! empty( $warning['is_sexual'] );
						$is_pornographic = ! empty( $warning['is_pornographic'] );
						return ! $is_sexual && ! $is_pornographic;
					}
				)
			);
		}

		// Languages (Custom table)
		// Check if Fictop_Languages class exists and get_active_languages method is callable
		$languages_available = array();
		$esperanto_language_id = null; // Story 2 preferred language.
		$latin_language_id = null; // Story 1 preferred language.
		$english_language_id = null; // Story 3 preferred language.
		if ( class_exists( 'Fictop_Languages' ) && method_exists( 'Fictop_Languages', 'get_active_languages' ) ) {
			$languages_available = Fictop_Languages::get_active_languages();
			// Find Esperanto and Latin IDs.
			foreach ( $languages_available as $lang ) {
				if ( ! isset( $lang['slug'], $lang['id'] ) ) {
					continue;
				}
				$lang_slug = sanitize_title( (string) $lang['slug'] );
				$lang_name = strtolower( trim( (string) ( $lang['name'] ?? '' ) ) );

				if ( 'eo' === $lang_slug || 'esperanto' === $lang_name ) {
					$esperanto_language_id = $lang['id'];
				}

				if ( 'la' === $lang_slug || 'latin' === $lang_name ) {
					$latin_language_id = $lang['id'];
				}

				if ( 'en' === $lang_slug || 'english' === $lang_name ) {
					$english_language_id = $lang['id'];
				}
			}
		}

		// Fandoms (Custom table)
		// Check if Fictop_Fandoms class exists and get_all_active method is callable
		$fandoms_available = array();
		if ( class_exists( 'Fictop_Fandoms' ) && method_exists( 'Fictop_Fandoms', 'get_all_active' ) ) {
			$fandoms_available = Fictop_Fandoms::get_all_active();
		}

		// --- Prepare data for stories ---

		// Random statuses
		$random_status_1 = $filtered_status_terms[ array_rand( $filtered_status_terms ) ];
		$random_status_2 = $filtered_status_terms[ array_rand( $filtered_status_terms ) ];

		// Random genres (always 2 if possible)
		$random_genres_1 = array();
		$random_genres_2 = array();
		if ( count( $genre_terms ) >= 2 ) {
			shuffle( $genre_terms );
			$random_genres_1 = array_slice( $genre_terms, 0, 2 );
			shuffle( $genre_terms );
			$random_genres_2 = array_slice( $genre_terms, 0, 2 );
		} elseif ( count( $genre_terms ) === 1 ) {
			$random_genres_1 = array( $genre_terms[0] );
			$random_genres_2 = array( $genre_terms[0] );
		}

		// Random warnings (1 or 2 if available)
		$random_warnings_1 = array();
		$random_warnings_2 = array();
		if ( ! empty( $warnings_available ) ) {
			shuffle( $warnings_available );
			$random_warnings_1 = array_slice( $warnings_available, 0, wp_rand( 1, min( 2, count( $warnings_available ) ) ) );
			shuffle( $warnings_available );
			$random_warnings_2 = array_slice( $warnings_available, 0, wp_rand( 1, min( 2, count( $warnings_available ) ) ) );
		}

		// Story language selection: strict assignment (no fallback chain).
		$random_language_1_id = $latin_language_id;
		$random_language_2_id = $esperanto_language_id;
		$random_language_3_id = $english_language_id;

		// Random fandoms (1 if available)
		$random_fandom_1_id = null;
		$random_fandom_2_id = null;
		if ( ! empty( $fandoms_available ) ) {
			$random_fandom_1_id = $fandoms_available[ array_rand( $fandoms_available ) ]['id'];
			$random_fandom_2_id = $fandoms_available[ array_rand( $fandoms_available ) ]['id'];
		}

		// Random tag sets for sample stories.
		$story1_tag_sets = $this->build_random_sample_story_tags();
		$story2_tag_sets = $this->build_random_sample_story_tags(); // Story 3 inherits this exact set.

		// --- Descriptions ---
		// Lorem ipsum content (keep for Story 1)
		$lorem_intro = "Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.\n\nDuis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.";
		$lorem_chapter = "Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt explicabo.\n\nNemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui dolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora incidunt ut labore et dolore magnam aliquam quaerat voluptatem.\n\nUt enim ad minima veniam, quis nostrum exercitationem ullam corporis suscipit laboriosam, nisi ut aliquid ex ea commodi consequatur? Quis autem vel eum iure reprehenderit qui in ea voluptate velit esse quam nihil molestiae consequatur, vel illum qui dolorem eum fugiat quo voluptas nulla pariatur?";
		$story2_summary = "Ĉi tiu rakonto rakontas mian personan sagao­n pri mia koramiko, kiu dormas kiel anĝelo… sed ronkas kiel furioza besto. Nokte, dum mi provas trovi pacon kaj silenton, li transformiĝas en vivantan motoron, miksitan kun urso kaj rompita traktor­o. Ĉiu nokto estas nova aventuro: ĉu mi sukcesos dormi, aŭ ĉu mi denove migrados al la sofo kun kuseno kaj rezignacio? Amo estas forta, sed liaj ronkoj estas pli fortaj.";
		$story2_prologue_content = "En la komenco, estis silento. Bela, fragila silento. Tiu speco de silento, kiu promesas ripozon, revojn, kaj la dolĉan iluzion de ok horoj da dormo. Kaj tiam… li enspiris.\n\nTio ne estis ordinara ronko. Ne. Tio estis la sono de praa estaĵo, vekiĝanta el vintra dormo. La lito tremis. La aero vibris. Ie, najbara hundo ekdubis sian ekziston. Kaj mi, senkulpa animo kun kovrilo ĝis la nazo, komprenis ke mia nokto estis perdita.\n\nĈi tiu estas ne historio pri milito, sed pri bataloj. Ne pri drakoj, sed pri ronkado. Ne pri herooj kun glavoj, sed pri mi, armita nur per orelŝtopiloj, kusenoj, kaj senfina amo. Ĉar kiam oni amas iun, oni akceptas liajn mankojn… eĉ kiam tiuj mankoj sonas kiel demon-urso kun spirproblemoj.\n\nJen komenciĝas mia sagao. La sagao de amo, laceco, kaj noktoj sen kompatemo.";
		$story2_chapter1_content = "Mi amas mian koramikon. Vere. Dumtage li estas ĉarma, dolĉa, preskaŭ silenta. Sed nokte… nokte li fariĝas porko. Ne metafore. Akustike.\n\nLa momento kiam li endormiĝas estas trompa. Li spiradas trankvile, kvazaŭ li estus sendanĝera estaĵo. Mi pensas: “Jen, ĉi-nokte mi dormos.” Naiva eraro. Post kvin minutoj venas la unua ronko. Profunda. Malseka. Decidema. La speco de sono, kiun vi atendus en farmo je la tria matene.\n\nMi provas ignori ĝin. Mi turniĝas. Mi metas kusenon super la kapon. Nenio helpas. La ronkoj venas en ondoj: foje rapidaj, foje longaj, foje kun paŭzo tiel longa ke mi pensas li mortis… ĝis li subite eksplodas per ronko kiu preskaŭ rompas la liton.\n\nMi rigardas lin dormantan, tute feliĉan, dum mi kalkulas minutojn ĝis la sunleviĝo. Amo estas pacienco, oni diras. Sed neniu avertis min, ke amo ankaŭ estas dormi apud porko kun supernatura pulmo-kapacito.\n\nKaj tiel finiĝas mia unua nokta batalo. Spoiler: ĝi ne estos la lasta.";
		$story3_title = 'The Saga of My Snoring Partner';
		$story3_summary = "This story tells my personal saga about my boyfriend, who sleeps like an angel... but snores like a furious beast. At night, while I try to find peace and silence, he turns into a living engine mixed with a bear and a broken tractor. Every night is a new adventure: will I manage to sleep, or will I migrate to the couch again with a pillow and resignation? Love is strong, but his snores are stronger.";
		$story3_prologue_content = "In the beginning, there was silence. Beautiful, fragile silence. The kind of silence that promises rest, dreams, and the sweet illusion of eight hours of sleep. And then... he inhaled.\n\nThat was not an ordinary snore. No. It was the sound of a primordial creature waking from hibernation. The bed trembled. The air vibrated. Somewhere, a neighbor's dog questioned its own existence. And I, an innocent soul with the blanket up to my nose, understood that my night was lost.\n\nThis is not a story about war, but about battles. Not about dragons, but about snoring. Not about heroes with swords, but about me, armed only with earplugs, pillows, and endless love. Because when you love someone, you accept their flaws... even when those flaws sound like a demon bear with breathing problems.\n\nHere begins my saga. The saga of love, exhaustion, and merciless nights.";
		$story3_chapter1_title = 'My Boyfriend Snores Like a Pig';
		$story3_chapter1_content = "I love my boyfriend. Truly. During the day he is charming, sweet, almost silent. But at night... at night he becomes a pig. Not metaphorically. Acoustically.\n\nThe moment he falls asleep is deceptive. He breathes peacefully, as if he were a harmless creature. I think: \"Tonight, I will sleep.\" Naive mistake. Five minutes later comes the first snore. Deep. Wet. Determined. The kind of sound you would expect on a farm at three in the morning.\n\nI try to ignore it. I turn over. I put a pillow over my head. Nothing helps. The snores come in waves: sometimes fast, sometimes long, sometimes with a pause so long that I think he died... until he suddenly explodes with a snore that almost breaks the bed.\n\nI watch him sleeping, completely happy, while I count minutes until sunrise. Love is patience, they say. But no one warned me that love also means sleeping beside a pig with supernatural lung capacity.\n\nAnd so ends my first nightly battle. Spoiler: it will not be the last.";

		$story1_id = wp_insert_post( array(
			'post_title'   => 'Lorem Ipsum',
			'post_content' => $lorem_intro, // Keep original Lorem Ipsum.
			'post_excerpt' => $lorem_intro, // Story intro UI and search summary read from excerpt.
			'post_status'  => 'publish',
			'post_type'    => 'fictopolis_story',
			'post_author'  => $current_user_id,
		) );

		if ( ! is_wp_error( $story1_id ) && $story1_id > 0 ) {
			// Set status taxonomy
			wp_set_object_terms( $story1_id, $random_status_1->term_id, 'fictopolis_status', false );

			// Set genre taxonomy (2 genres)
			if ( ! empty( $random_genres_1 ) ) {
				$genre_ids = wp_list_pluck( $random_genres_1, 'term_id' );
				wp_set_object_terms( $story1_id, $genre_ids, 'fictopolis_genre', false );
			}

			// Set warnings
			if ( ! empty( $random_warnings_1 ) && class_exists( 'Fictop_Warnings' ) ) {
				$warning_ids = wp_list_pluck( $random_warnings_1, 'id' );
				Fictop_Warnings::save_story_warnings( $story1_id, $warning_ids );
			}

			// Set language
			if ( ! is_null( $random_language_1_id ) && class_exists( 'Fictop_Languages' ) ) {
				Fictop_Languages::save_story_language( $story1_id, $random_language_1_id );
			}

			// Set fandom
			if ( ! is_null( $random_fandom_1_id ) && class_exists( 'Fictop_Fandoms' ) ) {
				Fictop_Fandoms::save_story_fandoms( $story1_id, array( $random_fandom_1_id ), false );
			}

			// Set sample tags.
			$this->apply_sample_story_tags(
				$story1_id,
				$story1_tag_sets['visible'],
				$story1_tag_sets['invisible']
			);

			// Chapter 1 (Published)
			$chapter1_id = wp_insert_post( array(
				'post_title'   => '1 - De Initio Verborum',
				'post_content' => $lorem_chapter,
				'post_status'  => 'publish',
				'post_type'    => 'fictopolis_chapter',
				'post_parent'  => $story1_id,
				'post_author'  => $current_user_id,
			) );

			if ( ! is_wp_error( $chapter1_id ) && $chapter1_id > 0 ) {
				update_post_meta( $chapter1_id, '_fictop_chapter_type', 'chapter' );
				update_post_meta( $chapter1_id, '_fictop_chapter_number', 1 );
			}

			// Chapter 2 (Draft)
			$chapter2_id = wp_insert_post( array(
				'post_title'   => '2 - Fragmenta Sine Sensu',
				'post_content' => $lorem_chapter,
				'post_status'  => 'draft',
				'post_type'    => 'fictopolis_chapter',
				'post_parent'  => $story1_id,
				'post_author'  => $current_user_id,
			) );

			if ( ! is_wp_error( $chapter2_id ) && $chapter2_id > 0 ) {
				update_post_meta( $chapter2_id, '_fictop_chapter_type', 'chapter' );
				update_post_meta( $chapter2_id, '_fictop_chapter_number', 2 );
			}

			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story1_id );
			}
		}

		$story2_id = wp_insert_post( array(
			'post_title'   => 'La Sagao de Mia Ronkanta Kunulo',
			'post_content' => $story2_summary,
			'post_excerpt' => $story2_summary,
			'post_status'  => 'publish',
			'post_type'    => 'fictopolis_story',
			'post_author'  => $current_user_id,
		) );

		if ( ! is_wp_error( $story2_id ) && $story2_id > 0 ) {
			// Set status taxonomy
			wp_set_object_terms( $story2_id, $random_status_2->term_id, 'fictopolis_status', false );

			// Set genre taxonomy (2 genres)
			if ( ! empty( $random_genres_2 ) ) {
				$genre_ids = wp_list_pluck( $random_genres_2, 'term_id' );
				wp_set_object_terms( $story2_id, $genre_ids, 'fictopolis_genre', false );
			}

			// Set warnings
			if ( ! empty( $random_warnings_2 ) && class_exists( 'Fictop_Warnings' ) ) {
				$warning_ids = wp_list_pluck( $random_warnings_2, 'id' );
				Fictop_Warnings::save_story_warnings( $story2_id, $warning_ids );
			}

			// Set language
			if ( ! is_null( $random_language_2_id ) && class_exists( 'Fictop_Languages' ) ) {
				Fictop_Languages::save_story_language( $story2_id, $random_language_2_id );
			}

			// Set fandom
			if ( ! is_null( $random_fandom_2_id ) && class_exists( 'Fictop_Fandoms' ) ) {
				Fictop_Fandoms::save_story_fandoms( $story2_id, array( $random_fandom_2_id ), false );
			}

			// Set sample tags.
			$this->apply_sample_story_tags(
				$story2_id,
				$story2_tag_sets['visible'],
				$story2_tag_sets['invisible']
			);

			$shared_story_featured_image_id = $this->import_sample_image_attachment(
				'assets/img/storyimg.jpg',
				$story2_id,
				$current_user_id
			);
			$this->assign_sample_featured_image( $story2_id, $shared_story_featured_image_id );

			$shared_prologue_featured_image_id = 0;
			$shared_chapter_featured_image_id  = 0;

			// Prologue (Published, NO TITLE - blank title)
			$prologue_id = wp_insert_post( array(
				'post_title'   => '', // Blank title as requested
				'post_content' => $story2_prologue_content,
				'post_status'  => 'publish',
				'post_type'    => 'fictopolis_chapter',
				'post_parent'  => $story2_id,
				'post_author'  => $current_user_id,
			) );

			if ( ! is_wp_error( $prologue_id ) && $prologue_id > 0 ) {
				update_post_meta( $prologue_id, '_fictop_chapter_type', 'prologue' );
				update_post_meta( $prologue_id, '_fictop_chapter_number', 0 );

				$shared_prologue_featured_image_id = $this->import_sample_image_attachment(
					'assets/img/prologue.jpg',
					$prologue_id,
					$current_user_id
				);
				$this->assign_sample_featured_image( $prologue_id, $shared_prologue_featured_image_id );
			}

			// Chapter 1 (Published)
			$chapter1_s2_id = wp_insert_post( array(
				'post_title'   => 'Mia koramiko ronkas kiel porko', // "My boyfriend snores like a pig" in Esperanto
				'post_content' => $story2_chapter1_content,
				'post_status'  => 'publish',
				'post_type'    => 'fictopolis_chapter',
				'post_parent'  => $story2_id,
				'post_author'  => $current_user_id,
			) );

			if ( ! is_wp_error( $chapter1_s2_id ) && $chapter1_s2_id > 0 ) {
				update_post_meta( $chapter1_s2_id, '_fictop_chapter_type', 'chapter' );
				update_post_meta( $chapter1_s2_id, '_fictop_chapter_number', 1 );

				$shared_chapter_featured_image_id = $this->import_sample_image_attachment(
					'assets/img/chapter1.jpg',
					$chapter1_s2_id,
					$current_user_id
				);
				$this->assign_sample_featured_image( $chapter1_s2_id, $shared_chapter_featured_image_id );
			}

			if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
				Fictop_Search_Index::update_index( $story2_id );
			}

			$story3_id = wp_insert_post( array(
				'post_title'   => $story3_title,
				'post_content' => $story3_summary,
				'post_excerpt' => $story3_summary,
				'post_status'  => 'publish',
				'post_type'    => 'fictopolis_story',
				'post_author'  => $current_user_id,
			) );

			if ( ! is_wp_error( $story3_id ) && $story3_id > 0 ) {
				$this->assign_sample_featured_image( $story3_id, $shared_story_featured_image_id );

				// Copy WordPress taxonomies from Story 2.
				$story2_status_term_ids = wp_get_object_terms( $story2_id, 'fictopolis_status', array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $story2_status_term_ids ) && ! empty( $story2_status_term_ids ) ) {
					wp_set_object_terms( $story3_id, array_map( 'absint', $story2_status_term_ids ), 'fictopolis_status', false );
				}

				$story2_genre_term_ids = wp_get_object_terms( $story2_id, 'fictopolis_genre', array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $story2_genre_term_ids ) && ! empty( $story2_genre_term_ids ) ) {
					wp_set_object_terms( $story3_id, array_map( 'absint', $story2_genre_term_ids ), 'fictopolis_genre', false );
				}

				// Copy warning relations from Story 2.
				if ( class_exists( 'Fictop_Warnings' ) && method_exists( 'Fictop_Warnings', 'get_story_warning_ids' ) && method_exists( 'Fictop_Warnings', 'save_story_warnings' ) ) {
					$story2_warning_ids = Fictop_Warnings::get_story_warning_ids( $story2_id );
					if ( ! empty( $story2_warning_ids ) ) {
						Fictop_Warnings::save_story_warnings( $story3_id, array_map( 'absint', $story2_warning_ids ) );
					}
				}

				// Copy fandom relations from Story 2.
				if ( class_exists( 'Fictop_Fandoms' ) && method_exists( 'Fictop_Fandoms', 'get_story_fandom_ids' ) && method_exists( 'Fictop_Fandoms', 'save_story_fandoms' ) ) {
					$story2_fandom_ids = Fictop_Fandoms::get_story_fandom_ids( $story2_id );
					if ( ! empty( $story2_fandom_ids ) ) {
						Fictop_Fandoms::save_story_fandoms( $story3_id, array_map( 'absint', $story2_fandom_ids ), false );
					}
				}

				// Copy custom taxonomy relations from Story 2.
				if ( class_exists( 'Fictop_Custom_Taxonomies' ) && method_exists( 'Fictop_Custom_Taxonomies', 'get_active_taxonomies' ) && method_exists( 'Fictop_Custom_Taxonomies', 'get_story_term_ids' ) && method_exists( 'Fictop_Custom_Taxonomies', 'save_story_terms' ) ) {
					$active_custom_taxonomies = Fictop_Custom_Taxonomies::get_active_taxonomies();
					foreach ( (array) $active_custom_taxonomies as $custom_taxonomy ) {
						$taxonomy_id = absint( $custom_taxonomy['id'] ?? 0 );
						if ( ! $taxonomy_id ) {
							continue;
						}

						$story2_term_ids = Fictop_Custom_Taxonomies::get_story_term_ids( $story2_id, $taxonomy_id );
						if ( ! empty( $story2_term_ids ) ) {
							Fictop_Custom_Taxonomies::save_story_terms( $story3_id, $taxonomy_id, array_map( 'absint', $story2_term_ids ) );
						}
					}
				}

				// Set translation language for Story 3.
				if ( ! is_null( $random_language_3_id ) && class_exists( 'Fictop_Languages' ) ) {
					Fictop_Languages::save_story_language( $story3_id, $random_language_3_id );
				}

				// Inherit Story 2 tags for translation consistency.
				$this->apply_sample_story_tags(
					$story3_id,
					$story2_tag_sets['visible'],
					$story2_tag_sets['invisible']
				);

				// Prologue (Published, blank title, translated content).
				$prologue3_id = wp_insert_post( array(
					'post_title'   => '',
					'post_content' => $story3_prologue_content,
					'post_status'  => 'publish',
					'post_type'    => 'fictopolis_chapter',
					'post_parent'  => $story3_id,
					'post_author'  => $current_user_id,
				) );

				if ( ! is_wp_error( $prologue3_id ) && $prologue3_id > 0 ) {
					update_post_meta( $prologue3_id, '_fictop_chapter_type', 'prologue' );
					update_post_meta( $prologue3_id, '_fictop_chapter_number', 0 );
					$this->assign_sample_featured_image( $prologue3_id, $shared_prologue_featured_image_id );
				}

				// Chapter 1 (Published, translated title/content).
				$chapter1_s3_id = wp_insert_post( array(
					'post_title'   => $story3_chapter1_title,
					'post_content' => $story3_chapter1_content,
					'post_status'  => 'publish',
					'post_type'    => 'fictopolis_chapter',
					'post_parent'  => $story3_id,
					'post_author'  => $current_user_id,
				) );

				if ( ! is_wp_error( $chapter1_s3_id ) && $chapter1_s3_id > 0 ) {
					update_post_meta( $chapter1_s3_id, '_fictop_chapter_type', 'chapter' );
					update_post_meta( $chapter1_s3_id, '_fictop_chapter_number', 1 );
					$this->assign_sample_featured_image( $chapter1_s3_id, $shared_chapter_featured_image_id );
				}

				// Link Story 2 and Story 3 directly in translation groups.
				if ( class_exists( 'Fictop_Translations' ) && method_exists( 'Fictop_Translations', 'add_to_group' ) ) {
					$link_result = Fictop_Translations::add_to_group( $story2_id, $story3_id );
					if ( ! is_wp_error( $link_result ) && method_exists( 'Fictop_Translations', 'sync_story_classification' ) ) {
						Fictop_Translations::sync_story_classification( $story2_id );
					}
				}

				if ( class_exists( 'Fictop_Search_Index' ) && method_exists( 'Fictop_Search_Index', 'update_index' ) ) {
					Fictop_Search_Index::update_index( $story3_id );
				}
			}
		}
	}

	/**
	 * Check if wizard is completed
	 *
	 * @since 1.0.0
	 * @return bool True if wizard completed, false otherwise.
	 */
	public static function is_completed() {
		return (bool) get_option( 'fictop_wizard_completed', false );
	}

	/**
	 * Reset wizard (for re-running)
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function reset() {
		delete_option( 'fictop_wizard_completed' );
	}
}
