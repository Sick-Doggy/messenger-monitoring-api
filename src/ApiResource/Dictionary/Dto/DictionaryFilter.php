<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Dto;

use App\Attribute\FilterParam\FilterParam;

/**
 * Read-input zasobów słownikowych: filtry + paginacja. Martwa struktura (readonly) —
 * parsowanie z requestu robi State\DictionaryFilterFactory, mapowanie na kryteria Mongo
 * robi Repository\DictionaryRepository, dokumentację OpenAPI generuje FilterParametersMetadataFactory.
 */
final class DictionaryFilter
{
    #[FilterParam(
        schema: ['type' => 'string'],
        description: 'Wpis musi wystąpić w wskazanej aplikacji (wielkość liter i spacje bez znaczenia).',
    )]
    public readonly ?string $application;

    #[FilterParam(
        schema: ['type' => 'string'],
        description: 'Prefiks wartości (bez znaczenia wielkość liter), np. ?search=pay dopasuje PayU.',
    )]
    public readonly ?string $search;

    public readonly int $page;

    public readonly int $itemsPerPage;

    public function __construct(
        ?string $application = null,
        ?string $search = null,
        int $page = 1,
        int $itemsPerPage = 25,
    ) {
        $this->application = $application;
        $this->search = $search;
        $this->page = $page;
        $this->itemsPerPage = $itemsPerPage;
    }
}
