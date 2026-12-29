<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Catalog;

use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;

/**
 * Keeps the chosen unit selected when a customer edits an item from the cart or wishlist.
 */
class PreselectUnit
{
    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterProcessBuyRequest(Product $subject, DataObject $result, DataObject $buyRequest): DataObject
    {
        return $result->setData(UnitResolver::KEY, $buyRequest->getData(UnitResolver::KEY));
    }
}
