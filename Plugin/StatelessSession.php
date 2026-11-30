<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Plugin;

use Magento\Framework\App\Request\Http;
use Magento\Framework\Session\SessionStartChecker;
use Qoliber\AgentReadiness\Model\Discovery\Discovery;

class StatelessSession
{
    public function __construct(
        private readonly Http $request,
        private readonly Discovery $discovery
    ) {
    }

    public function afterCheck(SessionStartChecker $subject, bool $result): bool
    {
        return $result && (
            (!$this->request->isGet() && !$this->request->isHead())
            || !$this->discovery->isAvailable($this->request->getPathInfo())
        );
    }
}
