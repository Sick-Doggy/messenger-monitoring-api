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
 * Input dla POST /api/workers/{workerId}/heartbeats (nowy znak życia) i
 * PUT /api/workers/{workerId}/heartbeats/{id} (pełne nadpisanie).
 * Brakujące/puste pole wymagane = '' → NotBlank → 422.
 */
final class WorkerHeartbeatInput
{
    #[Groups(['worker-heartbeat:create', 'worker-heartbeat:update'])]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: Phase::VALUES)]
    public string $phase = '';

    /**
     * @var list<string>
     */
    #[Groups(['worker-heartbeat:create', 'worker-heartbeat:update'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 300)])]
    public array $busNames = [];

    /** RFC3339, opcjonalnie z ułamkiem sekundy do mikrosekund. */
    #[Groups(['worker-heartbeat:create', 'worker-heartbeat:update'])]
    #[Assert\NotBlank]
    public string $occurredAt = '';

    #[Groups(['worker-heartbeat:create', 'worker-heartbeat:update'])]
    #[Assert\Type('bool')]
    public bool $isIdle = false;

    /** RFC3339; brak = worker nadal żyje. != null jest przenoszone na rodzica (Worker). */
    #[Groups(['worker-heartbeat:create', 'worker-heartbeat:update'])]
    public ?string $stoppedAt = null;

    #[Assert\Callback]
    public function validateOccurredAt(ExecutionContextInterface $context): void
    {
        // pusty occurredAt zgłasza już NotBlank
        if ('' !== $this->occurredAt && null === Worker::parseTimestamp($this->occurredAt)) {
            $context->buildViolation(WorkerHeartbeat::OCCURRED_AT_MESSAGE)->atPath('occurredAt')->addViolation();
        }

        if (null !== $this->stoppedAt && null === Worker::parseTimestamp($this->stoppedAt)) {
            $context->buildViolation(WorkerHeartbeat::OCCURRED_AT_MESSAGE)->atPath('stoppedAt')->addViolation();
        }
    }
}
