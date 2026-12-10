<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Dictionary\Document\Dictionary;
use App\ApiResource\Dictionary\Document\DictionaryType;
use App\ApiResource\Dictionary\Dto\DictionaryOutput;
use App\ApiResource\Dictionary\Repository\DictionaryRepository;
use App\State\CollectionPaginator;

/**
 * Odczyt słownika danego typu (GET /api/dictionary-*): typ rozpoznawany z
 * extraProperties operacji (atrybut zasobu ustawia 'type'), reszta jak w standardzie:
 * FilterFactory → repozytorium → paginator (offset).
 *
 * @implements ProviderInterface<CollectionPaginator<DictionaryOutput>>
 */
final class DictionaryCollectionProvider implements ProviderInterface
{
    public function __construct(
        private readonly DictionaryRepository $repository,
        private readonly DictionaryFilterFactory $filterFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CollectionPaginator
    {
        $type = DictionaryType::from((string) ($operation->getExtraProperties()['type'] ?? ''));

        $filter = $this->filterFactory->fromContext($context);

        $entries = array_map(
            static fn (Dictionary $dictionary): DictionaryOutput => DictionaryOutput::fromDictionary($dictionary),
            $this->repository->search($type, $filter),
        );

        $totalItems = $this->repository->countBy($type, $filter);

        return new CollectionPaginator($entries, $totalItems, $filter->page, $filter->itemsPerPage);
    }
}
