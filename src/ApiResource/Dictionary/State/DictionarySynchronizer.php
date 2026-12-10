<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\State;

use App\ApiResource\Dictionary\Document\Dictionary;
use App\ApiResource\Dictionary\Document\DictionaryType;
use App\ApiResource\MonitorState\Document\MonitorState;
use Doctrine\ODM\MongoDB\DocumentManager;

/**
 * Buduje słowniki w locie z danych MonitorState (application, environment, busName,
 * transportName). Odpala na sygnał MonitorStateSaved, który nadają procesory zapisu
 * stanu (Event\MonitorStateSavedSubscriber) — State ma zero wiedzy o słownikach.
 * Celowo nie przez lifecycle callback ODM: POST stanu idzie przez findAndModify z upsertem
 * (MonitorStateRepository::createOrGet), który omija UnitOfWork, więc zdarzenia
 * prePersist nie odpalą się; jeden sygnał dla POST i PUT/PATCH jest prostszy niż dwa mechanizmy.
 *
 * Jedno wywołanie = jeden bulkWrite (do 4 upsertów, unordered): $inc count + $set
 * lastSeenAtTs + $addToSet applications + $setOnInsert (value/type). Nie idzie przez UOW
 * — słownik jest statystyką, nie integralnością stanów.
 */
final class DictionarySynchronizer
{
    public function __construct(
        private readonly DocumentManager $documents,
    ) {
    }

    public function sync(MonitorState $state): void
    {
        $operations = [];
        $applications = [Dictionary::normalize($state->getApplication())];

        foreach ($this->entries($state) as [$type, $raw]) {
            if (null === $raw || '' === Dictionary::normalize($raw)) {
                // brak wartości / pusta = nie istnieje wpis słownikowy
                continue;
            }

            $operations[] = $this->upsertOperation($type, $raw, $applications, $state->getOccurredAtTs());
        }

        if ([] === $operations) {
            return;
        }

        $this->documents->getDocumentCollection(Dictionary::class)->bulkWrite($operations, ['ordered' => false]);
    }

    /**
     * @return list<array{DictionaryType, ?string}>
     */
    private function entries(MonitorState $state): array
    {
        return [
            [DictionaryType::Application, $state->getApplication()],
            [DictionaryType::Environment, $state->getEnvironment()],
            [DictionaryType::Bus, $state->getBusName()],
            [DictionaryType::Transport, $state->getTransportName()],
        ];
    }

    /**
     * Kształt operacji dla Collection::bulkWrite(): ['updateOne' => [$filter, $update, $options]].
     *
     * @param list<string> $applications
     *
     * @return array{updateOne: array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, bool>}}
     */
    private function upsertOperation(DictionaryType $type, string $raw, array $applications, int $occurredAtTs): array
    {
        $value = trim($raw);
        $normal = Dictionary::normalize($raw);

        return [
            'updateOne' => [
                ['_id' => Dictionary::id($type, $normal)],
                [
                    '$inc' => ['count' => 1],
                    '$set' => ['lastSeenAtTs' => $occurredAtTs],
                    '$setOnInsert' => ['type' => $type->value, 'value' => $value],
                    '$addToSet' => ['applications' => ['$each' => $applications]],
                ],
                ['upsert' => true],
            ],
        ];
    }
}
