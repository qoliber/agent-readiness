<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Discovery;

use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;
use Qoliber\AgentReadiness\Model\Discovery\SearchAdvertisement;

final class SearchAdvertisementTest extends TestCase
{
    public function testMetadataUsesTheStoreScopedSearchAdvertisement(): void
    {
        $advertisement = $this->advertisement('https://store.example/de');

        self::assertSame([
            'instructions' => 'Search public storefront products and pages by keyword.',
            'endpoint' => 'https://store.example/de/.well-known/search?q={query}',
            'method' => 'GET',
            'documentation' => 'https://store.example/de/llms.txt',
        ], $advertisement->getMetadata());
    }

    public function testDisabledSearchOmitsTheAdvertisement(): void
    {
        $advertisement = $this->advertisement('https://store.example', false);

        self::assertSame([], $advertisement->getMetadata());
    }

    private function advertisement(string $base, bool $enabled = true): SearchAdvertisement
    {
        $discovery = $this->createStub(Discovery::class);
        $discovery->method('isAvailable')
            ->willReturnCallback(static fn (string $path): bool => $path === Discovery::SEARCH && $enabled);
        $discovery->method('url')->willReturnCallback(static fn (string $path): string => $base . $path);

        return new SearchAdvertisement($discovery);
    }
}
