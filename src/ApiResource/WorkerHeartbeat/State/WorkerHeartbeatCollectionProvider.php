<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatOutput;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use App\State\CollectionPaginator;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Odczyt historii znaków życia (GET /api/workers/{workerId}/heartbeats):
 * WorkerHeartbeatFilterFactory → repozytorium → paginator (offset).
 *
 * @implements ProviderInterface<CollectionPaginator<WorkerHeartbeatOutput>>
 */
final class WorkerHeartbeatCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
        private readonly WorkerHeartbeatRepository $heartbeats,
        private readonly WorkerHeartbeatFilterFactory $filterFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CollectionPaginator
    {
        $workerId = (string) ($uriVariables['workerId'] ?? '');

        if (null === $this->documentManager->getRepository(Worker::class)->find($workerId)) {
            throw new NotFoundHttpException('Worker not found.');
        }

        $filter = $this->filterFactory->fromContext($workerId, $context);

        $heartbeats = $this->heartbeats->search($filter);
        $totalItems = $this->heartbeats->countBy($filter);

        $items = array_map(
            static fn (WorkerHeartbeat $heartbeat): WorkerHeartbeatOutput => WorkerHeartbeatOutput::fromHeartbeat($heartbeat),
            $heartbeats,
        );

        return new CollectionPaginator($items, $totalItems, $filter->page, $filter->itemsPerPage);
    }
}
