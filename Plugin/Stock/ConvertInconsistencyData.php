<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Stock;

use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\InventoryReservationCli\Model\ResourceModel\GetOrderItemsDataForOrdersInNotFinalState;

/**
 * Without this, inventory:reservation:list-inconsistencies would report every order with a sales unit, and
 * create-compensations would then "correct" reservations that are right.
 */
class ConvertInconsistencyData
{
    private const QTY_FIELDS = ['qty_ordered', 'qty_canceled', 'qty_invoiced', 'qty_refunded', 'qty_shipped'];

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly UnitResolver $unitResolver,
        private readonly Json $json
    ) {
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterExecute(GetOrderItemsDataForOrdersInNotFinalState $subject, array $result): array
    {
        $orderIds = array_unique(array_column($result, 'entity_id'));
        $multipliers = $orderIds ? $this->getMultipliers($orderIds) : [];
        foreach ($multipliers ? $result : [] as $index => $row) {
            $key = $this->getKey($row['entity_id'], $row['sku'], $row);
            if (empty($multipliers[$key])) {
                continue;
            }
            $multiplier = array_shift($multipliers[$key]);
            foreach (self::QTY_FIELDS as $field) {
                $result[$index][$field] = round((float)$row[$field] * $multiplier, 4);
            }
        }
        return $result;
    }

    /**
     * The core result has no item id. Order, SKU and all quantities identify a row well enough: rows that are
     * equal in all of these are interchangeable, because the command only uses the sum per order and SKU.
     */
    private function getMultipliers(array $orderIds): array
    {
        $connection = $this->resourceConnection->getConnection('sales');
        $table = $this->resourceConnection->getTableName('sales_order_item', 'sales');
        $columns = array_merge(['item_id', 'order_id', 'parent_item_id', 'sku'], self::QTY_FIELDS);

        $items = $connection->fetchAssoc(
            $connection->select()
                ->from($table, array_merge($columns, ['product_options']))
                ->where('order_id IN (?)', $orderIds)
                ->where('product_options LIKE ?', '%"' . UnitResolver::KEY . '":{%')
        );
        if (!$items) {
            return [];
        }
        $children = $connection->fetchAll(
            $connection->select()->from($table, $columns)->where('parent_item_id IN (?)', array_keys($items))
        );

        $multipliers = [];
        foreach ($items as $item) {
            $key = $this->getKey($item['order_id'], $item['sku'], $item);
            $multipliers[$key][] = $this->getMultiplier($item);
        }
        foreach ($children as $child) {
            // Core reports the child of a configurable product with the quantities of its parent.
            $parent = $items[$child['parent_item_id']];
            $key = $this->getKey($child['order_id'], $child['sku'], $parent);
            $multipliers[$key][] = $this->getMultiplier($parent);
        }
        return $multipliers;
    }

    private function getMultiplier(array $item): float
    {
        $options = $this->json->unserialize($item['product_options']);
        return $this->unitResolver->multiplier($options[UnitResolver::KEY] ?? null);
    }

    private function getKey(int|string $orderId, string $sku, array $quantities): string
    {
        $key = $orderId . '|' . $sku;
        foreach (self::QTY_FIELDS as $field) {
            $key .= sprintf('|%.4F', (float)$quantities[$field]);
        }
        return $key;
    }
}
