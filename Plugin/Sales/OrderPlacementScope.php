<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Sales;

use Tinx\SalesUnits\Model\Stock\Context;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\InventoryCatalogApi\Model\GetSkusByProductIdsInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderManagementInterface;

/**
 * Inventory reserves the ordered qty, i.e. 1 for a box of 10. This records the 9 that are missing per SKU.
 */
class OrderPlacementScope
{
    public function __construct(
        private readonly Context $context,
        private readonly UnitResolver $unitResolver,
        private readonly GetSkusByProductIdsInterface $getSkusByProductIds
    ) {
    }

    public function aroundPlace(
        OrderManagementInterface $subject,
        callable $proceed,
        OrderInterface $order
    ): OrderInterface {
        return $this->context->withPlacementExtra(
            $this->getExtraQtyBySku($order),
            static fn () => $proceed($order)
        );
    }

    private function getExtraQtyBySku(OrderInterface $order): array
    {
        $byProductId = [];
        foreach ($order->getItems() as $item) {
            $multiplier = $this->unitResolver->getOrderItemMultiplier($item);
            if ($multiplier !== 1.0) {
                $productId = (int)$item->getProductId();
                $byProductId[$productId] = ($byProductId[$productId] ?? 0.0)
                    + (float)$item->getQtyOrdered() * ($multiplier - 1);
            }
        }
        if (!$byProductId) {
            return [];
        }
        $bySku = [];
        foreach ($this->getSkusByProductIds->execute(array_keys($byProductId)) as $productId => $sku) {
            $bySku[$sku] = round($byProductId[$productId], 4);
        }
        return $bySku;
    }
}
