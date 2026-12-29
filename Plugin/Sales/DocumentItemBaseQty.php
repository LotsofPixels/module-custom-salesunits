<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Sales;

use Tinx\SalesUnits\Model\Stock\Context;
use Tinx\SalesUnits\Model\UnitResolver;

/**
 * Shipment, invoice and credit memo items. Only active inside Context::inBaseQty().
 */
class DocumentItemBaseQty
{
    public function __construct(
        private readonly Context $context,
        private readonly UnitResolver $unitResolver
    ) {
    }

    /**
     * @param \Magento\Sales\Model\Order\Shipment\Item|\Magento\Sales\Model\Order\Invoice\Item|\Magento\Sales\Model\Order\Creditmemo\Item $subject
     */
    public function afterGetQty($subject, $result)
    {
        if ($result === null || !$this->context->isBaseQty()) {
            return $result;
        }
        $orderItem = $subject->getOrderItem();
        $multiplier = $orderItem ? $this->unitResolver->getOrderItemMultiplier($orderItem) : 1.0;
        return $multiplier === 1.0 ? $result : round((float)$result * $multiplier, 4);
    }
}
