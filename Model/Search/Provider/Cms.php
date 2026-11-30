<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Search\Provider;

use Magento\Cms\Model\ResourceModel\Page\CollectionFactory;
use Magento\Sitemap\Model\ResourceModel\Cms\Page as PageSitemap;
use Qoliber\AgentReadiness\Api\ContentProviderInterface;
use Qoliber\AgentReadiness\Api\Data\SearchDocument;

class Cms implements ContentProviderInterface
{
    private const BATCH_SIZE = 250;

    public function __construct(
        private readonly CollectionFactory $pageCollectionFactory,
        private readonly PageSitemap $pageSitemap
    ) {
    }

    public function getDocuments(int $storeId): iterable
    {
        $pageIds = array_keys($this->pageSitemap->getCollection($storeId));
        // Magento resolves the store-specific version of an identifier before the global version.
        foreach ([false, true] as $withDefaultScope) {
            foreach ($this->getPages($pageIds, $storeId, $withDefaultScope) as $page) {
                yield new SearchDocument(
                    (string) $page->getIdentifier(),
                    (string) $page->getTitle(),
                    (string) $page->getMetaDescription(),
                    SearchDocument::PAGE,
                    (int) $page->getId()
                );
            }
        }
    }

    /** @param int[] $pageIds */
    private function getPages(array $pageIds, int $storeId, bool $withDefaultScope): iterable
    {
        foreach (array_chunk($pageIds, self::BATCH_SIZE) as $ids) {
            $pages = $this->pageCollectionFactory->create()
                ->addFieldToSelect(['page_id', 'identifier', 'title', 'meta_description'])
                ->addFieldToFilter('page_id', ['in' => $ids])
                ->addFieldToFilter('is_active', 1)
                ->addStoreFilter($withDefaultScope ? 0 : $storeId, false);
            yield from $pages;
        }
    }
}
