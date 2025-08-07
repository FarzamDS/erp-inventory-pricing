/**
 * CustomerSearchHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
use Magento\Framework\Webapi\Rest\Response;
interface CustomerSearchHandlerInterface
{
    
        /**
         * searchForCustomers method
         *
         * @param $keywords = ""
         * @param $pageSize = 200
         * @param $orderByField = "companyName"
         * @param $orderByDir = "asc"
         * @return void
         */
public function searchForCustomers($keywords = "", $pageSize = 200, $orderByField = "companyName", $orderByDir = "asc"); // Set variable value
