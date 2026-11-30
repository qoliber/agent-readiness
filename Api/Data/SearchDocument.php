<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api\Data;

final class SearchDocument
{
    public const PRODUCT = 'product';
    public const CATEGORY = 'category';
    public const PAGE = 'page';

    public function __construct(
        public readonly string $path,
        public readonly string $title,
        public readonly string $summary,
        public readonly string $kind,
        public readonly int $entityId
    ) {
    }
}
