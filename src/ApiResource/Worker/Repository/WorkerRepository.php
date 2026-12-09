<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Repository;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerFilter;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @extends DocumentRepository<Worker>
 */
final class WorkerRepository extends DocumentRepository
{
    /**
     * Strona kolekcji: sort createdAt desc (stabilny — upsert nie zmienia createdAt),
     * filtr wg WorkerFilter, paginacja offset.
     *
     * @return list<Worker>
     */
    public function search(WorkerFilter $filter): array
    {
        /** @var list<Worker> $workers */
        $workers = $this->findBy(
            $this->criteria($filter),
            ['createdAt' => 'desc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $workers;
    }

    /**
     * Liczba dokumentów pasujących do filtra (totalItems).
     */
    public function countBy(WorkerFilter $filter): int
    {
        return (int) $this->getDocumentManager()
            ->getDocumentCollection(Worker::class)
            ->countDocuments($this->criteria($filter));
    }

    /**
     * Jedyne miejsce mapujące WorkerFilter na kryteria zapytania Mongo.
     *
     * @return array<string, mixed>
     */
    private function criteria(WorkerFilter $filter): array
    {
        $criteria = [];

        if (null !== $filter->application) {
            $criteria['application'] = $filter->application;
        }

        if ([] !== $filter->transport) {
            // filtr po elementach tablicy: worker musi obsługiwać wszystkie podane transporty (AND)
            $criteria['transports'] = ['$all' => $filter->transport];
        }

        if (null !== $filter->alive) {
            // worker żyje, gdy stoppedAt jest null (albo pola po prostu nie ma w dokumencie)
            $criteria['stoppedAt'] = $filter->alive ? null : ['$ne' => null];
        }

        if (null !== $filter->startedAfter || null !== $filter->startedBefore) {
            $criteria['startedAtTs'] = [];
            if (null !== $filter->startedAfter) {
                $criteria['startedAtTs']['$gte'] = $filter->startedAfter;
            }
            if (null !== $filter->startedBefore) {
                $criteria['startedAtTs']['$lte'] = $filter->startedBefore;
            }
        }

        return $criteria;
    }
}
