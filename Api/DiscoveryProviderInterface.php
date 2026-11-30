<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api;

use Qoliber\AgentReadiness\Api\Data\DiscoveryResource;

interface DiscoveryProviderInterface
{
    /**
     * Report public services available to anonymous clients in this store view.
     *
     * @param string $baseUrl Configured store link URL without a trailing slash.
     * @return list<DiscoveryResource>
     */
    public function getResources(int $storeId, string $baseUrl): array;
}
