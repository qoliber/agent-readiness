<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Test\Unit\Discovery;

use Magento\Framework\App\Request\Http;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Qoliber\AgentReadiness\Api\Data\OAuthMetadataDocument as Document;
use Qoliber\AgentReadiness\Api\OAuthMetadataProviderInterface;
use Qoliber\AgentReadiness\Model\Discovery\OAuthMetadata;

final class OAuthMetadataTest extends TestCase
{
    public function testResourceMetadataUsesResourcePathAndRealIssuer(): void
    {
        $metadata = [
            'resource' => 'https://store.example.test/shop/fr/api/catalog',
            'authorization_servers' => ['https://login.example.test/tenant'],
            'scopes_supported' => ['catalog:read'],
            'bearer_methods_supported' => ['header'],
        ];
        $registry = $this->registry(new Document(Document::PROTECTED_RESOURCE, $metadata));

        self::assertSame($metadata, $registry->getDocument('/.well-known/oauth-protected-resource/shop/fr/api/catalog'));
        self::assertNull($registry->getDocument('/.well-known/oauth-protected-resource'));
        self::assertNull($registry->getDocument('/shop/fr/api/catalog'));
        self::assertNull($registry->getDocument('/.well-known/oauth-authorization-server'));
    }

    public function testLocalIssuerUsesThePathForItsProtocol(): void
    {
        $oauth = [
            'issuer' => 'https://store.example.test/auth',
            'authorization_endpoint' => 'https://store.example.test/auth/authorize',
            'token_endpoint' => 'https://store.example.test/auth/token',
            'grant_types_supported' => ['authorization_code'],
            'response_types_supported' => ['code'],
        ];
        $openid = $oauth + [
            'jwks_uri' => 'https://store.example.test/auth/keys',
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
        ];
        $registry = $this->registry(
            new Document(Document::AUTHORIZATION_SERVER, $oauth),
            new Document(Document::OPENID_PROVIDER, $openid)
        );

        self::assertSame($oauth, $registry->getDocument('/.well-known/oauth-authorization-server/auth'));
        self::assertSame($openid, $registry->getDocument('/auth/.well-known/openid-configuration'));
        self::assertNull($registry->getDocument('/.well-known/openid-configuration/auth'));
    }

    public function testMissingOffOriginOrIncompleteConfigurationIsNotPublished(): void
    {
        self::assertNull($this->registry()->getDocument('/.well-known/oauth-protected-resource'));

        $registry = $this->registry(
            new Document(Document::AUTHORIZATION_SERVER, [
                'issuer' => 'https://login.example.test',
                'authorization_endpoint' => 'https://login.example.test/authorize',
                'token_endpoint' => 'https://login.example.test/token',
                'response_types_supported' => ['code'],
            ]),
            new Document(Document::OPENID_PROVIDER, ['issuer' => 'https://store.example.test']),
            new Document(Document::PROTECTED_RESOURCE, [
                'resource' => 'https://store.example.test',
                'authorization_servers' => ['http://login.example.test'],
            ])
        );

        self::assertNull($registry->getDocument('/.well-known/oauth-authorization-server'));
        self::assertNull($registry->getDocument('/.well-known/openid-configuration'));
        self::assertNull($registry->getDocument('/.well-known/oauth-protected-resource'));
    }

    public function testCanonicalPathIncludesPrefixesRemovedByMagentoRouting(): void
    {
        $metadata = [
            'issuer' => 'https://store.example.test/shop/fr',
            'authorization_endpoint' => 'https://store.example.test/shop/fr/authorize',
            'token_endpoint' => 'https://store.example.test/shop/fr/token',
            'response_types_supported' => ['code'],
            'jwks_uri' => 'https://store.example.test/shop/fr/keys',
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
        ];
        $document = new Document(Document::OPENID_PROVIDER, $metadata);
        $request = $this->createStub(Http::class);
        $request->method('getHttpHost')->willReturnOnConsecutiveCalls('store.example.test', 'other.example.test');
        $request->method('getRequestUri')->willReturn('/shop/fr/.well-known/openid-configuration');
        $registry = $this->registryFor([$document], $request);

        self::assertSame($metadata, $registry->getDocument('/.well-known/openid-configuration'));
        self::assertNull($registry->getDocument('/.well-known/openid-configuration'));
    }

    private function registry(Document ...$documents): OAuthMetadata
    {
        return $this->registryFor($documents);
    }

    /** @param list<Document> $documents */
    private function registryFor(array $documents, ?Http $request = null): OAuthMetadata
    {
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturn('https://store.example.test/shop/fr/');
        $store->method('getId')->willReturn(3);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($store);
        $provider = $this->createStub(OAuthMetadataProviderInterface::class);
        $provider->method('getDocuments')->willReturnMap([[3, $documents]]);

        return new OAuthMetadata($stores, $documents === [] ? [] : [$provider], $request);
    }
}
