<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileOutput;
use App\ApiResource\WorkerProfile\Repository\WorkerProfileRepository;
use App\State\CollectionPaginator;

/**
 * Odczyt kolekcji profili: WorkerProfileFilterFactory → repozytorium → paginator (offset).
 *
 * @implements ProviderInterface<CollectionPaginator<WorkerProfileOutput>>
 */
final class WorkerProfileCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly WorkerProfileRepository $repository,
        private readonly WorkerProfileFilterFactory $filterFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CollectionPaginator
    {
        $filter = $this->filterFactory->fromContext($context);

        $profiles = $this->repository->search($filter);
        $totalItems = $this->repository->countBy($filter);

        $items = array_map(
            static fn ($profile): WorkerProfileOutput => WorkerProfileOutput::fromWorkerProfile($profile),
            $profiles,
        );

        return new CollectionPaginator($items, $totalItems, $filter->page, $filter->itemsPerPage);
    }
}
