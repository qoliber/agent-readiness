<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use Qoliber\AgentReadiness\Model\Config;

class ContentSignal extends Value
{
    public function beforeSave()
    {
        $value = (string) $this->getValue();
        if (trim($value) !== '') {
            $normalized = Config::normalizeContentSignal($value);
            if ($normalized === null) {
                throw new LocalizedException(__('Enter a yes or no value once per Content Signal directive.'));
            }
            $this->setValue($normalized);
        }

        return parent::beforeSave();
    }
}
