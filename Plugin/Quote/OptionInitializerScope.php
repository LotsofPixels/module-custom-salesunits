<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Quote;

use Tinx\SalesUnits\Model\Stock\Context;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\CatalogInventory\Model\Quote\Item\QuantityValidator\Initializer\Option as OptionInitializer;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option;

/**
 * Same as StockItemInitializerScope, for the chosen variant of a configurable product.
 */
class OptionInitializerScope
{
    public function __construct(
        private readonly Context $context,
        private readonly UnitResolver $unitResolver
    ) {
    }

    public function aroundInitialize(
        OptionInitializer $subject,
        callable $proceed,
        Option $option,
        Item $quoteItem,
        $qty
    ) {
        return $this->context->withCheckedMultiplier(
            $this->unitResolver->getQuoteItemMultiplier($quoteItem),
            static fn () => $proceed($option, $quoteItem, $qty)
        );
    }
}
