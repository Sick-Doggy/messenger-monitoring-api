<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerHeartbeat\Dto;

use App\ApiResource\WorkerHeartbeat\Document\Phase;
use App\Attribute\FilterParam\FilterParam;

/**
 * Read-input zasobu WorkerHeartbeat: filtry + paginacja historii znaków życia jednego workera.
 * Martwa struktura (readonly) — parsowanie z requestu robi State\WorkerHeartbeatFilterFactory,
 * mapowanie na kryteria Mongo robi Repository\WorkerHeartbeatRepository, dokumentację OpenAPI
 * generuje FilterParametersMetadataFactory z #[FilterParam].
 *
 * workerId pochodzi z URI (/api/workers/{workerId}/heartbeats), nie z query — bez #[FilterParam].
 * Pola paginacji (page, itemsPerPage) dokumentuje sam API Platform z metadanych paginacji.
 */
final class WorkerHeartbeatFilter
{
    public readonly string $workerId;

    /**
     * Filtr wielowartościowy; znak życia musi mieć jedną z podanych faz (OR).
     *
     * @var list<string>
     */
    #[FilterParam(
        schema: ['type' => 'array', 'items' => ['type' => 'string', 'enum' => Phase::VALUES]],
        description: 'Faza znaku życia; wiele wartości = dowolna z nich (OR). ?phase[]=stopping&phase[]=stopped lub ?phase=stopping,stopped.',
    )]
    public readonly array $phase;

    #[FilterParam(
        schema: ['type' => 'integer', 'enum' => [0, 1]],
        description: '1 = tylko znaki życia idle (worker bez aktywnych wiadomości), 0 = tylko z aktywnością. Brak = wszystkie.',
    )]
    public readonly ?bool $isIdle;

    /**
     * Dolna granica zakresu dat (incl., mikrosekundy od epoki) na occurredAt.
     */
    public readonly ?int $occurredAfter;

    /**
     * Górna granica zakresu dat (incl., mikrosekundy od epoki) na occurredAt.
     */
    public readonly ?int $occurredBefore;

    public readonly int $page;

    public readonly int $itemsPerPage;

    /**
     * @param list<string> $phase
     */
    public function __construct(
        string $workerId,
        array $phase = [],
        ?bool $isIdle = null,
        ?int $occurredAfter = null,
        ?int $occurredBefore = null,
        int $page = 1,
        int $itemsPerPage = 25,
    ) {
        $this->workerId = $workerId;
        $this->phase = $phase;
        $this->isIdle = $isIdle;
        $this->occurredAfter = $occurredAfter;
        $this->occurredBefore = $occurredBefore;
        $this->page = $page;
        $this->itemsPerPage = $itemsPerPage;
    }
}
