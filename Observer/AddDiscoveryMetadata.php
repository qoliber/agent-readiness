<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Observer;

use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\Http as Response;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\Page\Config as PageConfig;
use Qoliber\AgentReadiness\Model\Config;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;
use Qoliber\AgentReadiness\Model\Discovery\SearchAdvertisement;

class AddDiscoveryMetadata implements ObserverInterface
{
    private const PUBLIC_ACTIONS = [
        'cms_index_index', 'cms_page_view', 'catalog_product_view', 'catalog_category_view',
    ];

    /** @param list<string> $additionalPublicActions */
    public function __construct(
        private readonly Http $request,
        private readonly PageConfig $pageConfig,
        private readonly Discovery $discovery,
        private readonly Response $response,
        private readonly Config $config,
        private readonly SearchAdvertisement $searchAdvertisement,
        private readonly array $additionalPublicActions = []
    ) {
    }

    public function execute(Observer $observer): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        $action = implode('_', [
            $this->request->getRouteName() ?: $this->request->getModuleName(),
            $this->request->getControllerName(),
            $this->request->getActionName(),
        ]);
        if (
            !in_array($action, self::PUBLIC_ACTIONS, true)
            && !in_array($action, $this->additionalPublicActions, true)
        ) {
            return;
        }
        if (preg_match('/\b(?:noindex|none)\b/i', (string) $this->pageConfig->getRobots())) {
            return;
        }

        if ($this->discovery->isAvailable(Discovery::ARD)) {
            $this->pageConfig->addRemotePageAsset(
                $this->discovery->url(Discovery::ARD),
                'unknown',
                ['attributes' => ['rel' => 'ard', 'type' => 'application/json']]
            );
        }

        foreach ($this->searchAdvertisement->getMetadata() as $name => $value) {
            $this->pageConfig->setMetadata('agent:' . $name, $value);
        }

        if ($action === 'cms_index_index' && $this->config->isWebMcpEnabled()) {
            $this->pageConfig->addPageAsset(
                'Qoliber_AgentReadiness::js/agent-search.js',
                ['attributes' => ['defer' => 'defer']]
            );
        }

        $signal = $this->config->getContentSignal();
        if ($signal !== null) {
            // Keep the header with the public page when Magento stores it in full-page cache.
            $this->response->setHeader('Content-Signal', $signal, true);
        }
    }
}
