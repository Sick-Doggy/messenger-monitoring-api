<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\State;

use App\ApiResource\Dictionary\Dto\DictionaryFilter;

/**
 * Parsuje parametry query (context filters) do DictionaryFilter.
 * Jedyne miejsce znające "brudny" kształt HTTP: pomijanie pustych wartości, clampy paginacji.
 */
final class DictionaryFilterFactory
{
    public const DEFAULT_ITEMS_PER_PAGE = 25;
    public const MAX_ITEMS_PER_PAGE = 100;

    /**
     * @param array<string, mixed> $context
     */
    public function fromContext(array $context): DictionaryFilter
    {
        $filters = $context['filters'] ?? [];

        return $this->fromFilters(is_array($filters) ? $filters : []);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function fromFilters(array $filters): DictionaryFilter
    {
        return new DictionaryFilter(
            application: $this->cleanString($filters['application'] ?? null),
            search: $this->cleanString($filters['search'] ?? null),
            page: $this->positiveInt($filters['page'] ?? null, 1),
            itemsPerPage: $this->clampedItemsPerPage($filters['itemsPerPage'] ?? null),
        );
    }

    private function cleanString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return '' === $value ? null : $value;
    }

    private function positiveInt(mixed $value, int $fallback): int
    {
        return is_numeric($value)
            ? max(1, (int) $value)
            : $fallback;
    }

    private function clampedItemsPerPage(mixed $value): int
    {
        $itemsPerPage = is_numeric($value)
            ? (int) $value
            : self::DEFAULT_ITEMS_PER_PAGE;

        return min(self::MAX_ITEMS_PER_PAGE, max(1, $itemsPerPage));
    }
}
