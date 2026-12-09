<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Dto;

use ApiPlatform\Metadata\ApiProperty;
use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Output dla wszystkich operacji odczytu i zapisu zasobu WorkerProfile.
 */
final class WorkerProfileOutput
{
    /** Hash klucza naturalnego (application + environment + znormalizowana transportGroup). */
    #[Groups(['worker_profile:read'])]
    #[ApiProperty(identifier: true)]
    public string $profileId = '';

    #[Groups(['worker_profile:read'])]
    public string $application = '';

    #[Groups(['worker_profile:read'])]
    public ?string $environment = null;

    /** @var list<string> */
    #[Groups(['worker_profile:read'])]
    public array $transportGroup = [];

    #[Groups(['worker_profile:read'])]
    public int $expectedCount = 0;

    /** null = stosuj globalny threshold store'a (parametr w env konsumenta). */
    #[Groups(['worker_profile:read'])]
    public ?int $lostAfterSeconds = null;

    #[Groups(['worker_profile:read'])]
    public ?string $source = null;

    #[Groups(['worker_profile:read'])]
    public ?\DateTimeImmutable $createdAt = null;

    /** Kontrola świeżości deklaracji. */
    #[Groups(['worker_profile:read'])]
    public ?\DateTimeImmutable $updatedAt = null;

    public static function fromWorkerProfile(WorkerProfile $profile): self
    {
        $output = new self();
        $output->profileId = $profile->getProfileId() ?? '';
        $output->application = $profile->getApplication();
        $output->environment = $profile->getEnvironment();
        $output->transportGroup = $profile->getTransportGroup();
        $output->expectedCount = $profile->getExpectedCount();
        $output->lostAfterSeconds = $profile->getLostAfterSeconds();
        $output->source = $profile->getSource();
        $output->createdAt = $profile->getCreatedAt();
        $output->updatedAt = $profile->getUpdatedAt();

        return $output;
    }
}
