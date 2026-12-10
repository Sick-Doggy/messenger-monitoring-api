<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\ApiResource\Dictionary\Document\DictionaryType;
use App\ApiResource\Dictionary\Dto\DictionaryFilter;
use App\ApiResource\Dictionary\Dto\DictionaryOutput;
use App\ApiResource\Dictionary\State\DictionaryCollectionProvider;

/**
 * Słowniki budowane w locie przy zapisie MonitorState. Jeden dokument ODM
 * (Document\Dictionary, kolekcja „dictionaries"), cztery operacje GET kolekcji,
 * rozróżniane polem type w dokumencie i extraProperties['type'] w operacji.
 *
 * Tylko odczyt — słownik jest pochodną stanów, nie czymś edytowalnym (zapis robi
 * State\DictionarySynchronizer z procesorów MonitorState). Filtry wspólne:
 * ?application= (wpis widziony w wskazanej aplikacji) i ?search= (prefiks wartości).
 */
#[ApiResource(shortName: 'DictionaryApplication', operations: [
    new GetCollection(
        uriTemplate: '/dictionary-applications',
        input: false,
        output: DictionaryOutput::class,
        provider: DictionaryCollectionProvider::class,
        normalizationContext: ['groups' => ['dictionary:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => DictionaryFilter::class, 'type' => DictionaryType::Application->value],
        openapi: new OpenApiOperation(summary: 'Słownik aplikacji budowany automatycznie z MonitorState (sortowane wg liczby wystąpień).'),
    ),
])]
#[ApiResource(shortName: 'DictionaryTransport', operations: [
    new GetCollection(
        uriTemplate: '/dictionary-transports',
        input: false,
        output: DictionaryOutput::class,
        provider: DictionaryCollectionProvider::class,
        normalizationContext: ['groups' => ['dictionary:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => DictionaryFilter::class, 'type' => DictionaryType::Transport->value],
        openapi: new OpenApiOperation(summary: 'Słownik transportów (MonitorState.transportName) budowany automatycznie.'),
    ),
])]
#[ApiResource(shortName: 'DictionaryBus', operations: [
    new GetCollection(
        uriTemplate: '/dictionary-buses',
        input: false,
        output: DictionaryOutput::class,
        provider: DictionaryCollectionProvider::class,
        normalizationContext: ['groups' => ['dictionary:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => DictionaryFilter::class, 'type' => DictionaryType::Bus->value],
        openapi: new OpenApiOperation(summary: 'Słownik busów (MonitorState.busName) budowany automatycznie.'),
    ),
])]
#[ApiResource(shortName: 'DictionaryEnvironment', operations: [
    new GetCollection(
        uriTemplate: '/dictionary-environments',
        input: false,
        output: DictionaryOutput::class,
        provider: DictionaryCollectionProvider::class,
        normalizationContext: ['groups' => ['dictionary:read']],
        paginationClientItemsPerPage: true,
        extraProperties: ['filter' => DictionaryFilter::class, 'type' => DictionaryType::Environment->value],
        openapi: new OpenApiOperation(summary: 'Słownik środowisk (MonitorState.environment) budowany automatycznie.'),
    ),
])]
final class Dictionary
{
    #[ApiProperty(identifier: true)]
    public string $id;
}
