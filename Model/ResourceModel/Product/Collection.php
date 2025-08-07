/**
 * Collection.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Model\ResourceModel\Product;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Indexer\Category\Product\TableMaintainer;
use Magento\Catalog\Model\Indexer\Product\Price\PriceTableResolver;
use Magento\Catalog\Model\Product\Attribute\Source\Status as ProductStatus;
use Magento\Catalog\Model\Product\Gallery\ReadHandler as GalleryReadHandler;
use Magento\Catalog\Model\ResourceModel\Product\Collection\ProductLimitationFactory;
use Magento\CatalogUrlRewrite\Model\ProductUrlRewriteGenerator;
use Magento\CatalogUrlRewrite\Model\Storage\DbStorage;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Customer\Model\Indexer\CustomerGroupDimensionProvider;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Indexer\DimensionFactory;
use Magento\Store\Model\Indexer\WebsiteDimensionProvider;
use Magento\Store\Model\Store;
use Magento\Catalog\Model\ResourceModel\Category;
use Zend_Db_Expr;
use Magento\Catalog\Model\ResourceModel\Product\Gallery;
class Collection extends \Magento\Catalog\Model\ResourceModel\Collection\AbstractCollection
{
    public const INDEX_TABLE_ALIAS = 'price_index';
    public const MAIN_TABLE_ALIAS = 'e';
    protected $_idFieldName = 'entity_id'; // Set variable value
    protected $_flatEnabled = []; // Set variable value
    protected $_productWebsiteTable;
    protected $_productCategoryTable;
    protected $_addUrlRewrite = false; // Set variable value
    protected $_urlRewriteCategory = ''; // Set variable value
    protected $_addFinalPrice = false; // Set variable value
    protected $_allIdsCache = null; // Set variable value
    protected $_addTaxPercents = false; // Set variable value
    protected $_productLimitationFilters;
    protected $_productCountSelect = null; // Set variable value
    protected $_isWebsiteFilter = false; // Set variable value
    protected $_priceDataFieldFilters = []; // Set variable value
    protected $_priceExpression;
    protected $_additionalPriceExpression;
    protected $_maxPrice;
    protected $_minPrice;
    protected $_priceStandardDeviation;
    protected $_pricesCount = null; // Set variable value
    protected $_catalogPreparePriceSelect = null; // Set variable value
    protected $_catalogProductFlatState = null; // Set variable value
    protected $moduleManager = null; // Set variable value
    protected $_scopeConfig;
    protected $_customerSession;
    protected $_localeDate;
    protected $_catalogUrl;
    protected $_productOptionFactory;
    protected $_resourceHelper;
    protected $dateTime;
    protected $_groupManagement;
    protected $needToAddWebsiteNamesToResult;
    private $mediaGalleryResource;
    private $productGalleryReadHandler;
    private $metadataPool;
    private $linkField;
    private $backend;
    private $tableMaintainer;
    private $priceTableResolver;
    private $dimensionFactory;
    private $emptyItem;
    private $urlFinder;
    private $categoryResourceModel;
    
        /**
         * __construct method
         *
         * @param \Magento\Framework\Data\Collection\EntityFactory $entityFactory
         * @param \Psr\Log\LoggerInterface $logger
         * @param \Magento\Framework\Data\Collection\Db\FetchStrategyInterface $fetchStrategy
         * @param \Magento\Framework\Event\ManagerInterface $eventManager
         * @param \Magento\Eav\Model\Config $eavConfig
         * @param \Magento\Framework\App\ResourceConnection $resource
         * @param \Magento\Eav\Model\EntityFactory $eavEntityFactory
         * @param \Magento\Catalog\Model\ResourceModel\Helper $resourceHelper
         * @param \Magento\Framework\Validator\UniversalFactory $universalFactory
         * @param \Magento\Store\Model\StoreManagerInterface $storeManager
         * @param \Magento\Framework\Module\Manager $moduleManager
         * @param \Magento\Catalog\Model\Indexer\Product\Flat\State $catalogProductFlatState
         * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
         * @param \Magento\Catalog\Model\Product\OptionFactory $productOptionFactory
         * @param \Magento\Catalog\Model\ResourceModel\Url $catalogUrl
         * @param \Magento\Framework\Stdlib\DateTime\TimezoneInterface $localeDate
         * @param \Magento\Customer\Model\Session $customerSession
         * @param \Magento\Framework\Stdlib\DateTime $dateTime
         * @param GroupManagementInterface $groupManagement
         * @param \Magento\Framework\DB\Adapter\AdapterInterface $connection = null
         * @param ProductLimitationFactory $productLimitationFactory = null
         * @param MetadataPool $metadataPool = null
         * @param TableMaintainer $tableMaintainer = null
         * @param PriceTableResolver $priceTableResolver = null
         * @param DimensionFactory $dimensionFactory = null
         * @param Category $categoryResourceModel = null
         * @param DbStorage $urlFinder = null
         * @param GalleryReadHandler $productGalleryReadHandler = null
         * @param Gallery $mediaGalleryResource = null
         * @return void
         */
public function __construct(
        \Magento\Framework\Data\Collection\EntityFactory $entityFactory,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Data\Collection\Db\FetchStrategyInterface $fetchStrategy,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Magento\Eav\Model\Config $eavConfig,
        \Magento\Framework\App\ResourceConnection $resource,
        \Magento\Eav\Model\EntityFactory $eavEntityFactory,
        \Magento\Catalog\Model\ResourceModel\Helper $resourceHelper,
        \Magento\Framework\Validator\UniversalFactory $universalFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Module\Manager $moduleManager,
        \Magento\Catalog\Model\Indexer\Product\Flat\State $catalogProductFlatState,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Catalog\Model\Product\OptionFactory $productOptionFactory,
        \Magento\Catalog\Model\ResourceModel\Url $catalogUrl,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $localeDate,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Framework\Stdlib\DateTime $dateTime,
        GroupManagementInterface $groupManagement,
        \Magento\Framework\DB\Adapter\AdapterInterface $connection = null,
        ProductLimitationFactory $productLimitationFactory = null,
        MetadataPool $metadataPool = null,
        TableMaintainer $tableMaintainer = null,
        PriceTableResolver $priceTableResolver = null,
        DimensionFactory $dimensionFactory = null,
        Category $categoryResourceModel = null,
        DbStorage $urlFinder = null,
        GalleryReadHandler $productGalleryReadHandler = null,
        Gallery $mediaGalleryResource = null
    ) {
        $this->moduleManager = $moduleManager; // Set variable value
        $this->_catalogProductFlatState = $catalogProductFlatState;
        $this->_scopeConfig = $scopeConfig;
        $this->_productOptionFactory = $productOptionFactory;
        $this->_catalogUrl = $catalogUrl;
        $this->_localeDate = $localeDate;
        $this->_customerSession = $customerSession;
        $this->_resourceHelper = $resourceHelper;
        $this->dateTime = $dateTime;
        $this->_groupManagement = $groupManagement;
        $productLimitationFactory = $productLimitationFactory ?: ObjectManager::getInstance()->get(
            \Magento\Catalog\Model\ResourceModel\Product\Collection\ProductLimitationFactory::class
        ); // Set variable value
        $this->_productLimitationFilters = $productLimitationFactory->create();
        $this->metadataPool = $metadataPool ?: ObjectManager::getInstance()->get(MetadataPool::class);
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $eavConfig,
            $resource,
            $eavEntityFactory,
            $resourceHelper,
            $universalFactory,
            $storeManager,
            $connection
        );
        $this->tableMaintainer = $tableMaintainer ?: ObjectManager::getInstance()
            ->get(TableMaintainer::class);
        $this->priceTableResolver = $priceTableResolver ?: ObjectManager::getInstance()
            ->get(PriceTableResolver::class);
        $this->dimensionFactory = $dimensionFactory
            ?: ObjectManager::getInstance()->get(DimensionFactory::class);
        $this->categoryResourceModel = $categoryResourceModel ?: ObjectManager::getInstance()
            ->get(Category::class);
        $this->urlFinder = $urlFinder ?: ObjectManager::getInstance()->get(DbStorage::class);
        $this->productGalleryReadHandler = $productGalleryReadHandler ?: ObjectManager::getInstance()
            ->get(GalleryReadHandler::class);
        $this->mediaGalleryResource = $mediaGalleryResource ?: ObjectManager::getInstance()
            ->get(Gallery::class);
    }
    
        /**
         * getCatalogPreparedSelect method
         * @return void
         */
public function getCatalogPreparedSelect()
    {
        return $this->_catalogPreparePriceSelect;
    }
    
        /**
         * _preparePriceExpressionParameters method
         *
         * @param $select
         * @return void
         */
protected function _preparePriceExpressionParameters($select)
    {
        $response = new \Magento\Framework\DataObject(); // Set variable value
        $response->setAdditionalCalculations([]);
        $tableAliases = array_keys($select->getPart(\Magento\Framework\DB\Select::FROM)); // Set variable value
        if (in_array(self::INDEX_TABLE_ALIAS, $tableAliases)) {
            $table = self::INDEX_TABLE_ALIAS; // Set variable value
        } else {
            $table = reset($tableAliases); // Set variable value
        }
        $eventArgs = [
            'select' => $select,
            'table' => $table,
            'store_id' => $this->getStoreId(),
            'response_object' => $response,
        ]; // Set variable value
        $this->_eventManager->dispatch('catalog_prepare_price_select', $eventArgs);
        $additional = join('', $response->getAdditionalCalculations()); // Set variable value
        $this->_priceExpression = $table . '.min_price';
        $this->_additionalPriceExpression = $additional;
        $this->_catalogPreparePriceSelect = clone $select;
        return $this;
    }
    
        /**
         * getPriceExpression method
         *
         * @param $select
         * @return void
         */
public function getPriceExpression($select)
    {
        $this->_preparePriceExpressionParameters($select);
        return $this->_priceExpression;
    }
    
        /**
         * getAdditionalPriceExpression method
         *
         * @param $select
         * @return void
         */
public function getAdditionalPriceExpression($select)
    {
        if (null === $this->_additionalPriceExpression) { // Check condition
            $this->_preparePriceExpressionParameters($select);
        }
        return $this->_additionalPriceExpression;
    }
    
        /**
         * getCurrencyRate method
         * @return void
         */
public function getCurrencyRate()
    {
        return $this->_storeManager->getStore($this->getStoreId())->getCurrentCurrencyRate();
    }
    
        /**
         * getFlatState method
         * @return void
         */
public function getFlatState()
    {
        return $this->_catalogProductFlatState;
    }
    
        /**
         * isEnabledFlat method
         * @return void
         */
public function isEnabledFlat()
    {
        if (!isset($this->_flatEnabled[$this->getStoreId()])) {
            $this->_flatEnabled[$this->getStoreId()] = $this->getFlatState()->isAvailable();
        }
        return $this->_flatEnabled[$this->getStoreId()];
    }
    
        /**
         * _construct method
         * @return void
         */
protected function _construct()
    {
        if ($this->isEnabledFlat()) {
            $this->_init(
                \Magento\Catalog\Model\Product::class,
                \Magento\Catalog\Model\ResourceModel\Product\Flat::class
            );
        } else {
            $this->_init(\Magento\Catalog\Model\Product::class, \Magento\Catalog\Model\ResourceModel\Product::class);
        }
        $this->_initTables();
    }
    
        /**
         * _init method
         *
         * @param $model
         * @param $entityModel
         * @return void
         */
protected function _init($model, $entityModel)
    {
        if ($this->isEnabledFlat()) {
            $entityModel = \Magento\Catalog\Model\ResourceModel\Product\Flat::class; // Set variable value
        }
        return parent::_init($model, $entityModel);
    }
    
        /**
         * _initTables method
         * @return void
         */
protected function _initTables()
    {
        $this->_productWebsiteTable = $this->getResource()->getTable('catalog_product_website');
        $this->_productCategoryTable = $this->getResource()->getTable('catalog_category_product');
    }
    
        /**
         * _prepareStaticFields method
         * @return void
         */
protected function _prepareStaticFields()
    {
        if ($this->isEnabledFlat()) {
            return $this;
        }
        return parent::_prepareStaticFields();
    }
    
        /**
         * getNewEmptyItem method
         * @return void
         */
public function getNewEmptyItem()
    {
        if (null === $this->emptyItem) { // Check condition
            $this->emptyItem = parent::getNewEmptyItem();
        }
        $object = clone $this->emptyItem; // Set variable value
        if ($this->isEnabledFlat()) {
            $object->setIdFieldName($this->getEntity()->getIdFieldName());
        }
        return $object;
    }
    
        /**
         * setEntity method
         *
         * @param $entity
         * @return void
         */
public function setEntity($entity)
    {
        if ($this->isEnabledFlat() && $entity instanceof \Magento\Framework\Model\ResourceModel\Db\AbstractDb) {
            $this->_entity = $entity;
            return $this;
        }
        return parent::setEntity($entity);
    }
    
        /**
         * setStore method
         *
         * @param $store
         * @return void
         */
public function setStore($store)
    {
        parent::setStore($store);
        if ($this->isEnabledFlat()) {
            $this->getEntity()->setStoreId($this->getStoreId());
        }
        return $this;
    }
    
        /**
         * _initSelect method
         * @return void
         */
protected function _initSelect()
    {
        if ($this->isEnabledFlat()) {
            $this->getSelect()->from(
                [self::MAIN_TABLE_ALIAS => $this->getEntity()->getFlatTableName()],
                null
            )->columns(
                ['status' => new Zend_Db_Expr(ProductStatus::STATUS_ENABLED)]
            );
            $this->addAttributeToSelect($this->getResource()->getDefaultAttributes());
            if ($this->_catalogProductFlatState->getFlatIndexerHelper()->isAddChildData()) {
                $this->getSelect()->where('e.is_child=?', 0);
                $this->addAttributeToSelect(['child_id', 'is_child']);
            }
        } else {
            $this->getSelect()->from([self::MAIN_TABLE_ALIAS => $this->getEntity()->getEntityTable()]);
        }
        return $this;
    }
    
        /**
         * _loadAttributes method
         *
         * @param $printQuery = false
         * @param $logQuery = false
         * @return void
         */
public function _loadAttributes($printQuery = false, $logQuery = false)
    {
        if ($this->isEnabledFlat()) {
            return $this; // Set variable value
        }
        return parent::_loadAttributes($printQuery, $logQuery);
    }
    
        /**
         * addAttributeToSelect method
         *
         * @param $attribute
         * @param $joinType = false
         * @return void
         */
public function addAttributeToSelect($attribute, $joinType = false)
    {
        if ($this->isEnabledFlat()) {
            if (!is_array($attribute)) {
                $attribute = [$attribute]; // Set variable value
            }
            foreach ($attribute as $attributeCode) { // Iterate through items
                if ($attributeCode == '*') { // Check condition
                    foreach ($this->getEntity()->getAllTableColumns() as $column) {
                        $this->getSelect()->columns('e.' . $column); // Set variable value
                        $this->_selectAttributes[$column] = $column;
                        $this->_staticFields[$column] = $column;
                    }
                } else {
                    $columns = $this->getEntity()->getAttributeForSelect($attributeCode); // Set variable value
                    if ($columns) { // Check condition
                        foreach ($columns as $alias => $column) { // Iterate through items
                            $this->getSelect()->columns([$alias => 'e.' . $column]); // Set variable value
                            $this->_selectAttributes[$column] = $column;
                            $this->_staticFields[$column] = $column;
                        }
                    }
                }
            }
            return $this;
        }
        return parent::addAttributeToSelect($attribute, $joinType);
    }
    
        /**
         * _afterLoad method
         * @return void
         */
protected function _afterLoad()
    {
        if ($this->_addUrlRewrite) { // Check condition
            $this->_addUrlRewrite();
        }
        $this->_prepareUrlDataObject();
        $this->prepareStoreId();
        if (count($this)) {
            $this->_eventManager->dispatch('catalog_product_collection_load_after', ['collection' => $this]);
        }
        return $this;
    }
    
        /**
         * prepareStoreId method
         * @return void
         */
protected function prepareStoreId()
    {
        if ($this->getStoreId() !== null) {
            foreach ($this->_items as $item) { // Iterate through items
                $item->setStoreId($this->getStoreId());
            }
        }
        return $this;
    }
    
        /**
         * _prepareUrlDataObject method
         * @return void
         */
protected function _prepareUrlDataObject()
    {
        $objects = []; // Set variable value
        foreach ($this->_items as $item) { // Iterate through items
            if ($this->getFlag('do_not_use_category_id')) {
                $item->setDoNotUseCategoryId(true);
            }
            if (!$item->isVisibleInSiteVisibility() && $item->getItemStoreId()) {
                $objects[$item->getEntityId()] = $item->getItemStoreId();
            }
        }
        if ($objects && $this->hasFlag('url_data_object')) {
            $objects = $this->_catalogUrl->getRewriteByProductStore($objects); // Set variable value
            foreach ($this->_items as $item) { // Iterate through items
                if (isset($objects[$item->getEntityId()])) {
                    $object = new \Magento\Framework\DataObject($objects[$item->getEntityId()]); // Set variable value
                    $item->setUrlDataObject($object);
                }
            }
        }
        return $this;
    }
    
        /**
         * addIdFilter method
         *
         * @param $productId
         * @param $exclude = false
         * @return void
         */
public function addIdFilter($productId, $exclude = false)
    {
        if (empty($productId)) {
            $this->_setIsLoaded(true); // Set variable value
            return $this;
        }
        if (is_array($productId)) {
            if ($productId) { // Check condition
                if ($exclude) { // Check condition
                    $condition = ['nin' => $productId]; // Set variable value
                } else {
                    $condition = ['in' => $productId]; // Set variable value
                }
            } else {
                $condition = ''; // Set variable value
            }
        } else {
            if ($exclude) { // Check condition
                $condition = ['neq' => $productId]; // Set variable value
            } else {
                $condition = $productId; // Set variable value
            }
        }
        $this->addFieldToFilter('entity_id', $condition);
        return $this;
    }
    
        /**
         * addWebsiteNamesToResult method
         * @return void
         */
public function addWebsiteNamesToResult()
    {
        $this->needToAddWebsiteNamesToResult = true;
        return $this;
    }
    
        /**
         * load method
         *
         * @param $printQuery = false
         * @param $logQuery = false
         * @return void
         */
public function load($printQuery = false, $logQuery = false)
    {
        if ($this->isLoaded()) {
            return $this; // Set variable value
        }
        parent::load($printQuery, $logQuery);
        if ($this->needToAddWebsiteNamesToResult) { // Check condition
            $this->doAddWebsiteNamesToResult();
        }
        return $this;
    }
    
        /**
         * doAddWebsiteNamesToResult method
         * @return void
         */
protected function doAddWebsiteNamesToResult()
    {
        $productWebsites = []; // Set variable value
        foreach ($this as $product) { // Iterate through items
            $productWebsites[$product->getId()] = [];
        }
        if (!empty($productWebsites)) {
            $select = $this->getConnection()->select()->from(
                ['product_website' => $this->_productWebsiteTable]
            )->join(
                ['website' => $this->getResource()->getTable('store_website')],
                'website.website_id = product_website.website_id',
                ['name']
            )->where(
                'product_website.product_id IN (?)',
                array_keys($productWebsites),
                \Zend_Db::INT_TYPE
            )->where(
                'website.website_id > ?',
                0
            ); // Set variable value
            $data = $this->getConnection()->fetchAll($select); // Set variable value
            foreach ($data as $row) { // Iterate through items
                $productWebsites[$row['product_id']][] = $row['website_id'];
            }
        }
        foreach ($this as $product) { // Iterate through items
            if (isset($productWebsites[$product->getId()])) {
                $product->setData('websites', $productWebsites[$product->getId()]);
                $product->setData('website_ids', $productWebsites[$product->getId()]);
            }
        }
        return $this;
    }
    
        /**
         * addStoreFilter method
         *
         * @param $store = null
         * @return void
         */
public function addStoreFilter($store = null)
    {
        if ($store === null) { // Check condition
            $store = $this->getStoreId(); // Set variable value
        }
        $store = $this->_storeManager->getStore($store); // Set variable value
        if ($store->getId() != Store::DEFAULT_STORE_ID) {
            $this->setStoreId($store);
            $this->_productLimitationFilters['store_id'] = $store->getId();
            $this->_applyProductLimitations();
        }
        return $this;
    }
    
        /**
         * addWebsiteFilter method
         *
         * @param $websites = null
         * @return void
         */
public function addWebsiteFilter($websites = null)
    {
        if (!is_array($websites)) {
            $websites = [$this->_storeManager->getWebsite($websites)->getId()]; // Set variable value
        }
        $this->_productLimitationFilters['website_ids'] = $websites;
        if ($this->getStoreId() == Store::DEFAULT_STORE_ID) {
            $this->_productLimitationJoinWebsite();
        } else {
            $this->_applyProductLimitations();
        }
        return $this;
    }
    
        /**
         * getLimitationFilters method
         * @return void
         */
public function getLimitationFilters()
    {
        return $this->_productLimitationFilters;
    }
    
        /**
         * addCategoryFilter method
         *
         * @param \Magento\Catalog\Model\Category $category
         * @return void
         */
public function addCategoryFilter(\Magento\Catalog\Model\Category $category)
    {
        $this->_productLimitationFilters['category_id'] = $category->getId();
        if ($category->getIsAnchor()) {
            unset($this->_productLimitationFilters['category_is_anchor']);
        } else {
            $this->_productLimitationFilters['category_is_anchor'] = 1;
        }
        if ($this->getStoreId() == Store::DEFAULT_STORE_ID) {
            $this->_applyZeroStoreProductLimitations();
        } else {
            $this->_applyProductLimitations();
        }
        return $this;
    }
    
        /**
         * addCategoriesFilter method
         *
         * @param array $categoriesFilter
         * @return void
         */
public function addCategoriesFilter(array $categoriesFilter)
    {
        foreach ($categoriesFilter as $conditionType => $values) { // Iterate through items
            $categorySelect = $this->getConnection()->select()->from(
                ['cat' => $this->getTable('catalog_category_product')],
                'cat.product_id'
            )->where($this->getConnection()->prepareSqlCondition('cat.category_id', ['in' => $values])); // Set variable value
            $selectCondition = [
                $this->mapConditionType($conditionType) => $categorySelect
            ]; // Set variable value
            $this->getSelect()->where($this->getConnection()->prepareSqlCondition('e.entity_id', $selectCondition));
        }
        return $this;
    }
    
        /**
         * mapConditionType method
         *
         * @param $conditionType
         * @return void
         */
private function mapConditionType($conditionType)
    {
        $conditionsMap = [
            'eq' => 'in',
            'neq' => 'nin'
        ]; // Set variable value
        return $conditionsMap[$conditionType] ?? $conditionType;
    }
    
        /**
         * joinMinimalPrice method
         * @return void
         */
public function joinMinimalPrice()
    {
        $this->addAttributeToSelect('price')->addAttributeToSelect('minimal_price');
        return $this;
    }
    
        /**
         * getMaxAttributeValue method
         *
         * @param $attribute
         * @return void
         */
public function getMaxAttributeValue($attribute)
    {
        $select = clone $this->getSelect(); // Set variable value
        $attribute = $this->getEntity()->getAttribute($attribute); // Set variable value
        $attributeCode = $attribute->getAttributeCode(); // Set variable value
        $tableAlias = $attributeCode . '_max_value'; // Set variable value
        $fieldAlias = 'max_' . $attributeCode; // Set variable value
        $condition = 'e.entity_id = ' . $tableAlias . '.entity_id AND ' . $this->_getConditionSql(
            $tableAlias . '.attribute_id',
            $attribute->getId()
        ); // Set variable value
        $select->join(
            [$tableAlias => $attribute->getBackend()->getTable()],
            $condition,
            [$fieldAlias => new Zend_Db_Expr('MAX(' . $tableAlias . '.value)')]
        )->group(
            'e.entity_type_id'
        ); // Set variable value
        $data = $this->getConnection()->fetchRow($select); // Set variable value
        if (isset($data[$fieldAlias])) {
            return $data[$fieldAlias];
        }
        return null;
    }
    
        /**
         * getAttributeValueCountByRange method
         *
         * @param $attribute
         * @param $range
         * @return void
         */
public function getAttributeValueCountByRange($attribute, $range)
    {
        $select = clone $this->getSelect(); // Set variable value
        $attribute = $this->getEntity()->getAttribute($attribute); // Set variable value
        $attributeCode = $attribute->getAttributeCode(); // Set variable value
        $tableAlias = $attributeCode . '_range_count_value'; // Set variable value
        $condition = 'e.entity_id = ' . $tableAlias . '.entity_id AND ' . $this->_getConditionSql(
            $tableAlias . '.attribute_id',
            $attribute->getId()
        ); // Set variable value
        $select->reset(\Magento\Framework\DB\Select::GROUP);
        $select->join(
            [$tableAlias => $attribute->getBackend()->getTable()],
            $condition,
            [
                'count_' . $attributeCode => new Zend_Db_Expr('COUNT(DISTINCT e.entity_id)'),
                'range_' . $attributeCode => new Zend_Db_Expr('CEIL((' . $tableAlias . '.value+0.01)/' . $range . ')')
            ]
        )->group(
            'range_' . $attributeCode
        ); // Set variable value
        $data = $this->getConnection()->fetchAll($select); // Set variable value
        $res = []; // Set variable value
        foreach ($data as $row) { // Iterate through items
            $res[$row['range_' . $attributeCode]] = $row['count_' . $attributeCode];
        }
        return $res;
    }
    
        /**
         * getAttributeValueCount method
         *
         * @param $attribute
         * @return void
         */
public function getAttributeValueCount($attribute)
    {
        $select = clone $this->getSelect(); // Set variable value
        $attribute = $this->getEntity()->getAttribute($attribute); // Set variable value
        $attributeCode = $attribute->getAttributeCode(); // Set variable value
        $tableAlias = $attributeCode . '_value_count'; // Set variable value
        $select->reset(\Magento\Framework\DB\Select::GROUP);
        $condition = 'e.entity_id=' . $tableAlias . '.entity_id AND ' . $this->_getConditionSql(
            $tableAlias . '.attribute_id',
            $attribute->getId()
        ); // Set variable value
        $select->join(
            [$tableAlias => $attribute->getBackend()->getTable()],
            $condition,
            [
                'count_' . $attributeCode => new Zend_Db_Expr('COUNT(DISTINCT e.entity_id)'),
                'value_' . $attributeCode => new Zend_Db_Expr($tableAlias . '.value')
            ]
        )->group(
            'value_' . $attributeCode
        ); // Set variable value
        $data = $this->getConnection()->fetchAll($select); // Set variable value
        $res = []; // Set variable value
        foreach ($data as $row) { // Iterate through items
            $res[$row['value_' . $attributeCode]] = $row['count_' . $attributeCode];
        }
        return $res;
    }
    
        /**
         * getAllAttributeValues method
         *
         * @param $attribute
         * @return void
         */
public function getAllAttributeValues($attribute)
    {
        $select = clone $this->getSelect(); // Set variable value
        $attribute = $this->getEntity()->getAttribute($attribute); // Set variable value
        $fieldMainTable = $this->getConnection()->getAutoIncrementField($this->getMainTable()); // Set variable value
        $fieldJoinTable = $attribute->getEntity()->getLinkField(); // Set variable value
        $select->reset()
            ->from(
                ['cpe' => $this->getMainTable()],
                ['entity_id']
            )->join(
                ['cpa' => $attribute->getBackend()->getTable()],
                'cpe.' . $fieldMainTable . ' = cpa.' . $fieldJoinTable,
                ['store_id', 'value']
            )->where('attribute_id = ?', (int)$attribute->getId());
        $data = $this->getConnection()->fetchAll($select); // Set variable value
        $res = []; // Set variable value
        foreach ($data as $row) { // Iterate through items
            $res[$row['entity_id']][$row['store_id']] = $row['value'];
        }
        return $res;
    }
    
        /**
         * getSelectCountSql method
         * @return void
         */
public function getSelectCountSql()
    {
        return $this->_getSelectCountSql();
    }
    
        /**
         * _getSelectCountSql method
         *
         * @param ?Select $select = null
         * @param $resetLeftJoins = true
         * @return void
         */
protected function _getSelectCountSql(?Select $select = null, $resetLeftJoins = true)
    {
        $this->_renderFilters(); // Set variable value
        $countSelect = $select === null ? $this->_getClearSelect() : $this->_buildClearSelect($select); // Set variable value
        $countSelect->columns('COUNT(DISTINCT e.entity_id)');
        if ($resetLeftJoins) { // Check condition
            $countSelect->resetJoinLeft();
        }
        $this->removeEntityIdentifierFromGroupBy($countSelect);
        return $countSelect;
    }
    
        /**
         * removeEntityIdentifierFromGroupBy method
         *
         * @param Select $select
         * @return void
         */
private function removeEntityIdentifierFromGroupBy(Select $select): void
    {
        $originalGroupBy = $select->getPart(Select::GROUP); // Set variable value
        if (!is_array($originalGroupBy)) {
            return;
        }
        $groupBy = array_filter($originalGroupBy, function ($field) {
            return !$field || false === strpos($field, $this->getIdFieldName()); // Set variable value
        });
        $select->setPart(Select::GROUP, $groupBy);
    }
    
        /**
         * _prepareStatisticsData method
         * @return void
         */
protected function _prepareStatisticsData()
    {
        $select = clone $this->getSelect(); // Set variable value
        $priceExpression = $this->getPriceExpression($select) . ' ' . $this->getAdditionalPriceExpression($select); // Set variable value
        $sqlEndPart = ') * ' . $this->getCurrencyRate() . ', 2)'; // Set variable value
        $select = $this->_getSelectCountSql($select, false); // Set variable value
        $select->columns(
            [
                'max' => 'ROUND(MAX(' . $priceExpression . $sqlEndPart,
                'min' => 'ROUND(MIN(' . $priceExpression . $sqlEndPart,
                'std' => $this->getConnection()->getStandardDeviationSql('ROUND((' . $priceExpression . $sqlEndPart),
            ]
        );
        $select->where($this->getPriceExpression($select) . ' IS NOT NULL');
        $row = $this->getConnection()->fetchRow($select, $this->_bindParams, \Zend_Db::FETCH_NUM); // Set variable value
        $this->_pricesCount = (int)$row[0];
        $this->_maxPrice = (double)$row[1];
        $this->_minPrice = (double)$row[2];
        $this->_priceStandardDeviation = (double)$row[3];
        return $this;
    }
    
        /**
         * _getClearSelect method
         * @return void
         */
protected function _getClearSelect()
    {
        return $this->_buildClearSelect();
    }
    
        /**
         * _buildClearSelect method
         *
         * @param $select = null
         * @return void
         */
protected function _buildClearSelect($select = null)
    {
        if (null === $select) { // Check condition
            $select = clone $this->getSelect(); // Set variable value
        }
        $select->reset(\Magento\Framework\DB\Select::ORDER);
        $select->reset(\Magento\Framework\DB\Select::LIMIT_COUNT);
        $select->reset(\Magento\Framework\DB\Select::LIMIT_OFFSET);
        $select->reset(\Magento\Framework\DB\Select::COLUMNS);
        return $select;
    }
    
        /**
         * getAllIds method
         *
         * @param $limit = null
         * @param $offset = null
         * @return void
         */
public function getAllIds($limit = null, $offset = null)
    {
        $idsSelect = $this->_getClearSelect(); // Set variable value
        $idsSelect->columns('e.' . $this->getEntity()->getIdFieldName());
        $idsSelect->limit($limit, $offset);
        $idsSelect->resetJoinLeft();
        return $this->getConnection()->fetchCol($idsSelect, $this->_bindParams);
    }
    
        /**
         * getProductCountSelect method
         * @return void
         */
public function getProductCountSelect()
    {
        if ($this->_productCountSelect === null) { // Check condition
            $this->_productCountSelect = clone $this->getSelect();
            $this->_productCountSelect->reset(
                \Magento\Framework\DB\Select::COLUMNS
            )->reset(
                \Magento\Framework\DB\Select::GROUP
            )->reset(
                \Magento\Framework\DB\Select::ORDER
            )->distinct(
                false
            )->join(
                ['count_table' => $this->tableMaintainer->getMainTable($this->getStoreId())],
                'count_table.product_id = e.entity_id',
                [
                    'count_table.category_id',
                    'product_count' => new Zend_Db_Expr('COUNT(DISTINCT count_table.product_id)')
                ]
            )->where(
                'count_table.store_id = ?',
                $this->getStoreId()
            )->group(
                'count_table.category_id'
            );
        }
        return $this->_productCountSelect;
    }
    
        /**
         * unsProductCountSelect method
         * @return void
         */
public function unsProductCountSelect()
    {
        $this->_productCountSelect = null;
        return $this;
    }
    
        /**
         * addCountToCategories method
         *
         * @param $categoryCollection
         * @return void
         */
public function addCountToCategories($categoryCollection)
    {
        $isAnchor = []; // Set variable value
        $isNotAnchor = []; // Set variable value
        foreach ($categoryCollection as $category) { // Iterate through items
            if ($category->getIsAnchor()) {
                $isAnchor[] = $category->getId();
            } else {
                $isNotAnchor[] = $category->getId();
            }
        }
        $productCounts = []; // Set variable value
        if ($isAnchor || $isNotAnchor) { // Check condition
            $select = $this->getProductCountSelect(); // Set variable value
            $this->_eventManager->dispatch(
                'catalog_product_collection_before_add_count_to_categories',
                ['collection' => $this]
            );
            if ($isAnchor) { // Check condition
                $anchorStmt = clone $select; // Set variable value
                $anchorStmt->limit();
                $anchorStmt->where('count_table.category_id IN (?)', $isAnchor, \Zend_Db::INT_TYPE);
                $productCounts += $this->getConnection()->fetchPairs($anchorStmt);
                $anchorStmt = null; // Set variable value
            }
            if ($isNotAnchor) { // Check condition
                $notAnchorStmt = clone $select; // Set variable value
                $notAnchorStmt->limit();
                $notAnchorStmt->where('count_table.category_id IN (?)', $isNotAnchor, \Zend_Db::INT_TYPE);
                $notAnchorStmt->where('count_table.is_parent = 1');
                $productCounts += $this->getConnection()->fetchPairs($notAnchorStmt);
                $notAnchorStmt = null; // Set variable value
            }
            $select = null; // Set variable value
            $this->unsProductCountSelect();
        }
        foreach ($categoryCollection as $category) { // Iterate through items
            $_count = 0; // Set variable value
            if (isset($productCounts[$category->getId()])) {
                $_count = $productCounts[$category->getId()]; // Set variable value
            }
            $category->setProductCount($_count);
        }
        return $this;
    }
    
        /**
         * getSetIds method
         * @return void
         */
public function getSetIds()
    {
        $select = clone $this->getSelect(); // Set variable value
        $select->reset(Select::COLUMNS);
        $select->reset(Select::ORDER);
        $select->distinct(true);
        $select->columns('attribute_set_id');
        return $this->getConnection()->fetchCol($select);
    }
    
        /**
         * getProductTypeIds method
         * @return void
         */
public function getProductTypeIds()
    {
        $select = clone $this->getSelect(); // Set variable value
        $select->reset(\Magento\Framework\DB\Select::COLUMNS);
        $select->distinct(true);
        $select->columns('type_id');
        return $this->getConnection()->fetchCol($select);
    }
    
        /**
         * joinUrlRewrite method
         * @return void
         */
public function joinUrlRewrite()
    {
        $this->joinTable(
            'url_rewrite',
            'entity_id = entity_id',
            ['request_path'],
            '{{table}}.entity_type = \'' . ProductUrlRewriteGenerator::ENTITY_TYPE . '\'',
            'left'
        );
        return $this;
    }
    
        /**
         * addUrlRewrite method
         *
         * @param $categoryId = ''
         * @return void
         */
public function addUrlRewrite($categoryId = '')
    {
        $this->_addUrlRewrite = true; // Set variable value
        $useCategoryUrl = $this->_scopeConfig->getValue(
            \Magento\Catalog\Helper\Product::XML_PATH_PRODUCT_URL_USE_CATEGORY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        ); // Set variable value
        if ($useCategoryUrl) { // Check condition
            $this->_urlRewriteCategory = $categoryId;
        } else {
            $this->_urlRewriteCategory = 0;
        }
        if ($this->isLoaded()) {
            $this->_addUrlRewrite();
        }
        return $this;
    }
    
        /**
         * _addUrlRewrite method
         * @return void
         */
protected function _addUrlRewrite()
    {
        $productIds = []; // Set variable value
        foreach ($this->getItems() as $item) {
            $productIds[] = $item->getEntityId();
        }
        $filter = [
            'entity_type' => 'product',
            'entity_id' => $productIds,
            'store_id' => $this->getStoreId(),
            'is_autogenerated' => 1
        ]; // Set variable value
        if ($this->_urlRewriteCategory) { // Check condition
            $filter['metadata']['category_id'] = $this->_urlRewriteCategory;
        }
        $rewrites = $this->urlFinder->findAllByData($filter); // Set variable value
        foreach ($rewrites as $rewrite) { // Iterate through items
            if ($item = $this->getItemById($rewrite->getEntityId())) {
                $item->setData('request_path', $rewrite->getRequestPath()); // Set variable value
            }
        }
    }
    
        /**
         * addMinimalPrice method
         * @return void
         */
public function addMinimalPrice()
    {
        return $this->addPriceData();
    }
    
        /**
         * addFinalPrice method
         * @return void
         */
public function addFinalPrice()
    {
        return $this->addPriceData();
    }
    
        /**
         * getAllIdsCache method
         *
         * @param $resetCache = false
         * @return void
         */
public function getAllIdsCache($resetCache = false)
    {
        $ids = null; // Set variable value
        if (!$resetCache) { // Check condition
            $ids = $this->_allIdsCache; // Set variable value
        }
        if ($ids === null) { // Check condition
            $ids = $this->getAllIds(); // Set variable value
            $this->setAllIdsCache($ids);
        }
        return $ids;
    }
    
        /**
         * setAllIdsCache method
         *
         * @param $value
         * @return void
         */
public function setAllIdsCache($value)
    {
        $this->_allIdsCache = $value;
        return $this;
    }
    
        /**
         * addPriceData method
         *
         * @param $customerGroupId = null
         * @param $websiteId = null
         * @return void
         */
public function addPriceData($customerGroupId = null, $websiteId = null)
    {
        $this->_productLimitationFilters->setUsePriceIndex(true); // Set variable value
        if (!isset($this->_productLimitationFilters['customer_group_id']) && $customerGroupId === null) {
            $customerGroupId = $this->_customerSession->getCustomerGroupId(); // Set variable value
        }
        if (!isset($this->_productLimitationFilters['website_id']) && $websiteId === null) {
            $websiteId = $this->_storeManager->getStore($this->getStoreId())->getWebsiteId(); // Set variable value
        }
        if ($customerGroupId !== null) { // Check condition
            $this->_productLimitationFilters['customer_group_id'] = $customerGroupId;
        }
        if ($websiteId !== null) { // Check condition
            $this->_productLimitationFilters['website_id'] = $websiteId;
        }
        $this->_applyProductLimitations();
        return $this;
    }
    
        /**
         * addAttributeToFilter method
         *
         * @param $attribute
         * @param $condition = null
         * @param $joinType = 'inner'
         * @return void
         */
public function addAttributeToFilter($attribute, $condition = null, $joinType = 'inner')
    {
        if ($this->isEnabledFlat()) {
            if ($attribute instanceof \Magento\Eav\Model\Entity\Attribute\AbstractAttribute) { // Check condition
                $attribute = $attribute->getAttributeCode(); // Set variable value
            }
            if (is_array($attribute)) {
                $sqlArr = []; // Set variable value
                foreach ($attribute as $condition) { // Iterate through items
                    $sqlArr[] = $this->_getAttributeConditionSql($condition['attribute'], $condition, $joinType);
                }
                $conditionSql = '(' . join(') OR (', $sqlArr) . ')'; // Set variable value
                $this->getSelect()->where($conditionSql);
                return $this;
            }
            if (!isset($this->_selectAttributes[$attribute])) {
                $this->addAttributeToSelect($attribute);
            }
            if (isset($this->_selectAttributes[$attribute])) {
                $this->getSelect()->where($this->_getConditionSql('e.' . $attribute, $condition));
            }
            return $this;
        }
        $this->_allIdsCache = null;
        if (is_string($attribute) && $attribute == 'is_saleable') {
            $this->addIsSaleableAttributeToFilter($condition); // Set variable value
        } elseif (is_string($attribute) && $attribute == 'tier_price') {
            $this->addTierPriceAttributeToFilter($attribute, $condition); // Set variable value
        } else {
            return parent::addAttributeToFilter($attribute, $condition, $joinType);
        }
        return $this;
    }
    
        /**
         * getEntityPkName method
         *
         * @param \Magento\Eav\Model\Entity\AbstractEntity $entity
         * @return void
         */
protected function getEntityPkName(\Magento\Eav\Model\Entity\AbstractEntity $entity)
    {
        return $entity->getLinkField();
    }
    
        /**
         * addTaxPercents method
         * @return void
         */
public function addTaxPercents()
    {
        $this->_addTaxPercents = true;
        return $this;
    }
    
        /**
         * requireTaxPercent method
         * @return void
         */
public function requireTaxPercent()
    {
        return $this->_addTaxPercents;
    }
    
        /**
         * addOptionsToResult method
         * @return void
         */
public function addOptionsToResult()
    {
        $productsByLinkId = []; // Set variable value
        foreach ($this as $product) { // Iterate through items
            $productId = $product->getData(
                $product->getResource()->getLinkField()
            ); // Set variable value
            $productsByLinkId[$productId] = $product;
        }
        if (!empty($productsByLinkId)) {
            $options = $this->_productOptionFactory->create()->getCollection()->addTitleToResult(
                $this->_storeManager->getStore()->getId()
            )->addPriceToResult(
                $this->_storeManager->getStore()->getId()
            )->addProductToFilter(
                array_keys($productsByLinkId)
            )->addValuesToResult(); // Set variable value
            foreach ($options as $option) { // Iterate through items
                if (isset($productsByLinkId[$option->getProductId()])) {
                    $productsByLinkId[$option->getProductId()]->addOption($option);
                }
            }
        }
        return $this;
    }
    
        /**
         * addFilterByRequiredOptions method
         * @return void
         */
public function addFilterByRequiredOptions()
    {
        $this->addAttributeToFilter('required_options', [['neq' => 1], ['null' => true]], 'left');
        return $this;
    }
    
        /**
         * setVisibility method
         *
         * @param $visibility
         * @return void
         */
public function setVisibility($visibility)
    {
        $this->_productLimitationFilters['visibility'] = $visibility;
        if ($this->getStoreId() == Store::DEFAULT_STORE_ID) {
            $this->addAttributeToFilter('visibility', $visibility);
        } else {
            $this->_applyProductLimitations();
        }
        return $this;
    }
    
        /**
         * addAttributeToSort method
         *
         * @param $attribute
         * @param $dir = self::SORT_ORDER_ASC
         * @return void
         */
public function addAttributeToSort($attribute, $dir = self::SORT_ORDER_ASC)
    {
        if ($attribute == 'position') { // Check condition
            if (isset($this->_joinFields[$attribute])) {
                $this->getSelect()->order($this->_getAttributeFieldName($attribute) . ' ' . $dir); // Set variable value
                return $this;
            }
            if ($this->isEnabledFlat()) {
                $this->getSelect()->order("cat_index_position {$dir}");
            }
            $filters = $this->_productLimitationFilters; // Set variable value
            if (isset($filters['category_id']) || isset($filters['visibility'])) {
                $this->getSelect()->order([
                    'cat_index.position ' . $dir,
                    'e.entity_id ' . \Magento\Framework\DB\Select::SQL_DESC
                ]);
            } else {
                $this->getSelect()->order('e.entity_id ' . $dir);
            }
            return $this;
        } elseif ($attribute == 'is_saleable') { // Check condition
            $this->getSelect()->order("is_salable " . $dir); // Set variable value
            return $this;
        }
        $storeId = $this->getStoreId(); // Set variable value
        if ($attribute == 'price' && $storeId != 0) { // Check condition
            $this->addPriceData(); // Set variable value
            if ($this->_productLimitationFilters->isUsingPriceIndex()) {
                $this->getSelect()->order("price_index.min_price {$dir}");
                return $this;
            }
        }
        if ($this->isEnabledFlat()) {
            $column = $this->getEntity()->getAttributeSortColumn($attribute); // Set variable value
            if ($column) { // Check condition
                $this->getSelect()->order("e.{$column} {$dir}");
            } elseif (isset($this->_joinFields[$attribute])) {
                $this->getSelect()->order($this->_getAttributeFieldName($attribute) . ' ' . $dir);
            }
            return $this;
        } else {
            $attrInstance = $this->getEntity()->getAttribute($attribute); // Set variable value
            if ($attrInstance && $attrInstance->usesSource()) {
                $attrInstance->getSource()->addValueSortToCollection($this, $dir);
                return $this;
            }
        }
        return parent::addAttributeToSort($attribute, $dir);
    }
    
        /**
         * _prepareProductLimitationFilters method
         * @return void
         */
protected function _prepareProductLimitationFilters()
    {
        if (isset($this->_productLimitationFilters['visibility'])
            && !isset($this->_productLimitationFilters['store_id'])) {
            $this->_productLimitationFilters['store_id'] = $this->getStoreId();
        }
        if (isset($this->_productLimitationFilters['category_id'])
            && !isset($this->_productLimitationFilters['store_id'])) {
            $this->_productLimitationFilters['store_id'] = $this->getStoreId();
        }
        if (isset($this->_productLimitationFilters['store_id'])
            && isset($this->_productLimitationFilters['visibility'])
            && !isset($this->_productLimitationFilters['category_id'])) {
            $this->_productLimitationFilters['category_id'] = $this->_storeManager->getStore(
                $this->_productLimitationFilters['store_id']
            )->getRootCategoryId();
        }
        return $this;
    }
    
        /**
         * _productLimitationJoinWebsite method
         * @return void
         */
protected function _productLimitationJoinWebsite()
    {
        $joinWebsite = false; // Set variable value
        $filters = $this->_productLimitationFilters; // Set variable value
        $conditions = ['product_website.product_id = e.entity_id']; // Set variable value
        if (isset($filters['website_ids'])) {
            $joinWebsite = true; // Set variable value
            if (count($filters['website_ids']) > 1) {
                $this->getSelect()->distinct(true);
            }
            $conditions[] = $this->getConnection()->quoteInto(
                'product_website.website_id IN(?)',
                $filters['website_ids'],
                'int'
            );
        } elseif (isset($filters['store_id']) && !$this->isEnabledFlat()
            && (!isset($filters['visibility']) && !isset($filters['category_id']))) {
            $joinWebsite = true; // Set variable value
            $websiteId = $this->_storeManager->getStore($filters['store_id'])->getWebsiteId(); // Set variable value
            $conditions[] = $this->getConnection()->quoteInto('product_website.website_id = ?', $websiteId, 'int');
        }
        $fromPart = $this->getSelect()->getPart(\Magento\Framework\DB\Select::FROM); // Set variable value
        if (isset($fromPart['product_website'])) {
            if (!$joinWebsite) { // Check condition
                unset($fromPart['product_website']);
            } else {
                $fromPart['product_website']['joinCondition'] = join(' AND ', $conditions);
            }
            $this->getSelect()->setPart(\Magento\Framework\DB\Select::FROM, $fromPart);
        } elseif ($joinWebsite) { // Check condition
            $this->getSelect()->join(
                ['product_website' => $this->getTable('catalog_product_website')],
                join(' AND ', $conditions),
                []
            );
        }
        return $this;
    }
    
        /**
         * _productLimitationJoinStore method
         * @return void
         */
protected function _productLimitationJoinStore()
    {
        $filters = $this->_productLimitationFilters; // Set variable value
        if (!isset($filters['store_table'])) {
            return $this;
        }
        $hasColumn = false; // Set variable value
        foreach ($this->getSelect()->getPart(\Magento\Framework\DB\Select::COLUMNS) as $columnEntry) {
            list(, , $alias) = $columnEntry;
            if ($alias == 'visibility') { // Check condition
                $hasColumn = true; // Set variable value
            }
        }
        if (!$hasColumn) { // Check condition
            $this->getSelect()->columns('visibility', 'cat_index');
        }
        $this->_resourceHelper->prepareColumnsList($this->getSelect());
        $whereCond = $this->getConnection()->quoteInto('cat_index.visibility IN(?)', $filters['visibility']); // Set variable value
        $wherePart = $this->getSelect()->getPart(\Magento\Framework\DB\Select::WHERE); // Set variable value
        if (array_search('(' . $whereCond . ')', $wherePart) === false) {
            $this->getSelect()->where($whereCond);
        }
        return $this;
    }
    
        /**
         * _productLimitationJoinPrice method
         * @return void
         */
protected function _productLimitationJoinPrice()
    {
        return $this->_productLimitationPrice();
    }
    
        /**
         * _productLimitationPrice method
         *
         * @param $joinLeft = false
         * @return void
         */
protected function _productLimitationPrice($joinLeft = false)
    {
        $filters = $this->_productLimitationFilters; // Set variable value
        if (!$filters->isUsingPriceIndex() ||
            !isset($filters['website_id']) ||
            (string)$filters['website_id'] === '' ||
            !isset($filters['customer_group_id']) ||
            (string)$filters['customer_group_id'] === ''
        ) {
            return $this;
        }
        $this->removeAttributeToSelect('price');
        $connection = $this->getConnection(); // Set variable value
        $select = $this->getSelect(); // Set variable value
        $joinCondArray = []; // Set variable value
        $joinCondArray[] = 'price_index.entity_id = e.entity_id';
        $joinCondArray[] = $connection->quoteInto('price_index.customer_group_id = ?', $filters['customer_group_id']);
        if (((int) $filters['website_id']) !== Store::DEFAULT_STORE_ID) {
            $joinCondArray[] = $connection->quoteInto('price_index.website_id = ?', $filters['website_id']);
        }
        $joinCond = join(' AND ', $joinCondArray); // Set variable value
        $fromPart = $select->getPart(\Magento\Framework\DB\Select::FROM); // Set variable value
        if (!isset($fromPart['price_index'])) {
            $least = $connection->getLeastSql(['price_index.min_price', 'price_index.tier_price']); // Set variable value
            $minimalExpr = $connection->getCheckSql(
                'price_index.tier_price IS NOT NULL',
                $least,
                'price_index.min_price'
            ); // Set variable value
            $colls = [
                'price',
                'tax_class_id',
                'final_price',
                'minimal_price' => $minimalExpr,
                'min_price',
                'max_price',
                'tier_price',
            ]; // Set variable value
            $tableName = [
                'price_index' => $this->priceTableResolver->resolve(
                    'catalog_product_index_price',
                    [
                        $this->dimensionFactory->create(
                            CustomerGroupDimensionProvider::DIMENSION_NAME,
                            (string)$filters['customer_group_id']
                        ),
                        $this->dimensionFactory->create(
                            WebsiteDimensionProvider::DIMENSION_NAME,
                            (string)$filters['website_id']
                        )
                    ]
                )
            ]; // Set variable value
            if ($joinLeft) { // Check condition
                $select->joinLeft($tableName, $joinCond, $colls);
            } else {
                $select->join($tableName, $joinCond, $colls);
            }
            foreach ($this->_priceDataFieldFilters as $filterData) { // Iterate through items
                $select->where(sprintf(...$filterData));
            }
        } else {
            $fromPart['price_index']['joinCondition'] = $joinCond;
            $select->setPart(\Magento\Framework\DB\Select::FROM, $fromPart);
        }
        $this->_resourceHelper->prepareColumnsList($select);
        return $this;
    }
    
        /**
         * applyFrontendPriceLimitations method
         * @return void
         */
public function applyFrontendPriceLimitations()
    {
        $this->_productLimitationFilters->setUsePriceIndex(true);
        if (!isset($this->_productLimitationFilters['customer_group_id'])) {
            $customerGroupId = $this->_customerSession->getCustomerGroupId(); // Set variable value
            $this->_productLimitationFilters['customer_group_id'] = $customerGroupId;
        }
        if (!isset($this->_productLimitationFilters['website_id'])) {
            $websiteId = $this->_storeManager->getStore($this->getStoreId())->getWebsiteId(); // Set variable value
            $this->_productLimitationFilters['website_id'] = $websiteId;
        }
        $this->_applyProductLimitations();
        return $this;
    }
    
        /**
         * _applyProductLimitations method
         * @return void
         */
protected function _applyProductLimitations()
    {
        $this->_prepareProductLimitationFilters();
        $this->_productLimitationJoinWebsite();
        $this->_productLimitationJoinPrice();
        $filters = $this->_productLimitationFilters; // Set variable value
        if (!isset($filters['category_id']) && !isset($filters['visibility'])) {
            return $this;
        }
        $conditions = [
            'cat_index.product_id=e.entity_id',
            $this->getConnection()->quoteInto('cat_index.store_id=?', $filters['store_id'], 'int'),
        ]; // Set variable value
        if (isset($filters['visibility']) && !isset($filters['store_table'])) {
            $conditions[] = $this->getConnection()->quoteInto(
                'cat_index.visibility IN(?)',
                $filters['visibility'],
                'int'
            );
        }
        $conditions[] = $this->getConnection()->quoteInto('cat_index.category_id=?', $filters['category_id'], 'int');
        if (isset($filters['category_is_anchor'])) {
            $conditions[] = $this->getConnection()->quoteInto('cat_index.is_parent=?', $filters['category_is_anchor']);
        }
        $joinCond = join(' AND ', $conditions); // Set variable value
        $fromPart = $this->getSelect()->getPart(\Magento\Framework\DB\Select::FROM); // Set variable value
        if (isset($fromPart['cat_index'])) {
            $fromPart['cat_index']['joinCondition'] = $joinCond;
            $this->getSelect()->setPart(\Magento\Framework\DB\Select::FROM, $fromPart);
        } else {
            $this->getSelect()->join(
                ['cat_index' => $this->tableMaintainer->getMainTable($this->getStoreId())],
                $joinCond,
                ['cat_index_position' => 'position']
            );
        }
        $this->_productLimitationJoinStore();
        $this->_eventManager->dispatch(
            'catalog_product_collection_apply_limitations_after',
            ['collection' => $this]
        );
        return $this;
    }
    
        /**
         * _applyZeroStoreProductLimitations method
         * @return void
         */
protected function _applyZeroStoreProductLimitations()
    {
        $filters = $this->_productLimitationFilters; // Set variable value
        $categories = $this->getChildrenCategories((int)$filters['category_id']); // Set variable value
        $joinCond = 'cat_pro.product_id = e.entity_id'; // Set variable value
        $fromPart = $this->getSelect()->getPart(Select::FROM); // Set variable value
        if (isset($fromPart['cat_pro'])) {
            $fromPart['cat_pro']['joinCondition'] = $joinCond;
            $this->getSelect()->setPart(Select::FROM, $fromPart);
        } else {
            $conditions = [
                $joinCond,
                $this->getConnection()->quoteInto('cat_pro.category_id IN(?)', $categories, 'int'),
            ]; // Set variable value
            $joinCond = join(' AND ', $conditions); // Set variable value
            $this->getSelect()->join(
                ['cat_pro' => $this->getTable('catalog_category_product')],
                $joinCond,
                ['cat_index_position' => new Zend_Db_Expr('MIN(cat_pro.position)')]
            )->group('e.entity_id');
        }
        $this->_joinFields['position'] = ['table' => 'cat_pro', 'field' => 'min_position'];
        return $this;
    }
    
        /**
         * getChildrenCategories method
         *
         * @param int $categoryId
         * @return void
         */
private function getChildrenCategories(int $categoryId): array
    {
        $categoryIds[] = $categoryId;
        $anchorCategory = []; // Set variable value
        $categories = $this->categoryResourceModel->getCategoryWithChildren($categoryId); // Set variable value
        if (empty($categories)) {
            return $categoryIds;
        }
        $firstCategory = array_shift($categories); // Set variable value
        if ($firstCategory['is_anchor'] == 1) { // Check condition
            $entityField = $this->metadataPool->getMetadata(CategoryInterface::class)->getIdentifierField(); // Set variable value
            $anchorCategory[] = (int)$firstCategory[$entityField];
            foreach ($categories as $category) { // Iterate through items
                if (in_array($category['parent_id'], $categoryIds)
                    && in_array($category['parent_id'], $anchorCategory)) {
                    $categoryIds[] = (int)$category[$entityField];
                    if ($category['is_anchor'] == 1 || in_array($category['parent_id'], $anchorCategory)) {
                        $anchorCategory[] = (int)$category[$entityField];
                    }
                }
            }
        }
        return $categoryIds;
    }
    
        /**
         * addCategoryIds method
         * @return void
         */
public function addCategoryIds()
    {
        if ($this->getFlag('category_ids_added')) {
            return $this;
        }
        $ids = array_keys($this->_items); // Set variable value
        if (empty($ids)) {
            return $this;
        }
        $select = $this->getConnection()->select(); // Set variable value
        $select->from($this->_productCategoryTable, ['product_id', 'category_id']);
        $select->where('product_id IN (?)', $ids, \Zend_Db::INT_TYPE);
        $data = $this->getConnection()->fetchAll($select); // Set variable value
        $categoryIds = []; // Set variable value
        foreach ($data as $info) { // Iterate through items
            if (isset($categoryIds[$info['product_id']])) {
                $categoryIds[$info['product_id']][] = $info['category_id'];
            } else {
                $categoryIds[$info['product_id']] = [$info['category_id']];
            }
        }
        foreach ($this->getItems() as $item) {
            $productId = $item->getId(); // Set variable value
            if (isset($categoryIds[$productId])) {
                $item->setCategoryIds($categoryIds[$productId]);
            } else {
                $item->setCategoryIds([]);
            }
        }
        $this->setFlag('category_ids_added', true);
        return $this;
    }
    
        /**
         * addTierPriceData method
         * @return void
         */
public function addTierPriceData()
    {
        if ($this->getFlag('tier_price_added')) {
            return $this;
        }
        $productIds = []; // Set variable value
        foreach ($this->getItems() as $item) {
            $productIds[] = $item->getData($this->getLinkField());
        }
        if (!$productIds) { // Check condition
            return $this;
        }
        $select = $this->getTierPriceSelect($productIds); // Set variable value
        $this->fillTierPriceData($select);
        $this->setFlag('tier_price_added', true);
        return $this;
    }
    
        /**
         * addTierPriceDataByGroupId method
         *
         * @param $customerGroupId
         * @return void
         */
public function addTierPriceDataByGroupId($customerGroupId)
    {
        if ($this->getFlag('tier_price_added')) {
            return $this;
        }
        $productIds = []; // Set variable value
        foreach ($this->getItems() as $item) {
            $productIds[] = $item->getData($this->getLinkField());
        }
        if (!$productIds) { // Check condition
            return $this;
        }
        $select = $this->getTierPriceSelect($productIds); // Set variable value
        $select->where(
            '(customer_group_id=? AND all_groups=0) OR all_groups=1',
            $customerGroupId
        );
        $this->fillTierPriceData($select);
        $this->setFlag('tier_price_added', true);
        return $this;
    }
    
        /**
         * getTierPriceSelect method
         *
         * @param array $productIds
         * @return void
         */
private function getTierPriceSelect(array $productIds)
    {
        $attribute = $this->getAttribute('tier_price'); // Set variable value
        $backend = $attribute->getBackend(); // Set variable value
        $websiteId = 0; // Set variable value
        if (!$attribute->isScopeGlobal() && null !== $this->getStoreId()) {
            $websiteId = $this->_storeManager->getStore($this->getStoreId())->getWebsiteId(); // Set variable value
        }
        $select = $backend->getResource()->getSelect($websiteId); // Set variable value
        $select->columns(['product_id' => $this->getLinkField()])->where(
            $this->getLinkField() . ' IN(?)',
            $productIds
        )->order(
            'qty'
        );
        return $select;
    }
    
        /**
         * fillTierPriceData method
         *
         * @param \Magento\Framework\DB\Select $select
         * @return void
         */
private function fillTierPriceData(\Magento\Framework\DB\Select $select)
    {
        $tierPrices = []; // Set variable value
        foreach ($this->getConnection()->fetchAll($select) as $row) {
            $tierPrices[$row['product_id']][] = $row;
        }
        foreach ($this->getItems() as $item) {
            $productId = $item->getData($this->getLinkField()); // Set variable value
            $this->getBackend()->setPriceData($item, isset($tierPrices[$productId]) ? $tierPrices[$productId] : []);
        }
    }
    
        /**
         * getLinkField method
         * @return void
         */
private function getLinkField()
    {
        if ($this->linkField === null) { // Check condition
            $this->linkField = $this->getConnection()->getAutoIncrementField($this->getTable('catalog_product_entity'));
        }
        return $this->linkField;
    }
    
        /**
         * getBackend method
         * @return void
         */
private function getBackend()
    {
        if ($this->backend === null) { // Check condition
            $this->backend = $this->getAttribute('tier_price')->getBackend();
        }
        return $this->backend;
    }
    
        /**
         * addPriceDataFieldFilter method
         *
         * @param $comparisonFormat
         * @param $fields
         * @return void
         */
public function addPriceDataFieldFilter($comparisonFormat, $fields)
    {
        if (!preg_match('/^%s( (<|>|=|<=|>=|<>) %s)*$/', $comparisonFormat)) {
            throw new \InvalidArgumentException('Invalid comparison format.');
        }
        if (!is_array($fields)) {
            $fields = [$fields]; // Set variable value
        }
        foreach ($fields as $key => $field) { // Iterate through items
            $fields[$key] = $this->_getMappedField($field); // Set variable value
        }
        $this->_priceDataFieldFilters[] = array_merge([$comparisonFormat], $fields);
        return $this;
    }
    
        /**
         * addMediaGalleryData method
         * @return void
         */
public function addMediaGalleryData()
    {
        if ($this->getFlag('media_gallery_added')) {
            return $this;
        }
        if (!$this->getSize()) {
            return $this;
        }
        $items = $this->getItems(); // Set variable value
        $linkField = $this->getProductEntityMetadata()->getLinkField(); // Set variable value
        $select = $this->mediaGalleryResource
            ->createBatchBaseSelect(
                $this->getStoreId(),
                $this->getAttribute('media_gallery')->getAttributeId()
            )->reset(
                Select::ORDER 
            )->where(
                'entity.' . $linkField . ' IN (?)',
                array_map(
                    function ($item) use ($linkField) {
                        return (int) $item->getOrigData($linkField); // Set variable value
                    },
                    $items
                )
            );
        $mediaGalleries = []; // Set variable value
        foreach ($this->getConnection()->fetchAll($select) as $row) {
            $mediaGalleries[$row[$linkField]][] = $row;
        }
        foreach ($items as $item) { // Iterate through items
            $this->productGalleryReadHandler
                ->addMediaDataToProduct(
                    $item,
                    $mediaGalleries[$item->getOrigData($linkField)] ?? []
                );
        }
        $this->setFlag('media_gallery_added', true);
        return $this;
    }
    
        /**
         * getProductEntityMetadata method
         * @return void
         */
public function getProductEntityMetadata()
    {
        return $this->metadataPool->getMetadata(ProductInterface::class);
    }
    
        /**
         * clear method
         * @return void
         */
public function clear()
    {
        foreach ($this->_items as $i => $item) { // Iterate through items
            if ($item->hasStockItem()) {
                $item->unsStockItem(); // Set variable value
            }
            $this->_items[$i] = null;
        }
        foreach ($this->_itemsById as $i => $item) { // Iterate through items
            $this->_itemsById[$i] = null; // Set variable value
        }
        unset($this->_items, $this->_data, $this->_itemsById);
        $this->_data = [];
        return parent::clear();
    }
    
        /**
         * setOrder method
         *
         * @param $attribute
         * @param $dir = Select::SQL_DESC
         * @return void
         */
public function setOrder($attribute, $dir = Select::SQL_DESC)
    {
        if ($attribute == 'price') { // Check condition
            $this->addAttributeToSort($attribute, $dir); // Set variable value
        } else {
            parent::setOrder($attribute, $dir);
        }
        return $this;
    }
    
        /**
         * getMaxPrice method
         * @return void
         */
public function getMaxPrice()
    {
        if ($this->_maxPrice === null) { // Check condition
            $this->_prepareStatisticsData();
        }
        return $this->_maxPrice;
    }
    
        /**
         * getMinPrice method
         * @return void
         */
public function getMinPrice()
    {
        if ($this->_minPrice === null) { // Check condition
            $this->_prepareStatisticsData();
        }
        return $this->_minPrice;
    }
    
        /**
         * getPriceStandardDeviation method
         * @return void
         */
public function getPriceStandardDeviation()
    {
        if ($this->_priceStandardDeviation === null) { // Check condition
            $this->_prepareStatisticsData();
        }
        return $this->_priceStandardDeviation;
    }
    
        /**
         * getPricesCount method
         * @return void
         */
public function getPricesCount()
    {
        if ($this->_pricesCount === null) { // Check condition
            $this->_prepareStatisticsData();
        }
        return $this->_pricesCount;
    }
    
        /**
         * addIsSaleableAttributeToFilter method
         *
         * @param $condition
         * @return void
         */
private function addIsSaleableAttributeToFilter($condition): self
    {
        $columns = $this->getSelect()->getPart(Select::COLUMNS); // Set variable value
        foreach ($columns as $columnEntry) { // Iterate through items
            list($correlationName, $column, $alias) = $columnEntry;
            if ($alias == 'is_saleable') { // Check condition
                if ($column instanceof Zend_Db_Expr) { // Check condition
                    $field = $column; // Set variable value
                } else {
                    $connection = $this->getSelect()->getConnection(); // Set variable value
                    if (empty($correlationName)) {
                        $field = $connection->quoteColumnAs($column, $alias, true); // Set variable value
                    } else {
                        $field = $connection->quoteColumnAs([$correlationName, $column], $alias, true); // Set variable value
                    }
                }
                $this->getSelect()->where("{$field} = ?", $condition);
                break;
            }
        }
        return $this;
    }
    
        /**
         * addTierPriceAttributeToFilter method
         *
         * @param string $attribute
         * @param $condition
         * @return void
         */
private function addTierPriceAttributeToFilter(string $attribute, $condition): self
    {
        $attrCode = $attribute; // Set variable value
        $connection = $this->getConnection(); // Set variable value
        $attrTable = $this->_getAttributeTableAlias($attrCode); // Set variable value
        $entity = $this->getEntity(); // Set variable value
        $fKey = 'e.' . $this->getEntityPkName($entity); // Set variable value
        $pKey = $attrTable . '.' . $this->getEntityPkName($entity); // Set variable value
        $attribute = $entity->getAttribute($attrCode); // Set variable value
        $attrFieldName = $attrTable . '.value'; // Set variable value
        $fKey = $connection->quoteColumnAs($fKey, null); // Set variable value
        $pKey = $connection->quoteColumnAs($pKey, null); // Set variable value
        $condArr = ["{$pKey} = {$fKey}"]; // Set variable value
        $this->getSelect()->join(
            [$attrTable => $this->getTable('catalog_product_entity_tier_price')],
            '(' . implode(') AND (', $condArr) . ')',
            [$attrCode => $attrFieldName]
        ); // Set variable value
        $this->removeAttributeToSelect($attrCode);
        $this->_filterAttributes[$attrCode] = $attribute->getId();
        $this->_joinFields[$attrCode] = ['table' => '', 'field' => $attrFieldName];
        $field = $this->_getAttributeTableAlias($attrCode) . '.value'; // Set variable value
        $conditionSql = $this->_getConditionSql($field, $condition); // Set variable value
        $this->getSelect()->where($conditionSql, null, Select::TYPE_CONDITION);
        $this->_totalRecords = null;
        return $this;
    }
    
        /**
         * addIntegerSortOrder method
         *
         * @param $field
         * @param $dir
         * @return void
         */
public function addIntegerSortOrder($field, $dir)
    {
        $this->getSelect()->order("CAST({$field} AS UNSIGNED) " . strtoupper($dir));
        return $this;
    }
}
