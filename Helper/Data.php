/**
 * Data.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Helper;
use Kensium\ERPConnector\Helper\Service;
use Magento\Customer\Model\SessionFactory;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Quote\Model\Quote\Item;
use Kensium\ToogleStore\Helper\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Amasty\ShopbyBase\Helper\OptionSetting;
use Amasty\ShopbyBrand\Model\ConfigProvider;
use Amasty\Storelocator\Model\LocationFactory as AmastyStoreLocationFactory;
use Magento\User\Model\UserFactory as AdminUserFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Company\Api\CompanyManagementInterface;

    /**
     * Data class
     *
     * @extends AbstractHelper
     */
class Data extends AbstractHelper
{
    const DEFAULT_CUSTOMER_BRANCH_ID = 1;
    private $service;
    private $customerSession;
    private $storeManager;
    private $switchHelper;
    protected $scopeConfig;
    protected $brandSetting;
    protected $amastyConfigProvider;
    protected $amastyStoreLocation;
    protected $adminUserFactory;
    protected $searchCriteriaBuilder;
    protected $productRepositoryInterface;
    protected $companyManagementInterface;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param Service $service
         * @param SessionFactory $customerSession
         * @param StoreManagerInterface $storeManager
         * @param ScopeConfigInterface $scopeConfig
         * @param Config $switchHelper
         * @param OptionSetting $brandSetting
         * @param ConfigProvider $amastyConfigProvider
         * @param AmastyStoreLocationFactory $amastyStoreLocation
         * @param AdminUserFactory $adminUserFactory
         * @param SearchCriteriaBuilder $searchCriteriaBuilder
         * @param ProductRepositoryInterface $productRepositoryInterface
         * @param CompanyManagementInterface $companyManagementInterface
         * @return void
         */
public function __construct(
        Context $context,
        Service $service,
        SessionFactory $customerSession,
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        Config $switchHelper,
        OptionSetting $brandSetting,
        ConfigProvider $amastyConfigProvider,
        AmastyStoreLocationFactory $amastyStoreLocation,
        AdminUserFactory $adminUserFactory,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        ProductRepositoryInterface $productRepositoryInterface,
        CompanyManagementInterface $companyManagementInterface
    ) {
        $this->service = $service;
        $this->customerSession = $customerSession;
        $this->storeManager = $storeManager;
        $this->switchHelper = $switchHelper;
        $this->brandSetting = $brandSetting;
        $this->amastyConfigProvider = $amastyConfigProvider;
        $this->amastyStoreLocation = $amastyStoreLocation;
        $this->adminUserFactory   = $adminUserFactory;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->productRepositoryInterface = $productRepositoryInterface;
        $this->companyManagementInterface = $companyManagementInterface;
        parent::__construct($context);
    }
    
        /**
         * isCustomerLoggedIn method
         * @return void
         */
public function isCustomerLoggedIn()
    {
        $customer = $this->customerSession->create(); // Set variable value
        if ($customer->isLoggedIn()) {
            if($this->switchHelper->isPhase2Enable() == 0) {
                $customer->logout();
                return false;
            }
            return true;
        }
        return false;
    }
    
        /**
         * getLoggedInCustomer method
         * @return void
         */
public function getLoggedInCustomer(){
        return $this->customerSession->create()->getCustomer();
    }
    
        /**
         * getBranchLevelStockDisplayMessage method
         * @return void
         */
public function getBranchLevelStockDisplayMessage()
    {
        return $this->scopeConfig->getValue("branchlevel/stock/message",ScopeInterface::SCOPE_STORE
        );
    }
    
        /**
         * logoutCustomer method
         * @return void
         */
public function logoutCustomer()
    {
        $customer = $this->customerSession->create(); // Set variable value
        $customer->logout();
        return;
    }
    
        /**
         * getProductPriceStock method
         *
         * @param $allIds
         * @param $allBrands = []
         * @return void
         */
public function getProductPriceStock($allIds, $allBrands = [])
    {
        $products = $this->getProducts($allIds); // Set variable value
        $currency = $this->storeManager->getStore()->getCurrentCurrency()->getCurrencySymbol(); // Set variable value
        $currency = !empty($currency) ? $currency : 'USD'; // Set variable value
        $responseData = []; // Set variable value
        if (!empty($allIds)) {
            $requestBody = $this->prepareRequestData($allIds); // Set variable value
            $shimsResponse = $this->service->getService('getPrice')->call($requestBody); // Set variable value
            foreach ($allIds as $productSku => $productId) { // Iterate through items
                $responseData[$productId]['price'] = [
                    'type' => 'simple',
                    'base' => 0,
                    'special' => 0,
                ]; // Set variable value
                if (isset($shimsResponse[$productSku])) {
                    $basePrice = 0; // Set variable value
                    $responseData[$productId]['sku'] = $productSku;
                    $responseData[$productId]['avails'] = $shimsResponse[$productSku]['avails'];
                    $responseData[$productId]['branch'] = $shimsResponse[$productSku]['branch'];
                    $responseData[$productId]['baseQty'] = $shimsResponse[$productSku]['branchstock'];
                    $responseData[$productId]['branchstock'] = $shimsResponse[$productSku]['branchstock'];
                    $responseData[$productId]['corpstock'] = $shimsResponse[$productSku]['corpstock'];
                    $responseData[$productId]['allowbo'] = $shimsResponse[$productSku]['allowbo'];
                    $responseData[$productId]['error'] = $shimsResponse[$productSku]['error'];
                    $responseData[$productId]['message'] = $shimsResponse[$productSku]['message'];
                    if (isset($shimsResponse[$productSku]['qtybreaks'])) {
                        foreach ($shimsResponse[$productSku]['qtybreaks'] as $priceQuantity) { // Iterate through items
                            if ($priceQuantity['qtybreak'] == 1) { // Check condition
                                $basePrice = (float)$priceQuantity['qtyprice']; // Set variable value
                            }
                            if ($priceQuantity['qtyprice'] <= 0) { // Check condition
                                $basePrice = 0; // Set variable value
                            }
                            $responseData[$productId]['price']['qtyprice'][$priceQuantity['qtybreak']] = $priceQuantity['qtyprice'];
                        }
                    }
                    $responseData[$productId]['price']['base'] = $basePrice;
                    if(isset($allBrands[$productId])){
                        $brandOptionId = $allBrands[$productId]; // Set variable value
                        $brand = $this->brandSetting->getSettingByOption($brandOptionId,
                            $this->getBrandAttributeCode(),
                            (int)$this->storeManager->getStore()->getId()); // Set variable value
                        if($brand->getData('is_call_for_pricing')){
                            $responseData[$productId]['price']['base'] = 0;
                            $responseData[$productId]['price']['qtyprice'] = 0;
                            $responseData[$productId]['allowbo'] = false;
                        }
                    }
                    $customerCompany = $this->getCustomerCompany(); // Set variable value
                    $responseData[$productId]["product_name"] = "";
                    $responseData[$productId]["product_url"]  =  "";
                    $responseData[$productId]["customer_company"]  =  "";
                    if(!empty($customerCompany)){
                        $responseData[$productId]["customer_company"]  =  $customerCompany->getCompanyName();
                    }
                    if(!empty($products) && isset($products[$productId])){
                        $responseData[$productId]["product_name"] = $products[$productId]->getName();
                        $responseData[$productId]["product_url"] = $products[$productId]->getProductUrl();
                    }
                 }
            }
            if (!empty($responseData)) {
                $responseData['currencySymbol'] = $currency;
            }
        }
        return $responseData;
    }
    
        /**
         * prepareRequestData method
         *
         * @param $allIds
         * @param $customerNumber = null
         * @return void
         */
private function prepareRequestData($allIds, $customerNumber = null)
    {
        $requestBody = []; // Set variable value
        foreach ($allIds as $sku => $productId) { // Iterate through items
            $requestBody['skus'][] = [
                'sku' => $sku, 'qty' => 1
            ]; // Set variable value
        }
        $requestBody['checkfallback'] = 1;
        if($customerNumber){ // Check condition
            $requestBody['customer_number'] = $customerNumber;
        }
        return $requestBody;
    }
    
        /**
         * updateQuoteItemPrice method
         *
         * @param Item $item
         * @param $erpPrice
         * @return void
         */
public function updateQuoteItemPrice(Item $item, $erpPrice)
    {
        if ($item && isset($erpPrice)) {
            $item->setCustomPrice($erpPrice);
            $item->setOriginalCustomPrice($erpPrice);
            return true;
        }
        return false;
    }
    
        /**
         * unsetShimsData method
         * @return void
         */
public function unsetShimsData()
    {
        $this->customerSession->create()->unsShimsResponse();
        return true;
    }
    
        /**
         * getBrandAttributeCode method
         * @return void
         */
private function getBrandAttributeCode(): string
    {
        return $this->amastyConfigProvider->getBrandAttributeCode();
    }
    
        /**
         * checkBrandCallForPricing method
         *
         * @param $product
         * @return void
         */
public function checkBrandCallForPricing($product){
        if(!empty($product->getBrands())){
            $brandOptionId = (int) $product->getBrands(); // Set variable value
            $brand = $this->brandSetting->getSettingByOption($brandOptionId,
                $this->getBrandAttributeCode(),
                (int)$this->storeManager->getStore()->getId()); // Set variable value
            return $brand->getData('is_call_for_pricing');
        }
    }
    
        /**
         * getLowStockContactInfo method
         * @return void
         */
public function getLowStockContactInfo(){
        $customer = $this->getLoggedInCustomer(); // Set variable value
        $this->addLog("LoggedInCustomer: " . !empty($customer));
        $mainLocation = null; // Set variable value
        $salesRepDetail = null; // Set variable value
        if(!empty($customer) && !empty($customer->getCustomerWarehouse())){
            $this->addLog("getCustomerWarehouse: " . $customer->getCustomerWarehouse());
            $location = $this->getWarehouseLocation($customer->getCustomerWarehouse()); // Set variable value
            $this->addLog("CustomerLocation: " . !empty($location));
            if(!empty($location)){
                $mainLocation = $location; // Set variable value
                $this->addLog("Main location = customer location");
                $this->addLog("CustomerShopSalesRepId: " . $location->getShopSalesRepId());
                $salesRep = $this->getAdminUserById($location->getShopSalesRepId()); // Set variable value
                $this->addLog("CustomerSalesRep: " . !empty($salesRep));
                $this->addLog("CustomerSalesRepEmail: " . $salesRep->getEmail());
                if(!empty($salesRep) && strpos($salesRep->getEmail(), '@shop.com') !== false){
                    $salesRepDetail = [
                        "firstname" => $salesRep->getFirstname(),
                        "lastname"  => $salesRep->getLastname(),
                        "email"     => $salesRep->getEmail()
                    ]; // Set variable value
                    $this->addLog("SalesRepDetails");
                    $this->addLog(print_r($salesRepDetail,true));
                }
            }
        }
        if(empty($salesRepDetail)){
            $this->addLog("Customer Sales rep detail not found");
            $defaultLocation = $this->getWarehouseLocation(self::DEFAULT_CUSTOMER_BRANCH_ID); // Set variable value
            $this->addLog("DefaultLocation: " . !empty($defaultLocation));
            if(!empty($defaultLocation)){
                $this->addLog("Main location is empty");
                if(empty($mainLocation)){
                    $this->addLog("MainLocation = Default location");
                    $mainLocation = $defaultLocation; // Set variable value
                }
                $this->addLog("DefaultLocationSalesRepId: " . $defaultLocation->getShopSalesRepId());
                $salesRep = $this->getAdminUserById($defaultLocation->getShopSalesRepId()); // Set variable value
                $this->addLog("DefaultSalesRepFound: " . !empty($salesRep));
                $this->addLog("DefaultSalesRepEmail: " . $salesRep->getEmail());
                if(!empty($salesRep) && strpos($salesRep->getEmail(), '@shop.com') !== false){
                    $salesRepDetail = [
                        "firstname" => $salesRep->getFirstname(),
                        "lastname"  => $salesRep->getLastname(),
                        "email"     => $salesRep->getEmail()
                    ]; // Set variable value
                    $this->addLog("DefaultSalesRepDetails");
                    $this->addLog(print_r($salesRepDetail,true));
                }
            }
        }
        if(empty($salesRepDetail)){
            $this->addLog("Default sales rep not found");
            $salesRepDetail = [
                "firstname" => "",
                "lastname"  => "",
                "email"     => ""
            ]; // Set variable value
            $this->addLog("EmptySalesRepDetails");
            $this->addLog(print_r($salesRepDetail, true));
        }
        if(empty($mainLocation)){
            $this->addLog("Main location still not found");
            $defaultLocation = $this->getWarehouseLocation(self::DEFAULT_CUSTOMER_BRANCH_ID); // Set variable value
            $this->addLog("DefaultWareHouseFound2: " . !empty($defaultLocation));
            if(empty($defaultLocation)){
                $this->addLog("Returning empty array");
                return [];
            }
            $this->addLog("Setting main location to default location 2");
            $mainLocation = $defaultLocation; // Set variable value
        }
        $this->addLog("Returning sales rep details");
        $this->addLog(print_r([
            "location_id" => $mainLocation->getId(),
            "location_phone" => $mainLocation->getPhone(),
            "sales_rep_details" => $salesRepDetail
        ],true));
        return [
            "location_id" => $mainLocation->getId(),
            "location_phone" => $mainLocation->getPhone(),
            "sales_rep_details" => $salesRepDetail
        ];
    }
    
        /**
         * getWarehouseLocation method
         *
         * @param $warehouseId
         * @return void
         */
public function getWarehouseLocation($warehouseId){
        try{
            return $this->amastyStoreLocation->create()->load($warehouseId, "shop_branch_id");
        }catch(\Exception $e){
            $e->getMessage();
        }
        return null;
    }
    
        /**
         * getAdminUserById method
         *
         * @param $id
         * @return void
         */
public function getAdminUserById($id){
        try{
            return $this->adminUserFactory->create()->load($id);
        }
        catch(\Exception $e){
            $e->getMessage();
        }
        return null;
    }
    
        /**
         * getProducts method
         *
         * @param $productIds
         * @return void
         */
public function getProducts($productIds){
        $searchCriteriaBuilder = $this->searchCriteriaBuilder; // Set variable value
        $searchCriteriaBuilder->addFilter('entity_id', $productIds, 'in');
        $searchCriteria = $searchCriteriaBuilder->create(); // Set variable value
        try {
            $productList = $this->productRepositoryInterface->getList($searchCriteria); // Set variable value
            return $productList->getItems();
        } catch (\Exception $e) {
            $e->getMessage();
        }
        return [];
    }
    
        /**
         * getCustomerCompany method
         * @return void
         */
public function getCustomerCompany(){
        try{
            $customer = $this->getLoggedInCustomer(); // Set variable value
            if(!empty($customer)){
                $company  = $this->companyManagementInterface->getByCustomerId($customer->getId()); // Set variable value
                return $company?$company : null;
            }
        } catch(\Exception $e){
            $e->getMessage();
        }
    }
    
        /**
         * callShimsApiPriceAndStock method
         *
         * @param $productIds
         * @param $customerNumber
         * @return void
         */
public function callShimsApiPriceAndStock($productIds, $customerNumber){
        try{
            $productIdArr = explode(',', $productIds); // Set variable value
            $productIdArr = $this->convertArrayToSupportedPriceApiPayload($productIdArr); // Set variable value
            $requestBody = $this->prepareRequestData($productIdArr, $customerNumber); // Set variable value
            $this->addLogTest(print_r($requestBody, true));
            $shimsResponse = $this->service->getService('getPrice')->call($requestBody); // Set variable value
            $this->addLogTest(print_r($shimsResponse, true));
            return $shimsResponse;
        } catch(\Exception $e){
            $this->addLogTest($e->getMessage());
        }
        return null;
    }
    
        /**
         * addLog method
         *
         * @param $msg
         * @return void
         */
public function addLog($msg){
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/pdp_noinventory_msg.log'); // Set variable value
        $logger = new \Zend_Log(); // Set variable value
        $logger->addWriter($writer);
        $logger->info($msg);
    }
    
        /**
         * convertArrayToSupportedPriceApiPayload method
         *
         * @param $productIdArr
         * @return void
         */
public function convertArrayToSupportedPriceApiPayload($productIdArr){
        $updatedProductIdArr = []; // Set variable value
        if(!empty($productIdArr)){
            foreach($productIdArr as $productId){ // Iterate through items
                $updatedProductIdArr[$productId] = $productId;
            }
        }
        return $updatedProductIdArr;
    }
    
        /**
         * addLogTest method
         *
         * @param $msg
         * @return void
         */
public function addLogTest($msg){
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/updateCustomerWithSHims.log'); // Set variable value
        $logger = new \Zend_Log(); // Set variable value
        $logger->addWriter($writer);
        $logger->info($msg);
    }
}
