/**
 * StockPriceSync.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Controller\Product;
use DS\ERPInventoryPricing\Helper\Data;
use Magento\Framework\Exception\LocalizedException;
use DS\ERPInventoryPricing\Controller\AbstractAction;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Framework\View\Result\PageFactory;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\App\Response\RedirectInterface;

    /**
     * StockPriceSync class
     *
     * @extends AbstractAction
     */
class StockPriceSync extends AbstractAction
{
    private $resultJsonFactory;
    private $productCollection;
    private $allIds;
    private $allBrands;
    public $resultFactory;
    private $serializer;
    protected $redirect;
    private $helper;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param PageFactory $resultPageFactory
         * @param JsonFactory $resultJsonFactory
         * @param ProductCollection $productCollection
         * @param Data $helper
         * @param SerializerInterface $serializer
         * @param RedirectInterface $redirect
         * @return void
         */
public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        JsonFactory $resultJsonFactory,
        ProductCollection $productCollection,
        Data $helper,
        SerializerInterface $serializer,
        RedirectInterface $redirect
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->resultFactory = $resultPageFactory;
        $this->productCollection = $productCollection;
        $this->helper = $helper;
        $this->serializer = $serializer;
        $this->redirect = $redirect;
        parent::__construct($context);
    }
    
        /**
         * execute method
         * @return void
         */
public function execute()
    {
        $resultJson = $this->resultJsonFactory->create(); // Set variable value
        $stockPriceData = []; // Set variable value
        $response = [
            'success' => false,
            'data' => []
        ]; // Set variable value
        try {
            if ($this->helper->isCustomerLoggedIn()) {
                $ids = $this->getRequest()->getParam('ids'); // Set variable value
                if (!is_array($ids)) {
                    $ids = [$ids]; // Set variable value
                }
                if (!empty($ids)) {
                    $this->getAllIds($ids);
                    $ids = $this->allIds; // Set variable value
                    $stockPriceData = $this->helper->getProductPriceStock($ids, $this->allBrands); // Set variable value
                    $lowStockContact = $this->helper->getLowStockContactInfo(); // Set variable value 
                    $stockPriceData["no_inventory_data"] = $lowStockContact;
                }
                $stockPriceData = $this->removeSelectedStockBranches($stockPriceData); // Set variable value
                $response = [
                    'success' => true,
                    'data' => $stockPriceData
                ]; // Set variable value
            }
        } catch (LocalizedException $e) {
            $response['message'] = $e->getMessage();
        }
        return $resultJson->setData($response);
    }
    
        /**
         * getAllIds method
         *
         * @param $ids = []
         * @return void
         */
private function getAllIds($ids = [])
    {
        if (!empty($ids)) {
            $products = $this->productCollection
                ->addAttributeToFilter(
                    'entity_id',
                    [
                        'in' => $ids
                    ]
                )
                ->addAttributeToSelect('price')
                ->addAttributeToSelect('brands')
                ->load(); // Set variable value
            foreach ($products as $product) { // Iterate through items
                if ($product->getTypeId() == Type::TYPE_SIMPLE) {
                    $this->allIds[$product->getSku()] = $product->getId();
                    $this->allBrands[$product->getId()] = (int) $product->getBrands();
                }
            }
        }
        return $this;
    }
    
        /**
         * removeSelectedStockBranches method
         *
         * @param $stockPriceData
         * @return void
         */
private function removeSelectedStockBranches($stockPriceData){
        $removeBranches = [
            "3",
            "51",
            "52",
            "53"
        ]; // Set variable value
        $updatedStockBranchData = $stockPriceData; // Set variable value
        if(!empty($stockPriceData)){
            foreach($stockPriceData as $key => $data){ // Iterate through items
                if(isset($data["avails"]) && !empty($data["avails"])){
                    foreach($data["avails"] as $key2 => $stock){ // Iterate through items
                        if(isset($stock["branch"]) && !empty($stock["branch"])){
                            if(in_array($stock["branch"], $removeBranches)){
                                unset($updatedStockBranchData[$key]["avails"][$key2]); // Set variable value
                            }
                        }
                    }
                    $avail = $updatedStockBranchData[$key]["avails"]; // Set variable value
                    $updatedAvail = []; // Set variable value
                    if(!empty($avail)){
                        foreach($avail as $av){ // Iterate through items
                            $updatedAvail[] = $av;
                        }
                        $updatedStockBranchData[$key]["avails"] = $updatedAvail;
                    }
                }
            }
        }
        $stockPriceData = $updatedStockBranchData; // Set variable value
        return $stockPriceData;
    }
}
