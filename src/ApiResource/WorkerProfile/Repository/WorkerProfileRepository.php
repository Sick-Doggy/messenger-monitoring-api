<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Repository;

use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileFilter;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @extends DocumentRepository<WorkerProfile>
 */
final class WorkerProfileRepository extends DocumentRepository
{
    /**
     * Strona kolekcji: sort createdAt desc (stabilny — upsert nie zmienia createdAt),
     * filtr wg WorkerProfileFilter, paginacja offset.
     *
     * @return list<WorkerProfile>
     */
    public function search(WorkerProfileFilter $filter): array
    {
        /** @var list<WorkerProfile> $profiles */
        $profiles = $this->findBy(
            $this->criteria($filter),
            ['createdAt' => 'desc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $profiles;
    }

    /**
     * Liczba dokumentów pasujących do filtra (totalItems).
     */
    public function countBy(WorkerProfileFilter $filter): int
    {
        return (int) $this->getDocumentManager()
            ->getDocumentCollection(WorkerProfile::class)
            ->countDocuments($this->criteria($filter));
    }

    /**
     * Jedyne miejsce mapujące WorkerProfileFilter na kryteria zapytania Mongo.
     *
     * @return array<string, mixed>
     */
    private function criteria(WorkerProfileFilter $filter): array
    {
        $criteria = [];

        if (null !== $filter->application) {
            $criteria['application'] = $filter->application;
        }

        if (null !== $filter->environment) {
            $criteria['environment'] = $filter->environment;
        }

        if (null !== $filter->source) {
            $criteria['source'] = $filter->source;
        }

        if ([] !== $filter->transport) {
            // profil musi pokrywać wszystkie podane transporty (AND)
            $criteria['transportGroup'] = ['$all' => $filter->transport];
        }

        return $criteria;
    }
}
