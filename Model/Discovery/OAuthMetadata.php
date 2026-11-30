<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Discovery;

use Magento\Framework\App\Request\Http;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Qoliber\AgentReadiness\Api\Data\OAuthMetadataDocument as Document;
use Qoliber\AgentReadiness\Api\OAuthMetadataProviderInterface;

class OAuthMetadata
{
    /** @param list<OAuthMetadataProviderInterface> $providers */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly array $providers = [],
        private readonly ?Http $request = null
    ) {
    }

    /** @return array<string, mixed>|null */
    public function getDocument(string $path): ?array
    {
        if ($this->providers === [] || !preg_match(
            '~^/\.well-known/oauth-(?:authorization-server|protected-resource)(?:/|$)|/\.well-known/openid-configuration$~D',
            $path
        )) {
            return null;
        }

        $store = $this->storeManager->getStore();
        $origin = $this->getHttpsUrl($store->getBaseUrl(UrlInterface::URL_TYPE_LINK, true));
        if ($origin === null) {
            return null;
        }
        if ($this->request !== null) {
            // Magento strips store codes before routing. OAuth metadata uses the full URL path.
            $requestPath = parse_url((string) $this->request->getRequestUri(), PHP_URL_PATH);
            $requestOrigin = $this->getHttpsUrl('https://' . $this->request->getHttpHost(false));
            if (!is_string($requestPath) || $requestOrigin === null || !$this->isSameOrigin($origin, $requestOrigin)) {
                return null;
            }
            $path = $requestPath;
        }

        foreach ($this->providers as $provider) {
            foreach ($provider->getDocuments((int) $store->getId()) as $document) {
                if ($path === $this->getDocumentPath($document, $origin) && $this->hasRequiredFields($document)) {
                    return $document->metadata;
                }
            }
        }

        return null;
    }

    private function getDocumentPath(Document $document, array $origin): ?string
    {
        $identifierKey = $document->type === Document::PROTECTED_RESOURCE ? 'resource' : 'issuer';
        $identifier = $this->getHttpsUrl($document->metadata[$identifierKey] ?? null);
        if ($identifier === null || !$this->isSameOrigin($origin, $identifier)) {
            return null;
        }

        $identifierPath = rtrim($identifier['path'] ?? '', '/');
        return match ($document->type) {
            Document::AUTHORIZATION_SERVER, Document::PROTECTED_RESOURCE =>
                '/.well-known/' . $document->type . $identifierPath,
            Document::OPENID_PROVIDER => $identifierPath . '/.well-known/' . $document->type,
            default => null,
        };
    }

    private function hasRequiredFields(Document $document): bool
    {
        $metadata = $document->metadata;
        if ($document->type === Document::PROTECTED_RESOURCE) {
            $issuers = $metadata['authorization_servers'] ?? null;
            if (!$this->isStringList($issuers)) {
                return false;
            }
            foreach ($issuers as $issuer) {
                if ($this->getHttpsUrl($issuer) === null) {
                    return false;
                }
            }
            return !isset($metadata['scopes_supported']) || $this->isStringList($metadata['scopes_supported']);
        }

        $grants = $metadata['grant_types_supported'] ?? ['authorization_code', 'implicit'];
        if (!$this->isStringList($grants) || !$this->isStringList($metadata['response_types_supported'] ?? null)) {
            return false;
        }

        $isOpenId = $document->type === Document::OPENID_PROVIDER;
        $requiresAuthorization = $isOpenId || array_intersect(['authorization_code', 'implicit'], $grants) !== [];
        $endpointRequirements = [
            'authorization_endpoint' => $requiresAuthorization,
            'token_endpoint' => array_diff($grants, ['implicit']) !== [],
            'jwks_uri' => $isOpenId,
        ];
        foreach ($endpointRequirements as $name => $required) {
            if (($required || isset($metadata[$name])) && $this->getHttpsUrl($metadata[$name] ?? null, true) === null) {
                return false;
            }
        }

        return !$isOpenId || (
            $this->isStringList($metadata['subject_types_supported'] ?? null)
            && $this->isStringList($metadata['id_token_signing_alg_values_supported'] ?? null)
        );
    }

    private function isStringList(mixed $values): bool
    {
        if (!is_array($values) || !array_is_list($values) || $values === []) {
            return false;
        }
        foreach ($values as $value) {
            if (!is_string($value) || trim($value) === '') {
                return false;
            }
        }
        return true;
    }

    private function getHttpsUrl(mixed $value, bool $allowQuery = false): ?array
    {
        if (!is_string($value) || str_contains($value, '\\') || !filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($value);
        return is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && !empty($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['fragment'])
            && ($allowQuery || !isset($parts['query'])) ? $parts : null;
    }

    private function isSameOrigin(array $first, array $second): bool
    {
        return strcasecmp($first['host'], $second['host']) === 0
            && ($first['port'] ?? 443) === ($second['port'] ?? 443);
    }
}
