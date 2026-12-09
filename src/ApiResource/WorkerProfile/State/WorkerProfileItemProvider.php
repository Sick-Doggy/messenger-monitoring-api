<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use App\ApiResource\WorkerProfile\Dto\WorkerProfileOutput;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Odczyt pojedynczego profilu → WorkerProfileOutput.
 *
 * @implements ProviderInterface<WorkerProfileOutput>
 */
final class WorkerProfileItemProvider implements ProviderInterface
{
    public function __construct(
        private readonly DocumentManager $documentManager,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): WorkerProfileOutput
    {
        $profileId = $uriVariables['profileId'] ?? null;
        $profile = null === $profileId
            ? null
            : $this->documentManager->getRepository(WorkerProfile::class)->find($profileId);

        if (null === $profile) {
            throw new NotFoundHttpException('Worker profile not found.');
        }

        return WorkerProfileOutput::fromWorkerProfile($profile);
    }
}
