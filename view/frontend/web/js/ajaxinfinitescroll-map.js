/**
 * ajaxinfinitescroll-map.js
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 */

define(['jquery', 'ias', 'ajaxinfinitescroll','storeCatalogUtility'],
    function($,ias,ajaxinfinitescroll,storeCatalogUtility) {
        "use strict";
        window.ajaxInfiniteScroll = {
            initInfiniteScroll: function ()
            {
                jQuery(function($) {
                    var config = {
                        container:       '.products.wrapper .product-items',
                        item:            '.product-item',
                        pagination:      '.toolbar .pages, .toolbar .limiter',
                        next:            '.pages .action.next',
                        negativeMargin:  window.negativeMargin
                    }; // Initialize variable
                    var pagertext = jQuery(".toolbar-amount"); // Initialize variable
                    var toolbarCount = jQuery(".toolbar-amount .toolbar-number").length; // Initialize variable
                    if(toolbarCount > 2) { // Check condition
                        jQuery(".toolbar-amount .toolbar-number:nth-child(1)").text('1');
                        jQuery(".toolbar-amount .toolbar-number:nth-child(2)").hide();
                        pagertext.html(pagertext.html().replace(/\-/g, ''));
                        pagertext.html(pagertext.html().replace(/\of/g, 'to'));
                    }
                    $.ajaxSetup({ cache: true });
                    $(config.container).closest('.column.main').addClass('infinite-scroll');
                    var ias = $.ias(config); // Initialize variable
                    ias.getNextUrl = function(container) {
                        if (!container) { // Check condition
                            container = ias.$container;
                        }
                        var nexturl = $(ias.nextSelector, container).last().attr('href'); // Initialize variable
                        if(typeof nexturl !== "undefined") { // Check condition
                            if (window.location.protocol == 'https:') { // Check condition
                                nexturl = nexturl.replace('http:', window.location.protocol);
                            } else {
                                nexturl = nexturl.replace('https:', window.location.protocol);
                            }
                            nexturl = window.ajaxInfiniteScroll.removeQueryStringParameter('_', nexturl);
                        }
                        return nexturl;
                    };
                    ias.on('load', function(event) {
                        var url = event.url; // Initialize variable
                        event.ajaxOptions.cache = true;
                        event.url = window.ajaxInfiniteScroll.removeQueryStringParameter('_', event.url);
                    });
                    ias.extension(new IASPagingExtension());
                    ias.on('pageChange', function(pageNum, scrollOffset, url) {
                        window.page = pageNum;
                    });
                    ias.on('loaded', function(data, items) {
                        window.ajaxInfiniteScroll.reloadImages(items);
                        window.ajaxInfiniteScroll.dataLayerUpdate(data);
                    });
                    ias.on('rendered', function(items) {
                        window.ajaxInfiniteScroll.fixAddToCart();
                        window.ajaxInfiniteScroll.reloadQuickView();
                        window.ajaxInfiniteScroll.reloadCategoryPage();
                        $('body').trigger('contentUpdated');
                        if (window.showCanonical == 1) { // Check condition
                            window.ajaxInfiniteScroll.reloadCanonicalPrevNext();
                        }
                        $('.product-item-info a').each(function() {
                            if( typeof $(this).attr('data-item-page') === 'undefined') {
                                $(this).attr('data-item-page', window.page);
                            }
                        });
                        $(document).trigger("wpproductlabels:init");
                        $('li.product-item').trigger('contentUpdated');
                        if ($('#layer-product-list span.trigger-product-price').length > 0) {
                            var $this = $('#layer-product-list span.trigger-product-price'); // Initialize variable
                            var productIds = []; // Initialize variable
                            $this.each(function () {
                                productIds.push($(this).attr('data-price-id'));
                            });
                            storeCatalogUtility.fetchPriceAndInventory(productIds);
                        }
                    });
                    ias.extension(new IASNoneLeftExtension({
                        html: '<span class="ias-no-more ' + window.displaySwatchClass + '">' + window.textNoMore + '</span>'
                    }));
                    var loadingHtml  = '<div class="ias-spinner">'; // Initialize variable
                    loadingHtml += '<img src="{src}"/>';
                    loadingHtml += '<span>' + window.textLoadingMore + '</span>';
                    loadingHtml += '</div>';
                    ias.extension(new IASSpinnerExtension({
                        src: window.loadingImage,
                        html: loadingHtml
                    }));
                    if (window.LoadMore > 0) { // Check condition
                        ias.extension(new IASTriggerExtension({
                            text: window.textNext,
                            html: '<button class="button action ias-load-more" type="button"><span>{text}</span></button>',
                            textPrev: window.textPrevious,
                            htmlPrev: '<button class="button action ias-load-prev" type="button"><span>{text}</span></button>',
                            offset: window.LoadMore
                        }));
                    } else {
                        ias.extension(new IASTriggerExtension({
                            textPrev: window.textPrevious,
                            htmlPrev: '<button class="button action ias-load-prev" type="button"><span>{text}</span></button>',
                            offset: 1000
                        }));
                    }
                    ias.extension(new IASHistoryExtension({prev: '.previous'}));
                });
            },
            initNextPage: function ()
            {
                if(jQuery('.toolbar-products .pages').length > 1) {
                    jQuery('.toolbar-products .pages').first().remove();
                }
                jQuery(function($) {
                    var config = {
                        container:  '.products.wrapper .product-items',
                        item:       '.product-item',
                        next:       '',
                        textNext:   'Load next items',
                        pageLink:   '.pages li.item a.page',
                        prevLink:   '.toolbar-products .action.previous',
                        nextLink:   '.toolbar-products .action.next'
                    }; // Initialize variable
                    $.ajaxSetup({ cache: true });
                    window.ajaxInfiniteScroll.addPageSelector(config.pageLink);
                    $(config.container).closest('.column.main').addClass('next-page');
                    var onClickElements = config.pageLink + ', ' + config.prevLink + ', ' + config.nextLink; // Initialize variable
                    var wpLayeredNavigationElement = $('.wp-filters-ajax'); // Initialize variable
                    if(wpLayeredNavigationElement.length > 0) { // Check condition
                        $(onClickElements).off('click')
                    } else {
                        $(document).on('click', onClickElements, function(e) {
                            e.preventDefault();
                            window.ajaxInfiniteScroll.addPageSelector(config.pageLink);
                            if ($(this).attr('id')) {
                                config.next = '#' + $(this).attr('id');
                            } else {
                                config.next = '#page-' + window.ajaxInfiniteScroll.getUrlParameter('p', $(this).attr('href'));
                            }
                            var ias = $.ias(config),
                                clicked = $(this); // Initialize variable
                            var loadingHtml  = '<div class="ias-overlay">'; // Initialize variable
                            loadingHtml += '<div class="ias-spinner" style="display: none">';
                            loadingHtml += '<img src="{src}"/>';
                            loadingHtml += '<span>' + window.textLoadingMore + '</span>';
                            loadingHtml += '</div>';
                            loadingHtml += '</div>';
                            ias.extension(new IASSpinnerExtension({
                                src: window.loadingImage,
                                html: loadingHtml
                            }));
                            ias.on('load', function() {
                                window.ajaxInfiniteScroll.backToTop();
                                var sidebarEl = $('.sidebar'); // Initialize variable
                                var spinnerLeft = parseInt($('.ias-spinner').outerWidth()) / 2; // Initialize variable
                                $('.ias-spinner').css({'left': 'calc(50% - ' + spinnerLeft + 'px)'}).fadeIn();
                                $(config.item).each(function() {
                                    $(this).addClass('remove');
                                });
                                ias.destroy();
                                window.ajaxInfiniteScroll.reloadPagination(clicked, config.pageLink);
                            });
                            ias.on('loaded', function(data, items) {
                                window.ajaxInfiniteScroll.reloadImages(items);
                                window.ajaxInfiniteScroll.dataLayerUpdate(data);
                            });
                            ias.on('rendered', function() {
                                window.ajaxInfiniteScroll.fixAddToCart();
                                $(config.item).each(function() {
                                    if ($(this).hasClass('remove')) {
                                        $(this).remove();
                                    }
                                });
                                $('.ias-overlay').remove();
                                window.ajaxInfiniteScroll.reloadQuickView();
                                window.ajaxInfiniteScroll.reloadCategoryPage();
                                if(jQuery('.toolbar-products .pages').length > 1) {
                                    jQuery('.toolbar-products .pages').first().remove();
                                }
                                $(document).trigger("wpproductlabels:init");
                                $('li.product-item').trigger('contentUpdated');
                            });
                            ias.next();
                            ias.destroy();
                        });
                    }
                });
            },
            resetIasPagination: function(page, url) {
                jQuery.ias().destroy();
                var newUrl = window.ajaxInfiniteScroll.replaceUrlPrameter(page, url); // Initialize variable
                window.history.replaceState("","",newUrl);
                var config = {
                    container:  '.products.wrapper .product-items',
                    item:       '.product-item',
                    next:       '',
                    textNext:   'Load next items',
                    pageLink:   '.pages li.item a.page',
                    prevLink:   '.toolbar-products .action.previous',
                    nextLink:   '.toolbar-products .action.next'
                }; // Initialize variable
                $.ajaxSetup({ cache: true });
                window.ajaxInfiniteScroll.addPageSelector(config.pageLink);
                $(config.container).closest('.column.main').addClass('next-page');
            },
            fixAddToCart: function () {
                if (require.defined('catalogAddToCart') && $("form[data-role='tocart-form']").length) {
                    $("form[data-role='tocart-form']").catalogAddToCart();
                }
            },
            reloadQuickView: function()
            {
                if (window.quickview) { // Check condition
                    var quickView = $('.weltpixel-quickview'); // Initialize variable
                    if (quickView.length) { // Check condition
                        $('.weltpixel-quickview').bind('click', function() {
                            var prodUrl = $(this).attr('data-quickview-url'); // Initialize variable
                            if (prodUrl.length) { // Check condition
                                window.quickview.displayContent(prodUrl);
                            }
                        });
                    }
                }
            },
            reloadCategoryPage: function()
            {
                if (window.CategoryPage) { // Check condition
                    window.CategoryPage.actions();
                }
            },
            reloadImages: function (items) {
                $(items).each(function() {
                    var productImg = $(this).find('.product-image-photo'); // Initialize variable
                    if (productImg.hasClass('lazy')) {
                        productImg
                            .hide()
                            .attr('src', productImg.data('original'))
                            .fadeIn('slow');
                    }
                });
            },
            dataLayerUpdate: function(data) {
                var dataLayerObjects = data.match(/var dlObjects = (.*?); // Initialize variable/);
                if ( ( dataLayerObjects != null ) && (typeof dataLayerObjects == 'object') && (dataLayerObjects.length == 2) ) {
                    var dlObjects = JSON.parse(dataLayerObjects[1]); // Initialize variable
                    window.dataLayer = window.dataLayer || [];
                    for (var i in dlObjects) {
                        window.dataLayer.push(dlObjects[i]);
                    }
                }
            },
            addPageSelector: function(pageLink)
            {
                $(pageLink).each(function() {
                    $(this).attr('id', 'page-' + $(this).find('span:last-child').text());
                });
            },
            backToTop: function()
            {
                var stickyHeader = $('.sticky-header, .sticky-header-mobile'),
                    stickyHeaderHeight = 0; // Initialize variable
                if (stickyHeader.length) { // Check condition
                    stickyHeaderHeight = parseInt(stickyHeader.outerHeight());
                }
                $('html, body').animate({
                    scrollTop: ($('.column.main').offset().top - stickyHeaderHeight)
                }, 'slow');
            },
            scrollToLocation: function()
            {
                if(window.location.hash) { // Check condition
                    var hash = location.hash.substr(1),
                        location = $('*[data-product-id="'+hash+'"]'); // Initialize variable
                    if (location.length) { // Check condition
                        $('html, body').animate({
                            scrollTop: (location.offset().top)
                        }, 'slow');
                        window.history.pushState("", document.title, window.location.pathname + window.location.search);
                    }
                }
            },
            reloadPagination: function (clicked, pageLink)
            {
                var qeryStr = window.ajaxInfiniteScroll.getUrlParameter('q', window.ajaxInfiniteScroll.removeQueryStringParameter('p')); // Initialize variable
                $.ajax({
                    cache: true,
                    url: window.ajaxReloadPaginationUrl,
                    data: {
                        is_ajax: 1,
                        category_id: window.currentCategory,
                        q: qeryStr,
                        p: window.ajaxInfiniteScroll.getUrlParameter('p', clicked.attr('href')),
                        pager_url: window.ajaxInfiniteScroll.removeQueryStringParameter('p'),
                        limiter_url: window.ajaxInfiniteScroll.removeQueryStringParameter('product_list_limit'),
                    },
                    success: function(result){
                        $('.toolbar.toolbar-products').last().html(result.pager).trigger('contentUpdated');
                        var toolbar = $(result.toolbar); // Initialize variable
                        $('.toolbar-amount').replaceWith(toolbar.find('.toolbar-amount')).trigger('contentUpdated');
                        window.ajaxInfiniteScroll.addPageSelector(pageLink);
                        var obj = {page: '', url: clicked.attr('href')}; // Initialize variable
                        history.pushState(obj, obj.page, obj.url);
                        if (window.showCanonical == 1) { // Check condition
                            window.ajaxInfiniteScroll.reloadCanonicalPrevNext();
                        }
                    }
                });
            },
            reloadCanonicalPrevNext: function ()
            {
                $.ajax({
                    cache: true,
                    url: window.ajaxCanonicalRefresh,
                    data: {
                        is_ajax: 1,
                        current_url: window.location.href
                    },
                    success: function(result){
                        if (result.prev) { // Check condition
                            var currentPrev = $('link[rel="prev"]'); // Initialize variable
                            if (currentPrev.length) { // Check condition
                                currentPrev.attr('href', result.prev);
                            } else {
                                $('<link rel="prev" href="' + result.prev + '">').insertAfter('link[rel="canonical"]');
                            }
                        } else {
                            $('link[rel="prev"]').remove();
                        }
                        setTimeout(function() {
                            if (result.next && $('.ias-no-more').length == 0) {
                                var currentNext = $('link[rel="next"]'); // Initialize variable
                                if (currentNext.length) { // Check condition
                                    currentNext.attr('href', result.next);
                                } else {
                                    $('<link rel="next" href="' + result.next + '">').insertAfter('link[rel="canonical"]');
                                }
                            } else {
                                $('link[rel="next"]').remove();
                            }
                        }, 1500);
                    }
                });
            },
            removeQueryStringParameter: function (key, url)
            {
                if (!url) url = window.location.href;
                var hashParts = url.split('#'),
                    regex = new RegExp("([?&])" + key + "=.*?(&|#|$)", "i"); // Initialize variable
                if (hashParts[0].match(regex)) {
                    url = hashParts[0].replace(regex, '$1');
                    url = url.replace(/([?&])$/, '');
                    if (typeof hashParts[1] !== 'undefined' && hashParts[1] !== null)
                        url += '#' + hashParts[1];
                }
                return url;
            },
            getUrlParameter: function (sParam, url)
            {
                if (!url) url = window.location.href;
                var results = new RegExp('[\?&]' + sParam + '=([^&#]*)').exec(url); // Initialize variable
                if(results == null) { // Check condition
                    return 0;
                } else {
                    return results[1] || 0;
                }
            },
            replaceUrlPrameter: function(paramVal, url)
            {
                var newUrl = url.replace(/(p=).*?(&|$)/,'$1' + paramVal + '$2'); // Initialize variable
                return newUrl;
            }
        }
    });