<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Dto;

use App\ApiResource\Worker\Document\Worker;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Input dla PATCH /api/workers/{workerId}.
 * null/brak pola = bez zmian; transports/busNames/queueNames: [] = wyczyszczenie.
 * Konsekwencja: nie da się przez PATCH ustawić pola optional na null — tylko pełne PUT
 * (w szczególności: skasowania stoppedAt, czyli "ożywienia" workera, robi się PUT-em).
 * workerId i startedAt są identyfikatorem/momentem startu i nie mogą być zmieniane.
 */
final class WorkerPatchInput
{
    #[Groups(['worker:patch'])]
    #[Assert\NotBlank(allowNull: true)]
    #[Assert\Length(max: 255)]
    public ?string $hostname = null;

    #[Groups(['worker:patch'])]
    #[Assert\Type('int')]
    #[Assert\Positive]
    public ?int $pid = null;

    /** @var list<string>|null */
    #[Groups(['worker:patch'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public ?array $transports = null;

    /** @var list<string>|null */
    #[Groups(['worker:patch'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public ?array $queueNames = null;

    #[Groups(['worker:patch'])]
    #[Assert\NotBlank(allowNull: true)]
    #[Assert\Length(max: 255)]
    public ?string $application = null;

    #[Groups(['worker:patch'])]
    #[Assert\Length(max: 255)]
    public ?string $environment = null;

    /** @var list<string>|null */
    #[Groups(['worker:patch'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 300)])]
    public ?array $busNames = null;

    /** RFC3339; null = worker nadal żyje (brak zmiany). */
    #[Groups(['worker:patch'])]
    public ?string $stoppedAt = null;

    #[Assert\Callback]
    public function validateStoppedAt(ExecutionContextInterface $context): void
    {
        if (null !== $this->stoppedAt && null === Worker::parseTimestamp($this->stoppedAt)) {
            $context->buildViolation(Worker::STARTED_AT_MESSAGE)->atPath('stoppedAt')->addViolation();
        }
    }
}
