<?php
/**
 * License Activators Class
 *
 * Handles programmatic activation of licenses for supported plugins
 */

if (!defined('ABSPATH')) {
    exit;
}

class BB_Toolbox_License_Activators {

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
        $this->init_activators();
    }

    /**
     * Initialize all license activators
     */
    private function init_activators() {
        // ACF Pro
        $this->init_acf_pro_activator();

        // WP Migrate DB Pro
        $this->init_wpmdb_pro_activator();

        // Admin Columns Pro
        $this->init_admin_columns_pro_activator();

        // Allow other plugins to hook in
        do_action('bb_toolbox_init_activators', $this);
    }

    /**
     * ACF Pro License Activator
     *
     * ACF Pro uses the ACF_PRO_LICENSE constant or the pre_option filter
     */
    private function init_acf_pro_activator() {
        // Method 1: Define constant early (preferred)
        add_action('muplugins_loaded', [$this, 'maybe_define_acf_constant'], 1);
        add_action('plugins_loaded', [$this, 'maybe_define_acf_constant'], 1);

        // Method 2: Filter the license option
        add_filter('pre_option_acf_pro_license', [$this, 'filter_acf_pro_license']);

        // Method 3: Use ACF settings filter (legacy)
        add_filter('acf/settings/license', [$this, 'get_acf_license_for_filter']);
    }

    /**
     * Maybe define ACF_PRO_LICENSE constant
     */
    public function maybe_define_acf_constant() {
        if (defined('ACF_PRO_LICENSE')) {
            return;
        }

        $license = $this->license_manager->get_license('acf_pro');
        if (!empty($license)) {
            define('ACF_PRO_LICENSE', $license);
        }
    }

    /**
     * Filter ACF Pro license option
     */
    public function filter_acf_pro_license($value) {
        $license = $this->license_manager->get_license('acf_pro');

        if (empty($license)) {
            return $value;
        }

        // ACF expects a base64 encoded JSON string
        $license_data = [
            'key' => $license,
            'url' => home_url(),
        ];

        return base64_encode(maybe_serialize($license_data));
    }

    /**
     * Get ACF license for settings filter
     */
    public function get_acf_license_for_filter($license) {
        $stored_license = $this->license_manager->get_license('acf_pro');

        if (!empty($stored_license)) {
            return $stored_license;
        }

        return $license;
    }

    /**
     * WP Migrate DB Pro License Activator
     *
     * WPMDB uses the WPMDB_LICENCE constant
     */
    private function init_wpmdb_pro_activator() {
        // Define constant early
        add_action('muplugins_loaded', [$this, 'maybe_define_wpmdb_constant'], 1);
        add_action('plugins_loaded', [$this, 'maybe_define_wpmdb_constant'], 1);

        // Filter the license option
        add_filter('pre_option_wpmdb_licence', [$this, 'filter_wpmdb_license']);
    }

    /**
     * Maybe define WPMDB_LICENCE constant
     */
    public function maybe_define_wpmdb_constant() {
        if (defined('WPMDB_LICENCE')) {
            return;
        }

        $license = $this->license_manager->get_license('wpmdb_pro');
        if (!empty($license)) {
            define('WPMDB_LICENCE', $license);
        }
    }

    /**
     * Filter WPMDB license option
     */
    public function filter_wpmdb_license($value) {
        $license = $this->license_manager->get_license('wpmdb_pro');

        if (!empty($license)) {
            return $license;
        }

        return $value;
    }

    /**
     * Admin Columns Pro License Activator
     *
     * ACP uses the ACP_LICENCE constant
     */
    private function init_admin_columns_pro_activator() {
        // Define constant early
        add_action('muplugins_loaded', [$this, 'maybe_define_acp_constant'], 1);
        add_action('plugins_loaded', [$this, 'maybe_define_acp_constant'], 1);

        // Filter the license option
        add_filter('pre_option_cpupdate_cac-pro', [$this, 'filter_acp_license']);
    }

    /**
     * Maybe define ACP_LICENCE constant
     */
    public function maybe_define_acp_constant() {
        if (defined('ACP_LICENCE')) {
            return;
        }

        $license = $this->license_manager->get_license('admin_columns_pro');
        if (!empty($license)) {
            define('ACP_LICENCE', $license);
        }
    }

    /**
     * Filter Admin Columns Pro license option
     */
    public function filter_acp_license($value) {
        $license = $this->license_manager->get_license('admin_columns_pro');

        if (!empty($license)) {
            return $license;
        }

        return $value;
    }

    /**
     * Get the license manager instance
     */
    public function get_license_manager() {
        return $this->license_manager;
    }
}
