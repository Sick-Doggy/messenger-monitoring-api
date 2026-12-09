<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: usunięcie znaku życia (DELETE /api/workers/{workerId}/heartbeats/{id}).
 * Usunięcie wpisu nie cofa ripple stoppedAt na rodzicu (historia vs stan).
 *
 * @implements ProcessorInterface<null, null>
 */
final class DeleteWorkerHeartbeatProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly WorkerHeartbeatRepository $heartbeats,
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $heartbeat = $this->heartbeats->findInWorker(
            (string) ($uriVariables['workerId'] ?? ''),
            (string) ($uriVariables['id'] ?? ''),
        );

        if (null === $heartbeat) {
            throw new NotFoundHttpException('Worker heartbeat not found.');
        }

        $this->documentManager->remove($heartbeat);
        $this->documentManager->flush();

        return null;
    }
}
