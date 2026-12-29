<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Setup\Patch\Data;

use Tinx\SalesUnits\Model\Attribute\Backend\SalesUnits;
use Tinx\SalesUnits\Model\Config;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

class AddSalesUnitAttributes implements DataPatchInterface, PatchRevertableInterface
{
    private const GROUP = 'Sales Units';
    private const APPLY_TO = 'simple,virtual,configurable';

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly EavSetupFactory $eavSetupFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $common = [
            'group' => self::GROUP,
            'required' => false,
            'user_defined' => true,
            'apply_to' => self::APPLY_TO,
            'visible' => true,
            'visible_on_front' => false,
            'searchable' => false,
            'filterable' => false,
            'comparable' => false,
            'used_in_product_listing' => false,
        ];
        $eavSetup->addAttribute(Product::ENTITY, Config::ATTRIBUTE_BASE_LABEL, $common + [
            'type' => 'varchar',
            'label' => 'Base Unit Label',
            'input' => 'text',
            'note' => 'Unit the product price is for. Leave empty to use the configured default.',
            'global' => ScopedAttributeInterface::SCOPE_STORE,
            'sort_order' => 10,
        ]);
        $eavSetup->addAttribute(Product::ENTITY, Config::ATTRIBUTE_UNITS, $common + [
            'type' => 'text',
            'label' => 'Additional Sales Units',
            'input' => 'textarea',
            'backend' => SalesUnits::class,
            'global' => ScopedAttributeInterface::SCOPE_GLOBAL,
            'sort_order' => 20,
        ]);
        return $this;
    }

    /**
     * @inheritdoc
     */
    public function revert()
    {
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $eavSetup->removeAttribute(Product::ENTITY, Config::ATTRIBUTE_UNITS);
        $eavSetup->removeAttribute(Product::ENTITY, Config::ATTRIBUTE_BASE_LABEL);
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }
}
