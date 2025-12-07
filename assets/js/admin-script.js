jQuery(document).ready(function($) {
    // Export form handling
    $('#export_type').on('change', function() {
        var exportType = $(this).val();
        $('#category_row').toggle(exportType === 'category');
        $('#products_row').toggle(exportType === 'selected');
    });
    
    // Product search
    var selectedProducts = [];
    $('#product_search').on('keyup', function() {
        var search = $(this).val();
        if (search.length < 2) {
            $('#product_search_results').hide();
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'woocommerce_json_search_products',
                term: search,
                security: wcpei_ajax.nonce
            },
            success: function(response) {
                var results = '';
                if (response) {
                    $.each(response, function(id, name) {
                        if (!selectedProducts.includes(parseInt(id))) {
                            results += '<div class="product-search-item" data-id="' + id + '">' + name + '</div>';
                        }
                    });
                    $('#product_search_results').html(results).show();
                }
            }
        });
    });
    
    $(document).on('click', '.product-search-item', function() {
        var productId = $(this).data('id');
        var productName = $(this).text();
        
        if (!selectedProducts.includes(productId)) {
            selectedProducts.push(productId);
            $('#selected_products').append(
                '<div class="selected-product" id="product-' + productId + '">' +
                productName +
                '<span class="remove-product" data-id="' + productId + '">×</span>' +
                '</div>'
            );
        }
        
        $('#product_search').val('');
        $('#product_search_results').hide();
    });
    
    $(document).on('click', '.remove-product', function() {
        var productId = $(this).data('id');
        selectedProducts = selectedProducts.filter(id => id != productId);
        $('#product-' + productId).remove();
    });
    
    // Export form submission
    $('#wcpei-export-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = {
            action: 'wcpei_export_products',
            nonce: wcpei_ajax.nonce,
            export_type: $('#export_type').val(),
            product_ids: selectedProducts
        };
        
        if ($('#export_type').val() === 'category') {
            formData.category_id = $('#category_id').val();
        }
        
        $('#export_progress').show();
        $('#export_button').prop('disabled', true);
        
        $.ajax({
            url: wcpei_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                $('#export_progress').hide();
                $('#export_button').prop('disabled', false);
                
                if (response.success) {
                    var html = '<div class="wcpei-notice wcpei-success">' +
                        '<p>' + response.data.message + '</p>' +
                        '<p><a href="' + response.data.download_url + '" class="button button-primary">' +
                        'Download Export File' +
                        '</a></p>' +
                        '</div>';
                    $('#export_result').html(html).show();
                } else {
                    $('#export_result').html(
                        '<div class="wcpei-notice wcpei-error">' +
                        '<p>' + response.data + '</p>' +
                        '</div>'
                    ).show();
                }
            },
            error: function() {
                $('#export_progress').hide();
                $('#export_button').prop('disabled', false);
                $('#export_result').html(
                    '<div class="wcpei-notice wcpei-error">' +
                    '<p>An error occurred during export.</p>' +
                    '</div>'
                ).show();
            }
        });
    });
    
    // Import form submission
    $('#wcpei-import-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        formData.append('action', 'wcpei_import_products');
        formData.append('nonce', wcpei_ajax.nonce);
        
        $('#import_progress').show();
        $('#import_button').prop('disabled', true);
        
        $.ajax({
            url: wcpei_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#import_progress').hide();
                $('#import_button').prop('disabled', false);
                
                if (response.success) {
                    var html = '<div class="wcpei-notice wcpei-success">' +
                        '<p>' + response.data.message + '</p>';
                    
                    if (response.data.results.failed.length > 0) {
                        html += '<p>Failed imports:</p><ul>';
                        $.each(response.data.results.failed, function(index, item) {
                            html += '<li>' + item.name + ': ' + item.error + '</li>';
                        });
                        html += '</ul>';
                    }
                    
                    html += '</div>';
                    $('#import_result').html(html).show();
                } else {
                    $('#import_result').html(
                        '<div class="wcpei-notice wcpei-error">' +
                        '<p>' + response.data + '</p>' +
                        '</div>'
                    ).show();
                }
            },
            error: function() {
                $('#import_progress').hide();
                $('#import_button').prop('disabled', false);
                $('#import_result').html(
                    '<div class="wcpei-notice wcpei-error">' +
                    '<p>An error occurred during import.</p>' +
                    '</div>'
                ).show();
            }
        });
    });
});