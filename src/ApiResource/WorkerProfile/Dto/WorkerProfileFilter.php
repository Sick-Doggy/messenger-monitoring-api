<?php

declare(strict_types=1);

namespace App\ApiResource\WorkerProfile\Dto;

use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use App\Attribute\FilterParam\FilterParam;

/**
 * Read-input zasobu WorkerProfile: filtry + paginacja. Martwa struktura (readonly)
 * — parsowanie z requestu robi State\WorkerProfileFilterFactory, mapowanie na
 * kryteria Mongo robi Repository\WorkerProfileRepository, dokumentację OpenAPI
 * generuje FilterParametersMetadataFactory z #[FilterParam].
 *
 * Pola paginacji (page, itemsPerPage) są dokumentowane przez sam API Platform
 * z metadanych paginacji — nie opisuje się ich atrybutem.
 */
final class WorkerProfileFilter
{
    #[FilterParam(
        schema: ['type' => 'string'],
        description: 'Aplikacja, której dotyczy profil.',
    )]
    public readonly ?string $application;

    #[FilterParam(
        schema: ['type' => 'string'],
        description: 'Środowisko aplikacji (profil na environment null = brak filtra).',
    )]
    public readonly ?string $environment;

    #[FilterParam(
        schema: ['type' => 'string', 'enum' => WorkerProfile::SOURCES],
        description: 'Pochodzenie deklaracji (manual, supervisor, docker, ci).',
    )]
    public readonly ?string $source;

    /**
     * Profil musi pokrywać wszystkie podane transporty (AND: $all na transportGroup).
     *
     * @var list<string>
     */
    #[FilterParam(
        schema: ['type' => 'array', 'items' => ['type' => 'string']],
        description: 'Profil musi pokrywać wszystkie podane transporty (AND). ?transport[]=task&transport[]=priority lub ?transport=task,priority.',
    )]
    public readonly array $transport;

    public readonly int $page;

    public readonly int $itemsPerPage;

    /**
     * @param list<string> $transport
     */
    public function __construct(
        ?string $application = null,
        ?string $environment = null,
        ?string $source = null,
        array $transport = [],
        int $page = 1,
        int $itemsPerPage = 25,
    ) {
        $this->application = $application;
        $this->environment = $environment;
        $this->source = $source;
        $this->transport = $transport;
        $this->page = $page;
        $this->itemsPerPage = $itemsPerPage;
    }
}
