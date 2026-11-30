<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;

class Router implements RouterInterface
{
    public function __construct(
        private readonly ActionFactory $actionFactory,
        private readonly Discovery $discovery
    ) {
    }

    public function match(RequestInterface $request): ?ActionInterface
    {
        if (
            !$request instanceof Http
            || (!$request->isGet() && !$request->isHead())
            || !$this->discovery->isAvailable($request->getPathInfo())
        ) {
            return null;
        }

        return $this->actionFactory->create(Read::class);
    }
}
