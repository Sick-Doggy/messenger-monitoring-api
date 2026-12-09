<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Document;

use App\ApiResource\Worker\Repository\WorkerRepository;
use Doctrine\ODM\MongoDB\Event\PreUpdateEventArgs;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;
use Doctrine\ODM\MongoDB\Mapping\Attribute\HasLifecycleCallbacks;
use Doctrine\ODM\MongoDB\Mapping\Attribute\PrePersist;
use Doctrine\ODM\MongoDB\Mapping\Attribute\PreUpdate;

/**
 * Instancja workera Messenger (consumer), zgłaszana przez bibliotekę monitorującą.
 *
 * - workerId jest _id dokumentu (uuid v4 nadawany przez workera, klucz korelacji i upsertu),
 * - startedAt trzymamy jako string (kontrakt: RFC3339 z mikrosekundami), a startedAtTs
 *   (mikrosekundy od epoki) służy do filtrów zakresu dat — BSON Date ma tylko milisekundy,
 * - stoppedAt: null = worker żyje (zgłasza się); string = moment zamknięcia,
 * - queueNames: null = worker nie zgłasza nazw kolejek.
 */
#[ODM\Document(collection: 'workers', repositoryClass: WorkerRepository::class)]
// filtr ?application= + zakres dat (startedAtTs)
#[ODM\Index(keys: ['application' => 'asc', 'startedAtTs' => 'asc'])]
// filtr ?transport= (multikey na tablicy transports) + zakres dat
#[ODM\Index(keys: ['transports' => 'asc', 'startedAtTs' => 'asc'])]
// filtr ?alive= (stoppedAt null/ne null)
#[ODM\Index(keys: ['stoppedAt' => 'asc'])]
// sort kolekcji createdAt desc
#[ODM\Index(keys: ['createdAt' => 'asc'])]
#[HasLifecycleCallbacks]
final class Worker
{
    public const STARTED_AT_MESSAGE = 'startedAt musi być istniejącą datą RFC3339, np. 2026-12-05T10:00:00.123456+00:00.';

    #[ODM\Id(strategy: 'none', type: 'string')]
    private ?string $id = null;

    #[ODM\Field(type: 'string')]
    private string $hostname;

    #[ODM\Field(type: 'int')]
    private int $pid;

    /** @var list<string> */
    #[ODM\Field(type: 'collection')]
    private array $transports = [];

    /** @var list<string>|null */
    #[ODM\Field(type: 'collection', nullable: true)]
    private ?array $queueNames = null;

    #[ODM\Field(type: 'string')]
    private string $application;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $environment;

    /** @var list<string> */
    #[ODM\Field(type: 'collection')]
    private array $busNames = [];

    #[ODM\Field(type: 'string')]
    private string $startedAt;

    #[ODM\Field(type: 'int')]
    private int $startedAtTs;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $stoppedAt = null;

    #[ODM\Field(type: 'date_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ODM\Field(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @param list<string>      $transports
     * @param list<string>|null $queueNames
     * @param list<string>      $busNames
     *
     * @throws \InvalidArgumentException gdy startedAt lub stoppedAt nie jest poprawną datą
     */
    public function __construct(
        string $workerId,
        string $hostname,
        int $pid,
        array $transports,
        string $application,
        string $startedAt,
        ?array $queueNames = null,
        ?string $environment = null,
        array $busNames = [],
        ?string $stoppedAt = null,
    ) {
        $this->id = $workerId;
        $this->hostname = $hostname;
        $this->pid = $pid;
        $this->transports = $transports;
        $this->queueNames = $queueNames;
        $this->application = $application;
        $this->environment = $environment;
        $this->busNames = $busNames;
        $this->setStartedAt($startedAt);
        $this->setStoppedAt($stoppedAt);
        $this->createdAt = new \DateTimeImmutable();
    }

    #[PrePersist]
    public function prePersist(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
    }

    #[PreUpdate]
    public function preUpdate(PreUpdateEventArgs $event): void
    {
        $this->touch();

        $documentManager = $event->getDocumentManager();
        $documentManager->getUnitOfWork()->recomputeSingleDocumentChangeSet(
            $documentManager->getClassMetadata(self::class),
            $this,
        );
    }

    /** workerId jest identyfikatorem technicznym (_id dokumentu). */
    public function getWorkerId(): ?string
    {
        return $this->id;
    }

    public function getHostname(): string
    {
        return $this->hostname;
    }

    public function getPid(): int
    {
        return $this->pid;
    }

    /** @return list<string> */
    public function getTransports(): array
    {
        return $this->transports;
    }

    /** @return list<string>|null */
    public function getQueueNames(): ?array
    {
        return $this->queueNames;
    }

    public function getApplication(): string
    {
        return $this->application;
    }

    public function getEnvironment(): ?string
    {
        return $this->environment;
    }

    /** @return list<string> */
    public function getBusNames(): array
    {
        return $this->busNames;
    }

    public function getStartedAt(): string
    {
        return $this->startedAt;
    }

    public function getStartedAtTs(): int
    {
        return $this->startedAtTs;
    }

    public function getStoppedAt(): ?string
    {
        return $this->stoppedAt;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setHostname(string $hostname): void
    {
        $this->hostname = $hostname;
    }

    public function setPid(int $pid): void
    {
        $this->pid = $pid;
    }

    /** @param list<string> $transports */
    public function setTransports(array $transports): void
    {
        $this->transports = $transports;
    }

    /** @param list<string>|null $queueNames */
    public function setQueueNames(?array $queueNames): void
    {
        $this->queueNames = $queueNames;
    }

    public function setApplication(string $application): void
    {
        $this->application = $application;
    }

    public function setEnvironment(?string $environment): void
    {
        $this->environment = $environment;
    }

    /** @param list<string> $busNames */
    public function setBusNames(array $busNames): void
    {
        $this->busNames = $busNames;
    }

    /**
     * @throws \InvalidArgumentException gdy startedAt nie jest poprawną datą
     */
    public function setStartedAt(string $startedAt): void
    {
        $this->startedAt = $startedAt;
        $this->startedAtTs = self::toMicroseconds($startedAt);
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

    /**
     * Pełne nadpisanie danych workera (upsert/PUT). workerId się nie zmienia.
     *
     * @param list<string>      $transports
     * @param list<string>|null $queueNames
     * @param list<string>      $busNames
     *
     * @throws \InvalidArgumentException gdy startedAt/stoppedAt nie są poprawnymi datami
     */
    public function updateDefinition(
        string $hostname,
        int $pid,
        array $transports,
        ?array $queueNames,
        string $application,
        ?string $environment,
        array $busNames,
        string $startedAt,
        ?string $stoppedAt,
    ): void {
        $this->hostname = $hostname;
        $this->pid = $pid;
        $this->transports = $transports;
        $this->queueNames = $queueNames;
        $this->application = $application;
        $this->environment = $environment;
        $this->busNames = $busNames;
        $this->setStartedAt($startedAt);
        $this->setStoppedAt($stoppedAt);
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Ścisłe parsowanie timestampu (RFC3339): YYYY-MM-DDTHH:MM:SS, opcjonalny ułamek do 6 cyfr,
     * strefa Z albo ±HH:MM. Data nieistniejąca (np. 2026-02-30, miesiąc 13, godzina 25) = null.
     * Jedyne miejsce tej reguły — używa go walidacja DTO (422) i liczenie startedAtTs/stoppedAt.
     */
    public static function parseTimestamp(string $value): ?\DateTimeImmutable
    {
        // createFromFormat('P') przyjąłby też +0100 — RFC3339 wymaga dwukropka
        if (1 !== preg_match('/(Z|[+-]\d{2}:\d{2})$/', $value)) {
            return null;
        }

        foreach (['!Y-m-d\TH:i:sP', '!Y-m-d\TH:i:s.uP'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);

            // getLastErrors() !== false = ostrzeżenia, np. "The parsed date was invalid" dla 30 lutego
            if (false !== $date && false === \DateTimeImmutable::getLastErrors()) {
                return $date;
            }
        }

        return null;
    }

    private static function toMicroseconds(string $value): int
    {
        $date = self::parseTimestamp($value);

        if (null === $date) {
            throw new \InvalidArgumentException(sprintf('"%s" nie jest poprawną datą RFC3339.', $value));
        }

        return (int) $date->format('Uu'); // sekundy + 6 cyfr mikrosekund
    }
}
