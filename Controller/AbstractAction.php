/**
 * AbstractAction.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Controller;
use Magento\Framework\App\Action\Action as ActionController;
use Magento\Framework\App\Action\Context;
abstract 
    /**
     * AbstractAction class
     *
     * @extends ActionController
     */
class AbstractAction extends ActionController
{
    
        /**
         * __construct method
         *
         * @param Context $context
         * @return void
         */
public function __construct(Context $context)
    {
        parent::__construct($context);
    }
}
