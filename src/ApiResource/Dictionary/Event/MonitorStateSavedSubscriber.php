<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Event;

use App\ApiResource\Dictionary\Document\Dictionary;
use App\ApiResource\Dictionary\State\DictionarySynchronizer;
use App\ApiResource\MonitorState\Document\MonitorState;
use App\ApiResource\MonitorState\Event\MonitorStateSaved;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Reaguje na zapis MonitorState zasileniem słowników. Cała wiedza słownikowa siedzi w
 * przestrzeni Dictionary: State tylko sygnalizuje zapis (MonitorStateSaved), decyzję
 * „czy i co zasilamy" podejmuje ten subscriber:
 * - POST (stan nowy) → sync zawsze,
 * - PUT/PATCH → sync tylko gdy pole słownikowe realnie się zmieniło
 *   (previousValues z eventu vs wartości po zapisie; sama zmiana occurredAt nie liczy się).
 */
final class MonitorStateSavedSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly DictionarySynchronizer $synchronizer,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [MonitorStateSaved::class => 'onMonitorStateSaved'];
    }

    public function onMonitorStateSaved(MonitorStateSaved $event): void
    {
        if ($event->isStateUpdate()) {
            $previous = array_map(Dictionary::normalize(...), $event->previousValues);

            if ($previous === $this->dictionaryValues($event->state)) {
                return;
            }
        }

        $this->synchronizer->sync($event->state);
    }

    /**
     * Wartości słownikowe stanu (znormalizowane) do porównania przed/po zapisie.
     *
     * @return list<string> [application, environment, busName, transportName]
     */
    private function dictionaryValues(MonitorState $state): array
    {
        return [
            Dictionary::normalize($state->getApplication()),
            Dictionary::normalize($state->getEnvironment()),
            Dictionary::normalize($state->getBusName()),
            Dictionary::normalize($state->getTransportName()),
        ];
    }
}
