/**
 * CheckAdminOrderCreate.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
namespace DS\ERPInventoryPricing\Model\AdminOrder;
use Magento\Backend\Model\Session\Quote;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\Customer\Mapper;
use Magento\Customer\Model\Metadata\FormFactory;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\DataObject\Copy;
use Magento\Framework\DataObject\Factory;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote\Item\Updater;
use Magento\Quote\Model\QuoteFactory;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Model\AdminOrder\EmailSender;
use Magento\Sales\Model\AdminOrder\Product\Quote\Initializer;
use Magento\Sales\Model\Config;
use Psr\Log\LoggerInterface;
use Kensium\ERPConnector\Helper\Service;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;
class CheckAdminOrderCreate extends \Magento\Sales\Model\AdminOrder\Create
{
    private $service;
    const XML_PATH_CART_ERROR = 'erpconnector/cart_message/cart_message_text';
    const XML_PATH_ERP_ERROR = 'erpconnector/configerp/erp_failed_message';
    const XML_PATH_PRICE_CHANGE_ERROR = 'erpconnector/configerp/erp_price_change_message';
    
        /**
         * __construct method
         *
         * @param ObjectManagerInterface $objectManager
         * @param EventManager $eventManager
         * @param Registry $coreRegistry
         * @param Config $salesConfig
         * @param Quote $quoteSession
         * @param LoggerInterface $logger
         * @param Copy $objectCopyService
         * @param ManagerInterface $messageManager
         * @param Initializer $quoteInitializer
         * @param CustomerRepositoryInterface $customerRepository
         * @param AddressRepositoryInterface $addressRepository
         * @param AddressInterfaceFactory $addressFactory
         * @param FormFactory $metadataFormFactory
         * @param GroupRepositoryInterface $groupRepository
         * @param ScopeConfigInterface $scopeConfig
         * @param EmailSender $emailSender
         * @param StockRegistryInterface $stockRegistry
         * @param Updater $quoteItemUpdater
         * @param Factory $objectFactory
         * @param CartRepositoryInterface $quoteRepository
         * @param AccountManagementInterface $accountManagement
         * @param CustomerInterfaceFactory $customerFactory
         * @param Mapper $customerMapper
         * @param CartManagementInterface $quoteManagement
         * @param DataObjectHelper $dataObjectHelper
         * @param OrderManagementInterface $orderManagement
         * @param QuoteFactory $quoteFactory
         * @param Json $serializer
         * @param ExtensibleDataObjectConverter $dataObjectConverter
         * @param StoreManagerInterface $storeManager
         * @param Service $service
         * @param array $data = []
         * @return void
         */
public function __construct(
        ObjectManagerInterface $objectManager,
        EventManager $eventManager,
        Registry $coreRegistry,
        Config $salesConfig,
        Quote $quoteSession,
        LoggerInterface $logger,
        Copy $objectCopyService,
        ManagerInterface $messageManager,
        Initializer $quoteInitializer,
        CustomerRepositoryInterface $customerRepository,
        AddressRepositoryInterface $addressRepository,
        AddressInterfaceFactory $addressFactory,
        FormFactory $metadataFormFactory,
        GroupRepositoryInterface $groupRepository,
        ScopeConfigInterface $scopeConfig,
        EmailSender $emailSender,
        StockRegistryInterface $stockRegistry,
        Updater $quoteItemUpdater,
        Factory $objectFactory,
        CartRepositoryInterface $quoteRepository,
        AccountManagementInterface $accountManagement,
        CustomerInterfaceFactory $customerFactory,
        Mapper $customerMapper,
        CartManagementInterface $quoteManagement,
        DataObjectHelper $dataObjectHelper,
        OrderManagementInterface $orderManagement,
        QuoteFactory $quoteFactory,
        Json $serializer,
        ExtensibleDataObjectConverter $dataObjectConverter,
        StoreManagerInterface $storeManager,
        Service $service,
        array $data = []
    ) {
        parent::__construct($objectManager, $eventManager, $coreRegistry, $salesConfig, $quoteSession, $logger, $objectCopyService, $messageManager, $quoteInitializer, $customerRepository, $addressRepository, $addressFactory, $metadataFormFactory, $groupRepository, $scopeConfig, $emailSender, $stockRegistry, $quoteItemUpdater, $objectFactory, $quoteRepository, $accountManagement, $customerFactory, $customerMapper, $quoteManagement, $dataObjectHelper, $orderManagement, $quoteFactory, $data, $serializer, $dataObjectConverter, $storeManager); // Set variable value
        $this->service = $service;
    }
    
        /**
         * addProducts method
         *
         * @param array $products
         * @return void
         */
public function addProducts(array $products)
    {
        foreach ($products as $productId => $config) { // Iterate through items
            $config['qty'] = isset($config['qty']) ? (double)$config['qty'] : 1; // Set variable value
            try {
                $customerId = $this->getSession()->getCustomerId(); // Set variable value
                if(!$customerId){ // Check condition
                    throw new LocalizedException(__('Customer not valid. Please register First'));
                }
                $customerObj = $this->_objectManager->create('Magento\Customer\Model\Customer')
                    ->load($customerId); // Set variable value
                $customerNumber = $customerObj->getCustomerErpNumber(); // Set variable value
                $branch = $customerObj->getDefaultBranchcode(); // Set variable value
                $loadProduct = $this->_objectManager->create(
                    \Magento\Catalog\Model\Product::class
                )->setStoreId(
                    $this->getSession()->getStoreId()
                )->load(
                    $productId
                ); // Set variable value
                $config['custom_price'] = '0';
                $sku = $loadProduct->getSku(); // Set variable value
                $qty = $loadProduct->getQty(); // Set variable value
                $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku, $qty,$customerNumber,$branch)); // Set variable value
                if(!$response['is_successful']){ // Check condition
                    $erpErrorMessage = $this->_scopeConfig->getValue(
                        self::XML_PATH_ERP_ERROR,
                        ScopeInterface::SCOPE_STORE
                    ); // Set variable value
                    throw new LocalizedException(__($erpErrorMessage));
                }
                $price = 0; // Set variable value
                if (isset($response[$sku])) {
                    if (isset($response[$sku]['qtybreaks'])) {
                        foreach ($response[$sku]['qtybreaks'] as $items) { // Iterate through items
                            if ($items['qtybreak'] == 1) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                            if ($qty >= $items['qtybreak']) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                        }
                    }
                    if ($price <= 0 || ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')) {
                        $cartErrorMessage = $this->_scopeConfig->getValue(
                            self::XML_PATH_CART_ERROR,
                            ScopeInterface::SCOPE_STORE
                        ); // Set variable value
                        throw new LocalizedException(__($cartErrorMessage));
                    } else {
                        $config['custom_price'] = $price;
                    }
                }
                $this->addProduct($productId, $config);
            } catch (\Magento\Framework\Exception\LocalizedException $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
            } catch (\Exception $e) {
                return $e;
            }
        }
        return $this;
    }
    
        /**
         * updateQuoteItems method
         *
         * @param $items
         * @return void
         */
public function updateQuoteItems($items)
    {
        if (!is_array($items)) {
            return $this;
        }
        try {
            foreach ($items as $itemId => $info) { // Iterate through items
                if (!empty($info['configured'])) {
                    $item = $this->getQuote()->updateItem($itemId, $this->objectFactory->create($info)); // Set variable value
                    $info['qty'] = (double)$item->getQty();
                } else {
                    $item = $this->getQuote()->getItemById($itemId); // Set variable value
                    if (!$item) { // Check condition
                        continue;
                    }
                    $info['qty'] = (double)$info['qty'];
                }
                $customerId = $this->getSession()->getCustomerId(); // Set variable value
                if(!$customerId){ // Check condition
                    throw new LocalizedException(__('Customer not valid. Please register First'));
                }
                $customerObj = $this->_objectManager->create('Magento\Customer\Model\Customer')
                    ->load($customerId); // Set variable value
                $customerNumber = $customerObj->getCustomerErpNumber(); // Set variable value
                $branch = $customerObj->getDefaultBranchcode(); // Set variable value
                $info['custom_price'] = '0';
                $sku = $item->getSku(); // Set variable value
                $qty = $item->getQty(); // Set variable value
                $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku, $qty,$customerNumber,$branch)); // Set variable value
                if(!$response['is_successful']){ // Check condition
                    $erpErrorMessage = $this->_scopeConfig->getValue(
                        self::XML_PATH_ERP_ERROR,
                        ScopeInterface::SCOPE_STORE
                    ); // Set variable value
                    throw new LocalizedException(__($erpErrorMessage));
                }
                $price = 0; // Set variable value
                if (isset($response[$sku])) {
                    if (isset($response[$sku]['qtybreaks'])) {
                        foreach ($response[$sku]['qtybreaks'] as $items) { // Iterate through items
                            if ($items['qtybreak'] == 1) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                            if ($qty >= $items['qtybreak']) { // Check condition
                                $price = $items['qtyprice']; // Set variable value
                            }
                        }
                    }
                    if ($price <= 0 || ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')) {
                        $cartErrorMessage = $this->_scopeConfig->getValue(
                            self::XML_PATH_CART_ERROR,
                            ScopeInterface::SCOPE_STORE
                        ); // Set variable value
                        throw new LocalizedException(__($cartErrorMessage));
                    } else {
                        $info['custom_price'] = $price;
                    }
                }
                $this->quoteItemUpdater->update($item, $info);
                if ($item && !empty($info['action'])) {
                    $this->moveQuoteItem($item, $info['action'], $item->getQty());
                }
            }
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->recollectCart();
            throw $e;
        } catch (\Exception $e) {
            $this->_logger->critical($e);
        }
        $this->recollectCart();
        return $this;
    }
    
        /**
         * createOrder method
         * @return void
         */
public function createOrder()
    {
        $this->_prepareCustomer();
        $this->_validate();
        $quote = $this->getQuote(); // Set variable value
        $this->_prepareQuoteItems();
        $quoteItems = $quote->getAllItems(); // Set variable value
        $response = []; // Set variable value
        $error = false; // Set variable value
        $erpError = false; // Set variable value
        $customerId = $this->getSession()->getCustomerId(); // Set variable value
        if(!$customerId){ // Check condition
            throw new LocalizedException(__('Customer not valid. Please register First'));
        }
        $customerObj = $this->_objectManager->create('Magento\Customer\Model\Customer')
            ->load($customerId); // Set variable value
        $customerNumber = $customerObj->getCustomerErpNumber(); // Set variable value
        $branch = $customerObj->getDefaultBranchcode(); // Set variable value
        foreach ($quoteItems as $item) { // Iterate through items
            $sku = $item->getSku(); // Set variable value
            $quotePrice = $item->getPrice(); // Set variable value
            $qty = $item->getQty(); // Set variable value
            $response = $this->service->getService('getPrice')->call($this->prepareRequestData($sku,$qty,$customerNumber,$branch)); // Set variable value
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
                if(($quotePrice != $erpPrice) || ($response[$sku]['branchstock'] <= $qty && $response[$sku]['allowbo'] === 'false')){
                    $error = true; // Set variable value
                }
            }
        }
        if($erpError){ // Check condition
            $erpErrorMessage = $this->_scopeConfig->getValue(
                self::XML_PATH_ERP_ERROR,
                ScopeInterface::SCOPE_STORE
            ); // Set variable value
            throw new LocalizedException(__($erpErrorMessage));
        }
        if($error){ // Check condition
            $erpPriceChangeErrorMessage = $this->_scopeConfig->getValue(
                self::XML_PATH_PRICE_CHANGE_ERROR,
                ScopeInterface::SCOPE_STORE
            ); // Set variable value
            throw new LocalizedException(__($erpPriceChangeErrorMessage));
        }
        $orderData = []; // Set variable value
        if ($this->getSession()->getOrder()->getId()) {
            $oldOrder = $this->getSession()->getOrder(); // Set variable value
            $originalId = $oldOrder->getOriginalIncrementId(); // Set variable value
            if (!$originalId) { // Check condition
                $originalId = $oldOrder->getIncrementId(); // Set variable value
            }
            $orderData = [
                'original_increment_id' => $originalId,
                'relation_parent_id' => $oldOrder->getId(),
                'relation_parent_real_id' => $oldOrder->getIncrementId(),
                'edit_increment' => $oldOrder->getEditIncrement() + 1,
                'increment_id' => $originalId . '-' . ($oldOrder->getEditIncrement() + 1)
            ]; // Set variable value
            $quote->setReservedOrderId($orderData['increment_id']);
        }
        $order = $this->quoteManagement->submit($quote, $orderData); // Set variable value
        if ($this->getSession()->getOrder()->getId()) {
            $oldOrder = $this->getSession()->getOrder(); // Set variable value
            $oldOrder->setRelationChildId($order->getId());
            $oldOrder->setRelationChildRealId($order->getIncrementId());
            $oldOrder->save();
            $this->orderManagement->cancel($oldOrder->getEntityId());
            $order->save();
        }
        if ($this->getSendConfirmation()) {
            $this->emailSender->send($order);
        }
        $this->_eventManager->dispatch('checkout_submit_all_after', ['order' => $order, 'quote' => $quote]);
        return $order;
    }
    
        /**
         * prepareRequestData method
         *
         * @param $sku
         * @param $qty
         * @param $customerNumber
         * @param $branch
         * @return void
         */
public function prepareRequestData($sku, $qty,$customerNumber,$branch)
    {
        $requestBody ['skus'][] = [
            'sku' => $sku, 'qty' => $qty
        ];
        $requestBody['customer_number'] = $customerNumber;
        $requestBody['branch'] = $branch;
        $requestBody['admin_order'] = 'admin';
        return $requestBody;
    }
}