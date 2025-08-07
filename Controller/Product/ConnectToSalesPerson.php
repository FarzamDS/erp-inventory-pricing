/**
 * ConnectToSalesPerson.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Controller\Product;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Area;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\Store;

    /**
     * ConnectToSalesPerson class
     *
     * @extends Action
     */
class ConnectToSalesPerson extends Action
{
    const XML_PATH_EMAIL_RECIPIENT = 'erpconnector/connectsalesperson/connectselleremail';
    const XML_PATH_EMAIL_SENDER = 'erpconnector/connectsalesperson/sender_email_identity';
    const XML_PATH_EMAIL_TEMPLATE = 'erpconnector/connectsalesperson/email_template';
    protected $_transportBuilder;
    protected $inlineTranslation;
    protected $scopeConfig;
    protected $storeManager;
    protected $_escaper;
    private $resultJsonFactory;
    private $customerSession;
    private $customerData;
    private $companyRepository;
    
        /**
         * __construct method
         *
         * @param Context $context
         * @param JsonFactory $resultJsonFactory
         * @param \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder
         * @param \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation
         * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
         * @param \Magento\Store\Model\StoreManagerInterface $storeManager
         * @param \Magento\Customer\Model\Session $customerSession
         * @param \Magento\Company\Api\CompanyManagementInterface $companyRepository
         * @param \Magento\Company\Model\Email\CustomerData $customerData
         * @param \Magento\Framework\Escaper $escaper
         * @return void
         */
public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Company\Api\CompanyManagementInterface $companyRepository,
        \Magento\Company\Model\Email\CustomerData $customerData,
        \Magento\Framework\Escaper $escaper
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->_transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->_escaper = $escaper;
        $this->customerSession = $customerSession;
        $this->companyRepository = $companyRepository;
        $this->customerData = $customerData;
        parent::__construct($context);
    }
    
        /**
         * getCustomerCompany method
         *
         * @param $customerId
         * @return void
         */
public function getCustomerCompany($customerId)
    {
        $company = $this->companyRepository->getByCustomerId($customerId); // Set variable value
        return $company;
    }
    
        /**
         * getCompanyRepresentative method
         *
         * @param $companyId
         * @param $salesRepId
         * @return void
         */
public function getCompanyRepresentative($companyId, $salesRepId)
    {
        $company = $this->customerData->getDataObjectSalesRepresentative($companyId,$salesRepId); // Set variable value
        return $company;
    }
    
        /**
         * execute method
         * @return void
         */
public function execute()
    {
        $resultJson = $this->resultJsonFactory->create(); // Set variable value
        $comment = $this->getRequest()->getParam('comment'); // Set variable value
        $comment = $this->_escaper->escapeHtml($comment); // Set variable value
        $productName = $this->getRequest()->getParam('productname'); // Set variable value
        $productSku = $this->getRequest()->getParam('productsku'); // Set variable value
        $producturl = $this->getRequest()->getParam('producturl'); // Set variable value
        $buyername = $this->getRequest()->getParam('buyername'); // Set variable value
        $buyeremail = $this->getRequest()->getParam('buyeremail'); // Set variable value
        $acnumber = $this->getRequest()->getParam('acnumber'); // Set variable value
        $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE; // Set variable value
        $sender = $this->scopeConfig->getValue(self::XML_PATH_EMAIL_SENDER, $storeScope); // Set variable value
        $email = $this->scopeConfig->getValue(self::XML_PATH_EMAIL_RECIPIENT, $storeScope); // Set variable value
        $emailArray = explode(',', $email); // Set variable value
        $this->inlineTranslation->suspend();
        $customerId = $this->customerSession->getId(); // Set variable value
        $company = $this->getCustomerCompany($customerId); // Set variable value
        $companyId = $company->getId(); // Set variable value
        $companyRepId = $company->getSalesRepresentativeId(); // Set variable value
        $companySalesRepDetails = $this->getCompanyRepresentative($companyId,$companyRepId); // Set variable value
        $companyRepEmail = $companySalesRepDetails->getEmail(); // Set variable value
        array_push($emailArray,$companyRepEmail);
        try {
            foreach ($emailArray as $emails) { // Iterate through items
                $transport = $this->_transportBuilder
                    ->setTemplateIdentifier($this->scopeConfig->getValue(self::XML_PATH_EMAIL_TEMPLATE, $storeScope))
                    ->setTemplateOptions(
                        [
                            'area' => Area::AREA_FRONTEND, 
                            'store' => Store::DEFAULT_STORE_ID,
                        ]
                    )
                    ->setTemplateVars(
                        [
                            'comment' => $comment,
                            'productName' => $productName,
                            'productURL' => $producturl,
                            'productSku' => $productSku,
                            'buyername'  => $buyername,
                            'buyeremail' => $buyeremail,
                            'acnumber' => $acnumber
                        ]
                    )
                    ->setFromByScope($sender)
                    ->addTo($emails)
                    ->getTransport(); // Set variable value
                try {
                    $transport->sendMessage();
                } catch (\Exception $exception) {
                    $this->messageManager->addErrorMessage(
                        __('We can\'t process your request right now. Sorry, that\'s all we know.' . $exception->getMessage())
                    );
                }
                $this->inlineTranslation->resume();
            }
            $this->messageManager->addSuccessMessage(
                __('Thank you for notifying us, our customer service team will get back to you.')
            );
            return $resultJson->setData(['success' => true]);
        } catch (\Exception $e) {
            $this->inlineTranslation->resume();
            $this->messageManager->addErrorMessage(
                __('We can\'t process your request right now. Sorry, that\'s all we know.' . $e->getMessage())
            );
            return $resultJson->setData(['error' => true]);
        }
    }
}
