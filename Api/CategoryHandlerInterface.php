/**
 * CategoryHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
use Magento\Framework\Webapi\Rest\Response;
interface CategoryHandlerInterface
{
    
        /**
         * fetchAllCategories method
         * @return void
         */
public function fetchAllCategories();
