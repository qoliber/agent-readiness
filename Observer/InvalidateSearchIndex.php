<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Observer;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Qoliber\AgentReadiness\Model\Search\Index;

class InvalidateSearchIndex implements ObserverInterface
{
    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function execute(Observer $observer): void
    {
        $this->invalidate();
    }

    public function invalidate(): void
    {
        // A build already in progress keeps its old key and cannot repopulate the new generation.
        $this->cache->save(bin2hex(random_bytes(16)), Index::GENERATION_KEY);
        $this->cache->clean([Index::CACHE_TAG]);
    }
}
