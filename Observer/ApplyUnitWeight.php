<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Observer;

use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote\Item;

/**
 * Runs right after core copied the product weight to the quote item, so shipping rates use the weight of the unit.
 */
class ApplyUnitWeight implements ObserverInterface
{
    public function __construct(private readonly UnitResolver $unitResolver)
    {
    }

    public function execute(Observer $observer): void
    {
        /** @var Item $item */
        $item = $observer->getEvent()->getData('quote_item');
        $multiplier = $this->unitResolver->getQuoteItemMultiplier($item);
        if ($multiplier !== 1.0 && $item->getWeight() !== null) {
            $item->setWeight((float)$item->getWeight() * $multiplier);
        }
    }
}
