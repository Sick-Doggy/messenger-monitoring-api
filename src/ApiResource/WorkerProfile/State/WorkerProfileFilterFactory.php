<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use App\ApiResource\WorkerProfile\Dto\WorkerProfileFilter;

/**
 * Parsuje parametry query (context filters) do WorkerProfileFilter.
 * Jedyne miejsce znające "brudny" kształt HTTP: transport jako ?transport[]=… albo ?transport=a,b,
 * clampy paginacji, pomijanie pustych wartości.
 */
final class WorkerProfileFilterFactory
{
    public const DEFAULT_ITEMS_PER_PAGE = 25;
    public const MAX_ITEMS_PER_PAGE = 100;

    /**
     * @param array<string, mixed> $context
     */
    public function fromContext(array $context): WorkerProfileFilter
    {
        $filters = $context['filters'] ?? [];

        return $this->fromFilters(is_array($filters) ? $filters : []);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function fromFilters(array $filters): WorkerProfileFilter
    {
        return new WorkerProfileFilter(
            application: $this->cleanString($filters['application'] ?? null),
            environment: $this->cleanString($filters['environment'] ?? null),
            source: $this->cleanString($filters['source'] ?? null),
            transport: $this->transport($filters['transport'] ?? null),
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

    /**
     * @return list<string>
     */
    private function transport(mixed $transport): array
    {
        if (is_string($transport) && '' !== $transport) {
            $transport = explode(',', $transport);
        }

        if (!is_array($transport)) {
            return [];
        }

        $trimmed = array_map(
            static fn (mixed $name): ?string => is_string($name) ? trim($name) : null,
            $transport,
        );

        /* @var list<string> */
        return array_values(array_filter(
            $trimmed,
            static fn (?string $name): bool => null !== $name && '' !== $name,
        ));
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
