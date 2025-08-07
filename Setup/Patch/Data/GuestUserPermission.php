/**
 * GuestUserPermission.php
 *
 * @package Shop
 * @author Shop Development Team
 * @copyright Copyright (c) 2025 Shop. All rights reserved.
 * @license https://opensource.org/licenses/osl-3.0.php Open Software License (OSL 3.0)
 */

<?php
declare(strict_types=1);
namespace DS\ERPInventoryPricing\Setup\Patch\Data;
use Magento\Config\Model\ResourceModel\Config;
use Magento\Framework\App\Config\ConfigResource\ConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\Store;

    /**
     * GuestUserPermission class
     * @implements DataPatchInterface
     */
class GuestUserPermission implements DataPatchInterface
{
    const CATALOG_PERMISSION_ENABLED = 'catalog/magento_catalogpermissions/enabled';
    const CATALOG_PERMISSION_GRANT_CATEGORY_VIEW = 'catalog/magento_catalogpermissions/grant_catalog_category_view';
    const CATALOG_PERMISSION_GRANT_CATEGORY_PRICE = 'catalog/magento_catalogpermissions/grant_catalog_product_price';
    const CATALOG_PERMISSION_GRANT_CATEGORY_GROUP = 'catalog/magento_catalogpermissions/grant_catalog_product_price_groups';
    const CATALOG_PERMISSION_GRANT_CHECKOUT_ITEMS = 'catalog/magento_catalogpermissions/grant_checkout_items';
    const CATALOG_PERMISSION_GRANT_CHECKOUT_GROUP = 'catalog/magento_catalogpermissions/grant_checkout_items_groups';
    const CHECKOUT_GUEST_CHECKOUT = 'checkout/options/guest_checkout';
    private $moduleDataSetup;
    private $resourceConfig;
    private $config;
    private $scopeConfig;
    
        /**
         * __construct method
         *
         * @param Config $resourceConfig
         * @param ModuleDataSetupInterface $moduleDataSetup
         * @param ConfigInterface $config
         * @param ScopeConfigInterface $scopeConfig
         * @return void
         */
public function __construct(
        Config $resourceConfig,
        ModuleDataSetupInterface $moduleDataSetup,
        ConfigInterface $config,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->resourceConfig = $resourceConfig;
        $this->moduleDataSetup = $moduleDataSetup;
        $this->config = $config;
        $this->scopeConfig = $scopeConfig;
    }
    
        /**
         * getVersion method
         * @return void
         */
public static function getVersion()
    {
        return '2.0.0';
    }
    
        /**
         * getDependencies method
         * @return void
         */
public static function getDependencies()
    {
        return [];
    }
    
        /**
         * getAliases method
         * @return void
         */
public function getAliases()
    {
        return [];
    }
    
        /**
         * apply method
         * @return void
         */
public function apply()
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        $this->guestUserRestriction();
        $this->moduleDataSetup->getConnection()->endSetup();
    }
    
        /**
         * guestUserRestriction method
         * @return void
         */
private function guestUserRestriction()
    {
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_ENABLED,
                '1',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_GRANT_CATEGORY_VIEW,
                '1',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_GRANT_CATEGORY_PRICE,
                '2',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_GRANT_CATEGORY_GROUP,
                '1,2,3',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_GRANT_CHECKOUT_ITEMS,
                '2',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CATALOG_PERMISSION_GRANT_CHECKOUT_GROUP,
                '1,2,3',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
        $this->resourceConfig
            ->saveConfig(
                self::CHECKOUT_GUEST_CHECKOUT,
                '0',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
                Store::DEFAULT_STORE_ID
            );
    }
}
