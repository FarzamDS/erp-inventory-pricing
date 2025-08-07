/**
 * product-detail.js
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 */

define(
    [
        'uiComponent',
        'jquery',
        'ko',
        'storeCatalogUtility',
        'domReady!'
    ],
    function (
        Component,
        $,
        ko,
        storeCatalogUtility
    ) {
        $(document).ready(function () {
            configvalue = $('#hidden_price_inventory_configuration').val();
            var displayConfiguration = JSON.parse(configvalue); // Initialize variable
            if(displayConfiguration.catalog_display.enable == 1 && $(displayConfiguration.catalog_display.selector).length > 0 ){
                var $this = $(displayConfiguration.catalog_display.selector); // Initialize variable
                var productIds = []; // Initialize variable
                $this.each(function () {
                    productIds.push($(this).attr('data-price-id'));
                });
                storeCatalogUtility.fetchPriceAndInventory(productIds);
            }
        });
    }
);
