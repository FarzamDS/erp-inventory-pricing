/**
 * BrandsHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
use Magento\Framework\Webapi\Rest\Response;
interface BrandsHandlerInterface
{
    
        /**
         * fetchAllBrands method
         * @return void
         */
public function fetchAllBrands();
