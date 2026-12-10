<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Repository;

use App\ApiResource\Dictionary\Document\Dictionary;
use App\ApiResource\Dictionary\Document\DictionaryType;
use App\ApiResource\Dictionary\Dto\DictionaryFilter;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @extends DocumentRepository<Dictionary>
 */
final class DictionaryRepository extends DocumentRepository
{
    /**
     * Strona słownika danego typu: sort po popularności (count desc, stabilizacja value asc —
     * wyjątek od createdAt desc, patrz CONVENTIONS.md, Paginacja).
     *
     * @return list<Dictionary>
     */
    public function search(DictionaryType $type, DictionaryFilter $filter): array
    {
        /** @var list<Dictionary> $entries */
        $entries = $this->findBy(
            $this->criteria($type, $filter),
            ['count' => 'desc', 'value' => 'asc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $entries;
    }

    /**
     * Liczba wpisów pasujących do filtra (totalItems).
     */
    public function countBy(DictionaryType $type, DictionaryFilter $filter): int
    {
        return (int) $this->getDocumentManager()
            ->getDocumentCollection(Dictionary::class)
            ->countDocuments($this->criteria($type, $filter));
    }

    /**
     * Jedyne miejsce mapujące DictionaryFilter na kryteria zapytania Mongo.
     *
     * @return array<string, mixed>
     */
    private function criteria(DictionaryType $type, DictionaryFilter $filter): array
    {
        $criteria = ['type' => $type->value];

        if (null !== $filter->application) {
            // lista applications jest znormalizowana — filtr też
            $criteria['applications'] = Dictionary::normalize($filter->application);
        }

        if (null !== $filter->search) {
            // prefiks po wartości znormalizowanej (normal jest lower, więc bez flagi „i")
            $criteria['normal'] = ['$regex' => '^'.preg_quote(Dictionary::normalize($filter->search))];
        }

        return $criteria;
    }
}
