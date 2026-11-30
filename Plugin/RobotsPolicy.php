<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Plugin;

use Magento\Robots\Model\Robots;
use Qoliber\AgentReadiness\Model\Config;

class RobotsPolicy
{
    public function __construct(private readonly Config $config)
    {
    }

    public function afterGetData(Robots $subject, ?string $rules): ?string
    {
        $signal = $this->config->getContentSignal();
        if ($signal === null || preg_match('/^\h*Content-Signal\h*:/im', (string) $rules)) {
            return $rules;
        }

        $directive = 'Content-Signal: ' . $signal;
        $updated = preg_replace_callback(
            '/^(\h*User-agent\h*:\h*\*\h*(?:#[^\r\n]*)?)(\r?\n|$)/im',
            static fn (array $match): string => $match[1] . "\n" . $directive . "\n",
            (string) $rules,
            1,
            $count
        );
        if ($count !== 0 && $updated !== null) {
            return $updated;
        }

        return trim((string) $rules . "\n\nUser-agent: *\n" . $directive);
    }
}
