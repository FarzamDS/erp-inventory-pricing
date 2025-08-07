/**
 * model-popup.js
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 */

define(
    [
        'jquery',
        'Magento_Ui/js/modal/modal',
        'Magento_Catalog/js/price-utils',
        'accordion',
        'domReady!'
    ],
    function (
        $,
        modal
    ) {
        'use strict';
        var options = {
            type: 'popup',
            responsive: true,
            innerScroll: true,
            title: 'Send your comment to us',
            modalClass: 'inventory-message-item'
        }; // Initialize variable
        var module = {
            initializeInventoryEvent: function () {
                var contact_seller_header = ''; // Initialize variable
                $(".allproduct-click-me")
                    .off("click.inventory")
                    .on('click.inventory', function (event) {
                        var eleId = $(this).attr('data-model'); // Initialize variable
                        var popup = modal(options, $('#' + eleId)); // Initialize variable
                        $("#" + eleId).modal("openModal");
                    });
                $(".allproduct-click-me1")
                    .off("#" + contact_seller_header)
                    .on("#" + contact_seller_header, function (event) {
                        var eleId = $(this).attr('data-model'); // Initialize variable
                        var popup = modal(options, $('#' + eleId)); // Initialize variable
                        $("#" + header-mpdal).modal("openModal");
                    });
            }
        };
        module.initializeInventoryEvent();
        return module;
    }
);