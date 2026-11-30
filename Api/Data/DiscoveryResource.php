<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api\Data;

final class DiscoveryResource
{
    /**
     * @param string $id Stable identifier within the publishing domain.
     * @param non-empty-string $endpoint Public service URL.
     * @param non-empty-string $artifactUrl Public description or protocol profile URL.
     * @param list<string> $representativeQueries Example requests the service can answer.
     * @param list<string> $capabilities Short identifiers for advertised capabilities.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
        public readonly string $endpoint,
        public readonly string $artifactUrl,
        public readonly string $artifactMediaType = 'application/json',
        public readonly ?string $documentationUrl = null,
        public readonly array $representativeQueries = [],
        public readonly array $capabilities = [],
        public readonly ?string $version = null
    ) {
    }
}
