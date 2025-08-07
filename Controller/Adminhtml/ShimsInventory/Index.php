/**
 * Index.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
namespace DS\ERPInventoryPricing\Controller\Adminhtml\ShimsInventory;
class Index extends \Magento\Backend\App\Action
{
    protected $resultPageFactory;
    
        /**
         * __construct method
         *
         * @param \Magento\Backend\App\Action\Context $context
         * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
         * @return void
         */
public function __construct(
         \Magento\Backend\App\Action\Context $context,
         \Magento\Framework\View\Result\PageFactory $resultPageFactory
    ) {
         $this->resultPageFactory = $resultPageFactory;
         parent::__construct($context);
    }
    
        /**
         * execute method
         * @return void
         */
public function execute()
    {     
         return $this->resultPageFactory->create();
    }
