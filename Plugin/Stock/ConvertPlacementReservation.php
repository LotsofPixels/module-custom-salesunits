<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Stock;

use Tinx\SalesUnits\Model\Stock\Context;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\InventorySalesApi\Api\Data\SalesEventInterface;
use Magento\InventorySalesApi\Api\PlaceReservationsForSalesEventInterface;

/**
 * Reserves base units for a new order.
 *
 * The item objects are changed in place on purpose: if placement fails, core reverses these same objects,
 * so the compensation automatically matches the reservation.
 */
class ConvertPlacementReservation
{
    public function __construct(private readonly Context $context)
    {
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeExecute(
        PlaceReservationsForSalesEventInterface $subject,
        array $items,
        SalesChannelInterface $salesChannel,
        SalesEventInterface $salesEvent
    ): void {
        $extra = $this->context->getPlacementExtra();
        if (!$extra || $salesEvent->getType() !== SalesEventInterface::EVENT_ORDER_PLACED) {
            return;
        }
        foreach ($items as $item) {
            $item->setQuantity($item->getQuantity() - ($extra[$item->getSku()] ?? 0.0));
        }
        $this->context->clearPlacementExtra();
    }
}
