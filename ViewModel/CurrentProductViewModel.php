/**
 * CurrentProductViewModel.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\ViewModel;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use DS\ERPInventoryPricing\Service\CurrentProduct;
use Magento\Framework\UrlInterface;
use Magento\Customer\Model\Session;

    /**
     * CurrentProductViewModel class
     * @implements ArgumentInterface
     */
class CurrentProductViewModel implements ArgumentInterface
{
    private $currentProduct;
    protected $_urlBuilder;
    private $customerSession;
    
        /**
         * __construct method
         *
         * @param CurrentProduct $currentProduct
         * @param UrlInterface $urlBuilder
         * @param Session $customerSession
         * @return void
         */
public function __construct(
        CurrentProduct $currentProduct,
        UrlInterface $urlBuilder,
        Session $customerSession
    ) {
        $this->currentProduct = $currentProduct;
        $this->_urlBuilder = $urlBuilder;
        $this->customerSession = $customerSession;
    }
    
        /**
         * getProductName method
         * @return void
         */
public function getProductName(): string
    {
        return (string) $this->currentProduct->get()->getName();
    }
    
        /**
         * getProductSku method
         * @return void
         */
public function getProductSku(): string
    {
        return (string) $this->currentProduct->get()->getSku();
    }
    
        /**
         * getConnectSalesPersonUrl method
         * @return void
         */
public function getConnectSalesPersonUrl(){
        return $this->_urlBuilder->getUrl('stockpricesync/product/connectToSalesPerson');
    }
    
        /**
         * customerData method
         * @return void
         */
public function customerData()
    {
        $cData = []; // Set variable value
        if ($this->customerSession->isLoggedIn()) {
            $cData['buyerName'] = $this->customerSession->getCustomer()->getName();
            $cData['buyerEmail'] = $this->customerSession->getCustomer()->getEmail();
            $cData['acnumber'] = $this->customerSession->getCustomer()->getCustomerErpNumber();
        }
        return $cData;
    }
}
