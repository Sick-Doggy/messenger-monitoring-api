<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Document\Phase;
use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatInput;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatOutput;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: nowy znak życia (POST /api/workers/{workerId}/heartbeats).
 * Idempotentny — ponowne zgłoszenie tego samego znaku życia zwraca istniejący wpis (to samo id).
 * Ripple: stoppedAt ≠ null ustawia stopkę na rodzicu (Worker).
 *
 * @implements ProcessorInterface<WorkerHeartbeatInput, WorkerHeartbeatOutput>
 */
final class CreateWorkerHeartbeatProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
        private readonly WorkerHeartbeatRepository $heartbeats,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerHeartbeatOutput
    {
        $workerId = (string) ($uriVariables['workerId'] ?? '');
        $worker = $this->documentManager->getRepository(Worker::class)->find($workerId);

        if (null === $worker) {
            throw new NotFoundHttpException('Worker not found.');
        }

        $stored = $this->heartbeats->createOrGet(new WorkerHeartbeat(
            $workerId,
            Phase::from($data->phase),
            $data->busNames,
            $data->occurredAt,
            $data->isIdle,
            $data->stoppedAt,
        ));

        $this->rippleStoppedAt($worker, $stored->getStoppedAt());
        $this->documentManager->flush();

        return WorkerHeartbeatOutput::fromHeartbeat($stored);
    }

    /** Ripple: znak życia z fazą stopping/stopped zamyka też samego workera. */
    private function rippleStoppedAt(Worker $worker, ?string $stoppedAt): void
    {
        if (null !== $stoppedAt) {
            $worker->setStoppedAt($stoppedAt);
        }
    }
}
