<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerInput;
use App\ApiResource\Worker\Dto\WorkerOutput;
use Doctrine\ODM\MongoDB\DocumentManager;

/**
 * Zapis: upsert workera po workerId (POST).
 * Brak dokumentu → insert, istniejący → pełne nadpisanie danych.
 *
 * @implements ProcessorInterface<WorkerInput, WorkerOutput>
 */
final class CreateWorkerProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerOutput
    {
        $repository = $this->documentManager->getRepository(Worker::class);
        $worker = $repository->find($data->workerId);

        if (null === $worker) {
            $worker = new Worker(
                workerId: $data->workerId,
                hostname: $data->hostname,
                pid: $data->pid,
                transports: $data->transports,
                application: $data->application,
                startedAt: $data->startedAt,
                queueNames: $data->queueNames,
                environment: $data->environment,
                busNames: $data->busNames,
                stoppedAt: $data->stoppedAt,
            );
            $this->documentManager->persist($worker);
        } else {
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

        $this->documentManager->flush();

        return WorkerOutput::fromWorker($worker);
    }
}
