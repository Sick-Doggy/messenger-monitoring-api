<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: usunięcie workera (DELETE) razem z jego historią znaków życia.
 *
 * @implements ProcessorInterface<null, null>
 */
final class DeleteWorkerProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
        private readonly WorkerHeartbeatRepository $heartbeats,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $workerId = $uriVariables['workerId'] ?? null;
        $worker = null === $workerId
            ? null
            : $this->documentManager->getRepository(Worker::class)->find($workerId);

        if (null === $worker) {
            throw new NotFoundHttpException('Worker not found.');
        }

        $this->documentManager->remove($worker);
        $this->documentManager->flush();

        // znaki życia są dostępne tylko pod /api/workers/{workerId}/heartbeats — bez Workera byłyby osierocone
        $this->heartbeats->deleteOfWorker((string) $workerId);

        return null;
    }
}
