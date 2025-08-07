/**
 * InventoryHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\InventoryHandlerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use DS\ERPInventoryPricing\Helper\Data as ERPStockPriceHelper;

    /**
     * InventoryHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements InventoryHandlerInterface
     */
class InventoryHandler extends ERPStockPriceHandler implements InventoryHandlerInterface
{
    protected $request;
    protected $response;
    protected $jsonSerializer;
    protected $erpStockPriceHelper;
    
        /**
         * __construct method
         *
         * @param Request $request
         * @param Response $response
         * @param Json $jsonSerializer
         * @param ERPStockPriceHelper $erpStockPriceHelper
         * @return void
         */
public function __construct(
        Request $request,
        Response $response,
        Json $jsonSerializer,
        ERPStockPriceHelper $erpStockPriceHelper
    ) {
        parent::__construct($response, $jsonSerializer);
        $this->request  = $request;
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
        $this->erpStockPriceHelper = $erpStockPriceHelper;
    }
    
        /**
         * fetchInventory method
         *
         * @param $skus
         * @param $shimsCustomerId = null
         * @return void
         */
public function fetchInventory($skus, $shimsCustomerId = null)
    {    
        $response = []; // Set variable value
        $showPrice = true; // Set variable value
        if (empty($skus)) {
            throw new \Exception("Please provide valid skus.");
        } else {
            $skus = $this->stripInputFieldString($skus); // Set variable value
        }
        if (empty($skus)) {
            throw new \Exception("Please provide valid skus.");
        }
        $shimsCustomerId = $this->stripInputFieldString($shimsCustomerId); // Set variable value
        if (!empty($shimsCustomerId)) {
            $shimsCustomerId = $this->getFirstIdFromCustomerIdList($shimsCustomerId); // Set variable value
        }
        if (empty($shimsCustomerId)) {
            $showPrice = false; // Set variable value
            $shimsCustomerId = $this->getDefaultCustomerId(); // Set variable value
        }
        $shimsApiResponse = $this->erpStockPriceHelper->callShimsApiPriceAndStock($skus, $shimsCustomerId); // Set variable value
        $this->addLog("ShimsApiResponse:");
        $this->addLog(print_r($shimsApiResponse, true));
        if (!empty($shimsApiResponse) && isset($shimsApiResponse["is_successful"])) {
            unset($shimsApiResponse["is_successful"]);
        }
        if (!empty($shimsApiResponse)) {
            $shimsApiResponse = $this->addBackOrderTextToResponse($shimsApiResponse); // Set variable value
            $shimsApiResponse = $this->addSumOfCommittedAvailAndOnHandToResponse($shimsApiResponse); // Set variable value
            $shimsApiResponse = $this->priceFormat($shimsApiResponse); // Set variable value
            $shimsApiResponse = $this->sortProductsByShimsId($shimsApiResponse, $skus); // Set variable value
            $shimsApiResponse = $this->getArrayResponseFromShimsApiResponse($shimsApiResponse); // Set variable value
        }
        return $this->returnSuccessResponse($shimsApiResponse);
    }
    
        /**
         * stripInputFieldString method
         *
         * @param $string
         * @return void
         */
public function stripInputFieldString($string)
    {
        if (!empty($string)) {
            $string = trim($string); // Set variable value
        }
        if (!empty($string)) {
            $string = str_replace(' ', '', $string); // Set variable value
        }
        if (!empty($string)) {
            $string = str_replace(',,', '', $string); // Set variable value
        }
        if (!empty($string)) {
            $string = trim($string, ','); // Set variable value
        }
        if (!empty($string)) {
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
public function getFirstIdFromCustomerIdList($customerId)
    {
        try{
            $customerIdsArray = explode(',', $customerId); // Set variable value
            if (isset($customerIdsArray[0]) && !empty($customerIdsArray[0])) {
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
public function getDefaultCustomerId()
    {
        return '83315';
    }
    
        /**
         * getNoResultResponse method
         *
         * @param $shimsIds
         * @return void
         */
public function getNoResultResponse($shimsIds)
    {
        $noResultResponse = []; // Set variable value
        if (!empty($shimsIds)) {
            $shimsIds = explode(',', $shimsIds); // Set variable value
            foreach ($shimsIds as $shimId) { // Iterate through items
                $noResultResponse[] = [
                    'not_found' => true,
                    'sku' => $shimId
                ];
            }
        }
        return $noResultResponse;
    }
    
        /**
         * addBackOrderTextToResponse method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function addBackOrderTextToResponse($shimsApiResponse)
    {
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if (!empty($shimsApiResponse)) {
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if ($key == 'is_successful') { // Check condition
                    continue; // Set variable value
                }
                if (isset($shimsProduct['allowbo']) && $shimsProduct['allowbo'] === 'true') {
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
public function addSumOfCommittedAvailAndOnHandToResponse($shimsApiResponse)
    {
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if (!empty($shimsApiResponse)) {
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if ($key == 'is_successful') { // Check condition
                    continue; // Set variable value
                }
                $totalCommitted = 0; // Set variable value
                $totalOnHand = 0; // Set variable value
                $totalAvail  = 0; // Set variable value
                if (isset($shimsProduct['avails']) && !empty($shimsProduct['avails'])) {
                    foreach ($shimsProduct['avails'] as $branchData) { // Iterate through items
                        if (isset($branchData['committed']) && !empty($branchData['committed']) && is_numeric($branchData['committed'])) {
                            $totalCommitted += $branchData['committed'];
                        }
                        if (isset($branchData['onHand']) && !empty($branchData['onHand']) && is_numeric($branchData['onHand'])) {
                            $totalOnHand += $branchData['onHand'];
                        }
                        if (isset($branchData['avail']) && !empty($branchData['avail']) && is_numeric($branchData['avail'])) {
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
         * priceFormat method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function priceFormat($shimsApiResponse)
    {
        $updatedShimsApiResponse = $shimsApiResponse; // Set variable value
        if (!empty($shimsApiResponse)) {
            foreach ($shimsApiResponse as $key => $shimsProduct) { // Iterate through items
                if ($key == 'is_successful') { // Check condition
                    continue; // Set variable value
                }
                if (isset($shimsProduct) && !empty($shimsProduct['price']) && is_numeric($shimsProduct['price'])) {
                    $roundedPrice = number_format((float)$shimsProduct['price'], 2, '.', ''); // Set variable value
                    $updatedShimsApiResponse[$key]['price'] = $roundedPrice;
                }
            }
        }
        return $updatedShimsApiResponse;
    }
    
        /**
         * sortProductsByShimsId method
         *
         * @param $shimsApiResponse
         * @param $shimsId
         * @return void
         */
public function sortProductsByShimsId($shimsApiResponse, $shimsId)
    {
        $productBySkuKeys = []; // Set variable value
        foreach ($shimsApiResponse as $product) { // Iterate through items
            $productBySkuKeys[$product["sku"]] = $product;
        }
        $sortedResponse = []; // Set variable value
        if (!empty($shimsId)) {
            $shimsId = explode(',', $shimsId); // Set variable value
        }
        foreach ($shimsId as $id) { // Iterate through items
            if (isset($productBySkuKeys[$id])) {
                $sortedResponse[$id] = $productBySkuKeys[$id];
            }
        }
        return $sortedResponse;
    }
    
        /**
         * getArrayResponseFromShimsApiResponse method
         *
         * @param $shimsApiResponse
         * @return void
         */
public function getArrayResponseFromShimsApiResponse($shimsApiResponse)
    {
        $productsArr = []; // Set variable value
        if (!empty($shimsApiResponse)) {
            foreach ($shimsApiResponse as $product) { // Iterate through items
                $productsArr[] = $product;
            }
        }
        return $productsArr;
    }
    
        /**
         * addLog method
         *
         * @param $msg
         * @return void
         */
public function addLog($msg)
    {
        $writer = new \Zend_Log_Writer_Stream(BP . '/var/log/ShimsInventoryPost.log'); // Set variable value
        $logger = new \Zend_Log(); // Set variable value
        $logger->addWriter($writer);
        $logger->info($msg);
    }
