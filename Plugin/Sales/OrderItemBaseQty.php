<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Sales;

use Tinx\SalesUnits\Model\Stock\Context;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Sales\Model\Order\Item;

/**
 * Only active inside Context::inBaseQty(), i.e. while inventory calculates stock movements.
 */
class OrderItemBaseQty
{
    public function __construct(
        private readonly Context $context,
        private readonly UnitResolver $unitResolver
    ) {
    }

    public function afterGetQtyOrdered(Item $subject, $result)
    {
        return $this->convert($subject, $result);
    }

    public function afterGetQtyInvoiced(Item $subject, $result)
    {
        return $this->convert($subject, $result);
    }

    public function afterGetQtyShipped(Item $subject, $result)
    {
        return $this->convert($subject, $result);
    }

    public function afterGetQtyCanceled(Item $subject, $result)
    {
        return $this->convert($subject, $result);
    }

    public function afterGetQtyRefunded(Item $subject, $result)
    {
        return $this->convert($subject, $result);
    }

    private function convert(Item $item, $qty)
    {
        if ($qty === null || !$this->context->isBaseQty()) {
            return $qty;
        }
        $multiplier = $this->unitResolver->getOrderItemMultiplier($item);
        return $multiplier === 1.0 ? $qty : round((float)$qty * $multiplier, 4);
    }
}
