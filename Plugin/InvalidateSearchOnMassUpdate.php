<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Plugin;

use Magento\Catalog\Model\Product\Action;
use Qoliber\AgentReadiness\Observer\InvalidateSearchIndex;

/**
 * Update attributes, the product grid's Change status action and website assignment write through
 * Product\Action, which fires no product save event. Without this a product disabled or hidden that
 * way stays in Search for Agents, linking to a page that no longer exists, until the index expires.
 */
class InvalidateSearchOnMassUpdate
{
    public function __construct(private readonly InvalidateSearchIndex $invalidate)
    {
    }

    public function afterUpdateAttributes(Action $subject, mixed $result): mixed
    {
        $this->invalidate->invalidate();
        return $result;
    }

    public function afterUpdateWebsites(Action $subject, mixed $result): mixed
    {
        $this->invalidate->invalidate();
        return $result;
    }
}
