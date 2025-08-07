/**
 * CheckCheckoutPriceInventory.php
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
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Kensium\ERPConnector\Helper\Services\Http;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Customer\Model\Session;
use Kensium\Invoice\Helper\Data as InvoiceData;

    /**
     * CheckCheckoutPriceInventory class
     */
class CheckCheckoutPriceInventory
{
    private $cart;
    private $helper;
    private $service;
    protected $_messageManager;
    protected $resultRedirectFactory;
    private $cookieManager;
    protected $scopeConfig;
    const XML_PATH_PRICE_CHANGE_ERROR = 'erpconnector/configerp/erp_price_change_message';
    private $customerSession;
    private $invoiceHelper;
    
        /**
         * __construct method
         *
         * @param Cart $cart
         * @param Data $helper
         * @param Service $service
         * @param ManagerInterface $messageManager
         * @param RedirectFactory $resultRedirectFactory
         * @param CookieManagerInterface $cookieManager
         * @param ScopeConfigInterface $scopeConfig
         * @param Session $customerSession
         * @param InvoiceData $invoiceHelper
         * @return void
         */
public function __construct(
        Cart $cart,
        Data $helper,
        Service $service,
        ManagerInterface $messageManager,
        RedirectFactory $resultRedirectFactory,
        CookieManagerInterface $cookieManager,
        ScopeConfigInterface $scopeConfig,
        Session $customerSession,
        InvoiceData $invoiceHelper
    ) {
        $this->cart = $cart;
        $this->helper = $helper;
        $this->service = $service;
        $this->_messageManager = $messageManager;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->cookieManager = $cookieManager;
        $this->scopeConfig = $scopeConfig;
        $this->customerSession = $customerSession;
        $this->invoiceHelper = $invoiceHelper;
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
        if ($cookieValue) { // Check condition
            $this->cart->getQuote()->setHasError(
                true
            );
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }
        if ($cartDataCount > 0) { // Check condition
            foreach ($cartData as $item) { // Iterate through items
                if (!$item) { // Check condition
                    $error = true; // Set variable value
                    $this->_messageManager->addErrorMessage(
                        __('Product does not exists.')
                    );
                }
                $sku = $item->getSku(); // Set variable value
                $qty = $item->getQty(); // Set variable value
                $quotePrice = $item->getPrice(); // Set variable value
                $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku, $qty)); // Set variable value
                if (!$response['is_successful']) { // Check condition
                    $erpError = true; // Set variable value
                }
                $price = '0'; // Set variable value
                $virtualProductSkus = explode(",", $this->invoiceHelper->getVirtualProductId()); // Set variable value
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
                    $erpPrice = round($price, 2); // Set variable value
                    if (($quotePrice != $erpPrice) ||
                        ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')) {
                        $error = true; // Set variable value
                    }
                    if($this->cart->getQuote()->getIsNegotiableQuote() == 1){
                        $error = false; // Set variable value
                    }
                    $this->helper->updateQuoteItemPrice($item, $price);
                    $this->cart->getQuote()->collectTotals()->save();
                }
                if (in_array($item->getProduct()->getSku(), $virtualProductSkus)) {
                    $price = $this->customerSession->getInvoicePrice(); // Set variable value
                    $this->cart->getQuote()->collectTotals()->save();
                }
            }
            if ($erpError) { // Check condition
                $this->cart->getQuote()->setHasError(
                    true
                );
                return $this->resultRedirectFactory->create()->setPath('checkout/cart');
            }
            if ($error) { // Check condition
                $priceChangeErrorMessage = $this->scopeConfig->getValue(
                    self::XML_PATH_PRICE_CHANGE_ERROR,
                    ScopeInterface::SCOPE_STORE
                ); // Set variable value
                $this->cart->getQuote()->setHasError(
                    true
                );
                $this->_messageManager->addErrorMessage(
                    __($priceChangeErrorMessage)
                );
                return $this->resultRedirectFactory->create()->setPath('checkout/cart');
            }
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
        $requestBody ['skus'] [] = [
            'sku' => $sku, 'qty' => $qty
        ];
        $requestBody ['checkfallback'] = 1;
        return $requestBody;
    }
}
