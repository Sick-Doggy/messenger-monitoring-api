<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerOutput;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Odczyt pojedynczego workera → WorkerOutput.
 *
 * @implements ProviderInterface<WorkerOutput>
 */
final class WorkerItemProvider implements ProviderInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): WorkerOutput
    {
        $workerId = $uriVariables['workerId'] ?? null;
        $worker = null === $workerId
            ? null
            : $this->documentManager->getRepository(Worker::class)->find($workerId);

        if (null === $worker) {
            throw new NotFoundHttpException('Worker not found.');
        }

        return WorkerOutput::fromWorker($worker);
    }
}
