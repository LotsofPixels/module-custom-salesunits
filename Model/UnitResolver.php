<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model;

use Magento\Catalog\Model\Product;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Sales\Model\Order\Item as OrderItem;

/**
 * Finds the unit that was chosen for a product, quote item or order item.
 *
 * The unit is a snapshot taken when the item was added, so later changes to the product do not alter carts or orders.
 */
class UnitResolver
{
    /** Key of the cart request parameter, the quote item option and the order item product option */
    public const KEY = 'sales_unit';

    public function __construct(private readonly Json $json)
    {
    }

    public function getProductUnit(Product $product): ?array
    {
        return $this->decode($product->getCustomOption(self::KEY)?->getValue());
    }

    public function getProductMultiplier(Product $product): float
    {
        return $this->multiplier($this->getProductUnit($product));
    }

    public function getQuoteItemUnit(AbstractItem $item): ?array
    {
        if ($item instanceof QuoteItem) {
            return $this->decode($item->getOptionByCode(self::KEY)?->getValue());
        }
        return $this->getProductUnit($item->getProduct());
    }

    public function getQuoteItemMultiplier(AbstractItem $item): float
    {
        return $this->multiplier($this->getQuoteItemUnit($item));
    }

    /**
     * The unit is stored on the visible item, so the child of a configurable product takes it from its parent.
     */
    public function getOrderItemMultiplier(OrderItemInterface $item): float
    {
        $source = $item->getParentItem() ?: $item;
        $unit = $source instanceof OrderItem ? $source->getProductOptionByCode(self::KEY) : null;
        return $this->multiplier(is_array($unit) ? $unit : null);
    }

    public function multiplier(?array $unit): float
    {
        $multiplier = (float)($unit['multiplier'] ?? 1);
        return $multiplier > 0 ? $multiplier : 1.0;
    }

    private function decode(mixed $value): ?array
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        try {
            $unit = $this->json->unserialize($value);
        } catch (\InvalidArgumentException) {
            return null;
        }
        return is_array($unit) ? $unit : null;
    }
}
