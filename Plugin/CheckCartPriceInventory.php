/**
 * CheckCartPriceInventory.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Plugin;
use Magento\Checkout\Model\Cart;
use Kensium\ERPConnector\Helper\Service;
use DS\ERPInventoryPricing\Helper\Data;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Kensium\ERPConnector\Helper\Services\Http;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

    /**
     * CheckCartPriceInventory class
     */
class CheckCartPriceInventory
{
    private $cart;
    private $helper;
    private $service;
    protected $_messageManager;
    private $cookieManager;
    protected $scopeConfig;
    const XML_PATH_CART_ERROR = 'erpconnector/cart_message/cart_message_text';
    const XML_PATH_ERP_ERROR = 'erpconnector/configerp/erp_failed_message';
    
        /**
         * __construct method
         *
         * @param Cart $cart
         * @param Data $helper
         * @param Service $service
         * @param ManagerInterface $messageManager
         * @param CookieManagerInterface $cookieManager
         * @param ScopeConfigInterface $scopeConfig
         * @return void
         */
public function __construct(
        Cart $cart,
        Data $helper,
        Service $service,
        ManagerInterface $messageManager,
        CookieManagerInterface $cookieManager,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->cart = $cart;
        $this->helper = $helper;
        $this->service = $service;
        $this->_messageManager = $messageManager;
        $this->cookieManager = $cookieManager;
        $this->scopeConfig = $scopeConfig;
    }
    
        /**
         * beforeExecute method
         * @return void
         */
public function beforeExecute()
    {
        $error = false; // Set variable value
        $erpError = false; // Set variable value
        $cartData = $this->cart->getQuote()->getAllItems(); // Set variable value
        $cartDataCount = count($cartData); // Set variable value
        $cookieValue = $this->cookieManager->getCookie(Http::COOKIE_NAME); // Set variable value
        $erpErrorMessage = $this->scopeConfig->getValue(
            self::XML_PATH_ERP_ERROR,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        if ($cookieValue) { // Check condition
            $this->_messageManager->addErrorMessage(
                __($erpErrorMessage)
            );
            $this->cart->getQuote()->setHasError(
                true
            );
            return $this;
        }
        if ($cartDataCount > 0) { // Check condition
            foreach ($cartData as $item) { // Iterate through items
                if (!$item) { // Check condition
                    $this->_messageManager->addErrorMessage(
                        __('Product does not exists.')
                    );
                }
                $sku = $item->getSku(); // Set variable value
                $qty = $item->getQty(); // Set variable value
                $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku, $qty)); // Set variable value
                if (!$response['is_successful']) { // Check condition
                    $erpError = true; // Set variable value
                }
                $price = 0; // Set variable value
                if (isset($response[$sku])) {
                    if (isset($response[$sku]['qtybreaks'])) {
                        foreach ($response[$sku]['qtybreaks'] as $items) { // Iterate through items
                            if ($items['qtybreak'] == 1) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                            if ($qty >= $items['qtybreak']) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                        }
                    }
                    if ($price <= 0 || ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')) {
                        $cartErrorMessage = $this->scopeConfig->getValue(
                            self::XML_PATH_CART_ERROR,
                            ScopeInterface::SCOPE_STORE
                        ); // Set variable value
                        $error = true; // Set variable value
                        if ($price <= 0) { // Check condition
                            $item->setHasError(
                                true
                            )->addMessage(
                                __($cartErrorMessage)
                            );
                        }
                        if ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false') { // Check condition
                            $item->setHasError(
                                true
                            )->addMessage(
                                __($cartErrorMessage)
                            );
                        }
                    }
                    $this->helper->updateQuoteItemPrice($item, $price);
                }
            }
            if ($error) { // Check condition
                $this->cart->getQuote()->setHasError(
                    true
                );
            }
            if ($erpError) { // Check condition
                $this->_messageManager->addErrorMessage(
                    __($erpErrorMessage)
                );
            }
            $this->cart->getQuote()->collectTotals()->save();
        }
        return $this;
    }
    
        /**
         * prepareRequestData method
         *
         * @param $sku
         * @param $qty
         * @return void
         */
public function prepareRequestData($sku, $qty)
    {
        $requestBody ['skus'][] = [
            'sku' => $sku, 'qty' => $qty
        ];
        return $requestBody;
    }
}