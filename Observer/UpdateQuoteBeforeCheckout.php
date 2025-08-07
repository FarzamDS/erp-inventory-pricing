/**
 * UpdateQuoteBeforeCheckout.php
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
use Magento\Framework\Exception\NoSuchEntityException;
use Kensium\ERPConnector\Helper\Service;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Kensium\Invoice\Helper\Data as InvoiceData;
use Magento\Customer\Model\Session;
use Kensium\OpenOrder\Helper\Data as HelperData;

    /**
     * UpdateQuoteBeforeCheckout class
     * @implements ObserverInterface
     */
class UpdateQuoteBeforeCheckout implements ObserverInterface
{
    private $helper;
    private $service;
    protected $scopeConfig;
    const XML_PATH_ERP_ERROR = 'erpconnector/configerp/erp_failed_message';
    private $customerSession;
    private $invoiceHelper;
    private $helperData;
    
        /**
         * __construct method
         *
         * @param Data $helper
         * @param Service $service
         * @param ScopeConfigInterface $scopeConfig
         * @param Session $customerSession
         * @param InvoiceData $invoiceHelper
         * @param HelperData $helperData
         * @return void
         */
public function __construct(
        Data $helper,
        Service $service,
        ScopeConfigInterface $scopeConfig,
        Session $customerSession,
        InvoiceData $invoiceHelper,
        HelperData $helperData
    ) {
        $this->helper = $helper;
        $this->service = $service;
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
        $error = false; // Set variable value
        $erpError = false; // Set variable value
        $cart = $observer->getEvent()->getData('cart'); // Set variable value
        $data = $observer->getEvent()->getInfo()->toArray(); // Set variable value
        foreach ($data as $itemId => $itemInfo) { // Iterate through items
            if ($item = $cart->getQuote()->getItemById($itemId)) {
                $sku = $item->getSku(); // Set variable value
                $qty = 1; // Set variable value
                if (array_key_exists('qty', $itemInfo) && is_numeric($itemInfo['qty'])) {
                    $qty = $itemInfo['qty']; // Set variable value
                }
                if ($sku) { // Check condition
                    $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku)); // Set variable value
                    if(!$response['is_successful']){ // Check condition
                        $erpError = true; // Set variable value
                    }
                }
                $virtualProductSkus = explode(",", $this->invoiceHelper->getVirtualProductId()); // Set variable value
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
                    if($price <= 0 || ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')){
                        $error = true; // Set variable value
                    }
                    $this->helper->updateQuoteItemPrice($item, $price);
                }
                else if(in_array($item->getProduct()->getSku(), $virtualProductSkus)) {
                    $price =  $this->customerSession->getInvoicePrice(); // Set variable value
                    $this->helper->updateQuoteItemPrice($item, $price);
                } 
                else if (in_array($item->getProduct()->getSku(),$this->helperData->getVirtualProductId())) {
                    $price = $this->customerSession->getPaydepositPrice(); // Set variable value
                    $this->helper->updateQuoteItemPrice($item, $price);
            } 
            else {
                    throw new LocalizedException(__('This product is not valid to purchase as price not available.'));
                }
            } else {
                throw new NoSuchEntityException(__('Cart item does not exists.'));
            }
        }
        if($erpError){ // Check condition
            $erpErrorMessage = $this->scopeConfig->getValue(
                self::XML_PATH_ERP_ERROR,
                ScopeInterface::SCOPE_STORE
            ); // Set variable value
            throw new LocalizedException(__($erpErrorMessage));
        }
        if($error){ // Check condition
            throw new LocalizedException(__('The requested quantity is not available.'));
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
