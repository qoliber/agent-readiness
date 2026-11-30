<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const ROBOTS_INSTRUCTIONS = 'design/search_engine_robots/custom_instructions';
    private const CONTENT_SIGNAL = 'agent_readiness/robots/content_signal';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag('agent_readiness/general/enabled', ScopeInterface::SCOPE_STORE);
    }

    public function isSearchEnabled(): bool
    {
        return $this->isEnabled()
            && $this->scopeConfig->isSetFlag('agent_readiness/search/enabled', ScopeInterface::SCOPE_STORE);
    }

    public function isWebMcpEnabled(): bool
    {
        return $this->isSearchEnabled()
            && $this->scopeConfig->isSetFlag('agent_readiness/search/webmcp', ScopeInterface::SCOPE_STORE);
    }

    public function getContentSignal(): ?string
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $rules = (string) $this->scopeConfig->getValue(self::ROBOTS_INSTRUCTIONS, ScopeInterface::SCOPE_WEBSITE);
        if (preg_match('/^\h*Content-Signal\h*:\h*([^#\r\n]*)/im', $rules, $match)) {
            return self::normalizeContentSignal($match[1]);
        }

        return self::normalizeContentSignal(
            (string) $this->scopeConfig->getValue(self::CONTENT_SIGNAL, ScopeInterface::SCOPE_WEBSITE)
        );
    }

    public static function normalizeContentSignal(string $value): ?string
    {
        if (strlen($value) > 100 || str_contains($value, "\r") || str_contains($value, "\n")) {
            return null;
        }

        $rules = [];
        foreach (explode(',', $value) as $directive) {
            if (!preg_match('/\A\h*(ai-train|search|ai-input)\h*=\h*(yes|no)\h*\z/i', $directive, $match)) {
                return null;
            }
            $name = strtolower($match[1]);
            if (isset($rules[$name])) {
                return null;
            }
            $rules[$name] = $name . '=' . strtolower($match[2]);
        }

        return implode(', ', $rules);
    }
}
