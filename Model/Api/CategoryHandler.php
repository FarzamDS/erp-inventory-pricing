/**
 * CategoryHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\CategoryHandlerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\Category;

    /**
     * CategoryHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements CategoryHandlerInterface
     */
class CategoryHandler extends ERPStockPriceHandler implements CategoryHandlerInterface
{
    const CATEGORY_LEVEL_SECOND = 2;
    const CATEGORY_INCLUDE_IN_MENU_TRUE = true;
    protected $request;
    protected $response;
    protected $jsonSerializer;
    protected $categoryCollectionFactory;
    
        /**
         * __construct method
         *
         * @param Request $request
         * @param Response $response
         * @param Json $jsonSerializer
         * @param CategoryCollectionFactory $categoryCollectionFactory
         * @return void
         */
public function __construct(
        Request $request,
        Response $response,
        Json $jsonSerializer,
        CategoryCollectionFactory $categoryCollectionFactory
    ) {
        parent::__construct($response, $jsonSerializer);
        $this->request  = $request;
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }
    
        /**
         * fetchAllCategories method
         * @return void
         */
public function fetchAllCategories()
    {    
        $response = []; // Set variable value
        try{
            $categories = $this->getAllCategories(); // Set variable value
            $response   = $this->getResponseDataFromCategories($categories); // Set variable value
        } catch (\Exception $e){
            throw new \Exception($e->getMessage());
        }
        return $this->returnSuccessResponse($response);
    }
    
        /**
         * getAllCategories method
         * @return void
         */
public function getAllCategories()
    {
        $categories = $this->categoryCollectionFactory->create()
            ->addAttributeToSelect("*")
            ->addFieldToFilter("level", ["gteq" => self::CATEGORY_LEVEL_SECOND]); // Set variable value
        return $categories;
    }
    
        /**
         * getResponseDataFromCategories method
         *
         * @param $categories
         * @return void
         */
public function getResponseDataFromCategories($categories)
    {
        if (empty($categories)) {
            return [];
        }
        $response = []; // Set variable value
        foreach ($categories as $category) { // Iterate through items
            $response[] = [
                "id"        => $category->getId(),
                "parentId"  => $category->getParentId(),
                "name"      => $category->getName(),
                "url"       => $category->getUrl()
            ];
        }
        return $response;
    }
