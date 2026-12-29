<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Quote;

use Tinx\SalesUnits\Model\BaseUnitResolver;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Quote\Model\Quote\Item\ToOrderItem;
use Magento\Sales\Api\Data\OrderItemInterface;

class CopyUnitToOrderItem
{
    public function __construct(
        private readonly UnitResolver $unitResolver,
        private readonly Json $json,
        private readonly BaseUnitResolver $baseUnitResolver
    ) {
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterConvert(
        ToOrderItem $subject,
        OrderItemInterface $orderItem,
        AbstractItem $item
    ): OrderItemInterface {
        $multiplier = $this->unitResolver->getQuoteItemMultiplier($item->getParentItem() ?: $item);
        if ($multiplier !== 1.0 && $orderItem->getQtyBackordered()) {
            // The stock check reports backorders in base units, while order quantities are in sales units.
            $orderItem->setQtyBackordered((float)$orderItem->getQtyBackordered() / $multiplier);
        }

        $options = $orderItem->getProductOptions() ?: [];
        if (!$item->getParentItem()) {
            $options[BaseUnitResolver::KEY] = $this->baseUnitResolver->getProductLabel($item->getProduct());
            $orderItem->setProductOptions($options);
        }

        $unit = $this->unitResolver->getQuoteItemUnit($item);
        if ($unit === null) {
            return $orderItem;
        }

        $options[UnitResolver::KEY] = $unit;
        $visible = $item->getProduct()->getCustomOption('additional_options')?->getValue();
        if ($visible) {
            // Orders created in the admin already contain these, hence array_unique.
            $options['additional_options'] = array_values(array_unique(
                array_merge($options['additional_options'] ?? [], (array)$this->json->unserialize($visible)),
                SORT_REGULAR
            ));
        }
        $orderItem->setProductOptions($options);

        // Core copies the plain product price here; the item price is already per unit.
        if ((float)$item->getProduct()->getPrice() > 0) {
            $orderItem->setOriginalPrice((float)$orderItem->getOriginalPrice() * $multiplier);
            $orderItem->setBaseOriginalPrice((float)$orderItem->getBaseOriginalPrice() * $multiplier);
        }
        if ($orderItem->getBaseCost() !== null) {
            $orderItem->setBaseCost((float)$orderItem->getBaseCost() * $multiplier);
        }
        return $orderItem;
    }
}
