/**
 * searchautocomplete.js
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 */

define(['jquery', 'jquery/ui', 'domReady','storeCatalogUtility'], function ($,ui,domReady,storeCatalogUtility) {
    "use strict";
    var xhr = null; // Initialize variable
    var searchAutoComplete =
        {
            ajaxSearch: function (e) {
                var q = $("#search").val(); // Initialize variable
                var config = {
                    baseURL: window.baseURL,
                    loaderAjax: window.loaderAjax
                }; // Initialize variable
                if( xhr != null ) { // Check condition
                    xhr.abort();
                    xhr = null;
                }
                xhr = $.ajax({
                    url: config.baseURL + 'searchautocomplete',
                    dataType: 'json',
                    type: 'post',
                    data: { q : q },
                    success: function(data) {
                        $('.searchautocomplete').show();
                        $('.searchautocomplete').find('.prod-container').html(data.results);
                        $('.searchautocomplete').find('.cat-container').html(data.categoryResults);
                        $('.searchautocomplete').find('.cms-container').html(data.cmsResults);
                        $( ".wpx-footer" ).text(config.resultFooter);
                        if(data.suggestions > 0) { // Check condition
                            $('.wpx-search-autocomplete ul li').css('cursor', 'pointer');
                            $('.wpx-search-autocomplete ul li').click(function(){
                                $('#search').val($(this).find('.qs-option-name').text());
                                $('#search_mini_form').submit();
                            });
                        } else {
                            $('.wpx-search-autocomplete ul li').css('cursor', 'default');
                        }
                        if ($('.product-list span.trigger-product-price').length > 0) {
                            console.log('inside call');
                            var $this = $('.container-autocomplete span.trigger-product-price'); // Initialize variable
                            var productIds = []; // Initialize variable
                            $this.each(function () {
                                productIds.push($(this).attr('data-price-id'));
                            });
                            storeCatalogUtility.fetchPriceAndInventory(productIds);
                        }
                    },
                    complete: function(){
                        $(".search .control").removeClass("loader-ajax").css('background-image', 'none');
                        var containerWidth     =   $('.container-autocomplete').width(),
                            elementWidth       =   $('.product-list li').width(),
                            elementsDisplayed  =   Math.floor(containerWidth / elementWidth),
                            screenWidth        =   $(window).width(); // Initialize variable
                        if(screenWidth > 768){ // Check condition
                            $('.modal .horizontally .product-list li').each(function( index ) {
                                if(index == elementsDisplayed){ // Check condition
                                    var cont = elementsDisplayed -1; // Initialize variable
                                    $(".modal .horizontally .product-list li:gt(" + cont  + ")").hide();
                                }else{
                                    $(".modal .horizontally .product-list li:gt(" + cont  + ")").show();
                                }
                            });
                        }
                    }
                });
            }
        };
    return searchAutoComplete;
});
