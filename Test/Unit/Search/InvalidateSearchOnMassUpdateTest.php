<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Search;

use Magento\Catalog\Model\Product\Action;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Observer\InvalidateSearchIndex;
use Qoliber\AgentReadiness\Plugin\InvalidateSearchOnMassUpdate;

class InvalidateSearchOnMassUpdateTest extends TestCase
{
    public function testAttributeAndWebsiteMassUpdatesInvalidateTheIndexAndKeepTheirResult(): void
    {
        $invalidate = $this->createMock(InvalidateSearchIndex::class);
        $invalidate->expects(self::exactly(2))->method('invalidate');
        $action = $this->createStub(Action::class);
        $plugin = new InvalidateSearchOnMassUpdate($invalidate);

        self::assertSame($action, $plugin->afterUpdateAttributes($action, $action));
        self::assertNull($plugin->afterUpdateWebsites($action, null));
    }
}
