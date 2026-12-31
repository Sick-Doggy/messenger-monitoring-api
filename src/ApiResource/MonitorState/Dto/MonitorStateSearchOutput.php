<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Output POST /api/states/search — strona historii dla listy wystąpień.
 * POST nie ma Hydra-paginacji, więc totalItems wraca w wrapperze.
 */
final class MonitorStateSearchOutput
{
    #[Groups(['monitor-state:read'])]
    public int $totalItems = 0;

    /**
     * @var list<MonitorStateOutput>
     */
    #[Groups(['monitor-state:read'])]
    public array $items = [];

    /**
     * @param list<MonitorStateOutput> $items
     */
    public static function from(array $items, int $totalItems): self
    {
        $output = new self();
        $output->items = $items;
        $output->totalItems = $totalItems;

        return $output;
    }
}
