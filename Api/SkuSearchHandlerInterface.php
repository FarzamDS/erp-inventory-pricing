/**
 * SkuSearchHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
use Magento\Framework\Webapi\Rest\Response;
interface SkuSearchHandlerInterface
{
    
        /**
         * searchForSkus method
         *
         * @param $sku = ""
         * @param $keywords = ""
         * @param $brandIds = []
         * @param $categoryIds = []
         * @param $pageSize = 200
         * @param $orderByField = "score"
         * @param $orderByDir = "asc"
         * @return void
         */
public function searchForSkus($sku = "", $keywords = "",$brandIds = [],$categoryIds = [], $pageSize = 200, $orderByField = "score", $orderByDir = "asc"); // Set variable value
