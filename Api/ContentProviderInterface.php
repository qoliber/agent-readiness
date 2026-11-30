<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api;

use Qoliber\AgentReadiness\Api\Data\SearchDocument;

interface ContentProviderInterface
{
    /**
     * Provide indexable, guest-visible content for the given storefront.
     *
     * @return iterable<SearchDocument>
     */
    public function getDocuments(int $storeId): iterable;
}
