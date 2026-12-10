<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Document;

use App\ApiResource\WorkerProfile\Repository\WorkerProfileRepository;
use Doctrine\ODM\MongoDB\Event\PreUpdateEventArgs;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;
use Doctrine\ODM\MongoDB\Mapping\Attribute\HasLifecycleCallbacks;
use Doctrine\ODM\MongoDB\Mapping\Attribute\PrePersist;
use Doctrine\ODM\MongoDB\Mapping\Attribute\PreUpdate;

/**
 * Deklaracja profilu workerów: ile procesów MA działać w składzie transportu
 * (application + environment + transportGroup) i po jak długiej ciszy uznać je za martwe.
 *
 * - _id dokumentu = hash klucza naturalnego (application + environment + znormalizowana
 *   transportGroup) — identyfikator nie jest nadawany przez klienta, wynika z danych,
 *   przez co nie da się utworzyć duplikatu profilu,
 * - transportGroup jest normalizowany obowiązkowo: posortowany rosnąco + bez duplikatów
 *   (to ta normalizacja gwarantuje, że ten sam skład = ten sam identyfikator),
 * - lostAfterSeconds: null = stosuj globalny threshold store'a (parametr w env),
 * - source: informacja o pochodzeniu deklaracji (manual | supervisor | docker | ci).
 */
#[ODM\Document(collection: 'worker_profiles', repositoryClass: WorkerProfileRepository::class)]
// filtr ?application= + sort kolekcji createdAt desc
#[ODM\Index(keys: ['application' => 'asc', 'createdAt' => 'asc'])]
// filtr ?environment=
#[ODM\Index(keys: ['environment' => 'asc'])]
// filtr ?source=
#[ODM\Index(keys: ['source' => 'asc'])]
// filtr ?transport= (multikey na tablicy transportGroup)
#[ODM\Index(keys: ['transportGroup' => 'asc'])]
#[HasLifecycleCallbacks]
final class WorkerProfile
{
    /** Dozwolone wartości source (odkąd ktoś zadeklarował ten profil). */
    public const SOURCES = ['manual', 'supervisor', 'docker', 'ci'];

    #[ODM\Id(strategy: 'none', type: 'string')]
    private ?string $id = null;

    #[ODM\Field(type: 'string')]
    private string $application;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $environment;

    /** @var list<string> */
    #[ODM\Field(type: 'collection')]
    private array $transportGroup = [];

    #[ODM\Field(type: 'int')]
    private int $expectedCount;

    #[ODM\Field(type: 'int', nullable: true)]
    private ?int $lostAfterSeconds;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $source;

    #[ODM\Field(type: 'date_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ODM\Field(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Konstruktor normalizuje: transportGroup sortuje rosnąco, usuwa duplikaty
     * i wylicza _id z klucza naturalnego. environment null traktowany jako '' w kluczu.
     *
     * @param list<string> $transportGroup
     */
    public function __construct(
        string $application,
        ?string $environment,
        array $transportGroup,
        int $expectedCount,
        ?int $lostAfterSeconds,
        ?string $source = null,
    ) {
        $this->application = $application;
        $this->environment = $environment;
        $this->transportGroup = self::normalizeGroup($transportGroup);
        $this->expectedCount = $expectedCount;
        $this->lostAfterSeconds = $lostAfterSeconds;
        $this->source = $source;
        $this->id = self::profileId($application, $environment, $transportGroup);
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

    /**
     * Identyfikator techniczny (_id dokumentu) = hash klucza naturalnego.
     * Jedyne miejsce reguły — używają go konstruktor, upsert i weryfikacja PUT.
     *
     * @param list<string> $transportGroup
     */
    public static function profileId(string $application, ?string $environment, array $transportGroup): string
    {
        return md5(implode("\0", array_merge(
            [$application, $environment ?? ''],
            self::normalizeGroup($transportGroup),
        )));
    }

    /**
     * Normalizacja kluczowej części identyfikatora: posortowana rosnąco, bez duplikatów, lista.
     *
     * @param list<string> $transportGroup
     *
     * @return list<string>
     */
    public static function normalizeGroup(array $transportGroup): array
    {
        $group = array_values(array_unique($transportGroup));
        sort($group, SORT_STRING);

        return $group;
    }

    public function getProfileId(): ?string
    {
        return $this->id;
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
    public function getTransportGroup(): array
    {
        return $this->transportGroup;
    }

    public function getExpectedCount(): int
    {
        return $this->expectedCount;
    }

    public function getLostAfterSeconds(): ?int
    {
        return $this->lostAfterSeconds;
    }

    public function getSource(): ?string
    {
        return $this->source;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Pełne nadpisanie deklaracji (upsert/PUT). Klucz naturalny (application,
     * environment, transportGroup) jest nietykalny — procesor weryfikuje, że
     * dane w ciele dają ten sam identyfikator co URI; zmiana klucza = inny profil.
     */
    public function updateDefinition(int $expectedCount, ?int $lostAfterSeconds, ?string $source): void
    {
        $this->expectedCount = $expectedCount;
        $this->lostAfterSeconds = $lostAfterSeconds;
        $this->source = $source;
    }

    public function setExpectedCount(int $expectedCount): void
    {
        $this->expectedCount = $expectedCount;
    }

    public function setLostAfterSeconds(?int $lostAfterSeconds): void
    {
        $this->lostAfterSeconds = $lostAfterSeconds;
    }

    public function setSource(?string $source): void
    {
        $this->source = $source;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
