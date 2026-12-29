<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Sales\Model\Order\Item as OrderItem;

/**
 * Finds the label of the base unit of measure (the unit the product price is for).
 */
class BaseUnitResolver
{
    /** Order item product option that holds the label at the time of ordering */
    public const KEY = 'sales_unit_base';

    /** @var array<string, string> */
    private array $labels = [];

    public function __construct(
        private readonly Config $config,
        private readonly ProductResource $productResource
    ) {
    }

    public function getProductLabel(Product $product): string
    {
        return trim((string)$product->getData(Config::ATTRIBUTE_BASE_LABEL))
            ?: $this->config->getBaseLabel($product->getStoreId());
    }

    /**
     * Orders placed before the label was saved with the order use the current product or configuration value.
     */
    public function getOrderItemLabel(OrderItem $item): string
    {
        $source = $item->getParentItem() ?: $item;
        $saved = $source->getProductOptionByCode(self::KEY);
        if (is_string($saved) && $saved !== '') {
            return $saved;
        }

        $productId = (int)$source->getProductId();
        $storeId = (int)$source->getStoreId();
        return $this->labels[$productId . '-' . $storeId] ??= $this->loadLabel($productId, $storeId);
    }

    private function loadLabel(int $productId, int $storeId): string
    {
        $label = $this->productResource->getAttributeRawValue($productId, Config::ATTRIBUTE_BASE_LABEL, $storeId);
        return is_string($label) && trim($label) !== '' ? trim($label) : $this->config->getBaseLabel($storeId);
    }
}
