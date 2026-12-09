<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: usunięcie profilu. Profil nie ma dokumentów zależnych — brak kaskady.
 *
 * @implements ProcessorInterface<null, null>
 */
final class DeleteWorkerProfileProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $profileId = $uriVariables['profileId'] ?? null;
        $profile = null === $profileId
            ? null
            : $this->documentManager->getRepository(WorkerProfile::class)->find($profileId);

        if (null === $profile) {
            throw new NotFoundHttpException('Worker profile not found.');
        }

        $this->documentManager->remove($profile);
        $this->documentManager->flush();

        return null;
    }
}
