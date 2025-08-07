/**
 * ListView.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Block\Product;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

    /**
     * ListView class
     *
     * @extends Template
     */
class ListView extends Template
{
    private $searchCriteriaBuilder;
    private $filterBuilder;
    private $dataObjectHelper;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param SearchCriteriaBuilder $searchCriteriaBuilder
         * @param FilterBuilder $filterBuilder
         * @param DataObjectHelper $dataObjectHelper
         * @param array $data = []
         * @return void
         */
public function __construct(
        Context $context,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        DataObjectHelper $dataObjectHelper,
        array $data = []
    ) {
        $this->searchCriteriaBuilder = $searchCriteriaBuilder; // Set variable value
        $this->filterBuilder = $filterBuilder;
        $this->dataObjectHelper = $dataObjectHelper;
        parent::__construct($context, $data);
    }
}
