<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileFilter;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileInput;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileOutput;
use App\ApiResource\WorkerProfile\Dto\WorkerProfilePatchInput;
use App\ApiResource\WorkerProfile\State\CreateWorkerProfileProcessor;
use App\ApiResource\WorkerProfile\State\DeleteWorkerProfileProcessor;
use App\ApiResource\WorkerProfile\State\UpdateWorkerProfileProcessor;
use App\ApiResource\WorkerProfile\State\WorkerProfileCollectionProvider;
use App\ApiResource\WorkerProfile\State\WorkerProfileItemProvider;

/**
 * Identyfikator zasobu WorkerProfile — deklaracja, ile procesów MA działać
 * w składzie transportu (application + environment + transportGroup) i po jak
 * długiej ciszy uznaje się je za martwe. Dane wejściowe/wyjściowe są w Dto,
 * odczyt w State (providerzy), zapis w State (procesory).
 *
 * profileId wynika z danych (hash klucza naturalnego) — POST działa jako upsert.
 */
#[ApiResource(shortName: 'WorkerProfile', operations: [
    new Get(
        input: false,
        output: WorkerProfileOutput::class,
        provider: WorkerProfileItemProvider::class,
        normalizationContext: ['groups' => ['worker_profile:read']],
    ),
    new GetCollection(
        input: false,
        output: WorkerProfileOutput::class,
        provider: WorkerProfileCollectionProvider::class,
        normalizationContext: ['groups' => ['worker_profile:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => WorkerProfileFilter::class],
        openapi: new OpenApiOperation(summary: 'Kolekcja profili workerów (paginacja offsetowa, filtry: application, environment, source, transport).'),
    ),
    new Post(
        input: WorkerProfileInput::class,
        output: WorkerProfileOutput::class,
        processor: CreateWorkerProfileProcessor::class,
        normalizationContext: ['groups' => ['worker_profile:read']],
        denormalizationContext: ['groups' => ['worker_profile:create']],
        validationContext: ['groups' => ['Default', 'worker_profile:create']],
        openapi: new OpenApiOperation(
            summary: 'Deklaruje profil workerów (upsert po kluczu naturalnym application + environment + transportGroup).',
            description: 'Idempotentne: transportGroup jest normalizowany (sort rosnąco, bez duplikatów), profileId = hash klucza naturalnego — istniejący profil jest pełnie nadpisywany, odpowiedź zawsze 201.',
        ),
    ),
    new Put(
        read: false,
        input: WorkerProfileInput::class,
        output: WorkerProfileOutput::class,
        processor: UpdateWorkerProfileProcessor::class,
        normalizationContext: ['groups' => ['worker_profile:read']],
        denormalizationContext: ['groups' => ['worker_profile:update']],
        validationContext: ['groups' => ['Default', 'worker_profile:update']],
        openapi: new OpenApiOperation(
            summary: 'Pełne nadpisanie deklaracji profilu.',
            description: 'Klucz naturalny jest nietykalny: ciałem nadpisuje się expectedCount/lostAfterSeconds/source; application/environment/transportGroup muszą dawać ten sam profileId co URI (mismatch → 422).',
        ),
    ),
    new Patch(
        read: false,
        input: WorkerProfilePatchInput::class,
        output: WorkerProfileOutput::class,
        processor: UpdateWorkerProfileProcessor::class,
        normalizationContext: ['groups' => ['worker_profile:read']],
        denormalizationContext: ['groups' => ['worker_profile:patch']],
        validationContext: ['groups' => ['Default', 'worker_profile:patch']],
        openapi: new OpenApiOperation(summary: 'Częściowa aktualizacja deklaracji; null/brak pola = bez zmian. Klucza naturalnego nie zmienia się PATCH-em (zmiana składu = inny profil).'),
    ),
    new Delete(
        read: false,
        input: false,
        output: false,
        processor: DeleteWorkerProfileProcessor::class,
    ),
])]
final class WorkerProfile
{
    #[ApiProperty(identifier: true)]
    public string $profileId;
}
