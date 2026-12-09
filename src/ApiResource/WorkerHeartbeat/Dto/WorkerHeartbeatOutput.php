<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Dto;

use ApiPlatform\Metadata\ApiProperty;
use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Output dla wszystkich operacji odczytu i zapisu zasobu WorkerHeartbeat.
 */
final class WorkerHeartbeatOutput
{
    #[Groups(['worker-heartbeat:read'])]
    #[ApiProperty(identifier: true)]
    public string $id = '';

    #[Groups(['worker-heartbeat:read'])]
    public string $workerId = '';

    #[Groups(['worker-heartbeat:read'])]
    public string $phase = '';

    /** @var list<string> */
    #[Groups(['worker-heartbeat:read'])]
    public array $busNames = [];

    #[Groups(['worker-heartbeat:read'])]
    public string $occurredAt = '';

    #[Groups(['worker-heartbeat:read'])]
    public bool $isIdle = false;

    #[Groups(['worker-heartbeat:read'])]
    public ?string $stoppedAt = null;

    public static function fromHeartbeat(WorkerHeartbeat $heartbeat): self
    {
        $output = new self();
        $output->id = $heartbeat->getId();
        $output->workerId = $heartbeat->getWorkerId();
        $output->phase = $heartbeat->getPhase()->value;
        $output->busNames = $heartbeat->getBusNames();
        $output->occurredAt = $heartbeat->getOccurredAt();
        $output->isIdle = $heartbeat->getIsIdle();
        $output->stoppedAt = $heartbeat->getStoppedAt();

        return $output;
    }
}
