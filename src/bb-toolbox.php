<?php
/**
 * Plugin Name: BB Toolbox
 * Plugin URI: https://your-domain.com/bb-toolbox
 * Description: A collection of tools for managing WordPress sites, including license management for premium plugins.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://your-domain.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bb-toolbox
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('BB_TOOLBOX_VERSION', '1.0.0');
define('BB_TOOLBOX_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BB_TOOLBOX_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BB_TOOLBOX_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main BB Toolbox class
 */
final class BB_Toolbox {

    /**
     * Single instance
     */
    private static $instance = null;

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
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once BB_TOOLBOX_PLUGIN_DIR . 'includes/class-license-manager.php';
        require_once BB_TOOLBOX_PLUGIN_DIR . 'includes/class-license-activators.php';

        if (is_admin()) {
            require_once BB_TOOLBOX_PLUGIN_DIR . 'admin/class-admin.php';
        }
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', [$this, 'init']);
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize license manager
        BB_Toolbox_License_Manager::get_instance();

        // Initialize license activators
        BB_Toolbox_License_Activators::get_instance();

        // Initialize admin
        if (is_admin()) {
            BB_Toolbox_Admin::get_instance();
        }
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create encryption key if it doesn't exist
        if (!get_option('bb_toolbox_encryption_key')) {
            update_option('bb_toolbox_encryption_key', wp_generate_password(32, true, true));
        }

        // Set default options
        if (!get_option('bb_toolbox_licenses')) {
            update_option('bb_toolbox_licenses', []);
        }

        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize the plugin
BB_Toolbox::get_instance();
