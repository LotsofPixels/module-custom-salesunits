<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const ATTRIBUTE_UNITS = 'sales_units';
    public const ATTRIBUTE_BASE_LABEL = 'sales_unit_base_label';

    private const XML_PATH_ENABLED = 'sales_units/general/enabled';
    private const XML_PATH_BASE_LABEL = 'sales_units/general/base_label';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getBaseLabel(int|string|null $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_BASE_LABEL,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
