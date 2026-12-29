<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Plugin\Sales;

use Tinx\SalesUnits\Model\Stock\Context;
use Magento\Sales\Api\CreditmemoRepositoryInterface;
use Magento\Sales\Api\Data\CreditmemoInterface;

/**
 * Makes the credit memo available to ConvertRefundItems, which core calls without it.
 */
class CreditmemoSaveScope
{
    public function __construct(private readonly Context $context)
    {
    }

    public function aroundSave(
        CreditmemoRepositoryInterface $subject,
        callable $proceed,
        CreditmemoInterface $entity
    ) {
        return $this->context->withCreditmemo($entity, static fn () => $proceed($entity));
    }
}
