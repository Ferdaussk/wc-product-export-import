<?php
function wcpei_render_export_page() {
    $categories = get_terms(array(
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
    ));
    ?>
    <div class="wcpei-export-section">
        <h2><?php _e('Export Products to CSV', 'wc-product-export-import'); ?></h2>
        
        <div class="wcpei-export-form">
            <form id="wcpei-export-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="export_type"><?php _e('Export Type', 'wc-product-export-import'); ?></label>
                        </th>
                        <td>
                            <select name="export_type" id="export_type" class="regular-text">
                                <option value="all"><?php _e('All Products', 'wc-product-export-import'); ?></option>
                                <option value="category"><?php _e('By Category', 'wc-product-export-import'); ?></option>
                                <option value="selected"><?php _e('Selected Products', 'wc-product-export-import'); ?></option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr id="category_row" style="display: none;">
                        <th scope="row">
                            <label for="category_id"><?php _e('Category', 'wc-product-export-import'); ?></label>
                        </th>
                        <td>
                            <select name="category_id" id="category_id" class="regular-text">
                                <option value=""><?php _e('Select Category', 'wc-product-export-import'); ?></option>
                                <?php foreach ($categories as $category) : ?>
                                    <option value="<?php echo $category->term_id; ?>"><?php echo esc_html($category->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    
                    <tr id="products_row" style="display: none;">
                        <th scope="row">
                            <label><?php _e('Select Products', 'wc-product-export-import'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="product_search" placeholder="<?php _e('Search products...', 'wc-product-export-import'); ?>" class="regular-text">
                            <div id="product_search_results" style="display: none;"></div>
                            <div id="selected_products"></div>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary" id="export_button">
                        <?php _e('Export Products', 'wc-product-export-import'); ?>
                    </button>
                </p>
            </form>
            
            <div id="export_result" style="display: none; margin-top: 20px;"></div>
            <div id="export_progress" style="display: none;">
                <div class="spinner is-active"></div>
                <span><?php _e('Exporting products...', 'wc-product-export-import'); ?></span>
            </div>
        </div>
    </div>
    <?php
}