<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model\Stock;

use Magento\Sales\Api\Data\CreditmemoInterface;

/**
 * Shared state for the stock plugins: Magento passes quantities through several classes without the item they
 * belong to, so the outer call records what the inner one needs. Every scope is closed in a finally block.
 */
class Context
{
    private int $baseQtyDepth = 0;
    private float $checkedMultiplier = 1.0;

    /** @var array<string, float>|null extra base qty per SKU for the order that is being placed */
    private ?array $placementExtra = null;

    private ?CreditmemoInterface $creditmemo = null;

    /**
     * Within the callback, order and document item quantities are returned in base units.
     */
    public function inBaseQty(callable $callback): mixed
    {
        $this->baseQtyDepth++;
        try {
            return $callback();
        } finally {
            $this->baseQtyDepth--;
        }
    }

    public function isBaseQty(): bool
    {
        return $this->baseQtyDepth > 0;
    }

    public function withCheckedMultiplier(float $multiplier, callable $callback): mixed
    {
        $previous = $this->checkedMultiplier;
        $this->checkedMultiplier = $multiplier;
        try {
            return $callback();
        } finally {
            $this->checkedMultiplier = $previous;
        }
    }

    public function getCheckedMultiplier(): float
    {
        return $this->checkedMultiplier;
    }

    public function withPlacementExtra(array $extra, callable $callback): mixed
    {
        $previous = $this->placementExtra;
        $this->placementExtra = $extra;
        try {
            return $callback();
        } finally {
            $this->placementExtra = $previous;
        }
    }

    public function getPlacementExtra(): array
    {
        return $this->placementExtra ?? [];
    }

    public function clearPlacementExtra(): void
    {
        $this->placementExtra = [];
    }

    public function withCreditmemo(CreditmemoInterface $creditmemo, callable $callback): mixed
    {
        $previous = $this->creditmemo;
        $this->creditmemo = $creditmemo;
        try {
            return $callback();
        } finally {
            $this->creditmemo = $previous;
        }
    }

    public function getCreditmemo(): ?CreditmemoInterface
    {
        return $this->creditmemo;
    }
}
