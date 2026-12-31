<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\Repository;

use App\ApiResource\MonitorState\Document\MonitorState;
use App\ApiResource\MonitorState\Dto\MonitorStateFilter;
use App\ApiResource\MonitorState\Dto\MonitorStateSearchInput;
use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

/**
 * @extends DocumentRepository<MonitorState>
 */
final class MonitorStateRepository extends DocumentRepository
{
    /**
     * Zapis nowego stanu albo zwrot istniejącego, jeśli ten sam stan był już zgłoszony.
     *
     * Jedna operacja findAndModify z upsertem po kluczu naturalnym (occurrenceId + stage +
     * occurredAtTs + application) — ponowne zgłoszenie nie tworzy duplikatu. Przy równoczesnych
     * identycznych zgłoszeniach dodatkowo chroni unikalny indeks z mapowania dokumentu.
     */
    public function createOrGet(MonitorState $state): MonitorState
    {
        $queryBuilder = $this->naturalKey($this->createQueryBuilder()->findAndUpdate(), $state)
            ->upsert()
            ->returnNew()
            ->field('id')->setOnInsert($state->getId())
            ->field('occurredAt')->setOnInsert($state->getOccurredAt())
            ->field('environment')->setOnInsert($state->getEnvironment())
            ->field('busName')->setOnInsert($state->getBusName())
            ->field('transportName')->setOnInsert($state->getTransportName())
            ->field('handlerName')->setOnInsert($state->getHandlerName())
            ->field('errorClass')->setOnInsert($state->getErrorClass())
            ->field('errorMessage')->setOnInsert($state->getErrorMessage());

        $stored = $queryBuilder->getQuery()->execute();
        \assert($stored instanceof MonitorState);

        return $stored;
    }

    /**
     * Czy stan o tym kluczu naturalnym już istnieje (duplikat raportu) — słowniki liczą
     * tylko stany nowe, więc createOrGet() nie może pompować liczników.
     */
    public function hasSameKey(MonitorState $state): bool
    {
        return null !== $this->naturalKey($this->createQueryBuilder(), $state)
            ->getQuery()
            ->getSingleResult();
    }

    /** Czy inny wpis tego wystąpienia ma już ten sam klucz naturalny (PUT/PATCH → 409). */
    public function hasOtherWithSameKey(MonitorState $state): bool
    {
        return null !== $this->naturalKey($this->createQueryBuilder(), $state)
            ->field('id')->notEqual($state->getId())
            ->getQuery()
            ->getSingleResult();
    }

    /** Wpis tylko wtedy, gdy należy do wskazanego wystąpienia (zagnieżdżone URI). */
    public function findInMonitor(string $occurrenceId, string $id): ?MonitorState
    {
        return $this->findOneBy(['id' => $id, 'occurrenceId' => $occurrenceId]);
    }

    /**
     * Strona historii: sort od najnowszego occurredAtTs desc (patrz CONVENTIONS.md, Paginacja),
     * filtr wg MonitorStateFilter, paginacja offset.
     *
     * @return list<MonitorState>
     */
    public function search(MonitorStateFilter $filter): array
    {
        /** @var list<MonitorState> $states */
        $states = $this->findBy(
            $this->criteriaFor([$filter->occurrenceId], $filter->stage, $filter->application),
            ['occurredAtTs' => 'desc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $states;
    }

    /**
     * Liczba stanów pasujących do filtra (totalItems).
     */
    public function countBy(MonitorStateFilter $filter): int
    {
        return $this->countOf($this->criteriaFor([$filter->occurrenceId], $filter->stage, $filter->application));
    }

    /**
     * Strona historii dla listy wystąpień (POST /api/states/search): sort od najnowszego
     * occurredAtTs desc (patrz CONVENTIONS.md, Paginacja), filtry jak w zagnieżdżonej historii.
     *
     * @return list<MonitorState>
     */
    public function searchIn(MonitorStateSearchInput $filter): array
    {
        /** @var list<MonitorState> $states */
        $states = $this->findBy(
            $this->criteriaFor($filter->occurrenceIds, $filter->stage, $filter->application),
            ['occurredAtTs' => 'desc'],
            $filter->itemsPerPage,
            ($filter->page - 1) * $filter->itemsPerPage,
        );

        return $states;
    }

    /**
     * Liczba stanów pasujących do kryteriów search (totalItems wrappera).
     */
    public function countIn(MonitorStateSearchInput $filter): int
    {
        return $this->countOf($this->criteriaFor($filter->occurrenceIds, $filter->stage, $filter->application));
    }

    /** Usunięcie całej historii wystąpienia (kaskada przy DELETE Monitora). */
    public function deleteOfMonitor(string $occurrenceId): void
    {
        $this->createQueryBuilder()
            ->remove() // usuwa wszystkie pasujące dokumenty
            ->field('occurrenceId')->equals($occurrenceId)
            ->getQuery()
            ->execute();
    }

    /**
     * Jedyne miejsce mapujące filtry na kryteria zapytania Mongo.
     *
     * @param list<string> $occurrenceIds
     * @param list<string> $stage
     *
     * @return array<string, mixed>
     */
    private function criteriaFor(array $occurrenceIds, array $stage, ?string $application): array
    {
        $criteria = 1 === count($occurrenceIds)
            ? ['occurrenceId' => $occurrenceIds[0]]
            : ['occurrenceId' => ['$in' => $occurrenceIds]];

        if ([] !== $stage) {
            // filtr wielowartościowy: dowolny z podanych etapów (OR)
            $criteria['stage'] = ['$in' => $stage];
        }

        if (null !== $application) {
            $criteria['application'] = $application;
        }

        return $criteria;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function countOf(array $criteria): int
    {
        return (int) $this->getDocumentManager()
            ->getDocumentCollection(MonitorState::class)
            ->countDocuments($criteria);
    }

    /** Jedyne miejsce definiujące klucz naturalny stanu (= unikalny indeks w mapowaniu). */
    private function naturalKey(Builder $queryBuilder, MonitorState $state): Builder
    {
        return $queryBuilder
            ->field('occurrenceId')->equals($state->getOccurrenceId())
            ->field('stage')->equals($state->getStage()->value)
            ->field('occurredAtTs')->equals($state->getOccurredAtTs())
            ->field('application')->equals($state->getApplication());
    }
}
