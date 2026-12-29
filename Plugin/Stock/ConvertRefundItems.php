<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Stock;

use Tinx\SalesUnits\Model\Stock\Context;
use Magento\InventorySales\Model\ReturnProcessor\DeductSourceItemQuantityOnRefund;
use Magento\InventorySalesApi\Model\GetSkuFromOrderItemInterface;
use Magento\InventorySalesApi\Model\ReturnProcessor\Request\ItemsToRefundInterfaceFactory;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Refund without "return to stock". Core has already added up the refunded qty per SKU in sales units,
 * so it is calculated again from the credit memo in base units.
 */
class ConvertRefundItems
{
    public function __construct(
        private readonly Context $context,
        private readonly GetSkuFromOrderItemInterface $getSkuFromOrderItem,
        private readonly ItemsToRefundInterfaceFactory $itemsToRefundFactory
    ) {
    }

    public function aroundExecute(
        DeductSourceItemQuantityOnRefund $subject,
        callable $proceed,
        OrderInterface $order,
        array $itemsToRefund,
        array $itemsToDeductFromSource
    ): void {
        $this->context->inBaseQty(
            function () use ($proceed, $order, $itemsToRefund, $itemsToDeductFromSource): void {
                $proceed(
                    $order,
                    $this->convert($itemsToRefund, $itemsToDeductFromSource),
                    $itemsToDeductFromSource
                );
            }
        );
    }

    private function convert(array $itemsToRefund, array $orderItemIds): array
    {
        $creditmemo = $this->context->getCreditmemo();
        if ($creditmemo === null) {
            return $itemsToRefund;
        }
        $totals = [];
        foreach ($creditmemo->getItems() as $item) {
            if (!in_array($item->getOrderItemId(), $orderItemIds)) {
                continue;
            }
            $orderItem = $item->getOrderItem();
            $sku = $this->getSkuFromOrderItem->execute($orderItem);
            $qty = (float)$item->getQty();
            $totals[$sku]['qty'] = ($totals[$sku]['qty'] ?? 0.0) + $qty;
            $totals[$sku]['processedQty'] = ($totals[$sku]['processedQty'] ?? 0.0)
                + (float)$orderItem->getQtyInvoiced() - (float)$orderItem->getQtyRefunded() + $qty;
        }
        $converted = [];
        foreach ($itemsToRefund as $item) {
            $sku = $item->getSku();
            $converted[] = isset($totals[$sku])
                ? $this->itemsToRefundFactory->create(['sku' => $sku] + $totals[$sku])
                : $item;
        }
        return $converted;
    }
}
