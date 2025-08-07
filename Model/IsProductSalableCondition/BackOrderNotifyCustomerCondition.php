/**
 * BackOrderNotifyCustomerCondition.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Model\IsProductSalableCondition;
use Magento\InventoryConfigurationApi\Api\GetStockItemConfigurationInterface;
use Magento\InventorySalesApi\Api\Data\ProductSalabilityErrorInterfaceFactory;
use Magento\InventorySalesApi\Api\Data\ProductSalableResultInterface;
use Magento\InventorySalesApi\Api\Data\ProductSalableResultInterfaceFactory;
use Magento\InventorySalesApi\Model\GetStockItemDataInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Kensium\ERPConnector\Helper\Service;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Kensium\ERPConnector\Helper\Services\Http;
class BackOrderNotifyCustomerCondition extends \Magento\InventorySales\Model\IsProductSalableCondition\BackOrderNotifyCustomerCondition
{
    const XML_PATH_ENABLE_BACKORDER = 'erpconnector/backorder_message/enable_backorder_message';
    const XML_PATH_BACKORDER_NOTIFICATION_MESSAGE = 'erpconnector/backorder_message/backorder_message_text';
    protected $getStockItemConfiguration;
    protected $getStockItemData;
    protected $productSalableResultFactory;
    protected $productSalabilityErrorFactory;
    protected $scopeConfig;
    private $service;
    private $cookieManager;
    
        /**
         * __construct method
         *
         * @param GetStockItemConfigurationInterface $getStockItemConfiguration
         * @param GetStockItemDataInterface $getStockItemData
         * @param ProductSalableResultInterfaceFactory $productSalableResultFactory
         * @param ProductSalabilityErrorInterfaceFactory $productSalabilityErrorFactory
         * @param ScopeConfigInterface $scopeConfig
         * @param Service $service
         * @param CookieManagerInterface $cookieManager
         * @return void
         */
public function __construct(
        GetStockItemConfigurationInterface $getStockItemConfiguration,
        GetStockItemDataInterface $getStockItemData,
        ProductSalableResultInterfaceFactory $productSalableResultFactory,
        ProductSalabilityErrorInterfaceFactory $productSalabilityErrorFactory,
        ScopeConfigInterface $scopeConfig,
        Service $service,
        CookieManagerInterface $cookieManager
    ) {
        $this->getStockItemConfiguration = $getStockItemConfiguration;
        $this->getStockItemData = $getStockItemData;
        $this->productSalableResultFactory = $productSalableResultFactory;
        $this->productSalabilityErrorFactory = $productSalabilityErrorFactory;
        $this->scopeConfig = $scopeConfig;
        $this->service = $service;
        $this->cookieManager = $cookieManager;
        parent::__construct(
            $getStockItemConfiguration,
            $getStockItemData,
            $productSalableResultFactory,
            $productSalabilityErrorFactory)
        ;
    }
    
        /**
         * execute method
         *
         * @param string $sku
         * @param int $stockId
         * @param float $requestedQty
         * @return void
         */
public function execute(string $sku, int $stockId, float $requestedQty): ProductSalableResultInterface
    {
        $cookieValue = $this->cookieManager->getCookie(Http::COOKIE_NAME); // Set variable value
        if($cookieValue) { // Check condition
            return $this->productSalableResultFactory->create(['errors' => []]);
        }
        $erpAllowBo = false; // Set variable value
        $shimsResponse = $this->service->getService('getPrice')->call($this->prepareRequestData($sku,$requestedQty)); // Set variable value
        if (isset($shimsResponse[$sku])) {
            $erpAllowBo = $shimsResponse[$sku]['allowbo']; // Set variable value
        }
        $allowBackOrder = $this->scopeConfig->getValue(
            self::XML_PATH_ENABLE_BACKORDER,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        $allowBackOrderMessage = $this->scopeConfig->getValue(
            self::XML_PATH_BACKORDER_NOTIFICATION_MESSAGE,
            ScopeInterface::SCOPE_STORE
        ); // Set variable value
        if($erpAllowBo === 'true' && $allowBackOrder){ // Check condition
            $backOrderQty = $requestedQty - $shimsResponse[$sku]['branchstock']; // Set variable value
            if ($backOrderQty > 0) { // Check condition
                $errors = [
                    $this->productSalabilityErrorFactory->create([
                        'code' => 'back_order-not-enough',
                        'message' => __($allowBackOrderMessage, $backOrderQty * 1
                        )])
                ]; // Set variable value
                return $this->productSalableResultFactory->create(['errors' => $errors]);
            }
        }
        return $this->productSalableResultFactory->create(['errors' => []]);
    }
    
        /**
         * prepareRequestData method
         *
         * @param $sku
         * @param $requestedQty
         * @return void
         */
public function prepareRequestData($sku,$requestedQty)
    {
        $requestBody ['skus'][] = [
            'sku' => $sku, 'qty' => $requestedQty
        ];
        return $requestBody;
    }
}
