<?php
/**
 * License Manager Class
 *
 * Handles storage, encryption, and retrieval of license keys
 */

if (!defined('ABSPATH')) {
    exit;
}

class BB_Toolbox_License_Manager {

    /**
     * Single instance
     */
    private static $instance = null;

    /**
     * Supported plugins configuration
     */
    private $supported_plugins = [];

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
        $this->init_supported_plugins();
    }

    /**
     * Initialize supported plugins configuration
     */
    private function init_supported_plugins() {
        $this->supported_plugins = [
            'acf_pro' => [
                'name'        => 'Advanced Custom Fields PRO',
                'slug'        => 'acf_pro',
                'plugin_file' => 'advanced-custom-fields-pro/acf.php',
                'constant'    => 'ACF_PRO_LICENSE',
                'docs_url'    => 'https://www.advancedcustomfields.com/resources/license-activations/',
                'icon'        => 'dashicons-welcome-widgets-menus',
            ],
            'wpmdb_pro' => [
                'name'        => 'WP Migrate DB Pro',
                'slug'        => 'wpmdb_pro',
                'plugin_file' => 'wp-migrate-db-pro/wp-migrate-db-pro.php',
                'constant'    => 'WPMDB_LICENCE',
                'docs_url'    => 'https://deliciousbrains.com/wp-migrate-db-pro/doc/activating-license/',
                'icon'        => 'dashicons-database',
            ],
            'admin_columns_pro' => [
                'name'        => 'Admin Columns Pro',
                'slug'        => 'admin_columns_pro',
                'plugin_file' => 'admin-columns-pro/admin-columns-pro.php',
                'constant'    => 'ACP_LICENCE',
                'docs_url'    => 'https://docs.admincolumns.com/article/60-how-to-define-your-license-key-in-your-wp-config-php',
                'icon'        => 'dashicons-editor-table',
            ],
        ];

        // Allow filtering of supported plugins
        $this->supported_plugins = apply_filters('bb_toolbox_supported_plugins', $this->supported_plugins);
    }

    /**
     * Get all supported plugins
     */
    public function get_supported_plugins() {
        return $this->supported_plugins;
    }

    /**
     * Get a specific plugin config
     */
    public function get_plugin_config($slug) {
        return isset($this->supported_plugins[$slug]) ? $this->supported_plugins[$slug] : null;
    }

    /**
     * Check if a plugin is installed
     */
    public function is_plugin_installed($slug) {
        $config = $this->get_plugin_config($slug);
        if (!$config) {
            return false;
        }

        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();
        return isset($plugins[$config['plugin_file']]);
    }

    /**
     * Check if a plugin is active
     */
    public function is_plugin_active($slug) {
        $config = $this->get_plugin_config($slug);
        if (!$config) {
            return false;
        }

        return is_plugin_active($config['plugin_file']);
    }

    /**
     * Get encryption key
     */
    private function get_encryption_key() {
        $key = get_option('bb_toolbox_encryption_key');
        if (!$key) {
            $key = wp_generate_password(32, true, true);
            update_option('bb_toolbox_encryption_key', $key);
        }
        return $key;
    }

    /**
     * Encrypt a license key
     */
    public function encrypt($value) {
        if (empty($value)) {
            return '';
        }

        $key = $this->get_encryption_key();

        // Use WordPress's built-in authentication salt for additional entropy
        $salt = defined('AUTH_SALT') ? AUTH_SALT : 'bb-toolbox-default-salt';
        $key = hash('sha256', $key . $salt, true);

        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);

        return base64_encode($iv . '::' . $encrypted);
    }

    /**
     * Decrypt a license key
     */
    public function decrypt($value) {
        if (empty($value)) {
            return '';
        }

        $key = $this->get_encryption_key();
        $salt = defined('AUTH_SALT') ? AUTH_SALT : 'bb-toolbox-default-salt';
        $key = hash('sha256', $key . $salt, true);

        $decoded = base64_decode($value);
        if (strpos($decoded, '::') === false) {
            return ''; // Invalid format
        }

        list($iv, $encrypted) = explode('::', $decoded, 2);

        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }

    /**
     * Save a license key
     */
    public function save_license($slug, $license_key) {
        $licenses = get_option('bb_toolbox_licenses', []);

        if (empty($license_key)) {
            unset($licenses[$slug]);
        } else {
            $licenses[$slug] = $this->encrypt($license_key);
        }

        update_option('bb_toolbox_licenses', $licenses);

        // Clear any cached license data for this plugin
        do_action('bb_toolbox_license_saved', $slug, $license_key);

        return true;
    }

    /**
     * Get a license key (decrypted)
     */
    public function get_license($slug) {
        $licenses = get_option('bb_toolbox_licenses', []);

        if (!isset($licenses[$slug]) || empty($licenses[$slug])) {
            return '';
        }

        return $this->decrypt($licenses[$slug]);
    }

    /**
     * Get all licenses (decrypted)
     */
    public function get_all_licenses() {
        $licenses = get_option('bb_toolbox_licenses', []);
        $decrypted = [];

        foreach ($licenses as $slug => $encrypted) {
            $decrypted[$slug] = $this->decrypt($encrypted);
        }

        return $decrypted;
    }

    /**
     * Delete a license key
     */
    public function delete_license($slug) {
        return $this->save_license($slug, '');
    }

    /**
     * Check if a license key is stored
     */
    public function has_license($slug) {
        $license = $this->get_license($slug);
        return !empty($license);
    }

    /**
     * Mask a license key for display
     */
    public function mask_license($license_key) {
        if (empty($license_key)) {
            return '';
        }

        $length = strlen($license_key);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        $visible_start = 4;
        $visible_end = 4;
        $masked_length = $length - $visible_start - $visible_end;

        return substr($license_key, 0, $visible_start)
            . str_repeat('*', $masked_length)
            . substr($license_key, -$visible_end);
    }

    /**
     * Get license status for a plugin
     */
    public function get_license_status($slug) {
        $has_license = $this->has_license($slug);
        $is_installed = $this->is_plugin_installed($slug);
        $is_active = $this->is_plugin_active($slug);

        return [
            'has_license'  => $has_license,
            'is_installed' => $is_installed,
            'is_active'    => $is_active,
            'status'       => $this->determine_status($has_license, $is_installed, $is_active),
        ];
    }

    /**
     * Determine overall status
     */
    private function determine_status($has_license, $is_installed, $is_active) {
        if (!$is_installed) {
            return 'not_installed';
        }

        if (!$is_active) {
            return 'inactive';
        }

        if (!$has_license) {
            return 'needs_license';
        }

        return 'licensed';
    }
}
