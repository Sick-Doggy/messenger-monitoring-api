<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Document;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\WorkerHeartbeat\Repository\WorkerHeartbeatRepository;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;
use Symfony\Component\Uid\Uuid;

/**
 * Znak życia workera (heartbeat) — jeden wpis w historii /api/workers/{workerId}/heartbeats.
 *
 * - id to uuid v4 nadawany przez serwer,
 * - occurredAt trzymamy jako string (kontrakt: RFC3339 z mikrosekundami), a occurredAtTs
 *   (mikrosekundy od epoki) służy do sortowania i filtrów zakresu dat (BSON Date ma tylko ms),
 * - ten sam workerId + phase + occurredAtTs = ten sam wpis (duplikat raportu);
 *   pilnuje tego unikalny indeks i upsert w WorkerHeartbeatRepository::createOrGet(),
 * - stoppedAt ≠ null (faza stopping/stopped) jest przenoszona na rodzica (Worker::setStoppedAt)
 *   w procesorach zapisu.
 */
#[ODM\Document(collection: 'worker_heartbeats', repositoryClass: WorkerHeartbeatRepository::class)]
// klucz naturalny; prefiks workerId + occurredAtTs obsługuje też filtry zakresu z sortowaniem
#[ODM\UniqueIndex(keys: ['workerId' => 'asc', 'phase' => 'asc', 'occurredAtTs' => 'asc'])]
// lista bez filtrów (sort chronologiczny)
#[ODM\Index(keys: ['workerId' => 'asc', 'occurredAtTs' => 'asc'])]
// filtr ?phase=
#[ODM\Index(keys: ['workerId' => 'asc', 'phase' => 'asc', 'occurredAtTs' => 'asc'])]
// filtr ?isIdle=
#[ODM\Index(keys: ['workerId' => 'asc', 'isIdle' => 'asc'])]
final class WorkerHeartbeat
{
    public const OCCURRED_AT_MESSAGE = 'occurredAt musi być istniejącą datą RFC3339, np. 2026-12-05T10:00:05.987654+01:00.';

    #[ODM\Id(strategy: 'none', type: 'string')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $workerId;

    #[ODM\Field(type: 'string', enumType: Phase::class)]
    private Phase $phase;

    /** @var list<string> */
    #[ODM\Field(type: 'collection')]
    private array $busNames = [];

    #[ODM\Field(type: 'string')]
    private string $occurredAt;

    #[ODM\Field(type: 'int')]
    private int $occurredAtTs;

    #[ODM\Field(type: 'bool')]
    private bool $isIdle;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $stoppedAt;

    /**
     * @param list<string> $busNames
     *
     * @throws \InvalidArgumentException gdy occurredAt lub stoppedAt nie jest poprawną datą
     */
    public function __construct(
        string $workerId,
        Phase $phase,
        array $busNames,
        string $occurredAt,
        bool $isIdle,
        ?string $stoppedAt = null,
    ) {
        $this->id = Uuid::v4()->toRfc4122();
        $this->workerId = $workerId;
        $this->replace($phase, $busNames, $occurredAt, $isIdle, $stoppedAt);
    }

    /**
     * Pełne nadpisanie danych wpisu (PUT/PATCH). id i workerId się nie zmieniają.
     *
     * @param list<string> $busNames
     *
     * @throws \InvalidArgumentException gdy occurredAt lub stoppedAt nie jest poprawną datą
     */
    public function replace(Phase $phase, array $busNames, string $occurredAt, bool $isIdle, ?string $stoppedAt): void
    {
        $this->phase = $phase;
        $this->busNames = $busNames;
        $this->occurredAt = $occurredAt;
        $this->occurredAtTs = self::toMicroseconds($occurredAt);
        $this->isIdle = $isIdle;
        $this->setStoppedAt($stoppedAt);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getWorkerId(): string
    {
        return $this->workerId;
    }

    public function getPhase(): Phase
    {
        return $this->phase;
    }

    /** @return list<string> */
    public function getBusNames(): array
    {
        return $this->busNames;
    }

    public function getOccurredAt(): string
    {
        return $this->occurredAt;
    }

    public function getOccurredAtTs(): int
    {
        return $this->occurredAtTs;
    }

    public function getIsIdle(): bool
    {
        return $this->isIdle;
    }

    public function getStoppedAt(): ?string
    {
        return $this->stoppedAt;
    }

    /**
     * @throws \InvalidArgumentException gdy stoppedAt nie jest poprawną datą
     */
    public function setStoppedAt(?string $stoppedAt): void
    {
        if (null !== $stoppedAt) {
            self::toMicroseconds($stoppedAt);
        }

        $this->stoppedAt = $stoppedAt;
    }

    private static function toMicroseconds(string $value): int
    {
        $date = Worker::parseTimestamp($value);

        if (null === $date) {
            throw new \InvalidArgumentException(sprintf('"%s" nie jest poprawną datą RFC3339.', $value));
        }

        return (int) $date->format('Uu');
    }
}
