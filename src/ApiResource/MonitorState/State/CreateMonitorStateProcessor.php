<?php

declare(strict_types=1);

namespace App\ApiResource\MonitorState\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Monitor\Repository\MonitorRepository;
use App\ApiResource\MonitorState\Document\MonitorState;
use App\ApiResource\MonitorState\Document\Stage;
use App\ApiResource\MonitorState\Dto\MonitorStateInput;
use App\ApiResource\MonitorState\Dto\MonitorStateOutput;
use App\ApiResource\MonitorState\Event\MonitorStateSaved;
use App\ApiResource\MonitorState\Repository\MonitorStateRepository;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Zapis: nowy stan wystąpienia (POST /api/monitors/{occurrenceId}/states).
 * Idempotentny — ponowne zgłoszenie tego samego stanu zwraca istniejący wpis (to samo id).
 *
 * Po zapisie nowego stanu wysyła sygnał MonitorStateSaved; duplikat raportu (ten sam
 * klucz naturalny) nie jest zapisem — bez sygnału. Konsumenci sygnału (słowniki)
 * wyciągnięci do własnych modułów, tu nie ma o nich słowa.
 *
 * @implements ProcessorInterface<MonitorStateInput, MonitorStateOutput>
 */
final class CreateMonitorStateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly MonitorRepository $monitors,
        private readonly MonitorStateRepository $states,
        private readonly EventDispatcherInterface $events,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): MonitorStateOutput
    {
        $occurrenceId = (string) ($uriVariables['occurrenceId'] ?? '');

        if (null === $this->monitors->find($occurrenceId)) {
            throw new NotFoundHttpException('Monitor not found.');
        }

        $state = new MonitorState(
            $occurrenceId,
            Stage::from($data->stage),
            $data->occurredAt,
            $data->application,
            environment: $data->environment,
            busName: $data->busName,
            transportName: $data->transportName,
            handlerName: $data->handlerName,
            errorClass: $data->errorClass,
            errorMessage: $data->errorMessage,
        );

        // sprawdzamy PRZED zapisem — createOrGet nie rozróżnia świeżego insertu od duplikatu
        $isReplay = $this->states->hasSameKey($state);
        $stored = $this->states->createOrGet($state);

        if (!$isReplay) {
            $this->events->dispatch(new MonitorStateSaved($stored));
        }

        return MonitorStateOutput::fromState($stored);
    }
}
