<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Repository;

use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatFilter;
use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @extends DocumentRepository<WorkerHeartbeat>
 */
final class WorkerHeartbeatRepository extends DocumentRepository
{
    /**
     * Zapis nowego znaku życia albo zwrot istniejącego, jeśli ten sam był już zgłoszony.
     *
     * Jedna operacja findAndModify z upsertem po kluczu naturalnym (workerId + phase +
     * occurredAtTs) — ponowne zgłoszenie nie tworzy duplikatu. Przy równoczesnych
     * identycznych zgłoszeniach dodatkowo chroni unikalny indeks z mapowania dokumentu.
     */
    public function createOrGet(WorkerHeartbeat $heartbeat): WorkerHeartbeat
    {
        $queryBuilder = $this->naturalKey($this->createQueryBuilder()->findAndUpdate(), $heartbeat)
            ->upsert()
            ->returnNew()
            ->field('id')->setOnInsert($heartbeat->getId())
            ->field('occurredAt')->setOnInsert($heartbeat->getOccurredAt())
            ->field('busNames')->setOnInsert($heartbeat->getBusNames())
            ->field('isIdle')->setOnInsert($heartbeat->getIsIdle())
            ->field('stoppedAt')->setOnInsert($heartbeat->getStoppedAt());

        $stored = $queryBuilder->getQuery()->execute();
        \assert($stored instanceof WorkerHeartbeat);

        return $stored;
    }

    /** Czy inny wpis tego workera ma już ten sam klucz naturalny (PUT/PATCH → 409). */
    public function hasOtherWithSameKey(WorkerHeartbeat $heartbeat): bool
    {
        return null !== $this->naturalKey($this->createQueryBuilder(), $heartbeat)
            ->field('id')->notEqual($heartbeat->getId())
            ->getQuery()
            ->getSingleResult();
    }

    /** Wpis tylko wtedy, gdy należy do wskazanego workera (zagnieżdżone URI). */
    public function findInWorker(string $workerId, string $id): ?WorkerHeartbeat
    {
        return $this->findOneBy(['id' => $id, 'workerId' => $workerId]);
    }

    /**
     * Strona historii: sort od najnowszego occurredAtTs desc (jak monitor-state — patrz
     * CONVENTIONS.md, Paginacja), filtr wg WorkerHeartbeatFilter, paginacja offset.
     *
     * @return list<WorkerHeartbeat>
     */
    public function search(WorkerHeartbeatFilter $filter): array
    {
        /** @var list<WorkerHeartbeat> $heartbeats */
        $heartbeats = $this->findBy(
            $this->criteria($filter),
            ['occurredAtTs' => 'desc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $heartbeats;
    }

    /**
     * Liczba znaków życia pasujących do filtra (totalItems).
     */
    public function countBy(WorkerHeartbeatFilter $filter): int
    {
        return (int) $this->getDocumentManager()
            ->getDocumentCollection(WorkerHeartbeat::class)
            ->countDocuments($this->criteria($filter));
    }

    /** Usunięcie całej historii workera (kaskada przy DELETE Workera). */
    public function deleteOfWorker(string $workerId): void
    {
        $this->createQueryBuilder()
            ->remove() // usuwa wszystkie pasujące dokumenty
            ->field('workerId')->equals($workerId)
            ->getQuery()
            ->execute();
    }

    /**
     * Jedyne miejsce mapujące WorkerHeartbeatFilter na kryteria zapytania Mongo.
     *
     * @return array<string, mixed>
     */
    private function criteria(WorkerHeartbeatFilter $filter): array
    {
        $criteria = ['workerId' => $filter->workerId];

        if ([] !== $filter->phase) {
            // filtr wielowartościowy: dowolna z podanych faz (OR)
            $criteria['phase'] = ['$in' => $filter->phase];
        }

        if (null !== $filter->isIdle) {
            $criteria['isIdle'] = $filter->isIdle;
        }

        if (null !== $filter->occurredAfter || null !== $filter->occurredBefore) {
            $criteria['occurredAtTs'] = [];
            if (null !== $filter->occurredAfter) {
                $criteria['occurredAtTs']['$gte'] = $filter->occurredAfter;
            }
            if (null !== $filter->occurredBefore) {
                $criteria['occurredAtTs']['$lte'] = $filter->occurredBefore;
            }
        }

        return $criteria;
    }

    /** Jedyne miejsce definiujące klucz naturalny znaku życia (= unikalny indeks w mapowaniu). */
    private function naturalKey(Builder $queryBuilder, WorkerHeartbeat $heartbeat): Builder
    {
        return $queryBuilder
            ->field('workerId')->equals($heartbeat->getWorkerId())
            ->field('phase')->equals($heartbeat->getPhase()->value)
            ->field('occurredAtTs')->equals($heartbeat->getOccurredAtTs());
    }
}
