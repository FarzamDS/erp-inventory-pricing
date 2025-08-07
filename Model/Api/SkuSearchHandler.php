/**
 * SkuSearchHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\SkuSearchHandlerInterface;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Search\Model\QueryFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use DS\ERPInventoryPricing\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use WeltPixel\LayeredNavigation\Model\ResourceModel\Fulltext\CollectionFactory as FullTextCollectionFactory;
use WeltPixel\LayeredNavigation\Model\ResourceModel\Fulltext\Collection as FullTextCollection;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\Product;

    /**
     * SkuSearchHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements SkuSearchHandlerInterface
     */
class SkuSearchHandler extends ERPStockPriceHandler implements SkuSearchHandlerInterface
{
    const ES_SEARCH_CONTAINER = "quick_search_container";
    const QUERY_VAR_NAME = 'q';
    protected $productCollectionFactory;
    protected $request;
    protected $fulltextFactory;
    protected $queryFactory;
    protected $categoryCollectionFactory;
    
        /**
         * __construct method
         *
         * @param Response $response
         * @param Json $jsonSerializer
         * @param ProductCollectionFactory  $productCollectionFactory
         * @param RequestInterface          $request
         * @param FullTextCollectionFactory $fulltextFactory
         * @param QueryFactory              $queryFactory
         * @param CategoryCollectionFactory $categoryCollectionFactory
         * @return void
         */
public function __construct(
        Response $response,
        Json $jsonSerializer,
        ProductCollectionFactory  $productCollectionFactory,
        RequestInterface          $request,
        FullTextCollectionFactory $fulltextFactory,
        QueryFactory              $queryFactory,
        CategoryCollectionFactory $categoryCollectionFactory
    )
    {
        parent::__construct($response, $jsonSerializer);
        $this->productCollectionFactory = $productCollectionFactory;
        $this->request = $request;
        $this->fulltextFactory = $fulltextFactory;
        $this->queryFactory = $queryFactory;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }
    
        /**
         * searchForSkus method
         *
         * @param $sku = ""
         * @param $keywords = ""
         * @param $brandIds = []
         * @param $categoryIds = []
         * @param $pageSize = 200
         * @param $orderByField = "score"
         * @param $orderByDir = "desc"
         * @return void
         */
public function searchForSkus($sku = "", $keywords = "", $brandIds = [], $categoryIds = [],
                                  $pageSize = 200, $orderByField = "score", $orderByDir = "desc"
    )
    {
        $response = []; // Set variable value
        try {
            $productsCollection = $this->getProducts($sku, $keywords, $brandIds, $categoryIds, $pageSize, $orderByField, $orderByDir); // Set variable value
            $response = $this->getResponseArrayFromProducts($productsCollection); // Set variable value
        } catch (\Exception $e) {
        }
        return $this->returnSuccessResponse($response);
    }
    
        /**
         * getFullTextCollectionForESTypeQuickSearch method
         * @return void
         */
public function getFullTextCollectionForESTypeQuickSearch()
    {
        return $this->fulltextFactory->create(["searchRequestName" => self::ES_SEARCH_CONTAINER]);
    }
    
        /**
         * initProductCollectionSearchCriteriaBuilder method
         *
         * @param $fulltextCollection
         * @return void
         */
public function initProductCollectionSearchCriteriaBuilder($fulltextCollection)
    {
        return $fulltextCollection->getSearchCriteriaBuilder();
    }
    
        /**
         * getKeywordSearchProductResultIdsFromElasticSearch method
         *
         * @param $keywords
         * @param $orderByField
         * @param $orderByDir
         * @param $currentPage
         * @param $pageSize
         * @return void
         */
public function getKeywordSearchProductResultIdsFromElasticSearch($keywords, $orderByField, $orderByDir, $currentPage, $pageSize)
    {
        $fulltextCollection = $this->getFullTextCollectionForESTypeQuickSearch(); // Set variable value
        $this->initProductCollectionSearchCriteriaBuilder($fulltextCollection);
        if (!empty($keywords)) {
            $this->addKeyWordQueryParamToRequest($keywords);
            $queryObject = $this->queryFactory->get(); // Set variable value
            $queryText = $queryObject->getQueryText(); // Set variable value
            $fulltextCollection->addSearchFilter($queryText);
            $fulltextCollection->setCurPage($currentPage)->setPageSize($pageSize);
            $loadedProducts = $fulltextCollection->load(); // Set variable value
            $productIds = $loadedProducts->getColumnValues("entity_id"); // Set variable value
            return $productIds;
        }
        return [];
    }
    
        /**
         * addKeyWordQueryParamToRequest method
         *
         * @param $keywords
         * @return void
         */
public function addKeyWordQueryParamToRequest($keywords)
    {
        $this->request->setParam(self::QUERY_VAR_NAME, $keywords);
    }
    
        /**
         * getProducts method
         *
         * @param $sku
         * @param $keywords
         * @param $brandIds
         * @param $categoryIds
         * @param $pageSize
         * @param $orderByField
         * @param $orderByDir
         * @return void
         */
public function getProducts($sku, $keywords, $brandIds, $categoryIds, $pageSize, $orderByField, $orderByDir)
    {
        $productCollection = $this->getProductCollection(); // Set variable value
        $allProducts = []; // Set variable value
        if (!empty($keywords)) {
            $products = []; // Set variable value
            $productQueryPage = 1; // Set variable value
            $productQueryPageSize = 100; // Set variable value
            do {
                $products = []; // Set variable value
                $productIds = $this->getKeywordSearchProductResultIdsFromElasticSearch(
                    $keywords,
                    $orderByField,
                    $orderByDir,
                    $productQueryPage,
                    $productQueryPageSize
                ); // Set variable value
                if(count($productIds) > 0) {
                    $productCollection = $this->getProductCollection(); // Set variable value
                    $productCollection = $this->applyBrandCategorySkuFilters($productIds, $productCollection, $sku, $keywords, $brandIds, $categoryIds, $pageSize); // Set variable value
                    $productCollection = $this->addSortOrderToProductCollection($productCollection, $orderByField, $orderByDir); // Set variable value
                    foreach ($productCollection as $product) { // Iterate through items
                        $products[] = $product;
                    }
                    if(count($products) > 0) {
                        $allProducts = array_merge($allProducts, $products); // Set variable value
                    }
                }
                $productQueryPage++;
            } while(count($productIds) > 0 && ! ($pageSize && count($allProducts) >= $pageSize));
        } else {
            $productCollection = $this->getProductCollection(); // Set variable value
            $productCollection = $this->applyBrandCategorySkuFilters($productIds=[], $productCollection, $sku, $keywords, $brandIds, $categoryIds, $pageSize); // Set variable value
            $productCollection = $this->addSortOrderToProductCollection($productCollection, $orderByField, $orderByDir); // Set variable value
            foreach ($productCollection as $product) { // Iterate through items
                $allProducts[] = $product;
            }
        }
        $allProducts = $this->sortResults($allProducts, $orderByField, $orderByDir); // Set variable value
        return $allProducts;
    }
    
        /**
         * addSortOrderToProductCollection method
         *
         * @param $productCollection
         * @param $orderByField
         * @param $orderByDir
         * @return void
         */
public function addSortOrderToProductCollection($productCollection, $orderByField, $orderByDir){
        if($orderByField == "sku"){ // Check condition
            $productCollection->addIntegerSortOrder($orderByField, $orderByDir); // Set variable value
        } else {
            $productCollection->setOrder($orderByField, $orderByDir);
        }
        return $productCollection;
    }
    
        /**
         * sortResults method
         *
         * @param $products
         * @param $orderByField
         * @param $orderByDir
         * @return void
         */
public function sortResults($products, $orderByField, $orderByDir)
    {
        if(!$products || count($products) == 0) {
            return $products;
        }
        try{
            usort($products, function($a, $b) use ($orderByField, $orderByDir) {
                return $this->sortByAttribute($a, $b, $orderByField, $orderByDir);
            });
        } catch (\Exception $e){
        }
        return $products;
    }
    
        /**
         * sortByAttribute method
         *
         * @param $a
         * @param $b
         * @param $attribute
         * @param $direction = "asc"
         * @return void
         */
public function sortByAttribute($a, $b, $attribute, $direction = "asc") {
        $attributeA = $a->getData($attribute); // Set variable value
        $attributeB = $b->getData($attribute); // Set variable value
        if (strtolower($attribute) == "sku") {
            $attributeA = (int) $attributeA; // Set variable value
            $attributeB = (int) $attributeB; // Set variable value
        }
        if ($direction == 'asc') { // Check condition
            if ($attributeA == $attributeB) { // Check condition
                return 0; // Set variable value
            }
            return ($attributeA < $attributeB) ? -1 : 1;
        } else {
            if ($attributeA == $attributeB) { // Check condition
                return 0; // Set variable value
            }
            return ($attributeA > $attributeB) ? -1 : 1;
        }
    }
    
        /**
         * applyBrandCategorySkuFilters method
         *
         * @param $productIds
         * @param $productCollection
         * @param $sku
         * @param $keywords
         * @param $brandIds
         * @param $categoryIds
         * @param $pageSize
         * @return void
         */
public function applyBrandCategorySkuFilters($productIds, $productCollection, $sku, $keywords, $brandIds, $categoryIds, $pageSize)
    {
        if (!empty($sku)) {
            $productCollection = $this->applySkuFilterToCollection($productCollection, $sku); // Set variable value
        }
        if (!empty($brandIds)) {
            $productCollection = $this->applyBrandsFilterToCollection($productCollection, $brandIds); // Set variable value
        }
        if (!empty($categoryIds)) {
            $productCollection = $this->applyCategoriesFilterToCollection($productCollection, $categoryIds); // Set variable value
        }
        if($productIds) { // Check condition
            $productCollection = $this->applyProductIdFilterToCollection($productCollection, $productIds); // Set variable value
            $productCollection->setPageSize(count($productIds));
        } else if($pageSize) { // Check condition
            $productCollection->setPageSize($pageSize);
        }
        return $productCollection;
    }
    
        /**
         * applySkuFilterToCollection method
         *
         * @param $productCollection
         * @param $sku
         * @return void
         */
public function applySkuFilterToCollection($productCollection, $sku)
    {
        if (!empty($productCollection)) {
            $productCollection->addFieldToFilter(
                "sku", [
                    "like" => "%" . $sku . "%"
                ]
            );
        }
        return $productCollection;
    }
    
        /**
         * applyBrandsFilterToCollection method
         *
         * @param $productCollection
         * @param $brandIds
         * @return void
         */
public function applyBrandsFilterToCollection($productCollection, $brandIds)
    {
        if (!empty($productCollection)) {
            $productCollection->addAttributeToFilter(
                "brands", [
                    "in" => $brandIds
                ]
            );
        }
        return $productCollection;
    }
    
        /**
         * applyCategoriesFilterToCollection method
         *
         * @param $productCollection
         * @param $categoryIds
         * @return void
         */
public function applyCategoriesFilterToCollection($productCollection, $categoryIds)
    {
        $allCategoryIdsToFilter = $this->getChildCategoryIds($categoryIds); // Set variable value
        $allCategoryIdsToFilter = array_merge($allCategoryIdsToFilter, $categoryIds); // Set variable value
        if (!empty($productCollection)) {
            $productCollection->addCategoriesFilter(['in' => $allCategoryIdsToFilter]);
        }
        return $productCollection;
    }
    
        /**
         * getChildCategoryIds method
         *
         * @param $categoryIds
         * @return void
         */
public function getChildCategoryIds($categoryIds)
    {
        $childCategoryIds = []; // Set variable value
        $categoryCollection = $this->categoryCollectionFactory->create(); // Set variable value
        $categoryCollection->addAttributeToFilter('parent_id', ['in' => $categoryIds]);
        foreach ($categoryCollection as $category) { // Iterate through items
            $childCategoryIds[] = $category->getId();
            $childCategoryIds = array_merge($childCategoryIds, $this->getChildCategoryIds([$category->getId()])); // Set variable value
        }
        return $childCategoryIds;
    }
    
        /**
         * getProductCollection method
         * @return void
         */
public function getProductCollection()
    {
        $productCollection = $this->productCollectionFactory->create(); // Set variable value
        $productCollection->addAttributeToSelect(["name", "short_description", "brands"]);
        return $productCollection;
    }
    
        /**
         * applyProductIdFilterToCollection method
         *
         * @param $productCollection
         * @param $productIds
         * @return void
         */
public function applyProductIdFilterToCollection($productCollection, $productIds)
    {
        if (!empty($productIds)) {
            $productCollection->addFieldToFilter("entity_id", ["in" => $productIds]);
        }
        return $productCollection;
    }
    
        /**
         * getResponseArrayFromProducts method
         *
         * @param $productCollection
         * @return void
         */
public function getResponseArrayFromProducts($productCollection)
    {
        $response = []; // Set variable value
        foreach ($productCollection as $product) { // Iterate through items
            $response[] = [
                "id" => $product->getEntityId(),
                "sku" => $product->getSku(),
                "name" => $product->getName(),
                "shortDescription" => $product->getShortDescription(),
                "brands" => $product->getBrands(),
                "categories" => $product->getCategoryIds()
            ];
        }
        return $response;
    }
    
        /**
         * getOrderByFieldFromCode method
         *
         * @param $fieldName
         * @return void
         */
public function getOrderByFieldFromCode($fieldName)
    {
        if ($fieldName == "score") { // Check condition
            return "_score"; // Set variable value
        }
        return $fieldName;
    }
}
