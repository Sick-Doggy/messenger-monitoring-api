<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileInput;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileOutput;
use App\ApiResource\WorkerProfile\Dto\WorkerProfilePatchInput;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Zapis: pełna aktualizacja (PUT) i częściowa (PATCH) profilu.
 * profileId (hash klucza naturalnego) jest kluczem korelacji/upsertu —
 * nie może być zmieniany; PUT weryfikuje zgodność klucza z ciałem (mismatch → 422).
 *
 * @implements ProcessorInterface<WorkerProfileInput|WorkerProfilePatchInput, WorkerProfileOutput>
 */
final class UpdateWorkerProfileProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WorkerProfileOutput
    {
        $profile = $this->search($uriVariables['profileId'] ?? null);

        if (null === $profile) {
            throw new NotFoundHttpException('Worker profile not found.');
        }

        if ($data instanceof WorkerProfilePatchInput) {
            $this->applyPatch($profile, $data);
        } else {
            $profileId = WorkerProfile::profileId($data->application, $data->environment, $data->transportGroup);

            if ($profileId !== $profile->getProfileId()) {
                throw new UnprocessableEntityHttpException('Natural key in body does not match the URI.');
            }

            $profile->updateDefinition($data->expectedCount, $data->lostAfterSeconds, $data->source);
        }

        $profile->touch();
        $this->documentManager->flush();

        return WorkerProfileOutput::fromWorkerProfile($profile);
    }

    private function search(?string $profileId): ?WorkerProfile
    {
        if (null === $profileId) {
            return null;
        }

        $repository = $this->documentManager->getRepository(WorkerProfile::class);

        return $repository->find($profileId);
    }

    private function applyPatch(WorkerProfile $profile, WorkerProfilePatchInput $input): void
    {
        if (null !== $input->expectedCount) {
            $profile->setExpectedCount($input->expectedCount);
        }
        if (null !== $input->lostAfterSeconds) {
            $profile->setLostAfterSeconds($input->lostAfterSeconds);
        }
        if (null !== $input->source) {
            $profile->setSource($input->source);
        }
    }
}
