<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCPEI_Export_Import_Handler {
    public function __construct() {
        // Export AJAX
        add_action('wp_ajax_wcpei_export_products', array($this, 'ajax_export_products'));
        
        // Import AJAX
        add_action('wp_ajax_wcpei_import_products', array($this, 'ajax_import_products'));
        
        // Handle file download
        add_action('init', array($this, 'handle_file_download'));
    }
    
    public function ajax_export_products() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wcpei_ajax_nonce')) {
            wp_die(__('Security check failed', 'wc-product-export-import'));
        }
        
        // Check permissions
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied', 'wc-product-export-import'));
        }
        
        $export_type = isset($_POST['export_type']) ? sanitize_text_field($_POST['export_type']) : 'all';
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', $_POST['product_ids']) : array();
        
        // Get products based on selection
        $products = $this->get_products_for_export($export_type, $product_ids);
        
        // Generate export data
        $export_data = $this->prepare_export_data($products);
        
        // Create CSV file
        $filename = $this->create_export_file($export_data);
        
        if ($filename) {
            wp_send_json_success(array(
                'message' => __('Export completed successfully', 'wc-product-export-import'),
                'filename' => $filename,
                'download_url' => add_query_arg(array(
                    'action' => 'wcpei_download_export',
                    'file' => basename($filename),
                    'nonce' => wp_create_nonce('wcpei_download_nonce')
                ), admin_url('admin-ajax.php'))
            ));
        } else {
            wp_send_json_error(__('Failed to create export file', 'wc-product-export-import'));
        }
    }
    
    private function get_products_for_export($export_type, $product_ids = array()) {
        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
        );
        
        if ($export_type == 'selected' && !empty($product_ids)) {
            $args['post__in'] = $product_ids;
        } elseif ($export_type == 'category') {
            if (isset($_POST['category_id']) && $_POST['category_id']) {
                $args['tax_query'] = array(
                    array(
                        'taxonomy' => 'product_cat',
                        'field' => 'id',
                        'terms' => intval($_POST['category_id'])
                    )
                );
            }
        }
        
        return wc_get_products($args);
    }
    
    private function prepare_export_data($products) {
        $data = array();
        
        // Add header row
        $data[] = $this->get_csv_headers();
        
        foreach ($products as $product) {
            $product_data = $this->get_product_data($product);
            $data[] = $product_data;
        }
        
        return $data;
    }
    
    private function get_csv_headers() {
        return array(
            'ID',
            'SKU',
            'Product Type',
            'Product Name',
            'Description',
            'Short Description',
            'Price',
            'Regular Price',
            'Sale Price',
            'Stock Quantity',
            'Stock Status',
            'Weight',
            'Length',
            'Width',
            'Height',
            'Categories',
            'Tags',
            'Images',
            'Attributes',
            'Variations',
            'Meta Data'
        );
    }
    
    private function get_product_data($product) {
        $product_id = $product->get_id();
        
        // Get categories
        $categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'names'));
        $categories_str = implode('|', $categories);
        
        // Get tags
        $tags = wp_get_post_terms($product_id, 'product_tag', array('fields' => 'names'));
        $tags_str = implode('|', $tags);
        
        // Get images
        $image_ids = $product->get_gallery_image_ids();
        $images = array();
        if ($product->get_image_id()) {
            $images[] = wp_get_attachment_url($product->get_image_id());
        }
        foreach ($image_ids as $image_id) {
            $images[] = wp_get_attachment_url($image_id);
        }
        $images_str = implode('|', $images);
        
        // Get attributes
        $attributes = array();
        foreach ($product->get_attributes() as $attribute) {
            $attributes[] = $attribute->get_name() . ':' . implode(',', $attribute->get_options());
        }
        $attributes_str = implode('|', $attributes);
        
        // Get variations for variable products
        $variations_data = array();
        if ($product->is_type('variable')) {
            $variations = $product->get_available_variations();
            foreach ($variations as $variation) {
                $variation_product = wc_get_product($variation['variation_id']);
                $variation_data = array(
                    'id' => $variation['variation_id'],
                    'sku' => $variation_product->get_sku(),
                    'price' => $variation_product->get_price(),
                    'attributes' => implode(',', $variation['attributes']),
                    'image' => $variation['image']['url'] ?? ''
                );
                $variations_data[] = implode(':', $variation_data);
            }
        }
        $variations_str = implode('||', $variations_data);
        
        // Get meta data
        $meta_data = array();
        $product_meta = get_post_meta($product_id);
        foreach ($product_meta as $key => $value) {
            if (substr($key, 0, 1) !== '_') { // Skip internal meta
                $meta_data[] = $key . ':' . (is_array($value) ? $value[0] : $value);
            }
        }
        $meta_str = implode('|', $meta_data);
        
        return array(
            $product_id,
            $product->get_sku(),
            $product->get_type(),
            $product->get_name(),
            $product->get_description(),
            $product->get_short_description(),
            $product->get_price(),
            $product->get_regular_price(),
            $product->get_sale_price(),
            $product->get_stock_quantity(),
            $product->get_stock_status(),
            $product->get_weight(),
            $product->get_length(),
            $product->get_width(),
            $product->get_height(),
            $categories_str,
            $tags_str,
            $images_str,
            $attributes_str,
            $variations_str,
            $meta_str
        );
    }
    
    private function create_export_file($data) {
        $upload_dir = wp_upload_dir();
        $export_dir = $upload_dir['basedir'] . '/wc-product-exports/';
        $filename = 'product-export-' . date('Y-m-d-H-i-s') . '.csv';
        $filepath = $export_dir . $filename;
        
        // Create CSV file
        $fp = fopen($filepath, 'w');
        if ($fp === false) {
            return false;
        }
        
        // Add UTF-8 BOM for Excel compatibility
        fwrite($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
        
        foreach ($data as $row) {
            fputcsv($fp, $row);
        }
        
        fclose($fp);
        
        return $filepath;
    }
    
    public function ajax_import_products() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wcpei_ajax_nonce')) {
            wp_die(__('Security check failed', 'wc-product-export-import'));
        }
        
        // Check permissions
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied', 'wc-product-export-import'));
        }
        
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(__('Please upload a valid CSV file', 'wc-product-export-import'));
        }
        
        $file = $_FILES['import_file']['tmp_name'];
        
        // Parse CSV file
        $products = $this->parse_import_file($file);
        
        if (empty($products)) {
            wp_send_json_error(__('No valid products found in the file', 'wc-product-export-import'));
        }
        
        // Import products
        $results = $this->import_products($products);
        
        wp_send_json_success(array(
            'message' => sprintf(__('Imported %d products successfully', 'wc-product-export-import'), count($results['success'])),
            'results' => $results
        ));
    }
    
    private function parse_import_file($file) {
        $products = array();
        
        // Open CSV file
        if (($handle = fopen($file, 'r')) !== FALSE) {
            $headers = fgetcsv($handle); // Skip headers
            
            // Remove BOM if present
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            
            while (($data = fgetcsv($handle)) !== FALSE) {
                if (count($data) < 5) continue;
                
                $product = array();
                $product['ID'] = !empty($data[0]) ? $data[0] : '';
                $product['sku'] = $data[1];
                $product['type'] = $data[2];
                $product['name'] = $data[3];
                $product['description'] = $data[4];
                $product['short_description'] = $data[5];
                $product['price'] = $data[6];
                $product['regular_price'] = $data[7];
                $product['sale_price'] = $data[8];
                $product['stock_quantity'] = $data[9];
                $product['stock_status'] = $data[10];
                $product['weight'] = $data[11];
                $product['length'] = $data[12];
                $product['width'] = $data[13];
                $product['height'] = $data[14];
                $product['categories'] = explode('|', $data[15]);
                $product['tags'] = explode('|', $data[16]);
                $product['images'] = explode('|', $data[17]);
                $product['attributes'] = $this->parse_attributes($data[18]);
                $product['variations'] = $this->parse_variations($data[19]);
                $product['meta'] = $this->parse_meta($data[20]);
                
                $products[] = $product;
            }
            fclose($handle);
        }
        
        return $products;
    }
    
    private function import_products($products) {
        $results = array(
            'success' => array(),
            'failed' => array()
        );
        
        foreach ($products as $product_data) {
            $result = $this->create_update_product($product_data);
            
            if ($result['success']) {
                $results['success'][] = $result['product_id'];
            } else {
                $results['failed'][] = array(
                    'name' => $product_data['name'],
                    'error' => $result['error']
                );
            }
        }
        
        return $results;
    }
    
    private function create_update_product($data) {
        try {
            // Check if product exists by ID or SKU
            $product_id = 0;
            
            if (!empty($data['ID'])) {
                $product = wc_get_product($data['ID']);
                if ($product) {
                    $product_id = $data['ID'];
                }
            }
            
            if (!$product_id && !empty($data['sku'])) {
                $product_id = wc_get_product_id_by_sku($data['sku']);
            }
            
            // Create or update product
            if ($product_id) {
                $product = wc_get_product($product_id);
                $product->set_name($data['name']);
            } else {
                if ($data['type'] == 'variable') {
                    $product = new WC_Product_Variable();
                } else {
                    $product = new WC_Product_Simple();
                }
                $product->set_name($data['name']);
            }
            
            // Set basic data
            $product->set_description($data['description']);
            $product->set_short_description($data['short_description']);
            $product->set_sku($data['sku']);
            $product->set_price($data['price']);
            $product->set_regular_price($data['regular_price']);
            $product->set_sale_price($data['sale_price']);
            
            // Set stock data
            if ($data['stock_quantity'] !== '') {
                $product->set_manage_stock(true);
                $product->set_stock_quantity($data['stock_quantity']);
            }
            $product->set_stock_status($data['stock_status']);
            
            // Set dimensions
            $product->set_weight($data['weight']);
            $product->set_length($data['length']);
            $product->set_width($data['width']);
            $product->set_height($data['height']);
            
            $product_id = $product->save();
            
            // Set categories
            if (!empty($data['categories'])) {
                $category_ids = array();
                foreach ($data['categories'] as $category_name) {
                    if (empty($category_name)) continue;
                    
                    $category = term_exists($category_name, 'product_cat');
                    if (!$category) {
                        $category = wp_insert_term($category_name, 'product_cat');
                    }
                    if (!is_wp_error($category)) {
                        $category_ids[] = is_array($category) ? $category['term_id'] : $category;
                    }
                }
                if (!empty($category_ids)) {
                    wp_set_post_terms($product_id, $category_ids, 'product_cat');
                }
            }
            
            // Set tags
            if (!empty($data['tags'])) {
                wp_set_post_terms($product_id, $data['tags'], 'product_tag');
            }
            
            // Set images
            if (!empty($data['images'])) {
                $image_ids = array();
                foreach ($data['images'] as $image_url) {
                    if (empty($image_url)) continue;
                    
                    $image_id = $this->upload_image_from_url($image_url);
                    if ($image_id) {
                        $image_ids[] = $image_id;
                    }
                }
                
                if (!empty($image_ids)) {
                    $product->set_image_id($image_ids[0]);
                    if (count($image_ids) > 1) {
                        $product->set_gallery_image_ids(array_slice($image_ids, 1));
                    }
                    $product->save();
                }
            }
            
            // Set meta data
            if (!empty($data['meta'])) {
                foreach ($data['meta'] as $meta_key => $meta_value) {
                    update_post_meta($product_id, $meta_key, $meta_value);
                }
            }
            
            return array(
                'success' => true,
                'product_id' => $product_id
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }
    
    private function upload_image_from_url($image_url) {
        // Check if image already exists
        $attachment_id = attachment_url_to_postid($image_url);
        if ($attachment_id) {
            return $attachment_id;
        }
        
        // Upload image from URL
        $image_data = file_get_contents($image_url);
        if (!$image_data) {
            return false;
        }
        
        $filename = basename($image_url);
        $upload = wp_upload_bits($filename, null, $image_data);
        
        if (!$upload['error']) {
            $file_path = $upload['file'];
            $file_name = basename($file_path);
            $file_type = wp_check_filetype($file_name, null);
            
            $attachment = array(
                'post_mime_type' => $file_type['type'],
                'post_title' => sanitize_file_name($file_name),
                'post_content' => '',
                'post_status' => 'inherit'
            );
            
            $attachment_id = wp_insert_attachment($attachment, $file_path);
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);
            wp_update_attachment_metadata($attachment_id, $attachment_data);
            
            return $attachment_id;
        }
        
        return false;
    }
    
    private function parse_attributes($attributes_str) {
        $attributes = array();
        $pairs = explode('|', $attributes_str);
        
        foreach ($pairs as $pair) {
            if (empty($pair)) continue;
            list($name, $values) = explode(':', $pair, 2);
            $attributes[$name] = explode(',', $values);
        }
        
        return $attributes;
    }
    
    private function parse_variations($variations_str) {
        $variations = array();
        $variation_items = explode('||', $variations_str);
        
        foreach ($variation_items as $item) {
            if (empty($item)) continue;
            $parts = explode(':', $item);
            if (count($parts) >= 4) {
                $variations[] = array(
                    'id' => $parts[0],
                    'sku' => $parts[1],
                    'price' => $parts[2],
                    'attributes' => $parts[3],
                    'image' => $parts[4] ?? ''
                );
            }
        }
        
        return $variations;
    }
    
    private function parse_meta($meta_str) {
        $meta = array();
        $pairs = explode('|', $meta_str);
        
        foreach ($pairs as $pair) {
            if (empty($pair)) continue;
            list($key, $value) = explode(':', $pair, 2);
            $meta[$key] = $value;
        }
        
        return $meta;
    }
    
    public function handle_file_download() {
        if (isset($_GET['action']) && $_GET['action'] == 'wcpei_download_export') {
            if (!wp_verify_nonce($_GET['nonce'], 'wcpei_download_nonce')) {
                wp_die(__('Security check failed', 'wc-product-export-import'));
            }
            
            if (!current_user_can('manage_woocommerce')) {
                wp_die(__('Permission denied', 'wc-product-export-import'));
            }
            
            $filename = sanitize_file_name($_GET['file']);
            $upload_dir = wp_upload_dir();
            $filepath = $upload_dir['basedir'] . '/wc-product-exports/' . $filename;
            
            if (file_exists($filepath)) {
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . filesize($filepath));
                readfile($filepath);
                exit;
            }
        }
    }
}