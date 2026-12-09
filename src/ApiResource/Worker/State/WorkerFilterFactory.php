<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerFilter;

/**
 * Parsuje parametry query (context filters) do WorkerFilter.
 * Jedyne miejsce znające "brudny" kształt HTTP: transport jako ?transport[]=… albo ?transport=a,b,
 * alive jako 0/1 (lub true/false), zakres dat jako RFC3339 → mikrosekundy od epoki,
 * clampy paginacji, pomijanie pustych/niepoprawnych wartości (invalid RFC3339 = brak filtru).
 */
final class WorkerFilterFactory
{
    public const DEFAULT_ITEMS_PER_PAGE = 25;
    public const MAX_ITEMS_PER_PAGE = 100;

    /**
     * @param array<string, mixed> $context
     */
    public function fromContext(array $context): WorkerFilter
    {
        $filters = $context['filters'] ?? [];

        return $this->fromFilters(is_array($filters) ? $filters : []);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function fromFilters(array $filters): WorkerFilter
    {
        return new WorkerFilter(
            application: $this->cleanString($filters['application'] ?? null),
            transport: $this->transport($filters['transport'] ?? null),
            alive: $this->alive($filters['alive'] ?? null),
            startedAfter: $this->timestamp($filters['startedAfter'] ?? null),
            startedBefore: $this->timestamp($filters['startedBefore'] ?? null),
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

    private function alive(mixed $value): ?bool
    {
        if (true === $value || '1' === $value || 1 === $value) {
            return true;
        }

        if (false === $value || '0' === $value || 0 === $value) {
            return false;
        }

        if ('true' === $value) {
            return true;
        }

        if ('false' === $value) {
            return false;
        }

        return null;
    }

    private function timestamp(mixed $value): ?int
    {
        if (!is_string($value) || '' === trim($value)) {
            return null;
        }

        $date = Worker::parseTimestamp(trim($value));

        return null === $date ? null : (int) $date->format('Uu');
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
