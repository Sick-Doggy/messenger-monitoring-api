<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileInput;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileOutput;
use Doctrine\ODM\MongoDB\DocumentManager;

/**
 * Zapis: upsert profilu po kluczu naturalnym (application + environment +
 * znormalizowana transportGroup). Brak dokumentu → insert, istniejący →
 * pełne nadpisanie deklaracji. Identyfikator wynika z danych, więc nie
 * można utworzyć duplikatu profilu.
 *
 * @implements ProcessorInterface<WorkerProfileInput, WorkerProfileOutput>
 */
final class CreateWorkerProfileProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerProfileOutput
    {
        $profileId = WorkerProfile::profileId($data->application, $data->environment, $data->transportGroup);
        $profile = $this->documentManager->getRepository(WorkerProfile::class)->find($profileId);

        if (null === $profile) {
            $profile = new WorkerProfile(
                application: $data->application,
                environment: $data->environment,
                transportGroup: $data->transportGroup,
                expectedCount: $data->expectedCount,
                lostAfterSeconds: $data->lostAfterSeconds,
                source: $data->source,
            );
            $this->documentManager->persist($profile);
        } else {
            $profile->updateDefinition($data->expectedCount, $data->lostAfterSeconds, $data->source);
        }

        $this->documentManager->flush();

        return WorkerProfileOutput::fromWorkerProfile($profile);
    }
}
