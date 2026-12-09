<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatOutput;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Odczyt pojedynczego znaku życia (GET /api/workers/{workerId}/heartbeats/{id}).
 * Wpis innego workera niż w URI = 404.
 *
 * @implements ProviderInterface<WorkerHeartbeatOutput>
 */
final class WorkerHeartbeatItemProvider implements ProviderInterface
{
    public function __construct(
        private readonly WorkerHeartbeatRepository $heartbeats,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): WorkerHeartbeatOutput
    {
        $heartbeat = $this->heartbeats->findInWorker(
            (string) ($uriVariables['workerId'] ?? ''),
            (string) ($uriVariables['id'] ?? ''),
        );

        if (null === $heartbeat) {
            throw new NotFoundHttpException('Worker heartbeat not found.');
        }

        return WorkerHeartbeatOutput::fromHeartbeat($heartbeat);
    }
}
