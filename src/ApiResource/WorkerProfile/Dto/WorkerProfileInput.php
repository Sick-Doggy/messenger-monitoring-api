<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Dto;

use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Input dla POST /api/worker_profiles (upsert po kluczu naturalnym) i PUT /api/worker_profiles/{profileId}.
 * Brakujące/puste pole wymagane = '' → NotBlank/Negative → 422, nie 400.
 *
 * PUT = pełne nadpisanie deklaracji: brak lostAfterSeconds w ciele = null
 * (profil stosuje globalny threshold); klucz naturalny musi dawać ten sam
 * profileId co URI (weryfikacja w procesorze → 422 przy mismatchu).
 */
final class WorkerProfileInput
{
    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $application = '';

    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\Length(max: 255)]
    public ?string $environment = null;

    /**
     * Skład transportu profilu; normalizacja (sort + dedup) następuje w dokumencie.
     *
     * @var list<string>
     */
    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\Type('array')]
    #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public array $transportGroup = [];

    /** Liczba procesów, które MAJĄ działać w tym składzie (np. 4); >= 0. */
    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\Type('int')]
    #[Assert\PositiveOrZero]
    public int $expectedCount = 0;

    /**
     * Po tylu sekundach ciszy (brak znaku życia) proces = dead; rekomendowane
     * minimum 3× interwał heartbeat. null = stosuj globalny threshold store'a (env).
     */
    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\Type('int')]
    #[Assert\Positive]
    public ?int $lostAfterSeconds = null;

    /** Skąd przyszła deklaracja; brak = nieoznaczone. */
    #[Groups(['worker_profile:create', 'worker_profile:update'])]
    #[Assert\Choice(choices: WorkerProfile::SOURCES)]
    public ?string $source = null;
}
