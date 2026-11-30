<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Discovery;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Qoliber\AgentReadiness\Api\Data\DiscoveryResource;
use Qoliber\AgentReadiness\Api\DiscoveryProviderInterface;
use Qoliber\AgentReadiness\Model\Config;

class Discovery
{
    public const SEARCH = '/.well-known/search';
    public const API_CATALOG = '/.well-known/api-catalog';
    public const ARD = '/.well-known/ard.json';
    public const LEGACY_ARD = '/.well-known/ai-catalog.json';
    public const OPENAPI = '/agent-search.openapi.json';
    public const GUIDE = '/llms.txt';
    public const SKILLS = '/.well-known/agent-skills/index.json';
    public const SKILL = '/.well-known/agent-skills/storefront-product-research/SKILL.md';
    public const INSTRUCTIONS = 'Search public storefront products and pages by keyword.';
    public const API_CATALOG_TYPE = 'application/linkset+json';
    private const API_CATALOG_PROFILE = 'https://www.rfc-editor.org/info/rfc9727';
    private const SKILL_NAME = 'storefront-product-research';
    private const SKILL_DESCRIPTION = 'Find and compare products and public information on this storefront.';

    /** @param list<DiscoveryProviderInterface> $providers */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly ComponentRegistrarInterface $registrar,
        private readonly Json $json,
        private readonly Config $config,
        private readonly array $providers = [],
        private readonly ?OAuthMetadata $oauthMetadata = null
    ) {
    }

    public function isAvailable(string $path): bool
    {
        return match ($path) {
            self::API_CATALOG, self::ARD, self::LEGACY_ARD => $this->config->isEnabled() && $this->hasResources(),
            self::GUIDE => $this->config->isEnabled(),
            self::SEARCH, self::OPENAPI, self::SKILLS, self::SKILL => $this->config->isSearchEnabled(),
            default => $this->config->isEnabled() && $this->oauthMetadata?->getDocument($path) !== null,
        };
    }

    /**
     * Use the active Magento store view's configured link base, including its
     * path and store code when enabled.
     */
    public function getBaseUrl(): string
    {
        return rtrim($this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_LINK, true), '/');
    }

    public function url(string $path): string
    {
        return $this->getBaseUrl() . $path;
    }

    /** @return list<string> */
    public function getHomepageLinks(): array
    {
        $links = ['<' . $this->url(self::GUIDE) . '>; rel="service-doc"; type="text/plain"'];

        if ($this->hasResources()) {
            $links[] = '<' . $this->url(self::API_CATALOG) . '>; rel="api-catalog"; type="' . self::API_CATALOG_TYPE . '"';
            $links[] = '<' . $this->url(self::ARD) . '>; rel="ard"; type="application/json"';
        }

        if ($this->config->isSearchEnabled()) {
            $links[] = '<' . $this->url(self::OPENAPI) . '>; rel="service-desc"; type="application/json"';
        }

        return $links;
    }

    /** @return array{string, string} Media type and body. */
    public function getDocument(string $path): array
    {
        return match ($path) {
            self::API_CATALOG => [
                self::API_CATALOG_TYPE . '; profile="' . self::API_CATALOG_PROFILE . '"',
                $this->json->serialize(['linkset' => $this->getLinkset()]),
            ],
            self::ARD, self::LEGACY_ARD => ['application/json', $this->json->serialize($this->getArdManifest())],
            self::OPENAPI => ['application/json', $this->getOpenApi()],
            self::GUIDE => ['text/plain; charset=UTF-8', $this->getGuide()],
            self::SKILLS => ['application/json', $this->json->serialize($this->getSkills())],
            self::SKILL => ['text/markdown; charset=UTF-8', $this->readFile('SKILL.md')],
            default => [
                'application/json',
                $this->json->serialize($this->oauthMetadata?->getDocument($path)
                    ?? throw new \InvalidArgumentException('Unknown agent discovery document.')),
            ],
        };
    }

    private function hasResources(): bool
    {
        return $this->config->isSearchEnabled() || ($this->providers !== [] && $this->getResources() !== []);
    }

    /** @return list<DiscoveryResource> */
    private function getResources(): array
    {
        $baseUrl = $this->getBaseUrl();
        $resources = [];
        if ($this->config->isSearchEnabled()) {
            $search = new DiscoveryResource(
                id: 'search:storefront',
                name: $this->getStoreName() . ' public search',
                description: self::INSTRUCTIONS,
                endpoint: $baseUrl . self::SEARCH,
                artifactUrl: $baseUrl . self::OPENAPI,
                documentationUrl: $baseUrl . self::GUIDE,
                representativeQueries: [
                    'Find products that match a specific keyword',
                    'Look up a known product by name',
                    'Find public information about the store',
                ],
                capabilities: ['searchPublicSite']
            );
            $resources[$search->id] = $search;
        }

        $storeId = (int) $this->storeManager->getStore()->getId();
        foreach ($this->providers as $provider) {
            foreach ($provider->getResources($storeId, $baseUrl) as $resource) {
                $resources[$resource->id] ??= $resource;
            }
        }

        return array_values($resources);
    }

    private function getLinkset(): array
    {
        $linkset = [];
        foreach ($this->getResources() as $resource) {
            $entry = [
                'anchor' => $resource->endpoint,
                'service-desc' => [['href' => $resource->artifactUrl, 'type' => $resource->artifactMediaType]],
            ];
            if ($resource->documentationUrl !== null) {
                $entry['service-doc'] = [['href' => $resource->documentationUrl]];
            }
            $linkset[] = $entry;
        }

        return $linkset;
    }

    private function getArdManifest(): array
    {
        $publisher = (string) parse_url($this->getBaseUrl(), PHP_URL_HOST);
        $entries = [];
        foreach ($this->getResources() as $resource) {
            $entries[] = array_filter([
                'identifier' => 'urn:air:' . strtolower($publisher) . ':' . $resource->id,
                'displayName' => $resource->name,
                'type' => $resource->artifactMediaType,
                'url' => $resource->artifactUrl,
                'description' => $resource->description,
                'representativeQueries' => $resource->representativeQueries,
                'capabilities' => $resource->capabilities,
                'version' => $resource->version,
            ], static fn ($value): bool => $value !== null && $value !== []);
        }

        return [
            'specVersion' => '0.91',
            'host' => ['name' => $this->getStoreName(), 'url' => $this->url('/')],
            'entries' => $entries,
        ];
    }

    private function getOpenApi(): string
    {
        $document = $this->json->unserialize($this->readFile('search.openapi.json'));
        $document['info']['title'] = $this->getStoreName() . ' public search';
        $document['servers'] = [['url' => $this->getBaseUrl()]];
        return $this->json->serialize($document);
    }

    private function getGuide(): string
    {
        $name = addcslashes($this->getStoreName(), '\\`*_{}[]()#+-!<>|&');
        $guide = '# ' . $name . "\n\n"
            . '> Public products, categories, and information from this storefront.' . "\n\n"
            . '- [Storefront](<' . $this->url('/') . ">)\n";

        if ($this->hasResources()) {
            $guide .= '- [API catalog](<' . $this->url(self::API_CATALOG) . ">)\n";
        }

        if ($this->config->isSearchEnabled()) {
            $guide .= '- [Keyword search](<' . $this->url(self::SEARCH) . ">)\n"
                . '- [Search API description](<' . $this->url(self::OPENAPI) . ">)\n"
                . '- [Agent skills](<' . $this->url(self::SKILLS) . ">)\n";
        }

        return $guide;
    }

    private function getSkills(): array
    {
        return [
            '$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
            'skills' => [[
                'name' => self::SKILL_NAME,
                'type' => 'skill-md',
                'description' => self::SKILL_DESCRIPTION,
                'url' => $this->url(self::SKILL),
                'digest' => 'sha256:' . hash('sha256', $this->readFile('SKILL.md')),
            ]],
        ];
    }

    private function getStoreName(): string
    {
        $name = (string) $this->storeManager->getStore()->getFrontendName();
        return trim((string) preg_replace('/\s+/u', ' ', $name)) ?: 'Storefront';
    }

    private function readFile(string $name): string
    {
        $directory = $this->registrar->getPath(ComponentRegistrar::MODULE, 'Qoliber_AgentReadiness');
        $contents = file_get_contents($directory . '/etc/agent/' . $name);
        if ($contents === false) {
            throw new \RuntimeException('Unable to read agent discovery document ' . $name);
        }

        return $contents;
    }
}
