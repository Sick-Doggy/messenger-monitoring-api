<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\WorkerHeartbeat\Document\Phase;
use App\ApiResource\WorkerHeartbeat\Document\WorkerHeartbeat;
use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatOutput;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerHeartbeat::class)]
final class WorkerHeartbeatTest extends TestCase
{
    public function testConstructorGeneratesIdAndStoresFields(): void
    {
        $heartbeat = new WorkerHeartbeat(
            '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            Phase::Running,
            ['messenger.bus.default'],
            '2026-12-05T10:00:05.987654+01:00',
            true,
        );

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $heartbeat->getId());
        self::assertSame('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', $heartbeat->getWorkerId());
        self::assertSame(Phase::Running, $heartbeat->getPhase());
        self::assertSame(['messenger.bus.default'], $heartbeat->getBusNames());
        self::assertSame('2026-12-05T10:00:05.987654+01:00', $heartbeat->getOccurredAt());
        self::assertTrue($heartbeat->getIsIdle());
        self::assertNull($heartbeat->getStoppedAt());
        self::assertSame((int) (new \DateTimeImmutable('2026-12-05T10:00:05.987654+01:00'))->format('Uu'), $heartbeat->getOccurredAtTs());
    }

    public function testOutputMapsAllFields(): void
    {
        $heartbeat = new WorkerHeartbeat(
            '8dcb9340-d021-4c61-a6b7-5d0c2c87d67c',
            Phase::Stopped,
            [],
            '2026-12-05T18:00:00+00:00',
            false,
            '2026-12-05T18:00:00.500000+00:00',
        );

        $output = WorkerHeartbeatOutput::fromHeartbeat($heartbeat);

        self::assertSame($heartbeat->getId(), $output->id);
        self::assertSame('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', $output->workerId);
        self::assertSame('stopped', $output->phase);
        self::assertSame([], $output->busNames);
        self::assertSame('2026-12-05T18:00:00+00:00', $output->occurredAt);
        self::assertFalse($output->isIdle);
        self::assertSame('2026-12-05T18:00:00.500000+00:00', $output->stoppedAt);
    }

    public function testReplaceKeepsIdAndWorkerId(): void
    {
        $heartbeat = new WorkerHeartbeat('w-1', Phase::Running, ['bus'], '2026-12-05T10:00:00+00:00', false);
        $originalId = $heartbeat->getId();

        $heartbeat->replace(Phase::Stopping, [], '2026-12-05T11:00:00+00:00', true, '2026-12-05T11:00:00.000001+00:00');

        self::assertSame($originalId, $heartbeat->getId());
        self::assertSame('w-1', $heartbeat->getWorkerId());
        self::assertSame(Phase::Stopping, $heartbeat->getPhase());
        self::assertSame([], $heartbeat->getBusNames());
        self::assertTrue($heartbeat->getIsIdle());
        self::assertSame('2026-12-05T11:00:00.000001+00:00', $heartbeat->getStoppedAt());
        self::assertSame((int) (new \DateTimeImmutable('2026-12-05T11:00:00+00:00'))->format('Uu'), $heartbeat->getOccurredAtTs());
    }

    public function testInvalidOccurredAtIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new WorkerHeartbeat('w-1', Phase::Running, [], '2026-02-30T10:00:00+00:00', false);
    }

    public function testInvalidStoppedAtIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new WorkerHeartbeat('w-1', Phase::Stopping, [], '2026-12-05T10:00:00+00:00', false, '2026-12-05T10:00:00+0100');
    }

    public function testSetStoppedAtAcceptsNull(): void
    {
        $heartbeat = new WorkerHeartbeat('w-1', Phase::Running, [], '2026-12-05T10:00:00+00:00', false);
        $heartbeat->setStoppedAt(null);

        self::assertNull($heartbeat->getStoppedAt());
    }
}
