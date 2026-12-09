<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\ApiResource\Worker\Worker;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatFilter;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatInput;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatOutput;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatPatchInput;
use App\ApiResource\WorkerHeartbeat\State\CreateWorkerHeartbeatProcessor;
use App\ApiResource\WorkerHeartbeat\State\DeleteWorkerHeartbeatProcessor;
use App\ApiResource\WorkerHeartbeat\State\UpdateWorkerHeartbeatProcessor;
use App\ApiResource\WorkerHeartbeat\State\WorkerHeartbeatCollectionProvider;
use App\ApiResource\WorkerHeartbeat\State\WorkerHeartbeatItemProvider;

/**
 * Identyfikator zasobu WorkerHeartbeat — znak życia w historii workera.
 * Dane wejściowe/wyjściowe są w Dto, odczyt w State (providerzy), zapis w State (procesory).
 *
 * Zasób zagnieżdżony pod Workerem: /api/workers/{workerId}/heartbeats[/{id}].
 * Znak życia innego workera niż w URI jest traktowany jak nieistniejący (404).
 */
#[ApiResource(
    shortName: 'WorkerHeartbeat',
    uriVariables: [
        'workerId' => new Link(fromClass: Worker::class, identifiers: ['workerId']),
        'id' => new Link(fromClass: self::class, identifiers: ['id']),
    ],
    normalizationContext: ['groups' => ['worker-heartbeat:read']],
    operations: [
        new GetCollection(
            uriTemplate: '/workers/{workerId}/heartbeats',
            uriVariables: ['workerId' => new Link(fromClass: Worker::class, identifiers: ['workerId'])],
            input: false,
            output: WorkerHeartbeatOutput::class,
            provider: WorkerHeartbeatCollectionProvider::class,
            paginationClientItemsPerPage: true,
            extraProperties: ['filter' => WorkerHeartbeatFilter::class],
            openapi: new OpenApiOperation(summary: 'Historia znaków życia workera, chronologicznie wg occurredAt.'),
        ),
        new Post(
            uriTemplate: '/workers/{workerId}/heartbeats',
            uriVariables: ['workerId' => new Link(fromClass: Worker::class, identifiers: ['workerId'])],
            read: false,
            input: WorkerHeartbeatInput::class,
            output: WorkerHeartbeatOutput::class,
            processor: CreateWorkerHeartbeatProcessor::class,
            denormalizationContext: ['groups' => ['worker-heartbeat:create']],
            validationContext: ['groups' => ['Default']],
            openapi: new OpenApiOperation(
                summary: 'Dopisuje znak życia do historii workera.',
                description: 'Idempotentne: ponowne zgłoszenie tego samego znaku życia (phase + occurredAt) zwraca istniejący wpis z tym samym id. stoppedAt ≠ null zamyka też samego workera (ripple na rodzicu).',
            ),
        ),
        new Get(
            uriTemplate: '/workers/{workerId}/heartbeats/{id}',
            input: false,
            output: WorkerHeartbeatOutput::class,
            provider: WorkerHeartbeatItemProvider::class,
        ),
        new Put(
            uriTemplate: '/workers/{workerId}/heartbeats/{id}',
            read: false,
            input: WorkerHeartbeatInput::class,
            output: WorkerHeartbeatOutput::class,
            processor: UpdateWorkerHeartbeatProcessor::class,
            denormalizationContext: ['groups' => ['worker-heartbeat:update']],
            validationContext: ['groups' => ['Default']],
        ),
        new Patch(
            uriTemplate: '/workers/{workerId}/heartbeats/{id}',
            read: false,
            input: WorkerHeartbeatPatchInput::class,
            output: WorkerHeartbeatOutput::class,
            processor: UpdateWorkerHeartbeatProcessor::class,
            denormalizationContext: ['groups' => ['worker-heartbeat:patch']],
            validationContext: ['groups' => ['Default']],
        ),
        new Delete(
            uriTemplate: '/workers/{workerId}/heartbeats/{id}',
            read: false,
            input: false,
            output: false,
            processor: DeleteWorkerHeartbeatProcessor::class,
        ),
    ],
)]
final class WorkerHeartbeat
{
    #[ApiProperty(identifier: true)]
    public string $id;
}
