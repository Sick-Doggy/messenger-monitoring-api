<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Dto;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Document\Phase;
use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Input dla PATCH /api/workers/{workerId}/heartbeats/{id}.
 * null/brak pola = bez zmian; busNames [] = wyczyszczenie listy, isIdle = false po PUT (brak pola).
 * id i workerId nie są zmienialne — nie występują w PatchInput.
 */
final class WorkerHeartbeatPatchInput
{
    #[Groups(['worker-heartbeat:patch'])]
    #[Assert\NotBlank(allowNull: true)]
    #[Assert\Choice(choices: Phase::VALUES)]
    public ?string $phase = null;

    /** @var list<string>|null */
    #[Groups(['worker-heartbeat:patch'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 300)])]
    public ?array $busNames = null;

    #[Groups(['worker-heartbeat:patch'])]
    #[Assert\NotBlank(allowNull: true)]
    public ?string $occurredAt = null;

    #[Groups(['worker-heartbeat:patch'])]
    #[Assert\Type('bool')]
    public ?bool $isIdle = null;

    /** RFC3339; null = bez zmiany. != null jest przenoszone na rodzica (Worker). */
    #[Groups(['worker-heartbeat:patch'])]
    public ?string $stoppedAt = null;

    #[Assert\Callback]
    public function validateOccurredAt(ExecutionContextInterface $context): void
    {
        // null = bez zmiany, pusty string zgłasza już NotBlank
        if (null !== $this->occurredAt && '' !== $this->occurredAt && null === Worker::parseTimestamp($this->occurredAt)) {
            $context->buildViolation(WorkerHeartbeat::OCCURRED_AT_MESSAGE)->atPath('occurredAt')->addViolation();
        }

        if (null !== $this->stoppedAt && null === Worker::parseTimestamp($this->stoppedAt)) {
            $context->buildViolation(WorkerHeartbeat::OCCURRED_AT_MESSAGE)->atPath('stoppedAt')->addViolation();
        }
    }
}
