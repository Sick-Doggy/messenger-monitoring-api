<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Document;

/**
 * Faza cyklu życia workera w momencie zgłoszenia znaku życia.
 */
enum Phase: string
{
    case Running = 'running';
    case Stopping = 'stopping';
    case Stopped = 'stopped';

    /**
     * Wartości wszystkich faz jako stała — atrybuty (walidacja Choice, schema #[FilterParam])
     * przyjmują tylko wyrażenia stałe. Nowy case = dopisać go tutaj.
     */
    public const VALUES = [
        self::Running->value,
        self::Stopping->value,
        self::Stopped->value,
    ];
}
