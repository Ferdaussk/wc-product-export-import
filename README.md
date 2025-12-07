# WooCommerce Product Export & Import

A powerful WordPress plugin for exporting and importing WooCommerce products with complete content including images, categories, attributes, and variations.

## Features

### Export Features
- **Multiple Export Options:**
  - Export all products
  - Export by category
  - Export selected products
- **Complete Product Data Export:**
  - Product titles, descriptions, SKUs, and prices
  - Categories and tags
  - Product images and gallery
  - Attributes and variations (for variable products)
  - Custom meta data
  - Stock information and quantities
  - Dimensions and weight
  - Product type (simple, variable, etc.)
- **CSV Format:** Exports in CSV format compatible with Excel
- **UTF-8 Support:** Proper encoding for international characters

### Import Features
- **CSV File Import:** Import products from CSV files
- **Update Existing Products:** Update products based on ID or SKU
- **Image Import:** Automatically download and attach images from URLs
- **Category/Tag Creation:** Automatically create categories and tags if they don't exist
- **Error Handling:** Detailed error messages for failed imports
- **Bulk Import:** Import large numbers of products efficiently

### Additional Features
- **User-Friendly Interface:** Clean, intuitive admin interface
- **AJAX Processing:** No page reloads during export/import
- **Progress Indicators:** Real-time progress updates
- **Download Links:** Direct download links for exported files
- **Security:** Nonce verification and user capability checks
- **WooCommerce Compatible:** Fully compatible with WooCommerce data structure

## Requirements

- WordPress 5.0 or higher
- WooCommerce 4.0 or higher
- PHP 7.2 or higher
- MySQL 5.6 or higher

## Installation

### Method 1: Manual Installation
1. Download the plugin zip file
2. Go to WordPress Admin → Plugins → Add New → Upload Plugin
3. Upload the zip file
4. Activate the plugin

### Method 2: FTP Installation
1. Unzip the plugin files
2. Upload the `wc-product-export-import` folder to `/wp-content/plugins/`
3. Go to WordPress Admin → Plugins
4. Find "WC Product Export & Import" and click "Activate"
