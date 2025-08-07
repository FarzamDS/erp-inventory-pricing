/**
 * InventoryForm.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
namespace DS\ERPInventoryPricing\Block\Adminhtml;
class InventoryForm extends \Magento\Backend\Block\Template
{
    protected $storeManager;
    protected $adminSession;
    private $tokenParametersFactory;
    private $tokenIssuer;
    
        /**
         * __construct method
         *
         * @param \Magento\Backend\Block\Template\Context $context
         * @param \Magento\Store\Model\StoreManagerInterface $storeManager
         * @param \Magento\Backend\Model\Auth\Session $adminSession
         * @param \Magento\Integration\Model\UserToken\UserTokenParametersFactory $tokenParametersFactory
         * @param \Magento\Integration\Api\UserTokenIssuerInterface $tokenIssuer
         * @param array $data = []
         * @return void
         */
public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Backend\Model\Auth\Session $adminSession,
        \Magento\Integration\Model\UserToken\UserTokenParametersFactory $tokenParametersFactory,
        \Magento\Integration\Api\UserTokenIssuerInterface $tokenIssuer,
        array $data = []
    ) {
        parent::__construct($context, $data); // Set variable value
        $this->storeManager = $storeManager;
        $this->adminSession = $adminSession;
        $this->tokenParametersFactory = $tokenParametersFactory;
        $this->tokenIssuer = $tokenIssuer;
    }
    
        /**
         * getEndpointBaseUrl method
         * @return void
         */
public function getEndpointBaseUrl(){
        return $this->storeManager->getStore()->getBaseUrl() . "rest/v1";
    }
    
        /**
         * getLoggedInAdminAccessToken method
         * @return void
         */
public function getLoggedInAdminAccessToken()
    {
        try{
            $context = new \Magento\Integration\Model\CustomUserContext(
                (int) $this->adminSession->getUser()->getId(),
                \Magento\Integration\Model\CustomUserContext::USER_TYPE_ADMIN
            ); // Set variable value
            $params = $this->tokenParametersFactory->create(); // Set variable value
            return $this->tokenIssuer->create($context, $params);
        } catch(\Exception $e) {
        }
        return null;
    }
}
