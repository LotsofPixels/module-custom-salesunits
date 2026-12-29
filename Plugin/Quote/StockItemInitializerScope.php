<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Quote;

use Tinx\SalesUnits\Model\Stock\Context;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\CatalogInventory\Api\Data\StockItemInterface;
use Magento\CatalogInventory\Model\Quote\Item\QuantityValidator\Initializer\StockItem;
use Magento\Quote\Model\Quote\Item;

class StockItemInitializerScope
{
    public function __construct(
        private readonly Context $context,
        private readonly UnitResolver $unitResolver
    ) {
    }

    public function aroundInitialize(
        StockItem $subject,
        callable $proceed,
        StockItemInterface $stockItem,
        Item $quoteItem,
        $qty
    ) {
        return $this->context->withCheckedMultiplier(
            $this->unitResolver->getQuoteItemMultiplier($quoteItem),
            static fn () => $proceed($stockItem, $quoteItem, $qty)
        );
    }
}
