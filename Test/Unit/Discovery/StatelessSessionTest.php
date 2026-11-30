<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Discovery;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Session\SessionStartChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;
use Qoliber\AgentReadiness\Plugin\StatelessSession;

final class StatelessSessionTest extends TestCase
{
    #[DataProvider('requests')]
    public function testSessionPolicyIsLimitedToEnabledReadRoutes(
        bool $allowed,
        bool $get,
        bool $head,
        bool $available,
        bool $expected
    ): void {
        $request = $this->createStub(Http::class);
        $request->method('isGet')->willReturn($get);
        $request->method('isHead')->willReturn($head);
        $request->method('getPathInfo')->willReturn(Discovery::SEARCH);
        $discovery = $this->createMock(Discovery::class);
        $discovery->method('isAvailable')->with(Discovery::SEARCH)->willReturn($available);
        $checker = $this->createStub(SessionStartChecker::class);

        self::assertSame($expected, (new StatelessSession($request, $discovery))->afterCheck($checker, $allowed));
    }

    public static function requests(): array
    {
        return [
            'enabled GET' => [true, true, false, true, false],
            'enabled HEAD' => [true, false, true, true, false],
            'unowned request' => [true, true, false, false, true],
            'POST' => [true, false, false, true, true],
            'previously denied' => [false, false, false, false, false],
        ];
    }
}
