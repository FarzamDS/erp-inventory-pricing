/**
 * DetailView.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Block\ProductPrice;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

    /**
     * DetailView class
     *
     * @extends Template
     */
class DetailView extends Template
{
    private $dataObjectHelper;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param DataObjectHelper $dataObjectHelper
         * @param array $data = []
         * @return void
         */
public function __construct(
        Context $context,
        DataObjectHelper $dataObjectHelper,
        array $data = []
    ) {
        $this->dataObjectHelper = $dataObjectHelper; // Set variable value
        parent::__construct($context, $data);
    }
}
