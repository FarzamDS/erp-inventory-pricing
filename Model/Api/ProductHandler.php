/**
 * ProductHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\ProductHandlerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Backend\Model\UrlInterface as BackendUrlInterface;
use Magento\Catalog\Model\Product\Url as FrontendUrlInterface;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
use Amasty\ShopbyBase\Api\UrlBuilderInterface;
use Magento\Eav\Model\Entity\Attribute\Option;

    /**
     * ProductHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements ProductHandlerInterface
     */
class ProductHandler extends ERPStockPriceHandler implements ProductHandlerInterface
{
    const PRODUCT_CATEGORY_LAST_LEVEL = 5;
    protected $request;
    protected $response;
    protected $jsonSerializer;
    protected $productRepository;
    protected $backendUrl;
    protected $frontUrlModel;
    protected $categoryCollectionFactory;
    protected $storeManager;
    private $brandAttribute;
    protected $amUrlBuilder;
    
        /**
         * __construct method
         *
         * @param Request $request
         * @param Response $response
         * @param Json $jsonSerializer
         * @param ProductRepositoryInterface $productRepository
         * @param BackendUrlInterface $backendUrl
         * @param FrontendUrlInterface $frontUrlModel
         * @param CategoryCollectionFactory $categoryCollectionFactory
         * @param StoreManagerInterface $storeManager
         * @param \Amasty\ShopbyBrand\Model\Attribute $brandAttribute
         * @param UrlBuilderInterface $amUrlBuilder
         * @return void
         */
public function __construct(
        Request $request,
        Response $response,
        Json $jsonSerializer,
        ProductRepositoryInterface $productRepository,
        BackendUrlInterface $backendUrl,
        FrontendUrlInterface $frontUrlModel,
        CategoryCollectionFactory $categoryCollectionFactory,
        StoreManagerInterface $storeManager,
        \Amasty\ShopbyBrand\Model\Attribute $brandAttribute,
        UrlBuilderInterface $amUrlBuilder
    ) {
        parent::__construct($response, $jsonSerializer);
        $this->request  = $request;
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
        $this->productRepository = $productRepository;
        $this->backendUrl = $backendUrl;
        $this->frontUrlModel = $frontUrlModel;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->storeManager =  $storeManager;
        $this->brandAttribute = $brandAttribute;
        $this->amUrlBuilder = $amUrlBuilder;
    }
    
        /**
         * fetchProduct method
         *
         * @param $sku
         * @return void
         */
public function fetchProduct($sku)
    {    
        if (empty($sku)) {
            throw new \Exception("Please provide a valid sku.");
        }
        $response = []; // Set variable value
        try{
            $product = $this->productRepository->get($sku); // Set variable value
            $response = $this->getResponseDataFromProduct($product); // Set variable value
        } catch(\Exception $e){
            throw new \Exception($e->getMessage());    
        }
        return $this->returnSuccessResponse($response);
    }
    
        /**
         * getResponseDataFromProduct method
         *
         * @param $product
         * @return void
         */
public function getResponseDataFromProduct($product)
    {
        $brandName = ""; // Set variable value
        $brandUrl  = ""; // Set variable value
        if (empty($product)) {
            return [];
        }
        $productCategories = $this->getCategoryTreeFromProduct($product); // Set variable value
        $productCategories = $this->convertCategoryTreeToArray($productCategories); // Set variable value
        $brandOption = $this->getBrandOptionFromProduct($product); // Set variable value
        if (!empty($brandOption)) {
            $brandName = $brandOption->getLabel(); // Set variable value
            $brandUrl  = $this->getBrandUrl($brandOption); // Set variable value
        }
        $responseData = [
            "sku" => $product->getSku(),
            "name" => $product->getName(),
            "shortDescription" => $product->getShortDescription(),
            "brand" => $brandName,
            "brandUrl" => $brandUrl,
            "viewUrl" => $this->getProductViewUrl($product),
            "editUrl" => $this->getProductEditUrl($product),
            "imageUrl" => $this->getProductImageUrl($product),
            "categoryData" => $productCategories
        ]; // Set variable value
        return $responseData;
    }
    
        /**
         * getProductViewUrl method
         *
         * @param $product
         * @return void
         */
public function getProductViewUrl($product)
    {
         return $this->frontUrlModel->getUrl($product);
    }
    
        /**
         * getProductEditUrl method
         *
         * @param $product
         * @return void
         */
public function getProductEditUrl($product)
    {
        try {
            return $this->backendUrl->getUrl('catalog/product/edit', ['id' => $product->getId()]);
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
public function getCategoryTreeFromProduct($product)
    {
        $categoriesData = []; // Set variable value
        try{
            $productCategoryIds = $product->getCategoryIds(); // Set variable value
            $category = $this->getCategoryByIds(categoryIds: $productCategoryIds, thirdLevelOnly: true); // Set variable value
            $categoriesData[] = $category;
            $parentCategory = $this->getCategoryByIds(categoryIds: [$category->getParentId()]); // Set variable value
            $categoriesData[] = $parentCategory;
            $parentCategory = $this->getCategoryByIds(categoryIds: [$parentCategory->getParentId()]); // Set variable value
            $categoriesData[] = $parentCategory;
            if (!empty($categoriesData)) {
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
public function convertCategoryTreeToArray($categories)
    {
        $categoryData = []; // Set variable value
        try{
            if (!empty($categories)) {
                foreach ($categories as $category) { // Iterate through items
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
public function getCategoryByIds($categoryIds, $thirdLevelOnly = false)
    {
        try{
            $categoryCollection = $this->categoryCollectionFactory->create(); // Set variable value
            $categoryCollection->addAttributeToSelect('*');
            $categoryCollection->addFieldToFilter('entity_id', ['in' => $categoryIds]);
            if ($thirdLevelOnly) { // Check condition
                $categoryCollection->addFieldToFilter('level', self::PRODUCT_CATEGORY_LAST_LEVEL);
            }
            return $categoryCollection->getFirstItem();
        } catch(\Exception $e){
        }
        return null;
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
         * getProductImageUrl method
         *
         * @param $product
         * @return void
         */
public function getProductImageUrl($product)
    {
        $store = $this->storeManager->getStore(); // Set variable value
        $productImageUrl = $store->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . 'catalog/product/cache' . $product->getImage(); // Set variable value
        return $productImageUrl;
    }
    
        /**
         * getBrandOptionFromProduct method
         *
         * @param $product
         * @return void
         */
public function getBrandOptionFromProduct($product)
    {
        try{
            $brandsIds = $product->getBrands(); // Set variable value
            if (!empty($brandsIds)) {
                $brandsIds = explode(",", $brandsIds); // Set variable value
                $brandsIds = end($brandsIds); // Set variable value
            }
            $options = $this->brandAttribute->getOptions(); // Set variable value    
            if (!empty($options)) {
                foreach ($options as $option) { // Iterate through items
                    if ($option->getValue() == $brandsIds) {
                        return $option;
                    }
                }
            }
        } catch(\Exception $e){
        }
        return null;
    }
    
        /**
         * getBrandUrl method
         *
         * @param Option $option
         * @return void
         */
public function getBrandUrl(Option $option)
    {
        return $this->amUrlBuilder->getUrl('ambrand/index/index', ['id' => $option->getValue()]);
    }
