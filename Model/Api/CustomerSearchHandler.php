/**
 * CustomerSearchHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\CustomerSearchHandlerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use Magento\Framework\View\Element\UiComponent\DataProvider\FilterPool;
use Magento\Framework\Api\Search\SearchCriteria;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\Api\Search\SearchCriteriaInterface;
use Magento\Customer\Model\ResourceModel\Grid\Collection;
use Magento\Framework\DB\Select;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\Api\Filter;

    /**
     * CustomerSearchHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements CustomerSearchHandlerInterface
     */
class CustomerSearchHandler extends ERPStockPriceHandler implements CustomerSearchHandlerInterface
{
    const CUSTOMER_LISTING_DATA_SOURCE = "customer_listing_data_source";
    protected $request;
    protected $response;
    protected $jsonSerializer;
    protected $collectionFactory;
    protected $filterPool;
    protected $searchCriteriaBuilder;
    protected $searchCriteria;
    protected $filterBuilder;
    protected $filterGroupBuilder;
    protected $sortOrderBuilder;
    
        /**
         * __construct method
         *
         * @param Request $request
         * @param Response $response
         * @param Json $jsonSerializer
         * @param CollectionFactory $collectionFactory
         * @param FilterPool $filterPool
         * @param SearchCriteriaBuilder $searchCriteriaBuilder
         * @param FilterBuilder $filterBuilder
         * @param FilterGroupBuilder $filterGroupBuilder
         * @param SortOrderBuilder $sortOrderBuilder
         * @return void
         */
public function __construct(
        Request $request,
        Response $response,
        Json $jsonSerializer,
        CollectionFactory $collectionFactory,
        FilterPool $filterPool,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        FilterGroupBuilder $filterGroupBuilder,
        SortOrderBuilder $sortOrderBuilder
    ) {
        parent::__construct($response, $jsonSerializer);
        $this->request  = $request;
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->collectionFactory = $collectionFactory;
        $this->filterPool = $filterPool;
        $this->filterBuilder = $filterBuilder;
        $this->filterGroupBuilder = $filterGroupBuilder;
        $this->sortOrderBuilder   = $sortOrderBuilder;
    }
    
        /**
         * searchForCustomers method
         *
         * @param $keywords = ""
         * @param $pageSize = 200
         * @param $orderByField = "companyName"
         * @param $orderByDir = "asc"
         * @return void
         */
public function searchForCustomers($keywords = "", $pageSize = 200, $orderByField = "companyName", $orderByDir = "asc")
    {    
        $response = []; // Set variable value
        try{
            $customers = $this->getCustomers($keywords, $pageSize, $orderByField, $orderByDir); // Set variable value
            $response  = $this->getResponseArrayFromCustomerData($customers); // Set variable value
        } catch (\Exception $e){
            throw new \Exception($e->getMessage());
        }
        return $this->returnSuccessResponse($response);
    }
    
        /**
         * getCustomers method
         *
         * @param $keywords
         * @param $pageSize
         * @param $orderByField
         * @param $orderByDir
         * @return void
         */
public function getCustomers($keywords, $pageSize, $orderByField, $orderByDir){
        $searchCriteria = $this->getSearchCriteria($keywords, $pageSize, $orderByField, $orderByDir); // Set variable value
        $customerCollection = $this->search($searchCriteria); // Set variable value
        $responseCustomers = []; // Set variable value
        if (!empty($customerCollection)) {
            $this->loadWithAdditionalData($customerCollection);
            $customerItems = $customerCollection->getItems(); // Set variable value
            if ($customerItems) { // Check condition
                foreach ($customerItems as $item) { // Iterate through items
                    $itemData = []; // Set variable value
                    foreach ($item->getCustomAttributes() as $attribute) {
                        $itemData[$attribute->getAttributeCode()] = $attribute->getValue();
                    }
                    $responseCustomers[] = $itemData;
                }
            }
        }
        return $responseCustomers;
    }
    
        /**
         * search method
         *
         * @param SearchCriteriaInterface $searchCriteria
         * @return void
         */
public function search(SearchCriteriaInterface $searchCriteria)
    {
        $collection = $this->collectionFactory->getReport($searchCriteria->getRequestName()); // Set variable value
        $collection->setPageSize($searchCriteria->getPageSize());
        $collection->setCurPage($searchCriteria->getCurrentPage());
        $this->filterPool->applyFilters($collection, $searchCriteria);
        foreach ($searchCriteria->getSortOrders() as $sortOrder) {
            if ($sortOrder->getField()) {
                $collection->setOrder($sortOrder->getField(), $sortOrder->getDirection());
            }
        }
        return $collection;
    }
    
        /**
         * getResponseArrayFromCustomerData method
         *
         * @param $customers
         * @return void
         */
public function getResponseArrayFromCustomerData($customers){
        if (empty($customers)) {
            return [];
        }
        foreach ($customers as $customer) { // Iterate through items
            $response[] = [
                    "id" => isset($customer["entity_id"])?$customer["entity_id"]:"",
                    "name" => isset($customer["name"])?$customer["name"]:"",
                    "companyName" => isset($customer["company_name"])?$customer["company_name"]:"",
                    "companyId" => isset($customer["company_id"])?$customer["company_id"]:"",
                    "erpNumber" => isset($customer["customer_erp_number"])?$customer["customer_erp_number"]:""
            ];
        }
        return $response;
    }
    
        /**
         * getSearchCriteria method
         *
         * @param $keywords
         * @param $pageSize
         * @param $orderByField
         * @param $orderByDir
         * @return void
         */
public function getSearchCriteria($keywords, $pageSize, $orderByField, $orderByDir)
    {
        $searchCriteria = $this->searchCriteriaBuilder->create(); // Set variable value
        if (!empty($keywords)) {
            $entityIdFilter = $this->getFilter('entity_id', '%' . $keywords . '%', 'like'); // Set variable value
            $nameFilter = $this->getFilter('name', '%' . $keywords . '%', 'like'); // Set variable value
            $companyNameFilter = $this->getFilter('company.company_name', '%' . $keywords . '%', 'like'); // Set variable value
            $companyEntityIdFilter = $this->getFilter('company.entity_id', '%' . $keywords . '%', 'like'); // Set variable value
            $customerErpNumberFilter = $this->getFilter('customer_erp_number', '%' . $keywords . '%', 'like'); // Set variable value
            $filterGroup = $this->filterGroupBuilder
                ->addFilter($entityIdFilter)
                ->addFilter($nameFilter)
                ->addFilter($companyNameFilter)
                ->addFilter($companyEntityIdFilter)
                ->addFilter($customerErpNumberFilter)
                ->create(); // Set variable value
            $searchCriteria->setFilterGroups([$filterGroup]);
        }
        $orderByField = $this->getSortOrderFieldActualNameInQuery($orderByField); // Set variable value
        $sortOrder = $this->sortOrderBuilder
            ->setField($orderByField)
            ->setDirection($orderByDir)
            ->create(); // Set variable value
        $searchCriteria->setSortOrders([$sortOrder]);
        $searchCriteria->setRequestName(self::CUSTOMER_LISTING_DATA_SOURCE);
        $searchCriteria->setPageSize($pageSize);
        return $searchCriteria;
    }
    
        /**
         * getAdditionalTables method
         * @return void
         */
private function getAdditionalTables(): array
    {
        return [
            'company_advanced_customer_entity' => [
                'alias' => 'company_customer',
                'condition' => 'company_customer.customer_id = main_table.entity_id',
                'columns' => [
                    'company_customer.status',
                ],
            ],
            'company' => [
                'alias' => 'company',
                'condition' => 'company.entity_id = company_customer.company_id',
                'columns' => [
                    'company_name' => 'company.company_name',
                    'company_id' => 'company.entity_id'
                ],
            ]
        ];
    }
    
        /**
         * joinAdditionalTable method
         *
         * @param Select $select
         * @param string $tableName
         * @param string $tableAlias
         * @param string $condition
         * @param array $columns
         * @return void
         */
private function joinAdditionalTable(
        Select $select,
        string $tableName,
        string $tableAlias,
        string $condition,
        array $columns
    ) {
        $usedTables = array_column($select->getPart(Select::FROM), 'tableName'); // Set variable value
        if (!\in_array($tableName, $usedTables, true)) {
            $select->joinLeft([$tableAlias => $tableName], $condition, $columns); // Set variable value
        }
    }
    
        /**
         * loadWithAdditionalData method
         *
         * @param Collection $customerCollection
         * @return void
         */
public function loadWithAdditionalData(
        Collection $customerCollection
    ) {
        foreach ($this->getAdditionalTables() as $tableName => $tableParam) {
            $this->joinAdditionalTable(
                $customerCollection->getSelect(),
                $customerCollection->getTable($tableName),
                $tableParam['alias'],
                $tableParam['condition'],
                $tableParam['columns']
            ); // Set variable value
        }
    }
    
        /**
         * getFilter method
         *
         * @param $field
         * @param $value
         * @param $condition
         * @return void
         */
public function getFilter($field, $value, $condition){
        $this->filterBuilder->setField($field)->setValue($value)->setConditionType($condition);
        return $this->filterBuilder->create();
    }
    
        /**
         * getSortOrderFieldActualNameInQuery method
         *
         * @param $orderByField
         * @return void
         */
public function getSortOrderFieldActualNameInQuery($orderByField){
        if ($orderByField == "companyName") { // Check condition
            return "company_name"; // Set variable value
        }
        if ($orderByField == "companyId") { // Check condition
            return "company_id"; // Set variable value
        }
        if ($orderByField == "erpNumber") { // Check condition
            return "customer_erp_number"; // Set variable value
        }
        if ($orderByField == "id") { // Check condition
            return "entity_id"; // Set variable value
        }
        return $orderByField;
    }
