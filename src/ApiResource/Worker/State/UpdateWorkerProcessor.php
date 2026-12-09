<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerInput;
use App\ApiResource\Worker\Dto\WorkerOutput;
use App\ApiResource\Worker\Dto\WorkerPatchInput;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Zapis: pełna aktualizacja (PUT) i częściowa (PATCH) workera.
 * workerId jest kluczem korelacji/upsertu — nie może być zmieniany.
 *
 * @implements ProcessorInterface<WorkerInput|WorkerPatchInput, WorkerOutput>
 */
final class UpdateWorkerProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerOutput
    {
        $worker = $this->search($uriVariables['workerId'] ?? null);

        if (null === $worker) {
            throw new NotFoundHttpException('Worker not found.');
        }

        if ($data instanceof WorkerPatchInput) {
            $this->applyPatch($worker, $data);
        } else {
            if ($data->workerId !== $worker->getWorkerId()) {
                throw new UnprocessableEntityHttpException('workerId in body does not match the URI.');
            }
            $worker->updateDefinition(
                $data->hostname,
                $data->pid,
                $data->transports,
                $data->queueNames,
                $data->application,
                $data->environment,
                $data->busNames,
                $data->startedAt,
                $data->stoppedAt,
            );
        }

        $worker->touch();
        $this->documentManager->flush();

        return WorkerOutput::fromWorker($worker);
    }

    private function search(?string $workerId): ?Worker
    {
        if (null === $workerId) {
            return null;
        }

        $repository = $this->documentManager->getRepository(Worker::class);

        return $repository->find($workerId);
    }

    private function applyPatch(Worker $worker, WorkerPatchInput $input): void
    {
        if (null !== $input->hostname) {
            $worker->setHostname($input->hostname);
        }
        if (null !== $input->pid) {
            $worker->setPid($input->pid);
        }
        if (null !== $input->transports) {
            $worker->setTransports($input->transports);
        }
        if (null !== $input->queueNames) {
            $worker->setQueueNames($input->queueNames);
        }
        if (null !== $input->application) {
            $worker->setApplication($input->application);
        }
        if (null !== $input->environment) {
            $worker->setEnvironment($input->environment);
        }
        if (null !== $input->busNames) {
            $worker->setBusNames($input->busNames);
        }
        if (null !== $input->stoppedAt) {
            $worker->setStoppedAt($input->stoppedAt);
        }
    }
}
