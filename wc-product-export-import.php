<?php
/**
 * Plugin Name: WC Product Export & Import
 * Plugin URI: https://lotussk.com/
 * Description: Export and import WooCommerce products with all content
 * Version: 1.0.0
 * Author: LOTUSSK
 * License: GPL v2 or later
 * Text Domain: wc-product-export-import
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
function wcpei_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            ?>
            <div class="notice notice-error">
                <p><?php _e('WC Product Export & Import requires WooCommerce to be installed and activated.', 'wc-product-export-import'); ?></p>
            </div>
            <?php
        });
        return false;
    }
    return true;
}

// Initialize plugin
add_action('plugins_loaded', 'wcpei_init_plugin');
function wcpei_init_plugin() {
    if (!wcpei_check_woocommerce()) {
        return;
    }
    
    // Define constants
    define('WCPEI_PLUGIN_PATH', plugin_dir_path(__FILE__));
    define('WCPEI_PLUGIN_URL', plugin_dir_url(__FILE__));
    define('WCPEI_VERSION', '1.0.0');
    
    // Include required files
    require_once WCPEI_PLUGIN_PATH . 'includes/class-main.php';
    require_once WCPEI_PLUGIN_PATH . 'admin/class-export-import-handler.php';
    
    // Initialize main class
    $wcpei_main = new WCPEI_Main();
    $wcpei_main->init();
}

// Activation hook
register_activation_hook(__FILE__, 'wcpei_activate_plugin');
function wcpei_activate_plugin() {
    // Create necessary directories
    $upload_dir = wp_upload_dir();
    $export_dir = $upload_dir['basedir'] . '/wc-product-exports/';
    
    if (!file_exists($export_dir)) {
        wp_mkdir_p($export_dir);
    }
    
    // Add htaccess to protect directory
    $htaccess_content = "Options -Indexes\n";
    $htaccess_content .= "Order deny,allow\n";
    $htaccess_content .= "Deny from all\n";
    
    file_put_contents($export_dir . '.htaccess', $htaccess_content);
}