<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Sales;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order\Item;
use Tinx\SalesUnits\Model\BaseUnitResolver;
use Tinx\SalesUnits\Model\UnitResolver;

/**
 * Adds the units of measure to the items of GET /V1/orders and GET /V1/orders/:id.
 */
class AddUnitsToOrderApi
{
    public function __construct(
        private readonly BaseUnitResolver $baseUnitResolver,
        private readonly UnitResolver $unitResolver
    ) {
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $order): OrderInterface
    {
        foreach ($order->getItems() ?: [] as $item) {
            if ($item instanceof Item) {
                $this->addUnits($item);
            }
        }
        return $order;
    }

    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        foreach ($result->getItems() as $order) {
            $this->afterGet($subject, $order);
        }
        return $result;
    }

    private function addUnits(Item $item): void
    {
        $baseLabel = $this->baseUnitResolver->getOrderItemLabel($item);
        $unit = ($item->getParentItem() ?: $item)->getProductOptionByCode(UnitResolver::KEY);
        $multiplier = $this->unitResolver->getOrderItemMultiplier($item);

        $attributes = $item->getExtensionAttributes();
        $attributes->setBaseUnitOfMeasure($baseLabel);
        $attributes->setBaseQtyOrdered(round((float)$item->getQtyOrdered() * $multiplier, 4));
        $attributes->setSalesUnitOfMeasure(is_array($unit) ? (string)$unit['label'] : $baseLabel);
        $attributes->setSalesUnitMultiplier($multiplier);
        $item->setExtensionAttributes($attributes);
    }
}
