<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Input dla POST /api/states/search — historia stanów dla listy wystąpień (read-via-POST).
 * Walidacja (Default): occurrenceIds wymagane, niepuste, uuid, ≤ 100; paginacja w szerokości 1-100.
 * stage/application bez walidacji — jak w filtrze query (?stage=nieznany → pusta lista, nie 422).
 */
final class MonitorStateSearchInput
{
    /**
     * @var list<string>
     */
    #[Groups(['monitor-state:search'])]
    #[Assert\NotBlank]
    #[Assert\Count(max: 100)]
    #[Assert\All(constraints: [new Assert\Uuid()])]
    public array $occurrenceIds = [];

    /**
     * @var list<string>
     */
    #[Groups(['monitor-state:search'])]
    public array $stage = [];

    #[Groups(['monitor-state:search'])]
    public ?string $application = null;

    #[Groups(['monitor-state:search'])]
    #[Assert\Range(min: 1)]
    public int $page = 1;

    #[Groups(['monitor-state:search'])]
    #[Assert\Range(min: 1, max: 100)]
    public int $itemsPerPage = 25;
}
