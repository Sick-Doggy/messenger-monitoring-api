<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\Event;

use App\ApiResource\MonitorState\Document\MonitorState;

/**
 * Sygnał: stan MonitorState został poprawnie zapisany (POST, PUT, PATCH).
 *
 * Nadawca: procesory zapisu stanu — po udanym flush/upsecie, NIE przy duplikacie raportu
 * (ten sam klucz naturalny to brak zapisu nowego wpisu).
 *
 * Odbiorcy (słowniki) sami decydują, czym reagują: przy zapisie aktualizującym
 * previousValues pozwala pomijać przypadki bez zmiany pól słownikowych.
 */
final class MonitorStateSaved
{
    /**
     * @param list<string>|null $previousValues surowe wartości słownikowe sprzed zapisu
     *                                          [application, environment, busName, transportName] (mogą być '' dla null);
     *                                          null = stan dopiero co utworzony (POST). Konsumenci normalizują sami,
     *                                          jak im pasuje — event nie zna ich semantyki porównawczej.
     */
    public function __construct(
        public readonly MonitorState $state,
        public readonly ?array $previousValues = null,
    ) {
    }

    /** Zapis aktualizował istniejący stan (PUT/PATCH), a nie tworzył nowy (POST). */
    public function isStateUpdate(): bool
    {
        return null !== $this->previousValues;
    }
}
