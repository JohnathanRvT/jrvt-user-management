<?php
/**
 * Plugin Name: JRVT User Management
 * Plugin URI: https://jrvt.co.za/plugins/jrvt-user-management
 * Description: Adds tools to the admin user list to easily copy a password reset link and merge duplicate user accounts, including their WooCommerce orders and posts.
 * Version: 1.1.0
 * Author: Johnathan Van Tonder (JRVT Pty Ltd)
 * Author URI: https://jrvt.co.za/
 * Developer: Johnathan Van Tonder
 * Developer URI: https://jrvt.co.za/
 * Text Domain: jrvt-user-management
 * Domain Path: /languages
 *
 * Requires at least: 6.0
 * Tested up to: 6.5
 * Requires PHP: 7.4
 *
 * WC requires at least: 8.0
 * WC tested up to: 8.3
 *
 * License: Commercial / GPLv3
 * License URI: https://jrvt.co.za/plugin-license
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('JRVT_USER_MANAGEMENT_VERSION', '1.1.0');
define('JRVT_USER_MANAGEMENT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JRVT_USER_MANAGEMENT_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * The main plugin class.
 */
final class JRVT_User_Management {

    /**
     * The single instance of the class.
     */
    private static $_instance = null;

    /**
     * Main Instance.
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    public function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required files.
     */
    private function includes() {
        if (is_admin()) {
            require_once JRVT_USER_MANAGEMENT_PLUGIN_DIR . 'admin/class-jrvt-user-actions.php';
        }
    }

    /**
     * Initialize hooks.
     */
    private function init_hooks() {
        if (is_admin()) {
            new JRVT_User_Actions();
        }
    }
}

/**
 * Begins execution of the plugin.
 */
function jrvt_user_management_init() {
    return JRVT_User_Management::instance();
}

// Let's go!
add_action('plugins_loaded', 'jrvt_user_management_init');