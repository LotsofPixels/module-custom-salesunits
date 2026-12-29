<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Stock;

use Tinx\SalesUnits\Model\Stock\Context;
use Magento\InventorySales\Model\CheckItemsQuantity;

/**
 * Final stock check when an order is placed.
 */
class ConvertPlacementCheck
{
    public function __construct(private readonly Context $context)
    {
    }

    public function beforeExecute(CheckItemsQuantity $subject, array $items, int $stockId): array
    {
        foreach ($this->context->getPlacementExtra() as $sku => $extra) {
            if (isset($items[$sku])) {
                $items[$sku] += $extra;
            }
        }
        return [$items, $stockId];
    }
}
