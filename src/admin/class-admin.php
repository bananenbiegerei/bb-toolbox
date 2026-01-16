<?php
/**
 * Admin Class
 *
 * Handles the admin interface for BB Toolbox
 */

if (!defined('ABSPATH')) {
    exit;
}

class BB_Toolbox_Admin {

    /**
     * Single instance
     */
    private static $instance = null;

    /**
     * License manager instance
     */
    private $license_manager;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->license_manager = BB_Toolbox_License_Manager::get_instance();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_ajax_bb_toolbox_save_license', [$this, 'ajax_save_license']);
        add_action('wp_ajax_bb_toolbox_delete_license', [$this, 'ajax_delete_license']);
        add_action('admin_init', [$this, 'handle_form_submission']);
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('BB Toolbox', 'bb-toolbox'),
            __('BB Toolbox', 'bb-toolbox'),
            'manage_options',
            'bb-toolbox',
            [$this, 'render_dashboard_page'],
            'dashicons-admin-tools',
            80
        );

        add_submenu_page(
            'bb-toolbox',
            __('License Manager', 'bb-toolbox'),
            __('License Manager', 'bb-toolbox'),
            'manage_options',
            'bb-toolbox-licenses',
            [$this, 'render_license_page']
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our pages
        if (strpos($hook, 'bb-toolbox') === false) {
            return;
        }

        wp_enqueue_style(
            'bb-toolbox-admin',
            BB_TOOLBOX_PLUGIN_URL . 'assets/css/admin.css',
            [],
            BB_TOOLBOX_VERSION
        );

        wp_enqueue_script(
            'bb-toolbox-admin',
            BB_TOOLBOX_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            BB_TOOLBOX_VERSION,
            true
        );

        wp_localize_script('bb-toolbox-admin', 'bbToolbox', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('bb_toolbox_nonce'),
            'strings' => [
                'saving'        => __('Saving...', 'bb-toolbox'),
                'saved'         => __('License saved!', 'bb-toolbox'),
                'deleted'       => __('License deleted!', 'bb-toolbox'),
                'error'         => __('An error occurred. Please try again.', 'bb-toolbox'),
                'confirmDelete' => __('Are you sure you want to delete this license?', 'bb-toolbox'),
            ],
        ]);
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard_page() {
        $plugins = $this->license_manager->get_supported_plugins();
        ?>
        <div class="wrap bb-toolbox-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <div class="bb-toolbox-dashboard">
                <div class="bb-toolbox-card bb-toolbox-welcome">
                    <h2><?php _e('Welcome to BB Toolbox', 'bb-toolbox'); ?></h2>
                    <p><?php _e('A collection of tools to help manage your WordPress site more efficiently.', 'bb-toolbox'); ?></p>
                </div>

                <div class="bb-toolbox-card">
                    <h2><?php _e('License Overview', 'bb-toolbox'); ?></h2>
                    <p><?php _e('Quick overview of your premium plugin licenses.', 'bb-toolbox'); ?></p>

                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Plugin', 'bb-toolbox'); ?></th>
                                <th><?php _e('Installed', 'bb-toolbox'); ?></th>
                                <th><?php _e('Active', 'bb-toolbox'); ?></th>
                                <th><?php _e('License', 'bb-toolbox'); ?></th>
                                <th><?php _e('Status', 'bb-toolbox'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plugins as $slug => $plugin) :
                                $status = $this->license_manager->get_license_status($slug);
                            ?>
                            <tr>
                                <td>
                                    <span class="dashicons <?php echo esc_attr($plugin['icon']); ?>"></span>
                                    <?php echo esc_html($plugin['name']); ?>
                                </td>
                                <td>
                                    <?php if ($status['is_installed']) : ?>
                                        <span class="bb-toolbox-status-yes"><?php _e('Yes', 'bb-toolbox'); ?></span>
                                    <?php else : ?>
                                        <span class="bb-toolbox-status-no"><?php _e('No', 'bb-toolbox'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status['is_active']) : ?>
                                        <span class="bb-toolbox-status-yes"><?php _e('Yes', 'bb-toolbox'); ?></span>
                                    <?php else : ?>
                                        <span class="bb-toolbox-status-no"><?php _e('No', 'bb-toolbox'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status['has_license']) : ?>
                                        <span class="bb-toolbox-status-yes"><?php _e('Stored', 'bb-toolbox'); ?></span>
                                    <?php else : ?>
                                        <span class="bb-toolbox-status-no"><?php _e('Not set', 'bb-toolbox'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $this->render_status_badge($status['status']); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p class="bb-toolbox-manage-link">
                        <a href="<?php echo admin_url('admin.php?page=bb-toolbox-licenses'); ?>" class="button button-primary">
                            <?php _e('Manage Licenses', 'bb-toolbox'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render license management page
     */
    public function render_license_page() {
        $plugins = $this->license_manager->get_supported_plugins();
        $message = '';

        // Check for success/error messages
        if (isset($_GET['message'])) {
            switch ($_GET['message']) {
                case 'saved':
                    $message = '<div class="notice notice-success is-dismissible"><p>' . __('License saved successfully!', 'bb-toolbox') . '</p></div>';
                    break;
                case 'deleted':
                    $message = '<div class="notice notice-success is-dismissible"><p>' . __('License deleted successfully!', 'bb-toolbox') . '</p></div>';
                    break;
                case 'error':
                    $message = '<div class="notice notice-error is-dismissible"><p>' . __('An error occurred. Please try again.', 'bb-toolbox') . '</p></div>';
                    break;
            }
        }
        ?>
        <div class="wrap bb-toolbox-wrap">
            <h1><?php _e('License Manager', 'bb-toolbox'); ?></h1>

            <?php echo $message; ?>

            <div class="bb-toolbox-intro">
                <p><?php _e('Manage your premium plugin license keys below. Licenses are stored securely in the database with encryption.', 'bb-toolbox'); ?></p>
            </div>

            <div class="bb-toolbox-licenses">
                <?php foreach ($plugins as $slug => $plugin) :
                    $status = $this->license_manager->get_license_status($slug);
                    $license = $this->license_manager->get_license($slug);
                    $masked_license = $this->license_manager->mask_license($license);
                ?>
                <div class="bb-toolbox-license-card" data-plugin="<?php echo esc_attr($slug); ?>">
                    <div class="bb-toolbox-license-header">
                        <span class="dashicons <?php echo esc_attr($plugin['icon']); ?>"></span>
                        <h3><?php echo esc_html($plugin['name']); ?></h3>
                        <?php echo $this->render_status_badge($status['status']); ?>
                    </div>

                    <div class="bb-toolbox-license-body">
                        <div class="bb-toolbox-plugin-info">
                            <span class="bb-toolbox-info-item">
                                <strong><?php _e('Installed:', 'bb-toolbox'); ?></strong>
                                <?php echo $status['is_installed'] ? __('Yes', 'bb-toolbox') : __('No', 'bb-toolbox'); ?>
                            </span>
                            <span class="bb-toolbox-info-item">
                                <strong><?php _e('Active:', 'bb-toolbox'); ?></strong>
                                <?php echo $status['is_active'] ? __('Yes', 'bb-toolbox') : __('No', 'bb-toolbox'); ?>
                            </span>
                            <span class="bb-toolbox-info-item">
                                <strong><?php _e('Constant:', 'bb-toolbox'); ?></strong>
                                <code><?php echo esc_html($plugin['constant']); ?></code>
                            </span>
                        </div>

                        <form class="bb-toolbox-license-form" method="post" action="">
                            <?php wp_nonce_field('bb_toolbox_save_license_' . $slug, 'bb_toolbox_nonce'); ?>
                            <input type="hidden" name="plugin_slug" value="<?php echo esc_attr($slug); ?>">
                            <input type="hidden" name="action" value="bb_toolbox_save_license">

                            <div class="bb-toolbox-form-row">
                                <label for="license_<?php echo esc_attr($slug); ?>">
                                    <?php _e('License Key', 'bb-toolbox'); ?>
                                </label>
                                <div class="bb-toolbox-input-group">
                                    <input
                                        type="password"
                                        id="license_<?php echo esc_attr($slug); ?>"
                                        name="license_key"
                                        class="regular-text bb-toolbox-license-input"
                                        value="<?php echo esc_attr($license); ?>"
                                        placeholder="<?php echo $license ? esc_attr($masked_license) : esc_attr__('Enter license key...', 'bb-toolbox'); ?>"
                                        autocomplete="off"
                                    >
                                    <button type="button" class="button bb-toolbox-toggle-visibility" title="<?php esc_attr_e('Toggle visibility', 'bb-toolbox'); ?>">
                                        <span class="dashicons dashicons-visibility"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="bb-toolbox-form-actions">
                                <button type="submit" class="button button-primary bb-toolbox-save-btn">
                                    <?php _e('Save License', 'bb-toolbox'); ?>
                                </button>

                                <?php if ($license) : ?>
                                <button type="button" class="button bb-toolbox-delete-btn" data-plugin="<?php echo esc_attr($slug); ?>">
                                    <?php _e('Delete', 'bb-toolbox'); ?>
                                </button>
                                <?php endif; ?>

                                <a href="<?php echo esc_url($plugin['docs_url']); ?>" target="_blank" class="button bb-toolbox-docs-btn">
                                    <?php _e('Documentation', 'bb-toolbox'); ?>
                                    <span class="dashicons dashicons-external"></span>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="bb-toolbox-help-section">
                <h2><?php _e('How It Works', 'bb-toolbox'); ?></h2>
                <ol>
                    <li><?php _e('Enter your license key for each premium plugin above.', 'bb-toolbox'); ?></li>
                    <li><?php _e('The license is encrypted and stored securely in the database.', 'bb-toolbox'); ?></li>
                    <li><?php _e('BB Toolbox automatically activates the license when the plugin loads.', 'bb-toolbox'); ?></li>
                </ol>

                <h3><?php _e('Supported Activation Methods', 'bb-toolbox'); ?></h3>
                <ul>
                    <li><strong>ACF Pro:</strong> <?php _e('Uses ACF_PRO_LICENSE constant', 'bb-toolbox'); ?></li>
                    <li><strong>WP Migrate DB Pro:</strong> <?php _e('Uses WPMDB_LICENCE constant', 'bb-toolbox'); ?></li>
                    <li><strong>Admin Columns Pro:</strong> <?php _e('Uses ACP_LICENCE constant', 'bb-toolbox'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }

    /**
     * Render status badge
     */
    private function render_status_badge($status) {
        $badges = [
            'licensed'      => '<span class="bb-toolbox-badge bb-toolbox-badge-success">' . __('Licensed', 'bb-toolbox') . '</span>',
            'needs_license' => '<span class="bb-toolbox-badge bb-toolbox-badge-warning">' . __('Needs License', 'bb-toolbox') . '</span>',
            'inactive'      => '<span class="bb-toolbox-badge bb-toolbox-badge-info">' . __('Plugin Inactive', 'bb-toolbox') . '</span>',
            'not_installed' => '<span class="bb-toolbox-badge bb-toolbox-badge-muted">' . __('Not Installed', 'bb-toolbox') . '</span>',
        ];

        return isset($badges[$status]) ? $badges[$status] : '';
    }

    /**
     * Handle form submission
     */
    public function handle_form_submission() {
        if (!isset($_POST['action']) || $_POST['action'] !== 'bb_toolbox_save_license') {
            return;
        }

        $slug = isset($_POST['plugin_slug']) ? sanitize_key($_POST['plugin_slug']) : '';

        if (!wp_verify_nonce($_POST['bb_toolbox_nonce'], 'bb_toolbox_save_license_' . $slug)) {
            wp_die(__('Security check failed.', 'bb-toolbox'));
        }

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'bb-toolbox'));
        }

        $license_key = isset($_POST['license_key']) ? sanitize_text_field($_POST['license_key']) : '';

        $result = $this->license_manager->save_license($slug, $license_key);

        $redirect_url = add_query_arg([
            'page'    => 'bb-toolbox-licenses',
            'message' => $result ? 'saved' : 'error',
        ], admin_url('admin.php'));

        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * AJAX: Save license
     */
    public function ajax_save_license() {
        check_ajax_referer('bb_toolbox_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'bb-toolbox')]);
        }

        $slug = isset($_POST['plugin_slug']) ? sanitize_key($_POST['plugin_slug']) : '';
        $license_key = isset($_POST['license_key']) ? sanitize_text_field($_POST['license_key']) : '';

        if (empty($slug)) {
            wp_send_json_error(['message' => __('Invalid plugin.', 'bb-toolbox')]);
        }

        $result = $this->license_manager->save_license($slug, $license_key);

        if ($result) {
            wp_send_json_success([
                'message'     => __('License saved successfully!', 'bb-toolbox'),
                'has_license' => !empty($license_key),
            ]);
        }

        wp_send_json_error(['message' => __('Failed to save license.', 'bb-toolbox')]);
    }

    /**
     * AJAX: Delete license
     */
    public function ajax_delete_license() {
        check_ajax_referer('bb_toolbox_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'bb-toolbox')]);
        }

        $slug = isset($_POST['plugin_slug']) ? sanitize_key($_POST['plugin_slug']) : '';

        if (empty($slug)) {
            wp_send_json_error(['message' => __('Invalid plugin.', 'bb-toolbox')]);
        }

        $result = $this->license_manager->delete_license($slug);

        if ($result) {
            wp_send_json_success(['message' => __('License deleted successfully!', 'bb-toolbox')]);
        }

        wp_send_json_error(['message' => __('Failed to delete license.', 'bb-toolbox')]);
    }
}
