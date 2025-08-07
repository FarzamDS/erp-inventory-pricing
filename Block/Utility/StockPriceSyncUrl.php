/**
 * StockPriceSyncUrl.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Block\Utility;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\ScopeInterface;

    /**
     * StockPriceSyncUrl class
     *
     * @extends Template
     */
class StockPriceSyncUrl extends Template
{
    const XML_PATH_CATALOG_DISPLAY = 'erpconnector/price_inventory_configuration/show_price_inventory_catalog';
    const XML_PATH_CATALOG_SELECTOR = 'erpconnector/price_inventory_configuration/catalog_css_selector';
    const XML_PATH_PRODUCT_DISPLAY = 'erpconnector/price_inventory_configuration/show_price_inventory_product';
    const XML_PATH_PRODUCT_SELECTOR = 'erpconnector/price_inventory_configuration/product_details_css_selector';
    const XML_PATH_PRODUCT_COMPARE_DISPLAY = 'erpconnector/price_inventory_configuration/show_price_inventory_compare';
    const XML_PATH_PRODUCT_COMPARE_SELECTOR = 'erpconnector/price_inventory_configuration/compare_css_selector';
    const XML_PATH_PRODUCT_WISHLIST_DISPLAY = 'erpconnector/price_inventory_configuration/show_price_inventory_wishlist';
    const XML_PATH_PRODUCT_WISHLIST_SELECTOR = 'erpconnector/price_inventory_configuration/wishlist_css_selector';
    protected $jsonHelper;
    public $jsLayout;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param SerializerInterface $jsonHelper
         * @param array $data = []
         * @return void
         */
public function __construct(
        Context $context,
        SerializerInterface $jsonHelper,
        array $data = []
    ) {
        parent::__construct($context, $data); // Set variable value
        $this->jsonHelper = $jsonHelper;
        $this->jsLayout = isset($data['jsLayout']) && is_array($data['jsLayout']) ? $data['jsLayout'] : [];
    }
    
        /**
         * getJsLayout method
         * @return void
         */
public function getJsLayout()
    {
        parent::getJsLayout();
        return \Zend_Json::encode($this->jsLayout);
    }
    
        /**
         * getConfig method
         * @return void
         */
public function getConfig()
    {
        return [
            'baseUrl' => $this->getBaseUrl()
        ];
    }
    
        /**
         * getBaseUrl method
         * @return void
         */
public function getBaseUrl()
    {
        return $this->_storeManager->getStore()->getBaseUrl();
    }
    
        /**
         * getPriceInventoryDisplayConfiguration method
         * @return void
         */
public function getPriceInventoryDisplayConfiguration()
    {
        $catalogDisplayStatus = $this->_scopeConfig->getValue(
            self::XML_PATH_CATALOG_DISPLAY,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $catalogSelector = $this->_scopeConfig->getValue(
            self::XML_PATH_CATALOG_SELECTOR,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $productDisplayStatus = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_DISPLAY,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $productSelector = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_SELECTOR,
            ScopeInterface::SCOPE_STORE); // Set variable value
        $compareDisplayStatus = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_COMPARE_DISPLAY,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $compareProductSelector = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_COMPARE_SELECTOR,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $wishlistDisplayStatus = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_WISHLIST_DISPLAY,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $wishlistProductSelector = $this->_scopeConfig->getValue(
            self::XML_PATH_PRODUCT_WISHLIST_SELECTOR,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        return $this->jsonHelper->serialize(
            [
                'catalog_display' => [
                    'enable' => $catalogDisplayStatus,
                    'selector' => $catalogSelector
                ],
                'product_display' => [
                    'enable' => $productDisplayStatus,
                    'selector' => $productSelector
                ],
                'compare_display' => [
                    'enable' => $compareDisplayStatus,
                    'selector' => $compareProductSelector
                ],
                'wishlist_display' => [
                    'enable' => $wishlistDisplayStatus,
                    'selector' => $wishlistProductSelector
                ]
            ]
        );
    }
}
