<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\MonitorState\Dto\MonitorStateOutput;
use App\ApiResource\MonitorState\Dto\MonitorStateSearchInput;
use App\ApiResource\MonitorState\Dto\MonitorStateSearchOutput;
use App\ApiResource\MonitorState\Repository\MonitorStateRepository;

/**
 * Search po liście wystąpień (POST /api/states/search) — nic nie zapisuje, tylko czyta.
 * OccurrenceIds są już zwalidowane (uuid, ≤ 100); sort od najnowszego, jak w historii zagnieżdżonej.
 *
 * @implements ProcessorInterface<MonitorStateSearchInput, MonitorStateSearchOutput>
 */
final class SearchMonitorStatesProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly MonitorStateRepository $states,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): MonitorStateSearchOutput
    {
        $items = array_map(
            static fn ($state): MonitorStateOutput => MonitorStateOutput::fromState($state),
            $this->states->searchIn($data),
        );

        return MonitorStateSearchOutput::from($items, $this->states->countIn($data));
    }
}
