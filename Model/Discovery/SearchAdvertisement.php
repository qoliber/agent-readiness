<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Discovery;

final class SearchAdvertisement
{
    public function __construct(private readonly Discovery $discovery)
    {
    }

    /** @return array<string, string> */
    public function getMetadata(): array
    {
        if (!$this->discovery->isAvailable(Discovery::SEARCH)) {
            return [];
        }

        return [
            'instructions' => Discovery::INSTRUCTIONS,
            'endpoint' => $this->discovery->url(Discovery::SEARCH) . '?q={query}',
            'method' => 'GET',
            'documentation' => $this->discovery->url(Discovery::GUIDE),
        ];
    }
}
