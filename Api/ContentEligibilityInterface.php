<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api;

use Qoliber\AgentReadiness\Api\Data\SearchDocument;

interface ContentEligibilityInterface
{
    /**
     * Apply visibility rules for anonymous guests, regardless of the current request or session.
     */
    public function isEligible(int $storeId, SearchDocument $document): bool;
}
