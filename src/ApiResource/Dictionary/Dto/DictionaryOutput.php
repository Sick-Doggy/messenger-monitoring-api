<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Dto;

use ApiPlatform\Metadata\ApiProperty;
use App\ApiResource\Dictionary\Document\Dictionary;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Output dla GET kolekcji wszystkich słowników (DictionaryApplication/Transport/Bus/Environment).
 * Typ słownika wynika z endpointu — nie dublujemy go w odpowiedzi.
 */
final class DictionaryOutput
{
    #[Groups(['dictionary:read'])]
    #[ApiProperty(identifier: true)]
    public string $id = '';

    #[Groups(['dictionary:read'])]
    public string $value = '';

    /**
     * Aplikacje (znormalizowane), w których wartość wystąpiła.
     *
     * @var list<string>
     */
    #[Groups(['dictionary:read'])]
    public array $applications = [];

    #[Groups(['dictionary:read'])]
    public int $count = 0;

    #[Groups(['dictionary:read'])]
    public string $lastSeenAt = '';

    public static function fromDictionary(Dictionary $dictionary): self
    {
        $output = new self();
        $output->id = (string) $dictionary->getId();
        $output->value = (string) $dictionary->getValue();
        $output->applications = $dictionary->getApplications();
        $output->count = $dictionary->getCount();
        $output->lastSeenAt = self::isoFromTs($dictionary->getLastSeenAtTs());

        return $output;
    }

    /** Mikrosekundy od epoki → RFC3339 z mikrosekundami (konwencja projektu). */
    private static function isoFromTs(?int $ts): string
    {
        if (null === $ts) {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('U.u', sprintf('%d.%06d', intdiv($ts, 1_000_000), $ts % 1_000_000));

        return false === $date ? '' : $date->format('Y-m-d\TH:i:s.uP');
    }
}
