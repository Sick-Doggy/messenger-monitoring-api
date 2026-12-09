<?php

declare(strict_types=1);

namespace App\ApiResource\Worker\Dto;

use App\Attribute\FilterParam\FilterParam;

/**
 * Read-input zasobu Worker: filtry + paginacja. Martwa struktura (readonly)
 * — parsowanie z requestu robi State\WorkerFilterFactory, mapowanie na
 * kryteria Mongo robi Repository\WorkerRepository, dokumentację OpenAPI
 * generuje FilterParametersMetadataFactory z #[FilterParam].
 *
 * Pola paginacji (page, itemsPerPage) są dokumentowane przez sam API Platform
 * z metadanych paginacji — nie opisuje się ich atrybutem.
 */
final class WorkerFilter
{
    #[FilterParam(
        schema: ['type' => 'string'],
        description: 'Aplikacja, w której pracuje worker.',
    )]
    public readonly ?string $application;

    /**
     * Worker musi obsługiwać wszystkie podane transporty (AND: $all na transports).
     *
     * @var list<string>
     */
    #[FilterParam(
        schema: ['type' => 'array', 'items' => ['type' => 'string']],
        description: 'Worker musi obsługiwać wszystkie podane transporty (AND). ?transport[]=task&transport[]=priority lub ?transport=task,priority.',
    )]
    public readonly array $transport;

    #[FilterParam(
        schema: ['type' => 'integer', 'enum' => [0, 1]],
        description: '1 = tylko żyjące workery (stoppedAt: null), 0 = tylko zamknięte. Brak = wszystkie.',
    )]
    public readonly ?bool $alive;

    /**
     * Dolna granica zakresu dat (incl., mikrosekundy od epoki) na startedAt.
     */
    public readonly ?int $startedAfter;

    /**
     * Górna granica zakresu dat (incl., mikrosekundy od epoki) na startedAt.
     */
    public readonly ?int $startedBefore;

    public readonly int $page;

    public readonly int $itemsPerPage;

    /**
     * @param list<string> $transport
     */
    public function __construct(
        ?string $application = null,
        array $transport = [],
        ?bool $alive = null,
        ?int $startedAfter = null,
        ?int $startedBefore = null,
        int $page = 1,
        int $itemsPerPage = 25,
    ) {
        $this->application = $application;
        $this->transport = $transport;
        $this->alive = $alive;
        $this->startedAfter = $startedAfter;
        $this->startedBefore = $startedBefore;
        $this->page = $page;
        $this->itemsPerPage = $itemsPerPage;
    }
}
