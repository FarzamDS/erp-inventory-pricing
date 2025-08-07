/**
 * InventoryHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
use Magento\Framework\Webapi\Rest\Response;
interface InventoryHandlerInterface
{
    
        /**
         * fetchInventory method
         *
         * @param $skus
         * @param $shimsCustomerId = null
         * @return void
         */
public function fetchInventory($skus, $shimsCustomerId = null); // Set variable value
