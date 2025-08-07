/**
 * ERPStockPriceHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;

    /**
     * ERPStockPriceHandler class
     */
class ERPStockPriceHandler
{
    protected $response;
    protected $jsonSerializer;
    
        /**
         * __construct method
         *
         * @param Response $response
         * @param Json $jsonSerializer
         * @return void
         */
public function __construct(
        Response $response,
        Json $jsonSerializer
    ) {
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
    }
    
        /**
         * returnSuccessResponse method
         *
         * @param $response
         * @return void
         */
public function returnSuccessResponse($response)
    {
        return $this->response->setHeader("Content-Type", "application/json", true)
            ->setBody($this->jsonSerializer->serialize(["data" => $response]))
            ->sendResponse();
    }
