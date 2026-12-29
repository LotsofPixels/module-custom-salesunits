<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\ViewModel;

use Tinx\SalesUnits\Model\Config;
use Tinx\SalesUnits\Model\UnitList;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Catalog\Model\Product;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class UnitSelector implements ArgumentInterface
{
    private const SUPPORTED_TYPES = ['simple', 'virtual', 'configurable'];

    public function __construct(
        private readonly Config $config,
        private readonly UnitList $unitList,
        private readonly Json $json
    ) {
    }

    /**
     * @return array<int, array{code: string, label: string, multiplier: float, selected: bool}> empty: show nothing
     */
    public function getOptions(Product $product): array
    {
        if (!$this->config->isEnabled($product->getStoreId())
            || !in_array($product->getTypeId(), self::SUPPORTED_TYPES, true)
        ) {
            return [];
        }
        $units = $this->unitList->getUnits($product);
        if (!$units) {
            return [];
        }

        $baseLabel = trim((string)$product->getData(Config::ATTRIBUTE_BASE_LABEL))
            ?: $this->config->getBaseLabel($product->getStoreId());
        $selected = (string)$product->getPreconfiguredValues()->getData(UnitResolver::KEY);

        $options = [['code' => '', 'label' => $baseLabel, 'multiplier' => 1.0, 'selected' => $selected === '']];
        foreach ($units as $unit) {
            $options[] = [
                'code' => $unit['code'],
                'label' => (string)__('%1 (%2 × %3)', $unit['label'], $unit['multiplier'], $baseLabel),
                'multiplier' => $unit['multiplier'],
                'selected' => $selected === $unit['code'],
            ];
        }
        return $options;
    }

    public function getJsConfig(Product $product, array $options): string
    {
        return $this->json->serialize([
            'Tinx_SalesUnits/js/unit-selector' => [
                'productId' => (int)$product->getId(),
                'multipliers' => (object)array_column($options, 'multiplier', 'code'),
            ],
        ]);
    }
}
