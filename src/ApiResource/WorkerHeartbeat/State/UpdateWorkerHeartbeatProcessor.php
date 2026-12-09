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
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatPatchInput;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: pełna (PUT) i częściowa (PATCH) aktualizacja znaku życia.
 * Zmiana, po której wpis byłby duplikatem innego znaku życia tego workera = 409.
 * Ripple: stoppedAt ≠ null (aktualne po PATCH/PUT) ustawia stopkę na rodzicu (Worker).
 *
 * @implements ProcessorInterface<WorkerHeartbeatInput|WorkerHeartbeatPatchInput, WorkerHeartbeatOutput>
 */
final class UpdateWorkerHeartbeatProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
        private readonly WorkerHeartbeatRepository $heartbeats,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerHeartbeatOutput
    {
        $heartbeat = $this->heartbeats->findInWorker(
            (string) ($uriVariables['workerId'] ?? ''),
            (string) ($uriVariables['id'] ?? ''),
        );

        if (null === $heartbeat) {
            throw new NotFoundHttpException('Worker heartbeat not found.');
        }

        if ($data instanceof WorkerHeartbeatPatchInput) {
            $this->applyPatch($heartbeat, $data);
        } else {
            $heartbeat->replace(
                Phase::from($data->phase),
                $data->busNames,
                $data->occurredAt,
                $data->isIdle,
                $data->stoppedAt,
            );
        }

        if ($this->heartbeats->hasOtherWithSameKey($heartbeat)) {
            throw new ConflictHttpException('Taki znak życia (phase + occurredAt) już istnieje dla tego workera.');
        }

        $this->rippleStoppedAt($heartbeat->getWorkerId(), $heartbeat->getStoppedAt());
        $this->documentManager->flush();

        return WorkerHeartbeatOutput::fromHeartbeat($heartbeat);
    }

    /** Ripple: znak życia z fazą stopping/stopped zamyka też samego workera. */
    private function rippleStoppedAt(string $workerId, ?string $stoppedAt): void
    {
        if (null === $stoppedAt) {
            return;
        }

        $worker = $this->documentManager->getRepository(Worker::class)->find($workerId);

        if (null !== $worker) {
            $worker->setStoppedAt($stoppedAt);
        }
    }

    /** PATCH: null = bez zmiany (CONVENTIONS.md, Modele i operacje). */
    private function applyPatch(WorkerHeartbeat $heartbeat, WorkerHeartbeatPatchInput $input): void
    {
        $phase = $heartbeat->getPhase();
        $busNames = $heartbeat->getBusNames();
        $occurredAt = $heartbeat->getOccurredAt();
        $isIdle = $heartbeat->getIsIdle();
        $stoppedAt = $heartbeat->getStoppedAt();

        if (null !== $input->phase) {
            $phase = Phase::from($input->phase);
        }
        if (null !== $input->busNames) {
            $busNames = $input->busNames;
        }
        if (null !== $input->occurredAt) {
            $occurredAt = $input->occurredAt;
        }
        if (null !== $input->isIdle) {
            $isIdle = $input->isIdle;
        }
        if (null !== $input->stoppedAt) {
            $stoppedAt = $input->stoppedAt;
        }

        $heartbeat->replace($phase, $busNames, $occurredAt, $isIdle, $stoppedAt);
    }
}
