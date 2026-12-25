<?php
/**
 * Fictopolis - URL Configuration Class
 *
 * Handles URL rewrite rules configuration including base slug, chapter type slugs,
 * and secondary paths with validation and 301 redirect support.
 *
 * @package Fictopolis
 * @since 1.0.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Fictop_URL_Config
 *
 * Manages all URL configuration settings for the Fictopolis plugin.
 * Provides admin interface for customizing URL structures and handles validation,
 * saving, and rewrite rule flushing.
 *
 * @since 1.0.0
 */
class Fictop_URL_Config {

    /**
     * Instance of this class
     *
     * @var Fictop_URL_Config
     */
    private static $instance = null;

    /**
     * Option name for storing base slug
     *
     * @var string
     */
    const OPTION_BASE_SLUG = 'fictop_base_slug';

    /**
     * Option name for storing chapter type slugs
     *
     * @var string
     */
    const OPTION_CHAPTER_SLUGS = 'fictop_chapter_slugs';

    /**
     * Option name for storing secondary paths
     *
     * @var string
     */
    const OPTION_SECONDARY_PATHS = 'fictop_secondary_paths';

    /**
     * Option name for storing story path
     *
     * @var string
     */
    const OPTION_STORY_PATH = 'fictop_story_path';

    /**
     * Option name for storing old base slug (for 301 redirects)
     *
     * @var string
     */
    const OPTION_OLD_BASE_SLUG = 'fictop_old_base_slug';

    /**
     * Option name for storing dashboard slug
     *
     * @var string
     */
    const OPTION_DASHBOARD_SLUG = 'fictop_dashboard_slug';

    /**
     * Option name for storing members slug
     *
     * @var string
     */
    const OPTION_MEMBERS_SLUG = 'fictop_members_slug';

    /**
     * Option name for storing series slug
     *
     * @var string
     */
    const OPTION_SERIES_SLUG = 'fictop_series_slug';

    /**
     * Option name for storing collections slug
     *
     * @var string
     */
    const OPTION_COLLECTIONS_SLUG = 'fictop_collections_slug';

    /**
     * Option name for storing search slug
     *
     * @var string
     */

    /**
     * Initialize the URL configuration functionality
     *
     * Registers action hooks for handling form submissions.
     *
     * @since 1.0.0
     * @return void
     */
    public static function init() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        add_action( 'admin_post_fictop_save_url_config', array( self::$instance, 'save_url_config' ) );
        add_action( 'admin_post_fictop_delete_redirect', array( self::$instance, 'delete_redirect' ) );
        add_action( 'admin_post_fictop_switch_url_mode', array( self::$instance, 'switch_url_mode' ) );
        add_action( 'admin_post_fictop_save_homepage', array( self::$instance, 'save_homepage' ) );
        add_action( 'template_redirect', array( self::$instance, 'handle_301_redirects' ) );
    }

    /**
     * Helper method to render a slug input field row
     *
     * @since 1.0.0
     * @param array $args {
     *     Input field arguments
     *     @type string $id             Input field ID
     *     @type string $name           Input field name attribute
     *     @type string $label          Label text
     *     @type string $value          Current value
     *     @type string $preview_id     Preview code element ID
     *     @type string $preview_html   Preview HTML content
     *     @type bool   $required       Whether field is required (default: true)
     *     @type string $data_slug_type Data attribute for slug type
     *     @type string $description    Optional description text (default: '')
     * }
     * @return void
     */
    private static function render_slug_input_row( $args ) {
        $defaults = array(
            'id'             => '',
            'name'           => '',
            'label'          => '',
            'value'          => '',
            'preview_id'     => '',
            'preview_html'   => '',
            'required'       => true,
            'data_slug_type' => '',
            'description'    => '',
        );

        $args = wp_parse_args( $args, $defaults );
        ?>
        <tr>
            <th scope="row">
                <label for="<?php echo esc_attr( $args['id'] ); ?>">
                    <?php echo esc_html( $args['label'] ); ?>
                    <?php if ( $args['required'] ) : ?>
                        <span class="fictop-required">*</span>
                    <?php endif; ?>
                </label>
            </th>
            <td>
                <input
                    type="text"
                    id="<?php echo esc_attr( $args['id'] ); ?>"
                    name="<?php echo esc_attr( $args['name'] ); ?>"
                    value="<?php echo esc_attr( $args['value'] ); ?>"
                    class="regular-text fictop-slug-input"
                    pattern="[a-z0-9\-]+"
                    maxlength="50"
                    <?php echo $args['required'] ? 'required' : ''; ?>
                    data-slug-type="<?php echo esc_attr( $args['data_slug_type'] ); ?>"
                >
                <?php if ( ! empty( $args['description'] ) ) : ?>
                    <p class="description">
                        <?php echo esc_html( $args['description'] ); ?>
                    </p>
                <?php endif; ?>
                <p class="description">
                    <code id="<?php echo esc_attr( $args['preview_id'] ); ?>"><?php echo wp_kses_post( $args['preview_html'] ); ?></code>
                </p>
            </td>
        </tr>
        <?php
    }

    /**
     * Render just the form fields (reusable in wizard and settings page)
     *
     * @since 1.0.0
     * @param bool $in_wizard Whether this is being rendered in the wizard context.
     * @return void
     */
    public static function render_form_fields( $in_wizard = false, $wizard_control_base_slug = false ) {
        $current_slugs      = self::get_current_slugs();
        $page_slugs         = get_option( 'fictop_system_page_slugs', array() );
        $use_base_slug      = get_option( 'fictop_use_base_slug', true );
		$members_slug  = get_option( self::OPTION_MEMBERS_SLUG, 'members' );

        // Determine nonce and action based on context
        if ( $in_wizard ) {
            wp_nonce_field( 'fictop_wizard_step_2', 'fictop_wizard_nonce_step_2' );
        } else {
            wp_nonce_field( 'fictop_save_url_config', 'fictop_url_config_nonce' );
            echo '<input type="hidden" name="action" value="fictop_save_url_config">';
        }

        // Determine base URL path for previews
        $base_url_for_preview = esc_html( home_url( '/' ) );
        if ( $use_base_slug ) {
            $base_url_for_preview .= esc_html( $current_slugs['base'] ) . '/';
        }
        ?>

                <!-- ============================================ -->
                <!-- SECTION 2: PRIMARY URLs -->
                <!-- ============================================ -->
                <div class="fictop-config-section">
                    <div class="fictop-section-header">
                        <h3><?php echo esc_html__( 'Primary URLs', 'fictopolis' ); ?></h3>
                        <p class="description">
                            <?php echo esc_html__( 'These are the main URL slugs that define your site structure. They appear in all story and archive URLs.', 'fictopolis' ); ?>
                        </p>
                    </div>

                    <div class="fictop-section-content">
                        <table class="form-table" role="presentation">
                            <tbody>
                                <?php if ( ! $wizard_control_base_slug ) : ?>
                                    <?php if ( $in_wizard || $use_base_slug ) : ?>
                                    <!-- Base Slug -->
                                    <tr>
                                        <th scope="row">
                                            <label for="fictop_base_slug">
                                                <?php echo esc_html__( 'Base Slug', 'fictopolis' ); ?>
                                                <span class="fictop-required">*</span>
                                            </label>
                                        </th>
                                        <td>
                                            <input
                                                type="text"
                                                id="fictop_base_slug"
                                                name="fictop_base_slug"
                                                value="<?php echo esc_attr( $current_slugs['base'] ); ?>"
                                                class="regular-text fictop-slug-input"
                                                pattern="[a-z0-9\-]+"
                                                maxlength="50"
                                                <?php echo $use_base_slug ? 'required' : ''; ?>
                                                data-slug-type="base"
                                            >
                                            <p class="description">
                                                <?php echo esc_html__( 'The root path for all fanfiction content. Used in all URLs.', 'fictopolis' ); ?>
                                            </p>
                                            <p class="description">
                                                <code id="base-preview-code"><?php echo esc_html( home_url( '/' ) ); ?><span class="fictop-dynamic-slug"><?php echo esc_html( $current_slugs['base'] ); ?></span>/</code>
                                            </p>
                                            <div class="fictop-slug-validation" id="base-slug-validation"></div>
                                        </td>
                                    </tr>
                                    <?php elseif ( ! $in_wizard ) : ?>
                                    <!-- Hidden input to maintain empty base slug -->
                                    <input type="hidden" name="fictop_base_slug" value="">
                                    <?php endif; ?>
                                <?php endif; // End if ( ! $wizard_control_base_slug ) ?>

                                <!-- Stories Slug -->
                                <tr>
                                    <th scope="row">
                                        <label for="fictop_story_path">
                                            <?php echo esc_html__( 'Stories Slug', 'fictopolis' ); ?>
                                            <span class="fictop-required">*</span>
                                        </label>
                                    </th>
                                    <td>
                                        <input
                                            type="text"
                                            id="fictop_story_path_slug"
                                            name="fictop_story_path"
                                            value="<?php echo esc_attr( $current_slugs['story_path'] ); ?>"
                                            class="regular-text fictop-slug-input"
                                            pattern="[a-z0-9\-]+"
                                            maxlength="50"
                                            required
                                            data-slug-type="story_path"
                                        >
                                        <p class="description">
                                            <?php esc_html_e( 'The subdirectory where individual stories are placed. Used in all story URLs.', 'fictopolis' ); ?>
                                        </p>
                                        <p class="description">
                                            <code id="story-path-preview-code"><?php echo esc_html( $base_url_for_preview ); ?><span class="fictop-dynamic-slug"><?php echo esc_html( $current_slugs['story_path'] ); ?></span>/my-story-title/</code>
                                        </p>
                                        <div class="fictop-slug-validation" id="story-path-validation"></div>
                                    </td>
                                </tr>

                                <?php
                                self::render_slug_input_row( array(
                                    'id'             => 'fictop_series_slug',
                                    'name'           => 'fictop_series_slug',
                                    'label'          => __( 'Series Slug', 'fictopolis' ),
                                    'value'          => $current_slugs['series'],
                                    'preview_id'     => 'series-preview-code',
                                    'preview_html'   => $base_url_for_preview . '<span class="fictop-dynamic-slug">' . esc_html( $current_slugs['series'] ) . '</span>/my-series-title/',
                                    'required'       => true,
                                    'data_slug_type' => 'series',
                                    'description'    => __( 'The subdirectory where series are placed.', 'fictopolis' ),
                                ) );
                                self::render_slug_input_row( array(
                                    'id'             => 'fictop_collections_slug',
                                    'name'           => 'fictop_collections_slug',
                                    'label'          => __( 'Collections Slug', 'fictopolis' ),
                                    'value'          => $current_slugs['collection'],
                                    'preview_id'     => 'collections-preview-code',
                                    'preview_html'   => $base_url_for_preview . '<span class="fictop-dynamic-slug">' . esc_html( $current_slugs['collection'] ) . '</span>/my-collection-title/',
                                    'required'       => true,
                                    'data_slug_type' => 'collection',
                                    'description'    => __( 'The subdirectory where collections are placed.', 'fictopolis' ),
                                ) );
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ============================================ -->
                <!-- SECTION 3: CHAPTER URLs -->
                <!-- ============================================ -->
                <div class="fictop-config-section">
                    <div class="fictop-section-header">
                        <h3><?php echo esc_html__( 'Chapter URLs', 'fictopolis' ); ?></h3>
                        <p class="description">
                            <?php echo esc_html__( 'Define URL slugs for different chapter types. These must be unique from each other.', 'fictopolis' ); ?>
                        </p>
                    </div>

                    <div class="fictop-section-content">
                        <table class="form-table" role="presentation">
                            <tbody>
                                <?php
                                // Prologue
                                self::render_slug_input_row( array(
                                    'id'             => 'fictop_prologue_slug',
                                    'name'           => 'fictop_prologue_slug',
                                    'label'          => __( 'Prologue', 'fictopolis' ),
                                    'value'          => isset( $current_slugs['prologue'] ) ? $current_slugs['prologue'] : 'prologue',
                                    'preview_id'     => 'prologue-preview-code',
                                    'preview_html'   => esc_html( home_url( '/' . $current_slugs['base'] . '/' ) ) . '<span class="fictop-dynamic-slug">' . esc_html( $current_slugs['story_path'] ) . '</span>/my-story-title/<span class="fictop-dynamic-slug">prologue</span>/',
                                    'required'       => true,
                                    'data_slug_type' => 'prologue',
                                ) );

                                // Chapter
                                self::render_slug_input_row( array(
                                    'id'             => 'fictop_chapter_slug',
                                    'name'           => 'fictop_chapter_slug',
                                    'label'          => __( 'Chapter', 'fictopolis' ),
                                    'value'          => isset( $current_slugs['chapter'] ) ? $current_slugs['chapter'] : 'chapter',
                                    'preview_id'     => 'chapter-preview-code',
                                    'preview_html'   => esc_html( home_url( '/' . $current_slugs['base'] . '/' ) ) . '<span class="fictop-dynamic-slug">' . esc_html( $current_slugs['story_path'] ) . '</span>/my-story-title/<span class="fictop-dynamic-slug">chapter</span>-1/',
                                    'required'       => true,
                                    'data_slug_type' => 'chapter',
                                ) );

                                // Epilogue
                                self::render_slug_input_row( array(
                                    'id'             => 'fictop_epilogue_slug',
                                    'name'           => 'fictop_epilogue_slug',
                                    'label'          => __( 'Epilogue', 'fictopolis' ),
                                    'value'          => isset( $current_slugs['epilogue'] ) ? $current_slugs['epilogue'] : 'epilogue',
                                    'preview_id'     => 'epilogue-preview-code',
                                    'preview_html'   => esc_html( home_url( '/' . $current_slugs['base'] . '/' ) ) . '<span class="fictop-dynamic-slug">' . esc_html( $current_slugs['story_path'] ) . '</span>/my-story-title/<span class="fictop-dynamic-slug">epilogue</span>/',
                                    'required'       => true,
                                    'data_slug_type' => 'epilogue',
                                ) );
                                ?>
                            </tbody>
                        </table>

                        <div class="fictop-info-box box-warning">
                            <span class="dashicons dashicons-info"></span>
                            <p><?php echo esc_html__( 'All chapter type slugs must be unique. Numbers will be automatically appended to chapter URLs (e.g., chapter-1, chapter-2).', 'fictopolis' ); ?></p>
                        </div>
                    </div>
                </div>

                <!-- ============================================ -->
                <!-- SECTION 4: USER & SYSTEM URLs -->
                <!-- ============================================ -->
                <div class="fictop-config-section">
                    <div class="fictop-section-header">
                        <h3><?php echo esc_html__( 'User & System URLs', 'fictopolis' ); ?></h3>
                        <p class="description">
                            <?php echo esc_html__( 'Configure URLs for user profiles, dashboard, and system pages.', 'fictopolis' ); ?>
                        </p>
                    </div>

                    <div class="fictop-section-content">
                        <table class="form-table" role="presentation">
                            <tbody>
                         <?php
$base_url_path = $use_base_slug ? '/' . $current_slugs['base'] . '/' : '/';
$base_url = esc_url( home_url( $base_url_path ) );

$definitions = array(
	'dashboard' => array(
		'label'    => __( 'Dashboard', 'fictopolis' ),
		'default'  => 'dashboard',
		'required' => true,
	),
	'members' => array(
		'label'       => __( 'Members directory', 'fictopolis' ),
		'default'     => $members_slug,
		'required'    => true,
		'suffix'      => '/username/',
		'description' => __( 'Handles URLs for author profiles', 'fictopolis' ),
	),
	'login' => array(
		'label'   => __( 'Login', 'fictopolis' ),
		'default' => 'login',
	),
	'register' => array(
		'label'   => __( 'Register', 'fictopolis' ),
		'default' => 'register',
	),
	'password-reset' => array(
		'label'   => __( 'Password Reset', 'fictopolis' ),
		'default' => 'password-reset',
	),
	'error' => array(
		'label'   => __( 'Error Page', 'fictopolis' ),
		'default' => 'error',
	),
	'maintenance' => array(
		'label'   => __( 'Maintenance Page', 'fictopolis' ),
		'default' => 'maintenance',
	),
);

foreach ( $definitions as $key => $def ) {
	// Resolve slug source
	if ( $key === 'members' ) {
		$slug = $members_slug;
	} elseif ( isset( $page_slugs[ $key ] ) ) {
		$slug = $page_slugs[ $key ];
	} elseif ( isset( $current_slugs[ $key ] ) ) {
		$slug = $current_slugs[ $key ];
	} else {
		$slug = $def['default'];
	}

	$preview_html = $base_url
		. '<span class="fictop-dynamic-slug">'
		. esc_html( $slug )
		. '</span>';

	if (isset($def['suffix'])) {
		$preview_html .= '<span>' . esc_html( $def['suffix'] ) . '</span>';
	} else {
		$preview_html .= '/';
	}

	if ($key === 'members') {
		$preview_html = $base_url . '<span class="fictop-dynamic-slug">' . esc_html( $slug ) . '</span>/username/';
	}

	self::render_slug_input_row( array(
		'id'             => 'fictop_' . $key . '_slug',
		'name'           => $key === 'members'
			? 'fictop_members_slug'
			: 'fictop_system_page_slugs[' . $key . ']',
		'label'          => $def['label'],
		'value'          => $slug,
		'preview_id'     => $key . '-preview-code',
		'preview_html'   => $preview_html,
		'required'       => $def['required'] ?? false,
		'data_slug_type' => 'system_' . $key,
		'description'    => $def['description'] ?? '',
	) );
}
?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ============================================ -->
                <!-- SECTION 5: REDIRECT INFORMATION -->
                <!-- ============================================ -->
                <?php if ( ! $in_wizard ) : ?>
                <div class="fictop-config-section fictop-section-redirects">
                    <div class="fictop-section-header">
                        <h3><?php echo esc_html__( 'Active URL Redirects', 'fictopolis' ); ?></h3>
                        <p class="description">
                            <?php echo esc_html__( 'When you change URL slugs, old URLs automatically redirect to new ones for 90 days to maintain SEO and prevent broken links.', 'fictopolis' ); ?>
                        </p>
                    </div>

                    <div class="fictop-section-content">
                        <?php
                        if ( class_exists( 'Fictop_Redirects' ) ) {
                            $redirect_count = Fictop_Redirects::get_redirect_count();
                            if ( $redirect_count > 0 ) {
                                $redirects = Fictop_Redirects::get_redirect_info();
                                ?>
                                <div class="fictop-redirect-status">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <strong><?php echo esc_html( sprintf( /* translators: %d: number of redirects */ _n( '%d active redirect', '%d active redirects', $redirect_count, 'fictopolis' ), $redirect_count ) ); ?></strong>
                                </div>
                                <table class="wp-list-table widefat fixed striped fictop-redirects-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Old Slug', 'fictopolis' ); ?></th>
                                            <th><?php esc_html_e( 'New Slug', 'fictopolis' ); ?></th>
                                            <th><?php esc_html_e( 'Created', 'fictopolis' ); ?></th>
                                            <th><?php esc_html_e( 'Expires', 'fictopolis' ); ?></th>
                                            <th><?php esc_html_e( 'Actions', 'fictopolis' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $redirects as $redirect ) :
                                            $delete_url = wp_nonce_url(
                                                admin_url( 'admin-post.php?action=fictop_delete_redirect&old_slug=' . rawurlencode( $redirect['old_slug'] ) ),
                                                'fictop_delete_redirect'
                                            );
                                        ?>
                                            <tr>
                                                <td><code><?php echo esc_html( $redirect['old_slug'] ); ?></code></td>
                                                <td><code><?php echo esc_html( $redirect['new_slug'] ); ?></code></td>
                                                <td><?php echo esc_html( $redirect['created'] ); ?></td>
                                                <td><?php echo esc_html( $redirect['expires'] ); ?></td>
                                                <td>
                                                    <a href="<?php echo esc_url( $delete_url ); ?>"
                                                       class="button button-small delete-redirect-button"
                                                       onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this redirect? Old URLs will no longer redirect to new ones.', 'fictopolis' ) ); ?>');">
                                                        <?php esc_html_e( 'Delete', 'fictopolis' ); ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php
                            } else {
                                ?>
                                <div class="fictop-no-redirects">
                                    <span class="dashicons dashicons-info-outline"></span>
                                    <p><?php esc_html_e( 'No active redirects. Redirects will appear here when you change URL slugs.', 'fictopolis' ); ?></p>
                                </div>
                                <?php
                            }
                        } else {
                            ?>
                            <div class="fictop-no-redirects">
                                <span class="dashicons dashicons-warning"></span>
                                <p><?php esc_html_e( 'Redirect tracking is not available.', 'fictopolis' ); ?></p>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
                <?php endif; // End redirects section ?>

                <!-- Submit Button -->
                <?php if ( ! $in_wizard ) : ?>
                <div class="fictop-submit-wrapper">
                    <?php submit_button( __( 'Save All URL Settings', 'fictopolis' ), 'primary large', 'submit_url_config' ); ?>
                    <p class="description">
                        <?php echo esc_html__( 'Changes take effect immediately. Old URLs will redirect automatically.', 'fictopolis' ); ?>
                    </p>
                </div>
                <?php endif; ?>
        <?php
    }

    /**
     * Render the JavaScript for URL configuration
     *
     * @since 1.0.0
     * @return void
     */
    public static function render_scripts() {
        $preview_config = Fictop_URL_Schema::get_js_preview_config();
        $current_slugs = self::get_current_slugs();

		fictop_enqueue_script( 'admin/url-config', array( 'jquery', 'wp-i18n' ), 'fictopUrlConfig', array(
			'homeUrl' => home_url( '/' ),
			'preview' => $preview_config,
			'currentSlugs' => $current_slugs,
		) );
    }

    /**
     * Render the URL configuration page
     *
     * Outputs the complete admin page with all configuration sections.
     *
     * @since 1.0.0
     * @return void
     */
    public static function render() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ), esc_html__( 'Permission Denied', 'fictopolis' ), array( 'response' => 403 ) );
        }

        ?>
        <div class="wrap fictop-url-config-wrap">
            <h1><?php echo esc_html__( 'URL Configuration', 'fictopolis' ); ?></h1>
            <p class="description" style="font-size: 14px; margin-bottom: 25px;">
                <?php echo esc_html__( 'Configure how your fanfiction site URLs are structured. Changes are applied immediately and old URLs will redirect automatically.', 'fictopolis' ); ?>
            </p>

            <?php self::display_notices(); ?>

            <!-- URL Strategy Mode Selection (separate form) -->
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-url-mode-form">
                <?php self::render_url_mode_selection( false ); ?>
            </form>

            <!-- Homepage Settings (separate form) -->
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-homepage-settings-form">
                <?php wp_nonce_field( 'fictop_save_homepage', 'fictop_homepage_nonce' ); ?>
                <input type="hidden" name="action" value="fictop_save_homepage">
                <?php self::render_homepage_settings( false ); ?>
                <div class="fictop-submit-wrapper">
                    <?php submit_button( __( 'Save Homepage Settings', 'fictopolis' ), 'primary large', 'submit_homepage_settings' ); ?>
                </div>
            </form>

            <!-- URL Slugs Configuration (separate form) -->
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fictop-url-config-form">
                <?php self::render_form_fields( false ); ?>
            </form>
        </div>

        <?php
        self::render_scripts();
    }

    /**
     * Save a single slug field with validation and redirect tracking
     *
     * Helper method to reduce code duplication in save_url_config().
     *
     * @since 1.0.0
     * @param string $field_name POST field name.
     * @param string $slug_key Slug configuration key.
     * @param string $option_key WordPress option key.
     * @param string $label Display label for error messages.
     * @param bool   $track_redirect Whether to track old->new redirect.
     * @return array|null Array with 'success' or 'error' key, or null if field not set.
     */
    private function save_slug_field( $field_name, $slug_key, $option_key, $label, $track_redirect = true ) {
        if ( ! isset( $_POST[ $field_name ] ) ) {
            return null;
        }

        $new_slug = sanitize_title( wp_unslash( $_POST[ $field_name ] ) );
        $validation = $this->validate_slug( $new_slug, array( $slug_key ) );

        if ( is_wp_error( $validation ) ) {
            return array( 'error' => $label . ': ' . $validation->get_error_message() );
        }

        $old_slug = get_option( $option_key, '' );
        if ( $old_slug !== $new_slug && $track_redirect && class_exists( 'Fictop_Slug_Tracker' ) ) {
            Fictop_Slug_Tracker::add_manual_redirect( $old_slug, $new_slug );
        }

        update_option( $option_key, $new_slug );
        return array( 'success' => $label . ' saved.' );
    }

    /**
     * Keep stories page slug aligned with the Stories Slug URL setting.
     *
     * @since 1.2.0
     * @param string $story_path Story path slug.
     * @return true|WP_Error True on success, WP_Error on failure.
     */
    private function sync_story_path_to_stories_page( $story_path ) {
        $story_path = sanitize_title( $story_path );
        if ( '' === $story_path ) {
            return new WP_Error(
                'fictop_invalid_story_path',
                __( 'Stories slug cannot be empty.', 'fictopolis' )
            );
        }

        // Persist alongside other system page slugs so page creation uses the same source.
        $page_slugs = get_option( 'fictop_system_page_slugs', array() );
        if ( ! is_array( $page_slugs ) ) {
            $page_slugs = array();
        }
        if ( ! isset( $page_slugs['story_path'] ) || $page_slugs['story_path'] !== $story_path ) {
            $page_slugs['story_path'] = $story_path;
            update_option( 'fictop_system_page_slugs', $page_slugs );
        }

        $page_ids = get_option( 'fictop_system_page_ids', array() );
        $stories_page_id = isset( $page_ids['stories'] ) ? absint( $page_ids['stories'] ) : 0;
        if ( $stories_page_id <= 0 ) {
            return true;
        }

        $stories_page = get_post( $stories_page_id );
        if ( ! ( $stories_page instanceof WP_Post ) || 'page' !== $stories_page->post_type ) {
            return true;
        }

        if ( $stories_page->post_name === $story_path ) {
            return true;
        }

        if ( class_exists( 'Fictop_Slug_Tracker' ) ) {
            Fictop_Slug_Tracker::add_manual_redirect( $stories_page->post_name, $story_path );
        }

        $updated = wp_update_post(
            array(
                'ID'        => $stories_page_id,
                'post_name' => $story_path,
            ),
            true
        );

        if ( is_wp_error( $updated ) ) {
            return $updated;
        }

        return true;
    }

    /**
     * Save all URL configuration settings
     *
     * Refactored to use schema-driven approach for reduced code duplication.
     *
     * @since 1.0.0
     * @return void
     */
    public function save_url_config() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ), esc_html__( 'Permission Denied', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Verify nonce
        if ( ! isset( $_POST['fictop_url_config_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_url_config_nonce'] ) ), 'fictop_save_url_config' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'fictopolis' ), esc_html__( 'Security Error', 'fictopolis' ), array( 'response' => 403 ) );
        }

        $errors = array();
        $success_messages = array();
        $slug_config = Fictop_URL_Schema::get_slug_config();

        // 1. Save base slug (with special handling for main page)
        if ( isset( $_POST['fictop_base_slug'] ) ) {
            $new_base_slug = sanitize_title( wp_unslash( $_POST['fictop_base_slug'] ) );
            $validation = $this->validate_slug( $new_base_slug, array( 'base' ) );

            if ( is_wp_error( $validation ) ) {
                $errors[] = __( 'Base Slug', 'fictopolis' ) . ': ' . $validation->get_error_message();
            } else {
                $old_base_slug = get_option( self::OPTION_BASE_SLUG, 'fanfiction' );
                if ( $old_base_slug !== $new_base_slug ) {
                    update_option( self::OPTION_OLD_BASE_SLUG, $old_base_slug );
                    if ( class_exists( 'Fictop_Slug_Tracker' ) ) {
                        Fictop_Slug_Tracker::add_manual_redirect( $old_base_slug, $new_base_slug );
                    }
                }
                update_option( self::OPTION_BASE_SLUG, $new_base_slug );

                // Update main page slug to match base slug
                $page_ids = get_option( 'fictop_system_page_ids', array() );
                if ( isset( $page_ids['main'] ) && $page_ids['main'] > 0 ) {
                    wp_update_post( array(
                        'ID'        => $page_ids['main'],
                        'post_name' => $new_base_slug,
                    ) );
                }

                $success_messages[] = __( 'Base slug saved.', 'fictopolis' );
            }
        }

        // 3. Save story path
        if ( isset( $_POST['fictop_story_path'] ) ) {
            $result = $this->save_slug_field( 'fictop_story_path', 'story_path', self::OPTION_STORY_PATH, __( 'Stories slug', 'fictopolis' ) );
            if ( $result ) {
                if ( isset( $result['error'] ) ) {
                    $errors[] = $result['error'];
                } elseif ( isset( $result['success'] ) ) {
                    $success_messages[] = $result['success'];
                    $story_path = sanitize_title( wp_unslash( $_POST['fictop_story_path'] ) );
                    $sync_result = $this->sync_story_path_to_stories_page( $story_path );
                    if ( is_wp_error( $sync_result ) ) {
                        $errors[] = sprintf(
                            /* translators: %s: error message */
                            __( 'Stories page slug sync failed: %s', 'fictopolis' ),
                            $sync_result->get_error_message()
                        );
                    }
                }
            }
        }

        // 4. Save dynamic page slugs individually (same pattern as story_path)

        // Dashboard
        if ( isset( $_POST['fictop_dashboard_slug'] ) ) {
            $result = $this->save_slug_field( 'fictop_dashboard_slug', 'dashboard', self::OPTION_DASHBOARD_SLUG, __( 'Dashboard slug', 'fictopolis' ) );
            if ( $result ) {
                if ( isset( $result['error'] ) ) {
                    $errors[] = $result['error'];
                } elseif ( isset( $result['success'] ) ) {
                    $success_messages[] = $result['success'];
                }
            }
        }

        // Series
        if ( isset( $_POST['fictop_series_slug'] ) ) {
            $result = $this->save_slug_field( 'fictop_series_slug', 'series', self::OPTION_SERIES_SLUG, __( 'Series slug', 'fictopolis' ) );
            if ( isset( $result['error'] ) ) {
                $errors[] = $result['error'];
            } elseif ( isset( $result['success'] ) ) {
                $success_messages[] = $result['success'];
            }
        }

        // Collections
        if ( isset( $_POST['fictop_collections_slug'] ) ) {
            $result = $this->save_slug_field( 'fictop_collections_slug', 'collection', self::OPTION_COLLECTIONS_SLUG, __( 'Collections slug', 'fictopolis' ) );
            if ( isset( $result['error'] ) ) {
                $errors[] = $result['error'];
            } elseif ( isset( $result['success'] ) ) {
                $success_messages[] = $result['success'];
            }
        }

        // Members
        if ( isset( $_POST['fictop_members_slug'] ) ) {
            $result = $this->save_slug_field( 'fictop_members_slug', 'members', self::OPTION_MEMBERS_SLUG, __( 'Members slug', 'fictopolis' ) );
            if ( $result ) {
                if ( isset( $result['error'] ) ) {
                    $errors[] = $result['error'];
                } elseif ( isset( $result['success'] ) ) {
                    $success_messages[] = $result['success'];
                }
            }
        }

        // 5. Save chapter slugs (prologue, chapter, epilogue) - grouped
        $chapter_slugs_input = array();
        $chapter_config = Fictop_URL_Schema::get_slugs_by_group( 'chapters' );

        foreach ( $chapter_config as $key => $config ) {
            $field_name = 'fictop_' . $key . '_slug';
            if ( isset( $_POST[ $field_name ] ) ) {
                $chapter_slugs_input[ $key ] = sanitize_title( wp_unslash( $_POST[ $field_name ] ) );
            }
        }

        // Check for duplicates
        if ( Fictop_URL_Schema::has_duplicates( $chapter_slugs_input ) ) {
            $errors[] = __( 'Chapter type slugs must be unique from each other.', 'fictopolis' );
        } else {
            // Validate and save each
            $all_valid = true;
            foreach ( $chapter_slugs_input as $key => $slug ) {
                $validation = $this->validate_slug( $slug, array( $key ) );
                if ( is_wp_error( $validation ) ) {
                    $errors[] = ucfirst( $key ) . ': ' . $validation->get_error_message();
                    $all_valid = false;
                }
            }

            if ( $all_valid ) {
                update_option( self::OPTION_CHAPTER_SLUGS, $chapter_slugs_input );
                $success_messages[] = __( 'Chapter URLs saved.', 'fictopolis' );
            }
        }

        // 6. Save system page slugs
        if ( isset( $_POST['fictop_system_page_slugs'] ) && is_array( $_POST['fictop_system_page_slugs'] ) ) {
            $old_slugs = get_option( 'fictop_system_page_slugs', array() );
            $page_slugs = array();
            $dynamic_page_slugs = array();

            if ( class_exists( 'Fictop_URL_Manager' ) ) {
                $dynamic_pages = Fictop_URL_Manager::get_instance()->get_dynamic_pages();
                $current_dynamic_slugs = Fictop_URL_Manager::get_instance()->get_slugs();
            } else {
                $dynamic_pages = array();
                $current_dynamic_slugs = array();
            }

            foreach ( array_map( 'sanitize_title', wp_unslash( (array) $_POST['fictop_system_page_slugs'] ) ) as $key => $slug ) {
                if ( ! empty( $slug ) ) {
                    // Track redirect if changed
                    if ( isset( $old_slugs[ $key ] ) && $old_slugs[ $key ] !== $slug && class_exists( 'Fictop_Slug_Tracker' ) ) {
                        Fictop_Slug_Tracker::add_manual_redirect( $old_slugs[ $key ], $slug );
                    }
                    $page_slugs[ $key ] = $slug;

                    // Handle dynamic pages
                    if ( in_array( $key, $dynamic_pages, true ) ) {
                        // Skip dashboard/search if already set from secondary paths
                        if ( $key === 'dashboard' && ! empty( $current_dynamic_slugs[ $key ] ) && $current_dynamic_slugs[ $key ] !== $slug ) {
                            continue;
                        }
                        $dynamic_page_slugs[ $key ] = $slug;
                    }
                }
            }

            update_option( 'fictop_system_page_slugs', $page_slugs );

            // Update dynamic pages
            if ( ! empty( $dynamic_page_slugs ) && class_exists( 'Fictop_URL_Manager' ) ) {
                Fictop_URL_Manager::get_instance()->update_slugs( array_merge( $current_dynamic_slugs, $dynamic_page_slugs ) );
            }

            // Recreate system pages with new slugs
            if ( class_exists( 'Fictop_Templates' ) ) {
                $base_slug = get_option( self::OPTION_BASE_SLUG, 'fanfiction' );
                Fictop_Templates::create_system_pages( $base_slug );
            }

            $success_messages[] = __( 'System page slugs saved.', 'fictopolis' );
        }

        // Finalize: Flush rewrite rules if changes were made
        if ( ! empty( $success_messages ) ) {
            $this->flush_all_rewrite_rules();
        }

        // Set transient messages
        if ( ! empty( $errors ) ) {
            set_transient( 'fictop_url_config_error', implode( '<br>', $errors ), 30 );
        }
        if ( ! empty( $success_messages ) ) {
            set_transient( 'fictop_url_config_success', implode( ' ', $success_messages ), 30 );
        }

        // Redirect back
        wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-settings&tab=url-name' ) );
        exit;
    }

    /**
     * Flush all rewrite rules immediately
     *
     * Helper method to register and flush all rewrite rules.
     *
     * @since 1.0.0
     * @return void
     */
    private function flush_all_rewrite_rules() {
        // Flush URL Manager cache (reloads all slugs)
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

        // Flush immediately
        flush_rewrite_rules();
    }

    /**
     * Delete a specific redirect
     *
     * Handles the deletion of a single redirect mapping.
     *
     * @since 1.0.0
     * @return void
     */
    public function delete_redirect() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ), esc_html__( 'Permission Denied', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Verify nonce
        $nonce_verified = false;

        if ( isset( $_GET['_wpnonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
            $nonce_verified = wp_verify_nonce( $nonce, 'fictop_delete_redirect' );
        }

        if ( ! $nonce_verified ) {
            wp_die( esc_html__( 'Security check failed.', 'fictopolis' ), esc_html__( 'Security Error', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Get the old slug to delete
        if ( ! isset( $_GET['old_slug'] ) ) {
            wp_die( esc_html__( 'Missing redirect identifier.', 'fictopolis' ), esc_html__( 'Invalid Request', 'fictopolis' ), array( 'response' => 400 ) );
        }

        $old_slug = sanitize_text_field( wp_unslash( $_GET['old_slug'] ) );

        // Delete the redirect
        if ( class_exists( 'Fictop_Slug_Tracker' ) ) {
            $deleted = Fictop_Slug_Tracker::delete_redirect( $old_slug );

            if ( $deleted ) {
                set_transient( 'fictop_url_config_success', __( 'Redirect deleted successfully.', 'fictopolis' ), 30 );
            } else {
                set_transient( 'fictop_url_config_error', __( 'Failed to delete redirect.', 'fictopolis' ), 30 );
            }
        }

        // Redirect back
        wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-settings&tab=url-name' ) );
        exit;
    }

    /**
     * Validate a slug
     *
     * Wrapper method that delegates to Fictop_URL_Schema.
     *
     * @since 1.0.0
     * @param string $slug The slug to validate.
     * @param array  $exclude Array of slug types to exclude from uniqueness check.
     * @return bool|WP_Error True if valid, WP_Error if invalid.
     */
    public static function validate_slug( $slug, $exclude = array() ) {
        return Fictop_URL_Schema::validate_slug( $slug, $exclude );
    }

    /**
     * Get all current slug settings
     *
     * Wrapper method that delegates to Fictop_URL_Schema.
     *
     * @since 1.0.0
     * @return array Array of current slug settings.
     */
    public static function get_current_slugs() {
        return Fictop_URL_Schema::get_current_slugs();
    }

    /**
     * Display admin notices
     *
     * Shows success, error, or warning messages based on transients set
     * during save operations.
     *
     * @since 1.0.0
     * @return void
     */
    public static function display_notices() {
        // Display success message
        $success = get_transient( 'fictop_url_config_success' );
        if ( $success ) {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo wp_kses_post( $success ); ?></p>
            </div>
            <?php
            delete_transient( 'fictop_url_config_success' );
        }

        // Display warning message
        $warning = get_transient( 'fictop_url_config_warning' );
        if ( $warning ) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p><?php echo wp_kses_post( $warning ); ?></p>
            </div>
            <?php
            delete_transient( 'fictop_url_config_warning' );
        }

        // Display error message
        $error = get_transient( 'fictop_url_config_error' );
        if ( $error ) {
            ?>
            <div class="notice error-message is-dismissible">
                <p><?php echo wp_kses_post( $error ); ?></p>
            </div>
            <?php
            delete_transient( 'fictop_url_config_error' );
        }
    }

    /**
     * Handle URL mode switching
     *
     * Switches between base slug and no base slug modes, rebuilds pages, and flushes rules.
     *
     * @since 1.0.0
     * @return void
     */
    public function switch_url_mode() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ), esc_html__( 'Permission Denied', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Verify nonce
        if ( ! isset( $_POST['fictop_url_mode_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_url_mode_nonce'] ) ), 'fictop_switch_url_mode' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'fictopolis' ), esc_html__( 'Security Error', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Get the new mode as int 0/1 (see save_wizard_url_settings for why
        // booleans must not be used here).
        $new_use_base_slug = ( isset( $_POST['fictop_use_base_slug'] ) && '1' === $_POST['fictop_use_base_slug'] ) ? 1 : 0;
        $old_use_base_slug = (int) get_option( 'fictop_use_base_slug', 1 );

        // Only proceed if mode is actually changing
        if ( $new_use_base_slug !== $old_use_base_slug ) {
            // Update the option
            update_option( 'fictop_use_base_slug', $new_use_base_slug );

            // Rebuild all system pages with new hierarchy
            $base_slug = get_option( self::OPTION_BASE_SLUG, 'fanfiction' );
            $rebuild_result = Fictop_Templates::create_system_pages( $base_slug );

            // Flush rewrite rules
            $this->flush_all_rewrite_rules();

            // Set success message
            $message = sprintf(
                /* translators: %s: new mode name */
                __( 'URL mode switched successfully to "%s". All pages have been rebuilt.', 'fictopolis' ),
                $new_use_base_slug ? __( 'Base Slug Mode', 'fictopolis' ) : __( 'Root URL Mode', 'fictopolis' )
            );
            set_transient( 'fictop_url_config_success', $message, 30 );

            // Add warning about broken links
            $warning = __( 'Note: Old followed links may be broken. Search engines will need to re-index your site.', 'fictopolis' );
            set_transient( 'fictop_url_config_warning', $warning, 30 );
        } else {
            set_transient( 'fictop_url_config_success', __( 'No changes made - mode is already set to the selected value.', 'fictopolis' ), 30 );
        }

        // Redirect back
        wp_safe_redirect( add_query_arg( array( 'page' => 'fictopolis-settings', 'tab' => 'url-name' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle 301 redirects for old base slug
     *
     * Checks if the current URL uses an old base slug and redirects to the
     * new slug with a 301 status code to maintain SEO.
     *
     * @since 1.0.0
     * @return void
     */
    public function handle_301_redirects() {
        $old_base_slug     = get_option( self::OPTION_OLD_BASE_SLUG );
        $current_base_slug = get_option( self::OPTION_BASE_SLUG, 'fanfiction' );

        // If no old slug or it's the same as current, nothing to do
        if ( empty( $old_base_slug ) || $old_base_slug === $current_base_slug ) {
            return;
        }

        // Get the current request URI
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

        // Check if the request starts with the old base slug
        $old_pattern = '/' . trim( $old_base_slug, '/' ) . '/';
        if ( strpos( $request_uri, $old_pattern ) === 1 ) { // Position 1 because of leading slash
            // Replace old slug with new slug
            $new_uri = str_replace( $old_pattern, '/' . trim( $current_base_slug, '/' ) . '/', $request_uri );
            $new_url = home_url( $new_uri );

            // Perform 301 redirect
            wp_safe_redirect( $new_url, 301 );
            exit;
        }
    }

    public static function render_url_mode_selection( $in_wizard = false ) {
        $use_base_slug = get_option( 'fictop_use_base_slug', true );
        ?>
        <div class="fictop-config-section" style="margin-bottom: 25px;">
            <div class="fictop-section-header" style="background: #2271b1; border-bottom: 1px solid #135e96;">
                <h3 style="color: #fff; margin: 0;"><?php esc_html_e( 'URL Strategy Mode', 'fictopolis' ); ?></h3>
                <p class="description" style="color: #fff; margin: 5px 0 0 0;">
                    <?php esc_html_e( 'Choose the fundamental structure for your fanfiction URLs.', 'fictopolis' ); ?>
                </p>
            </div>
            <div class="fictop-section-content">
                <?php if ( ! $in_wizard ) : ?>
                    <?php wp_nonce_field( 'fictop_switch_url_mode', 'fictop_url_mode_nonce' ); ?>
                    <input type="hidden" name="action" value="fictop_switch_url_mode">
                <?php endif; ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'URL Mode', 'fictopolis' ); ?></th>
                        <td>
                            <label style="display: block; margin-bottom: 15px;">
                                <input type="radio" name="fictop_use_base_slug" value="1" <?php checked( $use_base_slug, true ); ?>>
                                <strong><?php esc_html_e( 'Use a Base Slug', 'fictopolis' ); ?></strong>
                                <br>
                                <span class="description" style="margin-left: 24px;">
                                    <?php esc_html_e( 'Isolate the fanfiction pages from other Wordpress pages by using a base slug', 'fictopolis' ); ?>
                                </span>
                            </label>

                            <label style="display: block;">
                                <input type="radio" name="fictop_use_base_slug" value="0" <?php checked( $use_base_slug, false ); ?>>
                                <strong><?php esc_html_e( "Don't use a Base Slug", 'fictopolis' ); ?></strong>
                                <br>
                                <span class="description" style="margin-left: 24px;">
                                    <?php esc_html_e( 'Plugin pages live at the wordpress root URL. This may conflict with other pages if they share a similar name.', 'fictopolis' ); ?>
                                </span>
                            </label>
                        </td>
                    </tr>
                </table>

                <?php if ( ! $in_wizard ) : ?>
                <div class="notice notice-warning inline" style="margin: 20px 0;">
                    <p>
                        <strong><?php esc_html_e( 'Warning:', 'fictopolis' ); ?></strong>
                        <?php esc_html_e( 'Switching URL modes will rebuild all system pages and change your site structure. This will result in:', 'fictopolis' ); ?>
                    </p>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li><?php esc_html_e( 'Broken followed links for users', 'fictopolis' ); ?></li>
                        <li><?php esc_html_e( 'Search engines will need to re-index your entire site', 'fictopolis' ); ?></li>
                        <li><?php esc_html_e( 'Temporary disruption to site navigation', 'fictopolis' ); ?></li>
                    </ul>
                    <p>
                        <?php esc_html_e( 'Only switch URL mode if you are ok with this.', 'fictopolis' ); ?>
                    </p>
                </div>

                <p>
                    <button type="submit" class="button button-primary" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to switch URL modes? This will rebuild all pages and may temporarily break site navigation.', 'fictopolis' ) ); ?>');">
                        <?php esc_html_e( 'Switch Mode and Rebuild Pages', 'fictopolis' ); ?>
                    </button>
                </p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public static function render_homepage_settings( $in_wizard = false ) {
        $main_page_mode     = get_option( 'fictop_main_page_mode', 'custom_homepage' );
        $homepage_source    = get_option( 'fictop_homepage_source', 'fictopolis_page' );
        $homepage_source_id = (int) get_option( 'fictop_homepage_source_id', 0 );

        // Determine currently selected dropdown value
        $selected_value = 'fictopolis_page';
        if ( 'wordpress_archive' === $homepage_source ) {
            $selected_value = 'wordpress_archive';
        } elseif ( 'existing_page' === $homepage_source && $homepage_source_id > 0 ) {
            $selected_value = 'page:' . $homepage_source_id;
        }

        // Query existing pages for dropdown (exclude plugin-managed pages)
        $system_page_ids = array_values( get_option( 'fictop_system_page_ids', array() ) );
        $pages           = get_posts(
            array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'exclude'        => $system_page_ids,
            )
        );
        ?>
		<div class="fictop-wizard-welcome">
			<?php if ( $in_wizard ) : ?>
			<div class="fictop-wizard-welcome-icon">
				<span class="dashicons dashicons-book-alt" style="font-size: 80px; width: 80px; height: 80px;"></span>
			</div>
			<?php endif; ?>

			<div style="margin-bottom: 30px; padding: 20px; border: 1px solid #ddd; background: #f9f9f9;">
				<h3 style="margin-top: 0;"><?php esc_html_e( 'Homepage', 'fictopolis' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Choose whether your homepage shows the story archive or a custom homepage.', 'fictopolis' ); ?>
				</p>

				<div style="margin-top: 15px; display: flex; gap: 20px;">
					<label style="flex: 1; display: block; padding: 15px; border: 2px solid #ddd; background: #fff; cursor: pointer;">
						<input
							type="radio"
							name="fictop_main_page_mode"
							value="custom_homepage"
							<?php checked( $main_page_mode, 'custom_homepage' ); ?>
							style="margin-right: 10px;"
						>
						<strong><?php esc_html_e( 'A Custom Page', 'fictopolis' ); ?></strong>
						<br>
						<span class="description" style="margin-left: 24px;">
							<?php esc_html_e( 'Select a specific page to act as the homepage.', 'fictopolis' ); ?>
						</span>
						<div id="fictop-homepage-source-wrapper" style="margin-left: 24px; margin-top: 10px; margin-bottom: 15px;">
							<label for="fictop_homepage_source_select" style="font-weight: bold; margin-bottom: 5px; display: block;">
								<?php esc_html_e( 'Homepage Source:', 'fictopolis' ); ?>
							</label>
							<select id="fictop_homepage_source_select" name="fictop_homepage_source_select" style="margin-top: 8px; min-width: 300px;">
								<option value="fictopolis_page" <?php selected( $selected_value, 'fictopolis_page' ); ?>>
									<?php esc_html_e( 'Fanfiction Homepage (default)', 'fictopolis' ); ?>
								</option>
								<option value="wordpress_archive" <?php selected( $selected_value, 'wordpress_archive' ); ?>>
									<?php esc_html_e( 'WordPress Post Archive (Native)', 'fictopolis' ); ?>
								</option>
								<?php if ( ! empty( $pages ) ) : ?>
								<optgroup label="<?php esc_attr_e( 'Existing Page', 'fictopolis' ); ?>">
									<?php foreach ( $pages as $page ) : ?>
									<option value="page:<?php echo esc_attr( $page->ID ); ?>" <?php selected( $selected_value, 'page:' . $page->ID ); ?>>
										<?php echo esc_html( $page->post_title ); ?>
									</option>
									<?php endforeach; ?>
								</optgroup>
								<?php endif; ?>
							</select>
						</div>
					</label>

					<label style="flex: 1; display: block; padding: 15px; border: 2px solid #ddd; background: #fff; cursor: pointer;">
						<input
							type="radio"
							name="fictop_main_page_mode"
							value="stories_homepage"
							<?php checked( $main_page_mode, 'stories_homepage' ); ?>
							style="margin-right: 10px;"
						>
						<strong><?php esc_html_e( 'Stories Archive', 'fictopolis' ); ?></strong>
						<br>
						<span class="description" style="margin-left: 24px;">
							<?php esc_html_e( 'The homepage will directly display the story listing archive.', 'fictopolis' ); ?>
						</span>
					</label>
				</div>
			</div>
		</div>
		<?php
		fictop_enqueue_script( 'admin/homepage-source', array( 'jquery' ) );
    }

    /**
     * Save homepage settings with WordPress native homepage configuration.
     * Handles admin_post_fictop_save_homepage action from URL settings page.
     *
     * @since 1.0.0
     * @return void
     */
    public function save_homepage() {
        // Check user capabilities
        if ( ! current_user_can( 'manage_fictopolis_settings' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'fictopolis' ), esc_html__( 'Permission Denied', 'fictopolis' ), array( 'response' => 403 ) );
        }

        // Verify nonce
        if ( ! isset( $_POST['fictop_homepage_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fictop_homepage_nonce'] ) ), 'fictop_save_homepage' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'fictopolis' ), esc_html__( 'Security Error', 'fictopolis' ), array( 'response' => 403 ) );
        }

        $previous_content = Fictop_Templates::get_main_page_content();

        // Save main page mode
        $main_page_mode = '';
        if ( isset( $_POST['fictop_main_page_mode'] ) ) {
            $main_page_mode = sanitize_text_field( wp_unslash( $_POST['fictop_main_page_mode'] ) );
            if ( in_array( $main_page_mode, array( 'stories_homepage', 'custom_homepage' ), true ) ) {
                update_option( 'fictop_main_page_mode', $main_page_mode );
            }
        }

        // Only process homepage source if custom_homepage mode
        if ( 'custom_homepage' === $main_page_mode ) {
            if ( isset( $_POST['fictop_homepage_source_select'] ) ) {
                $source = sanitize_text_field( wp_unslash( $_POST['fictop_homepage_source_select'] ) );

                if ( 'fictopolis_page' === $source ) {
                    update_option( 'fictop_homepage_source', 'fictopolis_page' );
                    update_option( 'fictop_homepage_source_id', 0 );
                } elseif ( 'wordpress_archive' === $source ) {
                    update_option( 'fictop_homepage_source', 'wordpress_archive' );
                    update_option( 'fictop_homepage_source_id', 0 );
                } elseif ( preg_match( '/^page:(\d+)$/', $source, $matches ) ) {
                    $post_id = (int) $matches[1];
                    $post = get_post( $post_id );
                    if ( $post && 'publish' === $post->post_status && 'page' === $post->post_type ) {
                        update_option( 'fictop_homepage_source', 'existing_page' );
                        update_option( 'fictop_homepage_source_id', $post_id );
                    }
                }
            }
        }

        Fictop_Templates::update_main_page_content( $previous_content );

        // Use helper to sync WordPress homepage settings
        if ( class_exists( 'Fictop_Homepage_State' ) ) {
            Fictop_Homepage_State::sync_homepage_settings();
        }

        // Set success message
        set_transient( 'fictop_url_config_success', __( 'Homepage settings saved successfully.', 'fictopolis' ), 30 );

        // Redirect back
        wp_safe_redirect( admin_url( 'admin.php?page=fictopolis-settings&tab=url-name' ) );
        exit;
    }
} // Class closing brace
