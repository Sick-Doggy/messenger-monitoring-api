<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\State;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatFilter;

/**
 * Parsuje parametry query (context filters) do WorkerHeartbeatFilter.
 * Jedyne miejsce znające "brudny" kształt HTTP: phase jako ?phase[]=… albo ?phase=a,b,
 * isIdle jako 0/1 (lub true/false), zakres dat jako RFC3339 → mikrosekundy od epoki,
 * clampy paginacji, pomijanie pustych wartości (niepoprawny RFC3339 = brak filtru).
 */
final class WorkerHeartbeatFilterFactory
{
    public const DEFAULT_ITEMS_PER_PAGE = 25;
    public const MAX_ITEMS_PER_PAGE = 100;

    /**
     * @param array<string, mixed> $context
     */
    public function fromContext(string $workerId, array $context): WorkerHeartbeatFilter
    {
        $filters = $context['filters'] ?? [];

        return $this->fromFilters($workerId, is_array($filters) ? $filters : []);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function fromFilters(string $workerId, array $filters): WorkerHeartbeatFilter
    {
        return new WorkerHeartbeatFilter(
            workerId: $workerId,
            phase: $this->phases($filters['phase'] ?? null),
            isIdle: $this->isIdle($filters['isIdle'] ?? null),
            occurredAfter: $this->timestamp($filters['occurredAfter'] ?? null),
            occurredBefore: $this->timestamp($filters['occurredBefore'] ?? null),
            page: $this->positiveInt($filters['page'] ?? null, 1),
            itemsPerPage: $this->clampedItemsPerPage($filters['itemsPerPage'] ?? null),
        );
    }

    /**
     * Nieznana faza zostaje w filtrze — zapytanie zwróci wtedy pustą listę, a nie całą historię.
     *
     * @return list<string>
     */
    private function phases(mixed $phase): array
    {
        if (is_string($phase)) {
            $phase = explode(',', $phase);
        }

        if (!is_array($phase)) {
            return [];
        }

        $cleaned = [];
        foreach ($phase as $name) {
            $name = is_string($name) ? trim($name) : null;
            if (null !== $name && '' !== $name && !in_array($name, $cleaned, true)) {
                $cleaned[] = $name;
            }
        }

        return $cleaned;
    }

    private function isIdle(mixed $value): ?bool
    {
        if (true === $value || '1' === $value || 1 === $value || 'true' === $value) {
            return true;
        }

        if (false === $value || '0' === $value || 0 === $value || 'false' === $value) {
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
