<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Controller;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpHeadActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;
use Qoliber\AgentReadiness\Model\Search\Search;

class Read implements HttpGetActionInterface, HttpHeadActionInterface
{
    public function __construct(
        private readonly Http $request,
        private readonly RawFactory $resultFactory,
        private readonly Discovery $discovery,
        private readonly Search $search
    ) {
    }

    public function execute(): Raw
    {
        $path = $this->request->getPathInfo();
        $result = $this->resultFactory->create()
            ->setHeader('Access-Control-Allow-Origin', '*', true)
            ->setHeader('X-Content-Type-Options', 'nosniff', true)
            ->setHeader('Cache-Control', 'no-store', true);

        if ($path === Discovery::SEARCH) {
            [$status, $contents] = $this->search->search($this->request->getQuery('q'));
            $result->setHttpResponseCode($status)
                ->setHeader('Accept-Query', 'q', true)
                ->setHeader('X-Robots-Tag', 'noindex', true);
            $type = 'text/markdown; charset=UTF-8';

            // Magento removes the body and sets Content-Length for successful HEAD requests.
            if ($status !== 200 && $this->request->isHead()) {
                $result->setHeader('Content-Length', (string) strlen($contents), true);
                $contents = '';
            }
        } else {
            [$type, $contents] = $this->discovery->getDocument($path);
        }

        return $result->setHeader('Content-Type', $type, true)
            ->setContents($contents);
    }
}
