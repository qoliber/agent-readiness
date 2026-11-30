<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Search;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Qoliber\AgentReadiness\Api\ContentEligibilityInterface;
use Qoliber\AgentReadiness\Api\ContentProviderInterface;
use Qoliber\AgentReadiness\Api\Data\SearchDocument;

class Index
{
    public const CACHE_TAG = 'QOLIBER_AGENT_READINESS_SEARCH';
    public const GENERATION_KEY = 'QOLIBER_AGENT_READINESS_SEARCH_GENERATION';

    private const CACHE_LIFETIME = 300;
    private const PRIVATE_ROUTES = [
        'admin', 'catalogsearch', 'checkout', 'customer', 'downloadable', 'graphql',
        'index.php', 'pub', 'rest', 'sales', 'wishlist',
    ];

    /**
     * @param ContentProviderInterface[] $providers
     * @param ContentEligibilityInterface[] $eligibility
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly array $providers = [],
        private readonly array $eligibility = [],
        private readonly int $documentLimit = 10000
    ) {
        if ($this->documentLimit < 1) {
            throw new \InvalidArgumentException('The search index limit must be positive.');
        }
    }

    /**
     * Returns null when the store needs a larger index implementation.
     *
     * @return array<string, array{
     *     title: string, summary: string, words: array{string, string, string}, product: bool
     * }>|null
     */
    public function get(): ?array
    {
        $store = $this->storeManager->getStore();
        $storeId = (int) $store->getId();
        $base = rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, true), '/');
        $generation = $this->cache->load(self::GENERATION_KEY) ?: 'initial';
        $key = 'QOLIBER_AGENT_READINESS_INDEX_V1_' . $storeId . '_'
            . hash('sha256', $base . '|' . $generation . '|' . $this->documentLimit);
        $cached = $this->cache->load($key);
        if ($cached !== false) {
            return $this->json->unserialize($cached);
        }

        $index = $this->build($storeId, $base);
        $this->cache->save($this->json->serialize($index), $key, [self::CACHE_TAG], self::CACHE_LIFETIME);

        return $index;
    }

    private function build(int $storeId, string $base): ?array
    {
        $origin = parse_url($base);
        if (
            !is_array($origin) || !in_array($origin['scheme'] ?? '', ['http', 'https'], true)
            || empty($origin['host']) || isset($origin['user']) || isset($origin['query']) || isset($origin['fragment'])
            || preg_match('/[\s<>]/', $base)
        ) {
            return [];
        }

        $index = [];
        $seen = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getDocuments($storeId) as $document) {
                $path = $this->getPublicPath($document->path, $base);
                if ($path === null) {
                    continue;
                }

                $url = $base . '/' . $path;
                if (isset($seen[$url])) {
                    continue;
                }
                // A denied store-scoped page must also hide the default page shadowed by its URL.
                $seen[$url] = true;

                $title = Text::plain($document->title, 200);
                if ($title === '' || !$this->isEligible($storeId, $document)) {
                    continue;
                }
                if (count($index) >= $this->documentLimit) {
                    return null;
                }
                $summary = Text::plain($document->summary, 240);
                $index[$url] = [
                    'title' => $title,
                    'summary' => $summary,
                    'words' => [
                        Text::normalize($title),
                        Text::normalize(rawurldecode($path)),
                        Text::normalize($summary),
                    ],
                    'product' => $document->kind === SearchDocument::PRODUCT,
                ];
            }
        }

        ksort($index);

        return $index;
    }

    private function isEligible(int $storeId, SearchDocument $document): bool
    {
        foreach ($this->eligibility as $rule) {
            if (!$rule->isEligible($storeId, $document)) {
                return false;
            }
        }

        return true;
    }

    private function getPublicPath(string $url, string $base): ?string
    {
        if ($url === $base) {
            return '';
        }

        $path = str_starts_with($url, $base . '/') ? substr($url, strlen($base) + 1) : $url;
        if (!mb_check_encoding($path, 'UTF-8')) {
            return null;
        }
        $path = (string) preg_replace_callback(
            '/[^\x00-\x7f]+/u',
            static fn (array $match): string => rawurlencode($match[0]),
            $path
        );
        if (
            strlen($path) > 2048 || str_contains($path, '//')
            || preg_match('#\A[a-z][a-z0-9+.-]*:#i', $path)
            || !preg_match('#\A/?(?:[a-z0-9._~!$&\'()+,;=:@/-]|%[0-9a-f]{2})*\z#i', $path)
            || preg_match('#%2f|%5c|%25#i', $path)
        ) {
            return null;
        }

        $path = ltrim($path, '/');
        $decoded = rawurldecode($path);
        $segments = explode('/', strtolower($decoded));
        if (
            in_array($segments[0], self::PRIVATE_ROUTES, true)
            || array_intersect($segments, ['.', '..'])
            || preg_match('/[\x00-\x1f\x7f]/', $decoded)
            || !mb_check_encoding($decoded, 'UTF-8')
        ) {
            return null;
        }

        return $path;
    }
}
