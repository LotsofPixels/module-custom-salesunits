<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Stock;

use Tinx\SalesUnits\Model\Stock\Context;

/**
 * Runs an inventory calculation with all item quantities in base units.
 */
class BaseQtyScope
{
    public function __construct(private readonly Context $context)
    {
    }

    public function aroundExecute($subject, callable $proceed, ...$args)
    {
        return $this->context->inBaseQty(static fn () => $proceed(...$args));
    }
}
