/**
 * ProductHandlerInterface.php
 */

<?php 
namespace DS\ERPInventoryPricing\Api;
interface ProductHandlerInterface
{
    
        /**
         * fetchProduct method
         *
         * @param $sku
         * @return void
         */
public function fetchProduct($sku);
