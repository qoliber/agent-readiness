<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Robots\Model\Robots;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Model\Config;
use Qoliber\AgentReadiness\Plugin\RobotsPolicy;

class ConfigTest extends TestCase
{
    public function testSearchAndWebMcpRequireOptIn(): void
    {
        $config = $this->config(false, true, true);
        self::assertFalse($config->isEnabled());
        self::assertFalse($config->isSearchEnabled());
        self::assertFalse($config->isWebMcpEnabled());
        self::assertNull($config->getContentSignal());

        $config = $this->config(true, false, true);
        self::assertTrue($config->isEnabled());
        self::assertFalse($config->isSearchEnabled());
        self::assertFalse($config->isWebMcpEnabled());

        self::assertTrue($this->config(true, true, true)->isWebMcpEnabled());
    }

    public function testExistingCrawlerPolicyTakesPrecedence(): void
    {
        $original = "User-agent: *\nDisallow: /checkout/\nContent-Signal: search=no # existing policy";
        $config = $this->config(robots: $original, signal: 'search=yes');
        $plugin = new RobotsPolicy($config);

        self::assertSame('search=no', $config->getContentSignal());
        self::assertSame($original, $plugin->afterGetData($this->createStub(Robots::class), $original));
    }

    public function testOptInDirectivePreservesCrawlerGroups(): void
    {
        $original = "User-agent: *\nDisallow: /checkout/\n\nUser-agent: GPTBot\nDisallow: /";
        $config = $this->config(robots: $original, signal: ' AI-TRAIN = no, Search=YES ');
        $plugin = new RobotsPolicy($config);

        self::assertSame(
            "User-agent: *\nContent-Signal: ai-train=no, search=yes\nDisallow: /checkout/\n\nUser-agent: GPTBot\nDisallow: /",
            $plugin->afterGetData($this->createStub(Robots::class), $original)
        );
    }

    public function testInvalidAndConflictingSignalsAreDiscarded(): void
    {
        foreach (['', 'search=maybe', 'search=yes,search=no', "search=yes\r\nInjected: value"] as $signal) {
            self::assertNull(Config::normalizeContentSignal($signal));
        }
    }

    private function config(
        bool $enabled = true,
        bool $search = true,
        bool $webMcp = false,
        string $robots = '',
        string $signal = ''
    ): Config {
        $scope = $this->createStub(ScopeConfigInterface::class);
        $scope->method('isSetFlag')->willReturnMap([
            ['agent_readiness/general/enabled', ScopeInterface::SCOPE_STORE, null, $enabled],
            ['agent_readiness/search/enabled', ScopeInterface::SCOPE_STORE, null, $search],
            ['agent_readiness/search/webmcp', ScopeInterface::SCOPE_STORE, null, $webMcp],
        ]);
        $scope->method('getValue')->willReturnMap([
            ['design/search_engine_robots/custom_instructions', ScopeInterface::SCOPE_WEBSITE, null, $robots],
            ['agent_readiness/robots/content_signal', ScopeInterface::SCOPE_WEBSITE, null, $signal],
        ]);
        return new Config($scope);
    }
}
