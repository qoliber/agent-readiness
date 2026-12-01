<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Search;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Api\ContentEligibilityInterface;
use Qoliber\AgentReadiness\Api\ContentProviderInterface;
use Qoliber\AgentReadiness\Api\Data\SearchDocument;
use Qoliber\AgentReadiness\Model\Search\Index;

class IndexTest extends TestCase
{
    public function testUsesStoreScopeAndRejectsExternalUntrustedAndPrivatePaths(): void
    {
        $index = $this->index([
            $this->document('catalog/new-product.html', 'New <b>Café</b>'),
            $this->document('https://example.test/de/policies', 'Public'),
            $this->document('wer-wir-sind-österreich', 'Wer wir sind'),
            $this->document('https://example.test/outside-scope', 'Wrong store'),
            $this->document('https://elsewhere.test/product', 'External site'),
            $this->document('//elsewhere.test/product', 'Protocol relative'),
            $this->document('mailto:sales@example.test', 'Invalid scheme'),
            $this->document('foo/%2e%2e/customer/account', 'Traversal'),
            $this->document('%63ustomer/account', 'Private'),
            $this->document('foo%2Fprivate', 'Encoded slash'),
            $this->document('foo%252Fprivate', 'Double encoded'),
        ])->get();

        self::assertSame([
            'https://example.test/de/catalog/new-product.html',
            'https://example.test/de/policies',
            'https://example.test/de/wer-wir-sind-%C3%B6sterreich',
        ], array_keys($index));
        self::assertSame('New Café', $index['https://example.test/de/catalog/new-product.html']['title']);
        self::assertSame('new cafe', $index['https://example.test/de/catalog/new-product.html']['words'][0]);
    }

    public function testDenialOfStoreSpecificPageCannotExposeAShadowedDefaultPage(): void
    {
        $rule = $this->createStub(ContentEligibilityInterface::class);
        $rule->method('isEligible')
            ->willReturnCallback(static fn (int $id, SearchDocument $page): bool => $id === 4 && $page->entityId > 1);

        $index = $this->index([
            $this->document('page', 'Restricted scoped page', 1),
            $this->document('page', 'Default page', 2),
            $this->document('other', 'Other page', 3),
        ], [$rule])->get();

        self::assertSame(['https://example.test/de/other'], array_keys($index));
    }

    public function testRespectsConfiguredIndexLimit(): void
    {
        self::assertNull($this->index([
            $this->document('one', 'One'),
            $this->document('two', 'Two'),
        ], [], 1)->get());
    }

    private function index(array $documents, array $rules = [], int $limit = 10000): Index
    {
        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn(4);
        $store->method('getBaseUrl')->willReturn('https://example.test/de/');

        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('load')->willReturn(false);
        $cache->expects(self::once())->method('save')->with(
            // isString() exists only from PHPUnit 11.5; Mage-OS 1.x and 2.x ship an older PHPUnit.
            self::callback('is_string'),
            self::stringStartsWith('QOLIBER_AGENT_READINESS_INDEX_V1_4_'),
            [Index::CACHE_TAG],
            300
        );

        $provider = $this->createMock(ContentProviderInterface::class);
        $provider->expects(self::once())->method('getDocuments')->with(4)->willReturn($documents);

        return new Index($stores, $cache, new Json(), [$provider], $rules, $limit);
    }

    private function document(string $path, string $title, int $id = 1): SearchDocument
    {
        return new SearchDocument($path, $title, '', SearchDocument::PAGE, $id);
    }
}
