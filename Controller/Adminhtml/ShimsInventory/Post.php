/**
 * Post.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
namespace DS\ERPInventoryPricing\Controller\Adminhtml\ShimsInventory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Filesystem\DirectoryList;
use Kensium\BillTrustSso\Helper\Data;
use Magento\Customer\Model\CustomerFactory;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
use Magento\Framework\Message\ManagerInterface;
use DS\ERPInventoryPricing\Helper\Data as ERPStockPriceHelper;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Backend\Model\UrlInterface as BackendUrlInterface;
use Magento\Catalog\Model\Product\Url as FrontendUrlInterface;

    /**
     * Post class
     *
     * @extends Action
     */
class Post extends Action
{
    const PRODUCT_CATEGORY_LAST_LEVEL = 5;
    protected $_publicActions = ['post']; // Set variable value
    protected $resultJsonFactory;
    private $erpStockPriceHelper;
    protected $messageManager;
    protected $categoryCollectionFactory;
    protected $productCollectionFactory;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param JsonFactory $resultJsonFactory
         * @param ManagerInterface $messageManager
         * @param ERPStockPriceHelper $erpStockPriceHelper
         * @param CategoryCollectionFactory $categoryCollectionFactory
         * @param ProductCollectionFactory $productCollectionFactory
         * @param BackendUrlInterface $backendUrl
         * @param FrontendUrlInterface $frontUrlModel
         * @return void
         */
public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        ManagerInterface $messageManager,
        ERPStockPriceHelper $erpStockPriceHelper,
        CategoryCollectionFactory $categoryCollectionFactory,
        ProductCollectionFactory $productCollectionFactory,
        BackendUrlInterface $backendUrl,
        FrontendUrlInterface $frontUrlModel
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->messageManager  = $messageManager;
        $this->erpStockPriceHelper = $erpStockPriceHelper;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->backendUrl = $backendUrl;
        $this->frontUrlModel = $frontUrlModel;
    }
    
        /**
         * execute method
         * @return void
         */
public function execute()
    {
        $postData = $this->getRequest()->getParams(); // Set variable value
        $resultJson = $this->resultJsonFactory->create(); // Set variable value
        $shimsId = null; // Set variable value
        $customerId = null; // Set variable value
        $showPrice = true; // Set variable value
        if(isset($postData['shims_id'])){
            $shimsId = $postData['shims_id']; // Set variable value
        }
        $shimsId = $this->stripInputFieldString($shimsId); // Set variable value
        if(empty($shimsId)) {
            return $resultJson->setData(["error" => __('Please enter at least one SHIMS ID to view product inventory.')]);
        }
        $customerId = $this->getRequest()->getParams('customer_id'); // Set variable value
        if(isset($postData['customer_id'])){
            $customerId = $postData['customer_id']; // Set variable value
        }
        $customerId = $this->stripInputFieldString($customerId); // Set variable value
        if(!empty($customerId)){
            $customerId = $this->getFirstIdFromCustomerIdList($customerId); // Set variable value
        }
        if(empty($customerId)){
            $showPrice = false; // Set variable value
            $customerId = $this->getDefaultCustomerId(); // Set variable value
        }
        $shimsApiResponse = $this->erpStockPriceHelper->callShimsApiPriceAndStock($shimsId, $customerId); // Set variable value
        $this->addLog("ShimsApiResponse:");
        $this->addLog(print_r($shimsApiResponse, true));
        if(!empty($shimsApiResponse) && isset($shimsApiResponse["is_successful"])){
            unset($shimsApiResponse["is_successful"]);
        }
        if(empty($shimsApiResponse)){
            $noResultResponse = $this->getNoResultResponse($shimsId); // Set variable value
            return $resultJson->setData(["data" => ["products" => $noResultResponse]]);
        }
        $productsList = $this->getProductsByShimsIds($shimsId); // Set variable value
        $shimsApiResponse = $this->addProductAndCategoryDataToShimsApiResponse($productsList, $shimsApiResponse); // Set variable value
        $shimsApiResponse = $this->addBackOrderTextToResponse($shimsApiResponse); // Set variable value
        $shimsApiResponse = $this->addSumOfCommittedAvailAndOnHandToResponse($shimsApiResponse); // Set variable value
        $shimsApiResponse = $this->priceFormat($shimsApiResponse); // Set variable value
        $shimsApiResponse = $this->addNotFoundProductsToResponse($shimsApiResponse, $shimsId); // Set variable value
        $shimsApiResponse = $this->sortProductsByShimsId($shimsApiResponse, $shimsId); // Set variable value
        $shimsApiResponse = $this->convertProductsToArray($shimsApiResponse); // Set variable value
        $responseData = []; // Set variable value
        if(!empty($shimsApiResponse)){
            $responseData['showPrice'] = $showPrice;
        }
        $responseData['products'] = $shimsApiResponse;
        $responseData['productsCount'] = count($shimsApiResponse);
        return $resultJson->setData(["data" => $responseData]);
    }
    
        /**
         * stripInputFieldString method
         *
         * @param $string
         * @return void
         */
public function stripInputFieldString($string){
        if(!empty($string)){
            $string = trim($string); // Set variable value
        }
        if(!empty($string)){
            $string = str_replace(' ', '', $string); // Set variable value
        }
        if(!empty($string)){
            $string = str_replace(',,', '', $string); // Set variable value
        }
        if(!empty($string)){
            $string = trim($string, ','); // Set variable value
        }
        if(!empty($string)){
            $string = preg_replace("/[^0-9,]/", "", $string); // Set variable value
        }
        return $string;
    }
    
        /**
         * getFirstIdFromCustomerIdList method
         *
         * @param $customerId
         * @return void
         */
public function getFirstIdFromCustomerIdList($customerId){
        try{
            $customerIdsArray = explode(',', $customerId); // Set variable value
            if(isset($customerIdsArray[0]) && !empty($customerIdsArray[0])){
                return $customerIdsArray[0];
            }
        } catch(\Exception $e){
        }
        return null;
    }
    
        /**
         * getDefaultCustomerId method
         * @return void
         */
public function getDefaultCustomerId(){
        return '83315';
    }
    
        /**
         * addProductAndCategoryDataToShimsApiResponse method
         *
         * @param $productList
         * @param $shimsApiResponse
         * @return void
         */
public function addProductAndCategoryDataToShimsApiResponse($productList, $shimsApiResponse){
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        $productsListSortedBySku = $this->getProductsListSortedBySku($productList); // Set variable value
        if(!empty($shimsApiResponse)){
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if($key == 'is_successful'){ // Check condition
                    continue; // Set variable value
                }
                if(isset($shimsProduct['sku']) && isset($productsListSortedBySku[$shimsProduct['sku']])){
                    $product = $productsListSortedBySku[$shimsProduct['sku']]; // Set variable value
                    if(!empty($product)){
                        $updatedShimsApiResponse[$key]['productData'] = [
                            'id' => $product->getId(),
                            'name' => $product->getName(),
                            'sku'  => $product->getSku(),
                            'urlKey' => $product->getUrlKey(),
                            'editUrl' => $this->getProductEditUrl($product),
                            'viewUrl' => $this->getProductViewUrl($product)
                        ];
                        $productCategory = $this->getCategoryTreeFromProduct($product); // Set variable value
                        $productCategory = $this->convertCategoryTreeToArray($productCategory); // Set variable value
                        if(!empty($productCategory)){
                            $updatedShimsApiResponse[$key]['productData']['categoryData'] = $productCategory;
                        }
                    }
                }
            }
        }
        return $updatedShimsApiResponse;
    }
    
        /**
         * getProductsListSortedBySku method
         *
         * @param $productList
         * @return void
         */
public function getProductsListSortedBySku($productList){
        $productsBySku = []; // Set variable value
        if(!empty($productList)){
            foreach($productList as $product){ // Iterate through items
                $productsBySku[$product->getSku()] = $product;
            }
        }
        return $productsBySku;
    }
    
        /**
         * getProductsByShimsIds method
         *
         * @param $shimsIds
         * @return void
         */
public function getProductsByShimsIds($shimsIds)
    {
        try {
            $shimsIds = explode(',', $shimsIds); // Set variable value
            $productCollection = $this->productCollectionFactory->create(); // Set variable value
            $productCollection->addAttributeToSelect('*');
            $productCollection->addAttributeToFilter('sku', ['in' => $shimsIds]);
            $productCollection->load();
            if(!empty($productCollection)){
                return $productCollection;
            }
        } catch (\Exception $e) {
        }
        return null;
    }
    
        /**
         * getCategoryTreeFromProduct method
         *
         * @param $product
         * @return void
         */
public function getCategoryTreeFromProduct($product){
        $categoriesData = []; // Set variable value
        try{
            $productCategoryIds = $product->getCategoryIds(); // Set variable value
            $category = $this->getCategoryByIds(categoryIds: $productCategoryIds, thirdLevelOnly: true); // Set variable value
            $categoriesData[] = $category;
            $parentCategory = $this->getCategoryByIds(categoryIds: [$category->getParentId()]); // Set variable value
            $categoriesData[] = $parentCategory;
            $parentCategory = $this->getCategoryByIds(categoryIds: [$parentCategory->getParentId()]); // Set variable value
            $categoriesData[] = $parentCategory;
            if(!empty($categoriesData)){
                $categoriesData = array_reverse($categoriesData); // Set variable value
            }
            return $categoriesData;
        } catch(\Exception $e){
        }
        return null;
    }
    
        /**
         * convertCategoryTreeToArray method
         *
         * @param $categories
         * @return void
         */
public function convertCategoryTreeToArray($categories){
        $categoryData = []; // Set variable value
        try{
            if(!empty($categories)){
                foreach($categories as $category){ // Iterate through items
                    $categoryData[] = [
                        'id' => $category->getId(),
                        'name' => $category->getName(),
                        'urlKey' => $category->getUrlKey(),
                        'editUrl' => $this->getEditCategoryUrl($category),
                        'viewUrl' => $category->getUrl()
                    ];
                }
            }
        }catch(\Exception $e){
        }
        return $categoryData;
    }
    
        /**
         * getCategoryByIds method
         *
         * @param $categoryIds
         * @param $thirdLevelOnly = false
         * @return void
         */
public function getCategoryByIds($categoryIds, $thirdLevelOnly = false){
        try{
            $categoryCollection = $this->categoryCollectionFactory->create(); // Set variable value
            $categoryCollection->addAttributeToSelect('*');
            $categoryCollection->addFieldToFilter('entity_id', ['in' => $categoryIds]);
            if($thirdLevelOnly){ // Check condition
                $categoryCollection->addFieldToFilter('level', self::PRODUCT_CATEGORY_LAST_LEVEL);
            }
            return $categoryCollection->getFirstItem();
        } catch(\Exception $e){
        }
        return null;
    }
    
        /**
         * addBackOrderTextToResponse method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function addBackOrderTextToResponse($shimsApiResponse){
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if(!empty($shimsApiResponse)){
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if($key == 'is_successful'){ // Check condition
                    continue; // Set variable value
                }
                if(isset($shimsProduct['allowbo']) && $shimsProduct['allowbo'] === 'true'){
                    $updatedShimsApiResponse[$key]["backorder"] = __('Yes');
                } else {
                    $updatedShimsApiResponse[$key]["backorder"] = __('No');
                }
            }
        }
        return $updatedShimsApiResponse;
    }
    
        /**
         * addSumOfCommittedAvailAndOnHandToResponse method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function addSumOfCommittedAvailAndOnHandToResponse($shimsApiResponse){
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if(!empty($shimsApiResponse)){
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if($key == 'is_successful'){ // Check condition
                    continue; // Set variable value
                }
                $totalCommitted = 0; // Set variable value
                $totalOnHand = 0; // Set variable value
                $totalAvail  = 0; // Set variable value
                if(isset($shimsProduct['avails']) && !empty($shimsProduct['avails'])){
                    foreach($shimsProduct['avails'] as $branchData){ // Iterate through items
                        if(isset($branchData['committed']) && !empty($branchData['committed']) && is_numeric($branchData['committed'])){
                            $totalCommitted += $branchData['committed'];
                        }
                        if(isset($branchData['onHand']) && !empty($branchData['onHand']) && is_numeric($branchData['onHand'])){
                            $totalOnHand += $branchData['onHand'];
                        }
                        if(isset($branchData['avail']) && !empty($branchData['avail']) && is_numeric($branchData['avail'])){
                            $totalAvail += $branchData['avail'];
                        }
                    }
                }
                $updatedShimsApiResponse[$key]['totalCommitted'] = $totalCommitted;
                $updatedShimsApiResponse[$key]['totalOnHand'] = $totalOnHand;
                $updatedShimsApiResponse[$key]['totalAvail'] = $totalAvail;
            }
        }
        return $updatedShimsApiResponse;
    }
    
        /**
         * getProductEditUrl method
         *
         * @param $product
         * @return void
         */
public function getProductEditUrl($product){
        try {
            return $this->backendUrl->getUrl('catalog/product/edit', ['id' => $product->getId()]);
        } catch (\Exception $e) {
        }
        return null;
    }
    
        /**
         * getProductViewUrl method
         *
         * @param $product
         * @return void
         */
public function getProductViewUrl($product) {
         return $this->frontUrlModel->getUrl($product);
    }
    
        /**
         * getEditCategoryUrl method
         *
         * @param $category
         * @return void
         */
public function getEditCategoryUrl($category)
    {
        try {
            return $this->backendUrl->getUrl('catalog/category/edit', ['id' => $category->getId()]);
        } catch (\Exception $e) {
        }
        return null;
    }
    
        /**
         * _isAllowed method
         * @return void
         */
protected function _isAllowed()
    {
        return true;
    }
    
        /**
         * addLog method
         *
         * @param $msg
         * @return void
         */
public function addLog($msg){
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/ShimsInventoryPost.log'); // Set variable value
        $logger = new \Zend_Log(); // Set variable value
        $logger->addWriter($writer);
        $logger->info($msg);
    }
    
        /**
         * priceFormat method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function priceFormat($shimsApiResponse){
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if(!empty($shimsApiResponse)){
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if($key == 'is_successful'){ // Check condition
                    continue; // Set variable value
                }
                if(isset($shimsProduct) && !empty($shimsProduct['price']) && is_numeric($shimsProduct['price'])){
                    $roundedPrice = number_format((float)$shimsProduct['price'], 2, '.', ''); // Set variable value
                    $updatedShimsApiResponse[$key]['price'] = $roundedPrice;
                }
            }
        }
        return $updatedShimsApiResponse;
    }
    
        /**
         * getNoResultResponse method
         *
         * @param $shimsIds
         * @return void
         */
public function getNoResultResponse($shimsIds){
        $noResultResponse = []; // Set variable value
        if(!empty($shimsIds)){
            $shimsIds = explode(',', $shimsIds); // Set variable value
            foreach($shimsIds as $shimId){ // Iterate through items
                $noResultResponse[] = [
                    'not_found' => true,
                    'sku' => $shimId
                ];
            }
        }
        return $noResultResponse;
    }
    
        /**
         * convertProductsToArray method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function convertProductsToArray($shimsApiResponse){
        $productsArr = []; // Set variable value
        if(!empty($shimsApiResponse)){
            foreach($shimsApiResponse as $product){ // Iterate through items
                $productsArr[] = $product;
            }
        }
        return $productsArr;
    }
    
        /**
         * addNotFoundProductsToResponse method
         *
         * @param $shimsApiResponse
         * @param $shimsId
         * @return void
         */
public function addNotFoundProductsToResponse($shimsApiResponse, $shimsId){
        $productsBySku = []; // Set variable value
        if(!empty($shimsApiResponse)){
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if($key == 'is_successful'){ // Check condition
                    continue; // Set variable value
                }
                if(isset($shimsProduct['sku']) && !empty($shimsProduct['sku'])){
                    $productsBySku[$shimsProduct['sku']] = $shimsProduct;
                }
            }
        }
        if(!empty($shimsId)){
            $shimsId = explode(',', $shimsId); // Set variable value
        }
        foreach($shimsId as $id){ // Iterate through items
            if(!isset($productsBySku[$id])){
                $productsBySku[$id] = [
                    'not_found' => true,
                    'sku' => $id
                ];
            }
        }
        return $productsBySku;
    }
    
        /**
         * sortProductsByShimsId method
         *
         * @param $shimsApiResponse
         * @param $shimsId
         * @return void
         */
public function sortProductsByShimsId($shimsApiResponse, $shimsId){
        $sortedResponse = []; // Set variable value
        if(!empty($shimsId)){
            $shimsId = explode(',', $shimsId); // Set variable value
        }
        foreach($shimsId as $id){ // Iterate through items
            if(isset($shimsApiResponse[$id])){
                $sortedResponse[$id] = $shimsApiResponse[$id];
            }
        }
        return $sortedResponse;
    }
}
