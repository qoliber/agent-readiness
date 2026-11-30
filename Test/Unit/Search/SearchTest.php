<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Search;

use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Model\Search\Index;
use Qoliber\AgentReadiness\Model\Search\Search;

class SearchTest extends TestCase
{
    public function testValidatesInputBeforeLoadingAnIndex(): void
    {
        $index = $this->createMock(Index::class);
        $index->expects(self::never())->method('get');
        $search = new Search($index);

        self::assertSame(200, $search->search(null)[0]);
        self::assertSame(200, $search->search('   ')[0]);
        self::assertSame(400, $search->search(["gift"])[0]);
        self::assertSame(400, $search->search("\xFF")[0]);
        self::assertSame(400, $search->search("gift\n#")[0]);
        self::assertSame(400, $search->search(str_repeat('é', 121))[0]);
    }

    public function testAccentInsensitiveSearchRanksExactProductTitleAndEscapesMarkdown(): void
    {
        $index = $this->createStub(Index::class);
        $index->method('get')->willReturn([
            'https://example.test/coffee-recipes' => [
                'title' => 'Recipes',
                'summary' => 'Cook with crème [coffee].',
                'words' => ['recipes', 'coffee recipes', 'cook with creme coffee'],
                'product' => false,
            ],
            'https://example.test/cafe' => [
                'title' => 'Crème Coffee',
                'summary' => 'Coffee [beans].',
                'words' => ['creme coffee', 'cafe', 'coffee beans'],
                'product' => true,
            ],
        ]);

        [$status, $body] = (new Search($index))->search('creme coffee');
        self::assertSame(200, $status);
        self::assertStringContainsString("- [Crème Coffee](<https://example.test/cafe>) — Coffee \\[beans\\].\n", $body);
        self::assertLessThan(strpos($body, '[Recipes]'), strpos($body, '[Crème Coffee]'));
        self::assertStringContainsString('No matching public pages', (new Search($index))->search('coffees')[1]);
    }

    public function testOversizedIndexReturnsAnExplicitTemporaryFailure(): void
    {
        $index = $this->createStub(Index::class);
        $index->method('get')->willReturn(null);

        self::assertSame(503, (new Search($index))->search('product')[0]);
    }
}
