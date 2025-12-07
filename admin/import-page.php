<?php
function wcpei_render_import_page() {
    ?>
    <div class="wcpei-import-section">
        <h2><?php _e('Import Products from CSV', 'wc-product-export-import'); ?></h2>
        
        <div class="notice notice-info">
            <p><?php _e('Import products from a CSV file. The file should have the same format as the export file.', 'wc-product-export-import'); ?></p>
        </div>
        
        <div class="wcpei-import-form">
            <form id="wcpei-import-form" enctype="multipart/form-data">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="import_file"><?php _e('CSV File', 'wc-product-export-import'); ?></label>
                        </th>
                        <td>
                            <input type="file" name="import_file" id="import_file" accept=".csv">
                            <p class="description"><?php _e('Upload a CSV file containing product data.', 'wc-product-export-import'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <?php _e('Import Options', 'wc-product-export-import'); ?>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="update_existing" id="update_existing" checked>
                                <?php _e('Update existing products', 'wc-product-export-import'); ?>
                            </label>
                            <p class="description"><?php _e('If checked, existing products will be updated based on ID or SKU.', 'wc-product-export-import'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary" id="import_button">
                        <?php _e('Import Products', 'wc-product-export-import'); ?>
                    </button>
                </p>
            </form>
            
            <div id="import_result" style="display: none; margin-top: 20px;"></div>
            <div id="import_progress" style="display: none;">
                <div class="spinner is-active"></div>
                <span><?php _e('Importing products...', 'wc-product-export-import'); ?></span>
            </div>
        </div>
    </div>
    <?php
}