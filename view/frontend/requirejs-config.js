/**
 * requirejs-config.js
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 */

var config = {
    map: {
        '*': {
            pricesync: 'Kensium_ERPStockPrice/js/product-detail',
            modelpopup: 'Kensium_ERPStockPrice/js/model-popup',
            storeCatalogUtility: 'Kensium_ERPStockPrice/js/utility',
            weltpixel_searchautocomplete_extend: 'Kensium_ERPStockPrice/js/searchautocomplete',
            ajaxinfinitescroll_extend: 'Kensium_ERPStockPrice/js/ajaxinfinitescroll'
        }
    },
    deps: [
        "pricesync",
        "modelpopup",
        "storeCatalogUtility"
    ]
}; // Initialize variable