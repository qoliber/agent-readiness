<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Model\Search;

class Search
{
    private const MAX_QUERY_LENGTH = 120;
    private const MAX_RESULTS = 12;
    private const STOP_WORDS = ['a', 'an', 'and', 'for', 'in', 'of', 'on', 'the', 'to', 'with'];

    public function __construct(private readonly Index $index)
    {
    }

    /** @return array{int, string} */
    public function search(mixed $query): array
    {
        if ($query === null || $query === '') {
            return $this->instructions();
        }

        if (
            !is_string($query) || !mb_check_encoding($query, 'UTF-8')
            || mb_strlen($query, 'UTF-8') > self::MAX_QUERY_LENGTH
            || preg_match('/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]/u', $query)
        ) {
            return [400, "# Invalid search query\n\nPass one text query of at most 120 characters.\n"];
        }

        $query = trim($query);
        if ($query === '') {
            return $this->instructions();
        }

        $phrase = Text::normalize($query);
        $terms = array_values(array_unique(array_diff(explode(' ', $phrase), ['', ...self::STOP_WORDS])));
        $body = '# Search results for: ' . Text::markdown($query) . "\n\n";
        $documents = $terms === [] ? [] : $this->index->get();
        if ($documents === null) {
            return [503, "# Search temporarily unavailable\n\nThe public catalog exceeds the storefront index limit.\n"];
        }

        $matches = [];
        foreach ($documents as $url => $document) {
            [$title, $path, $summary] = $document['words'];
            $score = 0;
            foreach ($terms as $term) {
                $weight = match (true) {
                    str_contains(" $title ", " $term ") => 5,
                    str_contains(" $path ", " $term ") => 3,
                    str_contains(" $summary ", " $term ") => 1,
                    default => 0,
                };
                if ($weight === 0) {
                    continue 2;
                }
                $score += $weight;
            }

            $matches[$url] = $score
                + (str_contains(" $title ", " $phrase ") ? 10 : 0)
                + ($document['product'] ? 2 : 0);
        }

        if ($matches === []) {
            return [200, $body . "No matching public pages. Try a product name or a shorter query.\n"];
        }

        arsort($matches, SORT_NUMERIC);
        foreach (array_slice(array_keys($matches), 0, self::MAX_RESULTS) as $url) {
            $document = $documents[$url];
            $body .= '- [' . Text::markdown($document['title']) . '](<' . $url . '>)';
            $body .= $document['summary'] === '' ? "\n" : ' — ' . Text::markdown($document['summary']) . "\n";
        }

        return [200, $body];
    }

    private function instructions(): array
    {
        return [200, "# Search results for: public pages\n\nPass keywords in the `q` query parameter.\n"];
    }
}
