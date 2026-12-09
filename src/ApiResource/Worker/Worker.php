<?php

declare(strict_types=1);

namespace App\ApiResource\Worker;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\ApiResource\Worker\Dto\WorkerFilter;
use App\ApiResource\Worker\Dto\WorkerInput;
use App\ApiResource\Worker\Dto\WorkerOutput;
use App\ApiResource\Worker\Dto\WorkerPatchInput;
use App\ApiResource\Worker\State\CreateWorkerProcessor;
use App\ApiResource\Worker\State\DeleteWorkerProcessor;
use App\ApiResource\Worker\State\UpdateWorkerProcessor;
use App\ApiResource\Worker\State\WorkerCollectionProvider;
use App\ApiResource\Worker\State\WorkerItemProvider;

/**
 * Identyfikator zasobu Worker — instancja workera Messenger zgłaszana przez
 * bibliotekę monitorującą. Dane wejściowe/wyjściowe są w Dto, odczyt w State
 * (providerzy), zapis w State (procesory).
 *
 * workerId jest identyfikatorem technicznym (klucz store) —
 * POST działa jako upsert po tym kluczu.
 */
#[ApiResource(shortName: 'Worker', operations: [
    new Get(
        input: false,
        output: WorkerOutput::class,
        provider: WorkerItemProvider::class,
        normalizationContext: ['groups' => ['worker:read']],
    ),
    new GetCollection(
        input: false,
        output: WorkerOutput::class,
        provider: WorkerCollectionProvider::class,
        normalizationContext: ['groups' => ['worker:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => WorkerFilter::class],
        openapi: new OpenApiOperation(summary: 'Kolekcja workerów (paginacja offsetowa, filtry: application, transport, alive, zakres startedAt).'),
    ),
    new Post(
        input: WorkerInput::class,
        output: WorkerOutput::class,
        processor: CreateWorkerProcessor::class,
        normalizationContext: ['groups' => ['worker:read']],
        denormalizationContext: ['groups' => ['worker:create']],
        validationContext: ['groups' => ['Default', 'worker:create']],
        openapi: new OpenApiOperation(
            summary: 'Rejestruje workera (upsert po workerId).',
            description: 'Idempotentne: worker może ponownie zgłosić ten sam workerId — istniejący wpis jest pełnie nadpisywany, odpowiedź zawsze 201.',
        ),
    ),
    new Put(
        read: false,
        input: WorkerInput::class,
        output: WorkerOutput::class,
        processor: UpdateWorkerProcessor::class,
        normalizationContext: ['groups' => ['worker:read']],
        denormalizationContext: ['groups' => ['worker:update']],
        validationContext: ['groups' => ['Default', 'worker:update']],
    ),
    new Patch(
        read: false,
        input: WorkerPatchInput::class,
        output: WorkerOutput::class,
        processor: UpdateWorkerProcessor::class,
        normalizationContext: ['groups' => ['worker:read']],
        denormalizationContext: ['groups' => ['worker:patch']],
        validationContext: ['groups' => ['Default', 'worker:patch']],
        openapi: new OpenApiOperation(summary: 'Częściowa aktualizacja; null/brak pola = bez zmian (np. samo stoppedAt przy zamknięciu workera).'),
    ),
    new Delete(
        read: false,
        input: false,
        output: false,
        processor: DeleteWorkerProcessor::class,
    ),
])]
final class Worker
{
    #[ApiProperty(identifier: true)]
    public string $workerId;
}
