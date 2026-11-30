<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Search;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Model\Search\Index;
use Qoliber\AgentReadiness\Observer\InvalidateSearchIndex;

class InvalidateSearchIndexTest extends TestCase
{
    public function testEveryMutationChangesTheGenerationBeforeCleaningCachedIndexes(): void
    {
        $operations = [];
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::exactly(2))->method('save')->willReturnCallback(
            static function (string $token, string $key) use (&$operations): bool {
                self::assertSame(Index::GENERATION_KEY, $key);
                $operations[] = $token;

                return true;
            }
        );
        $cache->expects(self::exactly(2))->method('clean')->with([Index::CACHE_TAG])->willReturnCallback(
            static function () use (&$operations): bool {
                $operations[] = 'clean';

                return true;
            }
        );

        $observer = new InvalidateSearchIndex($cache);
        $observer->execute(new Observer());
        $observer->execute(new Observer());

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $operations[0]);
        self::assertSame('clean', $operations[1]);
        self::assertNotSame($operations[0], $operations[2]);
        self::assertSame('clean', $operations[3]);
    }
}
