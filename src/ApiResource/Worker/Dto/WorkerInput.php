<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Dto;

use App\ApiResource\Worker\Document\Worker;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Uuid;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Input dla POST /api/workers (upsert po workerId) i PUT /api/workers/{workerId}.
 * Brakujące/puste pole wymagane = '' → NotBlank → 422.
 *
 * PUT = pełne nadpisanie: brak stoppedAt w ciele = null (worker żyje).
 */
final class WorkerInput
{
    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\NotBlank]
    #[Uuid(versions: [Uuid::V4_RANDOM])]
    public string $workerId = '';

    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $hostname = '';

    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\Type('int')]
    #[Assert\Positive]
    public int $pid = 0;

    /**
     * @var list<string>
     */
    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public array $transports = [];

    /**
     * @var list<string>|null
     */
    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public ?array $queueNames = null;

    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $application = '';

    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\Length(max: 255)]
    public ?string $environment = null;

    /**
     * @var list<string>
     */
    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 300)])]
    public array $busNames = [];

    /** RFC3339, opcjonalnie z ułamkiem sekundy do mikrosekund, np. 2026-12-05T10:00:00.123456+00:00. */
    #[Groups(['worker:create', 'worker:update'])]
    #[Assert\NotBlank]
    public string $startedAt = '';

    /** RFC3339; brak = worker żyje. */
    #[Groups(['worker:create', 'worker:update'])]
    public ?string $stoppedAt = null;

    #[Assert\Callback]
    public function validateTimestamps(ExecutionContextInterface $context): void
    {
        // pusty startedAt zgłasza już NotBlank
        if ('' !== $this->startedAt && null === Worker::parseTimestamp($this->startedAt)) {
            $context->buildViolation(Worker::STARTED_AT_MESSAGE)->atPath('startedAt')->addViolation();
        }

        if (null !== $this->stoppedAt && null === Worker::parseTimestamp($this->stoppedAt)) {
            $context->buildViolation(Worker::STARTED_AT_MESSAGE)->atPath('stoppedAt')->addViolation();
        }
    }
}
