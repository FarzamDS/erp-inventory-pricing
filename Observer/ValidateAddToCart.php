/**
 * ValidateAddToCart.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Observer;
use DS\ERPInventoryPricing\Helper\Data;
use Magento\Checkout\Helper\Cart;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Kensium\ERPConnector\Helper\Service;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Customer\Model\Session;
use Kensium\Invoice\Helper\Data as InvoiceData;
use Kensium\OpenOrder\Helper\Paydeposit as HelperData;

    /**
     * ValidateAddToCart class
     * @implements ObserverInterface
     */
class ValidateAddToCart implements ObserverInterface
{
    private $helper;
    private $service;
    private $cart;
    protected $scopeConfig;
    const XML_PATH_ENABLE_BACKORDER = 'erpconnector/backorder_message/enable_backorder_message';
    const XML_PATH_CART_ERROR = 'erpconnector/cart_message/cart_message_text';
    const XML_PATH_ERP_ERROR = 'erpconnector/configerp/erp_failed_message';
    private $customerSession;
    private $invoiceHelper;
    private $helperData;
    
        /**
         * __construct method
         *
         * @param Data $helper
         * @param Service $service
         * @param Cart $cart
         * @param ScopeConfigInterface $scopeConfig
         * @param Session $customerSession
         * @param InvoiceData $invoiceHelper
         * @param HelperData $helperData
         * @return void
         */
public function __construct(
        Data $helper,
        Service $service,
        Cart $cart,
        ScopeConfigInterface $scopeConfig,
        Session $customerSession,
        InvoiceData $invoiceHelper,
        HelperData $helperData
    ) {
        $this->helper = $helper;
        $this->service = $service;
        $this->cart = $cart;
        $this->scopeConfig = $scopeConfig;
        $this->customerSession = $customerSession;
        $this->invoiceHelper = $invoiceHelper;
        $this->helperData = $helperData;
    }
    
        /**
         * execute method
         *
         * @param EventObserver $observer
         * @return void
         */
public function execute(EventObserver $observer)
    {
        $response = []; // Set variable value
        $item = $observer->getEvent()->getData('quote_item'); // Set variable value
        if (!$item) { // Check condition
            throw new NoSuchEntityException(__('Cart item does not exists.'));
        }
        $product = $item->getProduct(); // Set variable value
        $sku = $item->getProduct()->getSku(); // Set variable value
        $qty = $item->getQty(); // Set variable value
        if (!$product) { // Check condition
            throw new NoSuchEntityException(__('Product does not exists.'));
        }
        $price = 0; // Set variable value
        $virtualProductSkus = explode(",", $this->invoiceHelper->getVirtualProductId()); // Set variable value
        if (in_array($item->getProduct()->getSku(), $virtualProductSkus)) {
            $price = $this->customerSession->getInvoicePrice(); // Set variable value
            $this->helper->updateQuoteItemPrice($item, $price);
            return $this;
        }
        if (in_array($item->getProduct()->getSku(), $this->helperData->getDepositeProductSkus())) {
            $price = $this->customerSession->getPaydepositPrice(); // Set variable value
            $this->helper->updateQuoteItemPrice($item, $price);
            return $this;
        }
        if ($sku) { // Check condition
            $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku)); // Set variable value
            if (!$response['is_successful']) { // Check condition
                $erpErrorMessage = $this->scopeConfig->getValue(
                    self::XML_PATH_ERP_ERROR,
                    ScopeInterface::SCOPE_STORE
                ); // Set variable value
                throw new LocalizedException(__($erpErrorMessage));
            }
        }
        $allowBackOrder = $this->scopeConfig->getValue(
            self::XML_PATH_ENABLE_BACKORDER,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        if($response[$sku]['allowbo'] === 'true' && $allowBackOrder) { // Check condition
            $backOrderQty = $qty - $response[$sku]['branchstock']; // Set variable value
            if ($backOrderQty > 0) { // Check condition
                $item->setIsbackorder(1);
            } else{
                $item->setIsbackorder(0);
            }
        }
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
                if ($price <= 0) { // Check condition
                    throw new LocalizedException(__('Price is not available for this product.'));
                }
                if ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false') { // Check condition
                    throw new LocalizedException(__($cartErrorMessage));
                }
            }
            $this->helper->updateQuoteItemPrice($item, $price);
        } else if (in_array($item->getProduct()->getSku(), $virtualProductSkus)) {
            $price = $this->customerSession->getInvoicePrice(); // Set variable value
            $this->helper->updateQuoteItemPrice($item, $price);
        }else if (in_array($item->getProduct()->getSku(), $this->helperData->getDepositeProductSkus())) {
            $price = $this->customerSession->getPaydepositPrice(); // Set variable value      
            $this->helper->updateQuoteItemPrice($item, $price);
        } else {
            throw new LocalizedException(__('This product is not valid to purchase as price not available.'));
        }
        return $this;
    }
    
        /**
         * prepareRequestData method
         *
         * @param $sku
         * @return void
         */
public function prepareRequestData($sku)
    {
        $requestBody ['skus'][] = [
            'sku' => $sku, 'qty' => 1
        ];
        return $requestBody;
    }
}
