<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Dto;

use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Input dla PATCH /api/worker_profiles/{profileId}.
 * null/brak pola = bez zmian. Klucz naturalny (application, environment,
 * transportGroup) jest identyfikatorem zasobu i nie występuje w PATCH —
 * zmiana składu to inny profil (nowy POST). Nie da się przez PATCH ustawić
 * optional na null (np. lostAfterSeconds) — tylko pełne PUT.
 */
final class WorkerProfilePatchInput
{
    /** >= 0; null = bez zmian. */
    #[Groups(['worker_profile:patch'])]
    #[Assert\Type('int')]
    #[Assert\PositiveOrZero]
    public ?int $expectedCount = null;

    /** null = profil nadal stosuje globalny threshold (brak zmiany). */
    #[Groups(['worker_profile:patch'])]
    #[Assert\Type('int')]
    #[Assert\Positive]
    public ?int $lostAfterSeconds = null;

    /** null = brak zmiany oznaczenia pochodzenia. */
    #[Groups(['worker_profile:patch'])]
    #[Assert\Choice(choices: WorkerProfile::SOURCES)]
    public ?string $source = null;
}
