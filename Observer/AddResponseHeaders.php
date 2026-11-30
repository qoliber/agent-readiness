<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Observer;

use Magento\Framework\App\Request\Http as Request;
use Magento\Framework\App\Response\Http as Response;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Qoliber\AgentReadiness\Model\Config;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;

class AddResponseHeaders implements ObserverInterface
{
    public function __construct(
        private readonly Discovery $discovery,
        private readonly Config $config
    ) {
    }

    public function execute(Observer $observer): void
    {
        $request = $observer->getData('request');
        $response = $observer->getData('response');
        if (
            !$request instanceof Request
            || !$response instanceof Response
            || $response->getHttpResponseCode() !== 200
            || !$this->config->isEnabled()
        ) {
            return;
        }

        $path = $request->getOriginalPathInfo() ?: '/';
        if ($path === '/') {
            $response->setHeader('Link', implode(', ', $this->discovery->getHomepageLinks()));
        }

        if ($this->discovery->isAvailable($path)) {
            $signal = $this->config->getContentSignal();
            if ($signal !== null) {
                $response->setHeader('Content-Signal', $signal, true);
            }
        }
    }
}
