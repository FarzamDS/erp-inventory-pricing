/**
 * BrandsHandler.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php 
namespace DS\ERPInventoryPricing\Model\Api;
use DS\ERPInventoryPricing\Api\BrandsHandlerInterface;
use Magento\Framework\Webapi\Rest\Request;
use Magento\Framework\Webapi\Rest\Response;
use Magento\Framework\Serialize\Serializer\Json;
use Amasty\ShopbyBase\Api\UrlBuilderInterface;
use Amasty\ShopbyBrand\Model\Attribute;
use Magento\Eav\Model\Entity\Attribute\Option;

    /**
     * BrandsHandler class
     *
     * @extends ERPStockPriceHandler
     * @implements BrandsHandlerInterface
     */
class BrandsHandler extends ERPStockPriceHandler implements BrandsHandlerInterface
{
    protected $request;
    protected $response;
    protected $jsonSerializer;
    protected $amUrlBuilder;
    protected $brandAttribute;
    
        /**
         * __construct method
         *
         * @param Request $request
         * @param Response $response
         * @param Json $jsonSerializer
         * @param UrlBuilderInterface $amUrlBuilder
         * @param Attribute $brandAttribute
         * @return void
         */
public function __construct(
        Request $request,
        Response $response,
        Json $jsonSerializer,
        UrlBuilderInterface $amUrlBuilder,
        Attribute $brandAttribute
    ) {
        parent::__construct($response, $jsonSerializer);
        $this->request  = $request;
        $this->response = $response;
        $this->jsonSerializer = $jsonSerializer;
        $this->amUrlBuilder = $amUrlBuilder;
        $this->brandAttribute = $brandAttribute;
    }
    
        /**
         * fetchAllBrands method
         * @return void
         */
public function fetchAllBrands()
    {    
        $response = []; // Set variable value
        try{
            $brands = $this->getAllBrands(); // Set variable value
            $response = $this->getResponseDataFromBrands($brands); // Set variable value
        }catch(\Exception $e){
        }
        return $this->returnSuccessResponse($response);
    }
    
        /**
         * getAllBrands method
         * @return void
         */
public function getAllBrands()
    {
        $options = $this->brandAttribute->getOptions(); // Set variable value
        return $options;
    }
    
        /**
         * getResponseDataFromBrands method
         *
         * @param $brands
         * @return void
         */
public function getResponseDataFromBrands($brands)
    {
        if (empty($brands)) {
            return [];
        }
        $response = []; // Set variable value
        foreach ($brands as $brand) { // Iterate through items
            $response[] = [
                "id" => $brand->getValue(),
                "name" => $brand->getLabel(),
                "url" => $this->getBrandUrl($brand)
            ];
        }
        return $response;
    }
    
        /**
         * getBrandUrl method
         *
         * @param Option $option
         * @return void
         */
public function getBrandUrl(Option $option)
    {
        return $this->amUrlBuilder->getUrl('ambrand/index/index', ['id' => $option->getValue()]);
    }
