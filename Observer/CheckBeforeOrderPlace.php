/**
 * CheckBeforeOrderPlace.php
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
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Kensium\ERPConnector\Helper\Service;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Kensium\Invoice\Helper\Data as InvoiceData;
use Magento\Customer\Model\Session;

    /**
     * CheckBeforeOrderPlace class
     * @implements ObserverInterface
     */
class CheckBeforeOrderPlace implements ObserverInterface
{
    const XML_PATH_ERP_ERROR = 'erpconnector/configerp/erp_failed_message';
    const XML_PATH_PRICE_CHANGE_ERROR = 'erpconnector/configerp/erp_price_change_message';
    private $helper;
    private $service;
    protected $scopeConfig;
    protected $_messageManager;
    protected $resultRedirectFactory;
    private $customerSession;
    private $invoiceHelper;
    
        /**
         * __construct method
         *
         * @param Data $helper
         * @param Service $service
         * @param ScopeConfigInterface $scopeConfig
         * @param ManagerInterface $messageManager
         * @param RedirectFactory $resultRedirectFactory
         * @param Session $customerSession
         * @param InvoiceData $invoiceHelper
         * @return void
         */
public function __construct(
        Data $helper,
        Service $service,
        ScopeConfigInterface $scopeConfig,
        ManagerInterface $messageManager,
        RedirectFactory $resultRedirectFactory,
        Session $customerSession,
        InvoiceData $invoiceHelper
    ) {
        $this->helper = $helper;
        $this->service = $service;
        $this->scopeConfig = $scopeConfig;
        $this->_messageManager = $messageManager;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerSession = $customerSession;
        $this->invoiceHelper = $invoiceHelper;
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
        $error = false; // Set variable value
        $erpError = false; // Set variable value
        $cart = $observer->getEvent()->getData('quote'); // Set variable value
        $sku = ''; // Set variable value
        $virtualProductSkus = explode(",", $this->invoiceHelper->getVirtualProductId()); // Set variable value
        foreach ($cart->getAllItems() as $item) {
            $sku = $item->getSku(); // Set variable value
            $quotePrice = $item->getPrice(); // Set variable value
            $qty = $item->getQty(); // Set variable value
            $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku,$qty)); // Set variable value
            if(!$response['is_successful']){ // Check condition
                $erpError = true; // Set variable value
            }
            if (isset($response[$sku])) {
                if(isset($response[$sku]['qtybreaks'])){
                    foreach ($response[$sku]['qtybreaks'] as $items){ // Iterate through items
                        if($items['qtybreak'] == 1){ // Check condition
                            $price = $items['qtyprice']; // Set variable value
                        }
                        if($qty >= $items['qtybreak']){ // Check condition
                            $price = $items['qtyprice']; // Set variable value
                        }
                    }
                }
                $erpPrice = round($price,2); // Set variable value
                if(($quotePrice != $erpPrice) || ($response[$sku]['branchstock'] <= $qty &&
                        $response[$sku]['allowbo'] === 'false')) {
                    $error = true; // Set variable value
                }
                if($cart->getIsNegotiableQuote() == 1){
                    $error = false; // Set variable value
                }
                $this->helper->updateQuoteItemPrice($item, $price);
            }
            if(in_array($item->getProduct()->getSku(), $virtualProductSkus)) {
                $price =  $this->customerSession->getInvoicePrice(); // Set variable value
                $this->helper->updateQuoteItemPrice($item, $price);
            }
        }
        if($erpError){ // Check condition
            $erpErrorMessage = $this->scopeConfig->getValue(
                self::XML_PATH_ERP_ERROR,
                ScopeInterface::SCOPE_STORE
            ); // Set variable value
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
        }
        if($error){ // Check condition
            $erpPriceChangeErrorMessage = $this->scopeConfig->getValue(
                self::XML_PATH_PRICE_CHANGE_ERROR,
                ScopeInterface::SCOPE_STORE
            ); // Set variable value
            $this->_messageManager->addErrorMessage(
                __($erpPriceChangeErrorMessage)
            );
            return $this->resultRedirectFactory->create()->setPath('checkout/cart');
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
public function prepareRequestData($sku,$qty)
    {
        $requestBody ['skus'][] = [
            'sku' => $sku, 'qty' => $qty
        ];
        return $requestBody;
    }
}
