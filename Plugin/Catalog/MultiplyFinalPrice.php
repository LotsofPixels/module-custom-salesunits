<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Catalog;

use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\Price;

class MultiplyFinalPrice
{
    public function __construct(private readonly UnitResolver $unitResolver)
    {
    }

    /**
     * Tier prices are looked up with the qty in base units: 1 box of 10 gets the "buy 10" price.
     */
    public function aroundGetFinalPrice(Price $subject, callable $proceed, $qty, $product)
    {
        $multiplier = $product instanceof Product ? $this->unitResolver->getProductMultiplier($product) : 1.0;
        if ($multiplier === 1.0) {
            return $proceed($qty, $product);
        }
        $baseQty = $qty === null ? null : round((float)$qty * $multiplier, 4);
        $price = (float)$proceed($baseQty, $product) * $multiplier;
        $product->setFinalPrice($price);
        return $price;
    }
}
