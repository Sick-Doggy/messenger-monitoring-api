<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\Worker\Document\Worker;
use App\ApiResource\Worker\Dto\WorkerOutput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerOutput::class)]
final class WorkerOutputTest extends TestCase
{
    public function testFromWorkerMapsAllFields(): void
    {
        $createdAt = new \DateTimeImmutable('2026-12-05T10:00:00+00:00');
        $updatedAt = new \DateTimeImmutable('2026-12-05T11:00:00+00:00');

        $worker = new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-12-05T10:00:00.123456+01:00',
            queueNames: null,
            environment: 'dev',
            busNames: ['messenger.bus.default'],
        );
        $this->setTimestamps($worker, $createdAt, $updatedAt);

        $output = WorkerOutput::fromWorker($worker);

        self::assertSame('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', $output->workerId);
        self::assertSame('consumer-1', $output->hostname);
        self::assertSame(1234, $output->pid);
        self::assertSame(['task'], $output->transports);
        self::assertNull($output->queueNames);
        self::assertSame('demo-app', $output->application);
        self::assertSame('dev', $output->environment);
        self::assertSame(['messenger.bus.default'], $output->busNames);
        self::assertSame('2026-12-05T10:00:00.123456+01:00', $output->startedAt);
        self::assertNull($output->stoppedAt);
        self::assertSame($createdAt, $output->createdAt);
        self::assertSame($updatedAt, $output->updatedAt);
    }

    public function testDefaultsForOptionalFields(): void
    {
        $worker = new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-12-05T10:00:00+00:00',
        );

        $output = WorkerOutput::fromWorker($worker);

        self::assertNull($output->queueNames);
        self::assertNull($output->environment);
        self::assertSame([], $output->busNames);
        self::assertNull($output->stoppedAt);
    }

    public function testStoppedAtIsPreservedWhenProvided(): void
    {
        $worker = new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-12-05T10:00:00+00:00',
            stoppedAt: '2026-12-05T18:00:00.500000+00:00',
        );

        $output = WorkerOutput::fromWorker($worker);

        self::assertSame('2026-12-05T18:00:00.500000+00:00', $output->stoppedAt);
    }

    public function testInvalidStartedAtIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-02-30T10:00:00+00:00',
        );
    }

    public function testInvalidStoppedAtIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-12-05T10:00:00+00:00',
            stoppedAt: '2026-12-05 10:00:00', // brak T / strefy — RFC3339 wymaga obu
        );
    }

    public function testUpdateDefinitionReplacesAllFields(): void
    {
        $worker = new Worker(
            workerId: '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            hostname: 'consumer-1',
            pid: 1234,
            transports: ['task'],
            application: 'demo-app',
            startedAt: '2026-12-05T10:00:00+00:00',
        );

        $worker->updateDefinition(
            'consumer-2',
            5678,
            ['priority'],
            ['default'],
            'other-app',
            'prod',
            ['other.bus'],
            '2026-12-05T12:00:00+00:00',
            '2026-12-05T13:00:00+00:00',
        );

        self::assertSame('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', $worker->getWorkerId());
        self::assertSame('consumer-2', $worker->getHostname());
        self::assertSame(5678, $worker->getPid());
        self::assertSame(['priority'], $worker->getTransports());
        self::assertSame(['default'], $worker->getQueueNames());
        self::assertSame('other-app', $worker->getApplication());
        self::assertSame('prod', $worker->getEnvironment());
        self::assertSame(['other.bus'], $worker->getBusNames());
        self::assertSame('2026-12-05T12:00:00+00:00', $worker->getStartedAt());
        self::assertSame('2026-12-05T13:00:00+00:00', $worker->getStoppedAt());
        self::assertSame((int) (new \DateTimeImmutable('2026-12-05T12:00:00+00:00'))->format('Uu'), $worker->getStartedAtTs());
    }

    public function testParseTimestampAcceptsOnlyRfc3339(): void
    {
        self::assertNotNull(Worker::parseTimestamp('2026-12-05T10:00:00.123456+01:00'));
        self::assertNotNull(Worker::parseTimestamp('2026-12-05T10:00:00Z'));
        self::assertNull(Worker::parseTimestamp('2026-12-05T10:00:00+0100')); // brak dwukropka w strefie
        self::assertNull(Worker::parseTimestamp('2026-13-05T10:00:00Z')); // miesiąc 13
        self::assertNull(Worker::parseTimestamp('2026-12-05 10:00:00Z')); // spacja zamiast T
    }

    private function setTimestamps(Worker $worker, \DateTimeImmutable $createdAt, \DateTimeImmutable $updatedAt): void
    {
        $reflection = new \ReflectionClass($worker);
        $reflection->getProperty('createdAt')->setValue($worker, $createdAt);
        $reflection->getProperty('updatedAt')->setValue($worker, $updatedAt);
    }
}
