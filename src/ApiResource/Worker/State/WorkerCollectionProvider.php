<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Worker\Dto\WorkerOutput;
use App\ApiResource\Worker\Repository\WorkerRepository;
use App\State\CollectionPaginator;

/**
 * Odczyt kolekcji workerów: WorkerFilterFactory → repozytorium → paginator (offset).
 *
 * @implements ProviderInterface<CollectionPaginator<WorkerOutput>>
 */
final class WorkerCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly WorkerRepository $repository,
        private readonly WorkerFilterFactory $filterFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CollectionPaginator
    {
        $filter = $this->filterFactory->fromContext($context);

        $workers = $this->repository->search($filter);
        $totalItems = $this->repository->countBy($filter);

        $items = array_map(static fn ($worker): WorkerOutput => WorkerOutput::fromWorker($worker), $workers);

        return new CollectionPaginator($items, $totalItems, $filter->page, $filter->itemsPerPage);
    }
}
