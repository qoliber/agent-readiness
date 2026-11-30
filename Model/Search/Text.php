<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Search;

use Normalizer;

final class Text
{
    public static function plain(string $value, int $limit): string
    {
        $text = html_entity_decode(mb_scrub($value, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // The index can read short descriptions before Magento renders template directives.
        $text = (string) preg_replace('/\{\{(?:block|widget|config|layout|media|store|view|var|trans)\b.*?\}\}/is', ' ', $text);
        $text = strip_tags($text);
        $text = (string) preg_replace('/[\s\p{Cc}\p{Cf}]+/u', ' ', $text);

        return mb_substr(trim($text), 0, $limit, 'UTF-8');
    }

    public static function normalize(string $value): string
    {
        $value = Normalizer::normalize($value, Normalizer::FORM_KD) ?: $value;
        $value = (string) preg_replace('/\p{M}/u', '', $value);

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($value, 'UTF-8')));
    }

    public static function markdown(string $value): string
    {
        return addcslashes($value, '\\\\`*_{}[]()#+-!<>|&');
    }
}
