<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCPEI_Main {
    public function init() {
        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Enqueue admin scripts
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Initialize handler
        $handler = new WCPEI_Export_Import_Handler();
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Product Export/Import', 'wc-product-export-import'),
            __('Product Export/Import', 'wc-product-export-import'),
            'manage_woocommerce',
            'wc-product-export-import',
            array($this, 'render_admin_page')
        );
    }
    
    public function render_admin_page() {
        // Include admin pages
        require_once WCPEI_PLUGIN_PATH . 'admin/export-page.php';
        require_once WCPEI_PLUGIN_PATH . 'admin/import-page.php';
        
        $tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'export';
        ?>
        <div class="wrap wcpei-wrap">
            <h1><?php _e('Product Export & Import', 'wc-product-export-import'); ?></h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=wc-product-export-import&tab=export" class="nav-tab <?php echo $tab == 'export' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Export Products', 'wc-product-export-import'); ?>
                </a>
                <a href="?page=wc-product-export-import&tab=import" class="nav-tab <?php echo $tab == 'import' ? 'nav-tab-active' : ''; ?>">
                    <?php _e('Import Products', 'wc-product-export-import'); ?>
                </a>
            </nav>
            
            <div class="wcpei-content">
                <?php
                if ($tab == 'export') {
                    wcpei_render_export_page();
                } else {
                    wcpei_render_import_page();
                }
                ?>
            </div>
        </div>
        <?php
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wc-product-export-import') === false) {
            return;
        }
        
        wp_enqueue_style(
            'wcpei-admin-style',
            WCPEI_PLUGIN_URL . 'assets/css/admin-style.css',
            array(),
            WCPEI_VERSION
        );
        
        wp_enqueue_script(
            'wcpei-admin-script',
            WCPEI_PLUGIN_URL . 'assets/js/admin-script.js',
            array('jquery'),
            WCPEI_VERSION,
            true
        );
        
        wp_localize_script('wcpei-admin-script', 'wcpei_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcpei_ajax_nonce'),
            'exporting_text' => __('Exporting...', 'wc-product-export-import'),
            'importing_text' => __('Importing...', 'wc-product-export-import')
        ));
    }
}