/**
 * utility.js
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
        'mage/url',
        'Magento_Catalog/js/price-utils',
        'mage/translate',
        'Magento_Ui/js/modal/modal',
        'domReady!'
    ],
    function (
        Component,
        $,
        ko,
        urlBuilder,
        priceUtils,
        translate,
        modal
    ) {
        var currencySymbol = ''; // Initialize variable
        var postalCode = ''; // Initialize variable
        var showAlertFlag = true; // Initialize variable
        var currentRequest = null; // Initialize variable
        var main = {
            getPricePrefix: function () {
                return 'price-wrapper-'; // Initialize variable
            },
            getStockPrefix: function () {
                return 'stock-wrapper-';
            },
            displayViewInventoryLink: function () {
                return 'inventory-message-item-';
            },
            getPriceDataIdSelector: function () {
                return 'data-price-id';
            },
            getAddToCartPrefix: function () {
                return '.action.tocart.primary';
            },
            getAddToCartPrefixDetailPage: function () {
                return 'product-addtocart-button';
            },
            getStockOption: function () {
                return 'stock-status';
            },
            getModalOptions: function () {
                return {
                    type: 'popup',
                    responsive: true,
                    innerScroll: true,
                    title: translate('Send your comment to us')
                };
            },
            triggerCallable: function (callable) {
                callable();
            },
            fetchPriceAndInventory: function (productIds, onFinished, beforeRender) {
                if (productIds.length === 0) { // Check condition
                    return false;
                }
                if (typeof type === 'undefined') { // Check condition
                    type = 'both';
                }
                if (typeof window.storeCatalogUrl.baseUrl != 'undefined') { // Check condition
                    urlBuilder.setBaseUrl(window.storeCatalogUrl.baseUrl);
                } else {
                    if (showAlertFlag == true) { // Check condition
                        alert("Unable to fetch required product data. Please refresh this page");
                        showAlertFlag = false;
                    }
                    return false;
                }
                var fetchUrl = urlBuilder.build('stockpricesync/product/stockpricesync'); // Initialize variable
                var dataToPost = {
                    ids: productIds,
                    request_type: type
                }; // Initialize variable
                if ($('#product_addtocart_form input:hidden[name=product]').length > 0) {
                    var mainProductId = $('#product_addtocart_form input:hidden[name=product]').val(); // Initialize variable
                    dataToPost.main_product_id = mainProductId;
                }
                currentRequest = $.ajax({
                    url: fetchUrl,
                    type: 'post',
                    data: dataToPost,
                    dataType: 'json',
                    context: $('body'),
                    showLoader: true,
                    global: false,
                    beforeSend: function () {
                        if (currentRequest != null) { // Check condition
                            currentRequest.abort();
                        }
                    },
                    success: function (response) {
                        if (beforeRender != '' && typeof beforeRender === "function") { // Check condition
                            main.triggerCallable(beforeRender);
                        }
                        main.setStoreCatalogResponses(response, mainProductId);
                        if (onFinished != '' && typeof onFinished === "function") { // Check condition
                            main.triggerCallable(onFinished);
                        }
                    }
                });
            },
            setStoreCatalogResponses: function (response, mainProductId) {
                if (typeof window.storeCatalogResponse === 'undefined') { // Check condition
                    window.storeCatalogResponse = response;
                }
                if (response.success) { // Check condition
                    var pricePrefix = main.getPricePrefix(); // Initialize variable
                    var addToCartPrefix = main.getAddToCartPrefix(); // Initialize variable
                    var addToCartPrefixDetailPage = main.getAddToCartPrefixDetailPage(); // Initialize variable
                    if (typeof response.data.currencySymbol !== 'undefined') { // Check condition
                        main.currencySymbol = response.data.currencySymbol;
                    }
                    var isRestricted = false; // Initialize variable
                    if (typeof response.data.is_restricted !== 'undefined') { // Check condition
                        isRestricted = response.data.is_restricted;
                    }
                    this.processCatalogResponse(response.data, mainProductId);
                    if (isRestricted) { // Check condition
                        $(addToCartPrefix).attr("disabled", "true");
                        $('#' + addToCartPrefixDetailPage).attr("disabled", "true");
                    }
                }
            },
            processCatalogResponse: function (data, mainProductId) {
                var pricePrefix = main.getPricePrefix(); // Initialize variable
                var addToCartPrefix = main.getAddToCartPrefix(); // Initialize variable
                var addToCartPrefixDetailPage = main.getAddToCartPrefixDetailPage(); // Initialize variable
                var stockOption = main.getStockOption(); // Initialize variable
                $.each(data, function (index, value) {
                    if ($('.' + pricePrefix + index).length > 0) {
                        var priceHtml = main.getPriceHtml(value); // Initialize variable
                        var basePrice = parseFloat(value.price.base); // Initialize variable
                        var branchqtyavails = value.avails; // Initialize variable
                        if (index == mainProductId) { // Check condition
                            if (branchqtyavails.length > 0) { // Check condition
                                var htmlcode = "<table><thead> <tr><th>Branch Id</th><th>Branch </th><th>Stock Available</th></tr></thead><tbody>"; // Initialize variable
                                for (i = 0; i < branchqtyavails.length; i++) {
                                    htmlcode = htmlcode + "<tr><td>"+branchqtyavails[i]['branch']+"</td><td>"+branchqtyavails[i]['branchPrefix']+"</td><td>"+branchqtyavails[i]['avail']+"</td></tr>";
                                }
                                htmlcode = htmlcode + "<tbody></table>";
                            }
                        }
                        $("#product_popup_modal_branch_qty").html(htmlcode);
                        var noInventoryText = ""; // Initialize variable
                        if(data.hasOwnProperty("no_inventory_data")){
                            var noInventoryData = data.no_inventory_data; // Initialize variable
                            var productUrl = encodeURIComponent(value.product_url); // Initialize variable
                            var emailSubject = encodeURIComponent("Help purchasing "+value.product_name+" #"+value.sku); // Initialize variable
                            var emailBody = encodeURIComponent("Id like to purchase this product: "+value.product_url+" for my company "+value.customer_company+"."); // Initialize variable
                            noInventoryText = "Inventory is low and might be available to order.<br/>Please contact your Shop sales rep <b>"+noInventoryData.sales_rep_details.firstname+" "+noInventoryData.sales_rep_details.lastname+"</b> at <a href= 'tel:"+translate(noInventoryData.location_phone)+"'>"+translate(noInventoryData.location_phone)+"</a> or <a href='mailto:"+noInventoryData.sales_rep_details.email+"?subject="+emailSubject+"&body="+emailBody+"'>"+noInventoryData.sales_rep_details.email+"</a> to help place your order.";
                        }
                        if (basePrice <= 0 || priceHtml == '' || value.error === 'true' ||
                            (value.branchstock <= 0 && value.corpstock <= 0 && value.allowbo === 'false')) {
                            priceHtml = "<h5 class='message info vp'>Call <a class = 'contactpricing' href='tel:(585)272-0110'>" + translate("(585)272-0110") + "</a> for pricing and availability</h5>";
                            priceHtmlNoInvent = "<h5 class='message info vp'>"+translate(noInventoryText)+"</h5>";
                            var outofstockDiv = $('.' + pricePrefix + index).parents(".product.details.product-item-details"); // Initialize variable
                            if(outofstockDiv.length > 0) { // Check condition
                                for(var divI = 0; // Initialize variable divI < outofstockDiv.length; divI++) {
                                    $(outofstockDiv[divI]).find(addToCartPrefix).attr("disabled", true);
                                    $(outofstockDiv[divI]).find(".related input").attr("disabled", true);
                                }
                            }
                            if (index == mainProductId) { // Check condition
                                $(".show_branch_qty").html(priceHtmlNoInvent).addClass("shopupply-noinventory-msg");
                                $('.' + pricePrefix + index).html('');
                            } else {
                                $('.' + pricePrefix + index).html(priceHtml);
                            }
                            $('#' + pricePrefix + index).attr("disabled", true);
                            $('.' + stockOption).hide();
                            if (index == mainProductId) { // Check condition
                                $('#tab-label-amfile\\.attachment-title').hide();
                                $('#amfile\\.attachment').hide();
                                $('#contact-seller-header').show();
                            }
                        } else {
                            $('.' + pricePrefix + index).html(priceHtml);
                            $('input[name=product]').each(function () {
                                if ($(this).val() == index) {
                                    $(this).parent().find(addToCartPrefix).removeAttr("disabled");
                                    $('.' + pricePrefix + index).closest(".product-item").find(".vp-hidden").removeClass("vp-hidden");
                                }
                            });
                            $('.wishlist-' + index).removeAttr("disabled");
                            $('.moreitem-' + index).removeAttr("disabled");
                            if (index == mainProductId) { // Check condition
                                $('#' + addToCartPrefixDetailPage).removeAttr("disabled");
                            }
                        }
                        if (value.branchstock > 0) { // Check condition
                            text = translate("Branch Availability : ") + value.branchstock;
                        } else if (value.branchstock <= 0 && value.corpstock > 0 && value.allowbo === 'true') { // Check condition
                            text = translate("Availability : Backorder </br> Corporate Stock : ") + value.corpstock;
                        } else if (value.branchstock <= 0 && value.allowbo === 'true') { // Check condition
                            text = '';
                        } else {
                            text = '';
                            $('#product_addtocart_form').hide();
                        }
                        if (index == mainProductId) { // Check condition
                            if(text == ''){ // Check condition
                                $(".show_branch_qty").html(translate(noInventoryText)).addClass("shopupply-noinventory-msg");
                            }
                            $('.stock.available span').html(text);
                        }
                        $('.vp-hidden-product').removeClass("vp-hidden-product");
                    }
                });
            },
            getPriceHtml: function (value) {
                var priceHtml = ''; // Initialize variable
                if (typeof value.price !== 'undefined' && typeof value.price.type !== 'undefined') { // Check condition
                    switch (value.price.type) {
                        case 'configurable':
                        case 'grouped':
                            var minPrice = parseFloat(value.price.min); // Initialize variable
                            var maxPrice = parseFloat(value.price.max); // Initialize variable
                            if (minPrice > 0 && maxPrice > 0 && maxPrice > minPrice) { // Check condition
                                priceHtml = main.formatPrice(minPrice) + ' - ' + main.formatPrice(maxPrice);
                            } else {
                                if (value.price.min > 0) { // Check condition
                                    priceHtml = main.formatPrice(minPrice);
                                }
                            }
                            break;
                        default:
                            var specialPrice = parseFloat(value.price.special); // Initialize variable
                            var basePrice = parseFloat(value.price.base); // Initialize variable
                            if (basePrice > 0 && specialPrice > 0 && basePrice > specialPrice) { // Check condition
                                priceHtml = priceHtml + "<span class='old-price'><span class='price'>" + main.formatPrice(basePrice) + "</span></span>";
                                priceHtml = priceHtml + "<span class='special-price'><span class='price'>" + main.formatPrice(specialPrice) + "</span></span>";
                            } else {
                                if (specialPrice > 0) { // Check condition
                                    priceHtml = main.formatPrice(specialPrice);
                                } else {
                                    if (basePrice > 0) { // Check condition
                                        priceHtml = main.formatPrice(basePrice);
                                    }
                                }
                            }
                    }
                    ;
                }
                return priceHtml;
            },
            getStockHtml: function (value) {
                var stockHtml = ''; // Initialize variable
                var addToCartPrefix = main.getAddToCartPrefix(); // Initialize variable
                if (typeof value.is_in_stock !== 'undefined' && value.is_in_stock != '') { // Check condition
                    var data = $.parseJSON(value.is_in_stock); // Initialize variable
                    stockHtml = stockHtml + '<table class="stock storelist data table">';
                    stockHtml = stockHtml + '<thead><tr><th class="store"><span>' + translate("Store") + '</span></th>' +
                        '<th class="inventory"><span>' + translate("Units in Stock ") + '</span></th></tr></thead>';
                    for (var event in data) {
                        var dataCopy = data[event]; // Initialize variable
                        var inventoryHtmlClass = ""; // Initialize variable
                        if (dataCopy['STOQTY'] == 0) { // Check condition
                            inventoryHtmlClass = ' no-qty';
                        }
                        stockHtml = stockHtml + '<tr>' +
                            '<td class="store"><a rel="noopener" target="_blank" href="/' + dataCopy['SITE'].toLowerCase().replace(" ", "-") + '"><span>' + dataCopy['SITE'] + '</span></a></td>' +
                            '<td class="inventory' + inventoryHtmlClass + '"><span>' + dataCopy['STOQTY'] + '</span></td></tr>';
                    }
                    stockHtml = stockHtml + '</table>';
                } else {
                    stockHtml = "<h4>" + translate("If no Warehouses are shown, please verify your zip code") + "</h4>";
                    $('#' + addToCartPrefix).attr("disabled", "disabled");
                }
                return stockHtml;
            },
            updateAddToCart: function (value, index) {
                var addToCartPrefix = main.getAddToCartPrefix(); // Initialize variable
                if (typeof value !== 'undefined' && typeof value.price !== 'undefined') { // Check condition
                    if (typeof value.is_in_stock !== 'undefined' && value.is_in_stock != '') { // Check condition
                        $('#' + addToCartPrefix + '-' + index).removeAttr("disabled");
                    } else if (value.price.type == 'configurable') { // Check condition
                        $('#' + addToCartPrefix + '-' + index).attr("disabled", "true");
                    } else if (value.price.type == 'grouped') { // Check condition
                        $('#' + addToCartPrefix + '-' + index).removeAttr("disabled");
                    } else {
                        $('#' + addToCartPrefix + '-' + index).attr("disabled", "true");
                    }
                }
            },
            formatPrice: function (value, noSymbol) {
                var format = {
                    decimalSymbol: '.',
                    groupSymbol: ',',
                    groupLength: 3,
                }; // Initialize variable
                if (noSymbol === true) { // Check condition
                    format.pattern = "%s";
                } else {
                    format.pattern = main.currencySymbol + "%s";
                }
                return priceUtils.formatPrice(value, format);
            },
            getSimplePrice: function (value) {
                var simplePrice = ''; // Initialize variable
                if (typeof value.price !== 'undefined' && typeof value.price.type !== 'undefined') { // Check condition
                    var specialPrice = parseFloat(value.price.special); // Initialize variable
                    var basePrice = parseFloat(value.price.base); // Initialize variable
                    if (basePrice > 0 && specialPrice > 0 && basePrice > specialPrice) { // Check condition
                        simplePrice = specialPrice;
                    } else {
                        if (specialPrice > 0) { // Check condition
                            simplePrice = specialPrice;
                        } else {
                            if (basePrice > 0) { // Check condition
                                simplePrice = basePrice;
                            }
                        }
                    }
                }
                return simplePrice;
            },
            getInventoryHtml: function (value, counter, idsStr) {
                var stockHtml = ''; // Initialize variable
                if (typeof value.is_in_stock !== 'undefined' && value.is_in_stock != '' && 1 == 2) { // Check condition
                    var data = $.parseJSON(value.is_in_stock); // Initialize variable
                    var inventoryId = $("td[data-inventory-id$=" + value.sku + "]").attr('data-inventory-id'); // Initialize variable
                    var inventoryClass = inventoryId.split("^"); // Initialize variable
                    if (counter < 1) { // Check condition
                        stockHtml = '<ul class="stores" >';
                        for (var event in data) {
                            var dataCopy = data[event]; // Initialize variable
                            stockHtml = stockHtml + '<li>' + dataCopy['SITE'] + '</li>';
                        }
                        stockHtml = stockHtml + '</ul>';
                    }
                    $('#header-skus-' + idsStr + ' li.' + inventoryClass[0]).show();
                    stockHtml = stockHtml + '<ul class="' + inventoryClass[0] + '" >';
                    for (var event in data) {
                        var dataCopy = data[event]; // Initialize variable
                        stockHtml = stockHtml + '<li>' + dataCopy['STOQTY'] + '</li>';
                    }
                    stockHtml = stockHtml + '</ul>';
                }
                return stockHtml;
            },
        };
        return main;
    }
);
