<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Discovery;

use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Api\Data\DiscoveryResource;
use Qoliber\AgentReadiness\Api\DiscoveryProviderInterface;
use Qoliber\AgentReadiness\Model\Config;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;
use Qoliber\AgentReadiness\Model\Discovery\OAuthMetadata;

final class DiscoveryTest extends TestCase
{
    private const BASE = 'https://store.example.test/shop/fr';

    public function testDiscoveryPublishesStoreScopedSearchAndOptInProvider(): void
    {
        $provider = $this->createMock(DiscoveryProviderInterface::class);
        $provider->expects(self::exactly(3))
            ->method('getResources')
            ->with(3, self::BASE)
            ->willReturn([
                new DiscoveryResource(
                    id: 'catalog:lookup',
                    name: 'Catalog lookup',
                    description: 'Look up catalog products.',
                    endpoint: self::BASE . '/catalog-api',
                    artifactUrl: self::BASE . '/catalog-profile.json',
                    version: '1'
                ),
            ]);
        $discovery = $this->discovery(true, true, [$provider]);

        [$type, $body] = $discovery->getDocument(Discovery::API_CATALOG);
        self::assertStringStartsWith('application/linkset+json;', $type);
        $catalog = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            self::BASE . Discovery::SEARCH,
            self::BASE . '/catalog-api',
        ], array_column($catalog['linkset'], 'anchor'));
        self::assertSame(
            self::BASE . Discovery::OPENAPI,
            $catalog['linkset'][0]['service-desc'][0]['href']
        );

        [, $manifestBody] = $discovery->getDocument(Discovery::ARD);
        [, $legacyBody] = $discovery->getDocument(Discovery::LEGACY_ARD);
        self::assertSame($manifestBody, $legacyBody);
        $manifest = json_decode($manifestBody, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('Example Store', $manifest['host']['name']);
        self::assertSame('urn:air:store.example.test:catalog:lookup', $manifest['entries'][1]['identifier']);

        [, $openApiBody] = $discovery->getDocument(Discovery::OPENAPI);
        $openApi = json_decode($openApiBody, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([['url' => self::BASE]], $openApi['servers']);
        self::assertSame('Example Store public search', $openApi['info']['title']);
        self::assertArrayHasKey(503, $openApi['paths'][Discovery::SEARCH]['get']['responses']);
    }

    public function testSkillDigestMatchesServedPayload(): void
    {
        $discovery = $this->discovery(true, true);
        [, $indexBody] = $discovery->getDocument(Discovery::SKILLS);
        [, $skill] = $discovery->getDocument(Discovery::SKILL);
        $index = json_decode($indexBody, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('storefront-product-research', $index['skills'][0]['name']);
        self::assertSame(self::BASE . Discovery::SKILL, $index['skills'][0]['url']);
        self::assertSame('sha256:' . hash('sha256', $skill), $index['skills'][0]['digest']);
    }

    public function testDisabledSearchDoesNotAdvertiseSearchContractOrSkill(): void
    {
        $discovery = $this->discovery(true, false);

        foreach ([Discovery::SEARCH, Discovery::OPENAPI, Discovery::SKILLS, Discovery::SKILL] as $path) {
            self::assertFalse($discovery->isAvailable($path));
        }
        self::assertFalse($discovery->isAvailable(Discovery::API_CATALOG));
        self::assertFalse($discovery->isAvailable(Discovery::ARD));
        self::assertTrue($discovery->isAvailable(Discovery::GUIDE));
        self::assertFalse($discovery->isAvailable('/.well-known/unowned'));
        [, $body] = $discovery->getDocument(Discovery::GUIDE);
        self::assertStringNotContainsString(Discovery::SEARCH, $body);
        self::assertStringNotContainsString(Discovery::API_CATALOG, $body);
        self::assertSame(
            ['<' . self::BASE . Discovery::GUIDE . '>; rel="service-doc"; type="text/plain"'],
            $discovery->getHomepageLinks()
        );
    }

    public function testEnabledProviderPublishesCatalogWithoutSearch(): void
    {
        $provider = $this->createStub(DiscoveryProviderInterface::class);
        $provider->method('getResources')->willReturn([
            new DiscoveryResource(
                id: 'catalog:lookup',
                name: 'Catalog lookup',
                description: 'Look up catalog products.',
                endpoint: self::BASE . '/catalog-api',
                artifactUrl: self::BASE . '/catalog-profile.json'
            ),
        ]);
        $discovery = $this->discovery(true, false, [$provider]);

        self::assertTrue($discovery->isAvailable(Discovery::API_CATALOG));
        self::assertTrue($discovery->isAvailable(Discovery::ARD));
        self::assertFalse($discovery->isAvailable(Discovery::SEARCH));
        [, $body] = $discovery->getDocument(Discovery::API_CATALOG);
        $catalog = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([self::BASE . '/catalog-api'], array_column($catalog['linkset'], 'anchor'));
    }

    public function testMasterSwitchPreventsClaimingDiscoveryPath(): void
    {
        $discovery = $this->discovery(false, false);

        self::assertFalse($discovery->isAvailable(Discovery::API_CATALOG));
        self::assertFalse($discovery->isAvailable(Discovery::SEARCH));
    }

    public function testOAuthDocumentUsesThePublicJsonDiscoveryRoute(): void
    {
        $path = '/.well-known/oauth-protected-resource';
        $document = [
            'resource' => 'https://store.example.test',
            'authorization_servers' => ['https://login.example.test'],
        ];
        $oauth = $this->createStub(OAuthMetadata::class);
        $oauth->method('getDocument')->willReturnMap([[$path, $document]]);

        $enabled = $this->discovery(true, false, oauthMetadata: $oauth);
        self::assertTrue($enabled->isAvailable($path));
        [$type, $contents] = $enabled->getDocument($path);
        self::assertSame('application/json', $type);
        self::assertSame($document, json_decode($contents, true, flags: JSON_THROW_ON_ERROR));
        self::assertFalse($this->discovery(false, false, oauthMetadata: $oauth)->isAvailable($path));
        self::assertFalse($this->discovery(true, true)->isAvailable($path));
    }

    /** @param list<DiscoveryProviderInterface> $providers */
    private function discovery(
        bool $enabled,
        bool $searchEnabled,
        array $providers = [],
        ?OAuthMetadata $oauthMetadata = null
    ): Discovery {
        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')
            ->with(UrlInterface::URL_TYPE_LINK, true)
            ->willReturn(self::BASE . '/');
        $store->method('getFrontendName')->willReturn('Example Store');
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $registrar = $this->createStub(ComponentRegistrarInterface::class);
        $registrar->method('getPath')->willReturn(dirname(__DIR__, 3));
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);
        $config->method('isSearchEnabled')->willReturn($searchEnabled);

        return new Discovery($storeManager, $registrar, new Json(), $config, $providers, $oauthMetadata);
    }
}
