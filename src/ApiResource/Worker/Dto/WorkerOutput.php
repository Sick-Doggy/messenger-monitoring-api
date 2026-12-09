<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Dto;

use ApiPlatform\Metadata\ApiProperty;
use App\ApiResource\Worker\Document\Worker;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Output dla wszystkich operacji odczytu i zapisu zasobu Worker.
 */
final class WorkerOutput
{
    #[Groups(['worker:read'])]
    #[ApiProperty(identifier: true)]
    public string $workerId = '';

    #[Groups(['worker:read'])]
    public string $hostname = '';

    #[Groups(['worker:read'])]
    public int $pid = 0;

    /** @var list<string> */
    #[Groups(['worker:read'])]
    public array $transports = [];

    /** @var list<string>|null */
    #[Groups(['worker:read'])]
    public ?array $queueNames = null;

    #[Groups(['worker:read'])]
    public string $application = '';

    #[Groups(['worker:read'])]
    public ?string $environment = null;

    /** @var list<string> */
    #[Groups(['worker:read'])]
    public array $busNames = [];

    #[Groups(['worker:read'])]
    public string $startedAt = '';

    /** null = worker żyje (zgłasza się). */
    #[Groups(['worker:read'])]
    public ?string $stoppedAt = null;

    #[Groups(['worker:read'])]
    public ?\DateTimeImmutable $createdAt = null;

    #[Groups(['worker:read'])]
    public ?\DateTimeImmutable $updatedAt = null;

    public static function fromWorker(Worker $worker): self
    {
        $output = new self();
        $output->workerId = $worker->getWorkerId() ?? '';
        $output->hostname = $worker->getHostname();
        $output->pid = $worker->getPid();
        $output->transports = $worker->getTransports();
        $output->queueNames = $worker->getQueueNames();
        $output->application = $worker->getApplication();
        $output->environment = $worker->getEnvironment();
        $output->busNames = $worker->getBusNames();
        $output->startedAt = $worker->getStartedAt();
        $output->stoppedAt = $worker->getStoppedAt();
        $output->createdAt = $worker->getCreatedAt();
        $output->updatedAt = $worker->getUpdatedAt();

        return $output;
    }
}
