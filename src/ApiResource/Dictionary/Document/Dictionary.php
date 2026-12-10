<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Document;

use App\ApiResource\Dictionary\Repository\DictionaryRepository;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;

/**
 * Jeden wpis słownika budowanego w locie przy zapisie MonitorState (POST/PUT/PATCH).
 *
 * - _id = md5(typ + znormalizowana wartość) — jeden wpis na „payu" i „PayU" (klucz naturalny,
 *   analogia do normalizacji kluczy); wpisy pisane wyłącznie przez DictionarySynchronizer,
 *   kolekcja nie jest edytowalna przez API (tylko GET kolekcji),
 * - value = oryginalna wartość z pierwszego wystąpienia (po trimie), normal = klucz porównawczy,
 * - applications = lista aplikacji (znormalizowanych), w których wartość wystąpiła — dzięki temu
 *   dropdowny działają per aplikacja (`?application=`) bez duplikowania wpisów per para,
 * - count = liczba unikalnych stanów, które przyniosły wartość (duplikaty raportów nie liczą się),
 * - lastSeenAtTs = occurredAtTs (mikrosekundy) ostatniego stanu przynoszącego wartość —
 *   int, bo BSON Date ma tylko milisekundy (patrz CONVENTIONS.md, Filtry zakresu dat).
 */
#[ODM\Document(collection: 'dictionaries', repositoryClass: DictionaryRepository::class)]
// sort kolekcji (popularność): typ + count desc
#[ODM\Index(keys: ['type' => 'asc', 'count' => 'desc'])]
// filtr ?application= (lista multikey)
#[ODM\Index(keys: ['type' => 'asc', 'applications' => 'asc'])]
// filtr ?search= (prefiks po wartości znormalizowanej)
#[ODM\Index(keys: ['type' => 'asc', 'normal' => 'asc'])]
final class Dictionary
{
    #[ODM\Id(strategy: 'none', type: 'string')]
    private ?string $id = null;

    #[ODM\Field(type: 'string', enumType: DictionaryType::class, nullable: true)]
    private ?DictionaryType $type = null;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $value = null;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $normal = null;

    /** @var list<string> */
    #[ODM\Field(type: 'collection')]
    private array $applications = [];

    #[ODM\Field(type: 'int')]
    private int $count = 0;

    #[ODM\Field(type: 'int', nullable: true)]
    private ?int $lastSeenAtTs = null;

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getType(): ?DictionaryType
    {
        return $this->type;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function getNormal(): ?string
    {
        return $this->normal;
    }

    /** @return list<string> */
    public function getApplications(): array
    {
        return $this->applications;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function getLastSeenAtTs(): ?int
    {
        return $this->lastSeenAtTs;
    }

    /**
     * Klucz porównawczy wartości słownika: lower + trim. „PayU" i „payu " to jeden wpis.
     * Jedyne miejsce tej reguły — używa go synchronizator, repozytorium (filtry) i klucz _id.
     */
    public static function normalize(?string $value): string
    {
        if (null === $value) {
            return '';
        }

        return mb_strtolower(mb_trim($value));
    }

    /** Identyfikator wpisu słownika (=_id): typ + wartość znormalizowana. */
    public static function id(DictionaryType $type, string $normal): string
    {
        return md5($type->value.'|'.$normal);
    }
}
