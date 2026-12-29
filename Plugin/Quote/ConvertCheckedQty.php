<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Quote;

use Tinx\SalesUnits\Model\Stock\Context;
use Magento\CatalogInventory\Model\Quote\Item\QuantityValidator\QuoteItemQtyList;

/**
 * This list adds up the qty per product over all cart lines and is what the stock check uses.
 * Converting each line here makes "2 boxes of 10 + 3 pieces" count as 23.
 */
class ConvertCheckedQty
{
    public function __construct(private readonly Context $context)
    {
    }

    public function beforeGetQty(QuoteItemQtyList $subject, $productId, $quoteItemId, $quoteId, $itemQty): ?array
    {
        $multiplier = $this->context->getCheckedMultiplier();
        if ($multiplier === 1.0) {
            return null;
        }
        return [$productId, $quoteItemId, $quoteId, round((float)$itemQty * $multiplier, 4)];
    }
}
