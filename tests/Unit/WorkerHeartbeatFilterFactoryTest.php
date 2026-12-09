<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\WorkerHeartbeat\Dto\WorkerHeartbeatFilter;
use App\ApiResource\WorkerHeartbeat\State\WorkerHeartbeatFilterFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerHeartbeatFilterFactory::class)]
final class WorkerHeartbeatFilterFactoryTest extends TestCase
{
    private WorkerHeartbeatFilterFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new WorkerHeartbeatFilterFactory();
    }

    public function testEmptyContextProducesDefaults(): void
    {
        $filter = $this->factory->fromContext('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', []);

        self::assertSame('8dcb9340-d021-4c61-a6b7-5d0c2c87d67c', $filter->workerId);
        self::assertSame([], $filter->phase);
        self::assertNull($filter->isIdle);
        self::assertNull($filter->occurredAfter);
        self::assertNull($filter->occurredBefore);
        self::assertSame(1, $filter->page);
        self::assertSame(WorkerHeartbeatFilterFactory::DEFAULT_ITEMS_PER_PAGE, $filter->itemsPerPage);
        self::assertInstanceOf(WorkerHeartbeatFilter::class, $filter);
    }

    public function testPhasesFromCommaSeparatedString(): void
    {
        $filter = $this->factory->fromFilters('worker-1', ['phase' => 'stopping, stopped,,']);

        self::assertSame(['stopping', 'stopped'], $filter->phase);
    }

    public function testPhasesFromMultipleQueryParams(): void
    {
        $filter = $this->factory->fromFilters('worker-1', ['phase' => ['running', 'stopping', '', 5]]);

        self::assertSame(['running', 'stopping'], $filter->phase);
    }

    public function testUnknownPhaseIsKeptInFilter(): void
    {
        // nieznana faza = pusty wynik, nie cała historia (jak w MonitorStateFilterFactory)
        $filter = $this->factory->fromFilters('worker-1', ['phase' => 'teleported']);

        self::assertSame(['teleported'], $filter->phase);
    }

    public function testIsIdleParsesOneAndZero(): void
    {
        self::assertTrue($this->factory->fromFilters('w', ['isIdle' => '1'])->isIdle);
        self::assertTrue($this->factory->fromFilters('w', ['isIdle' => 'true'])->isIdle);
        self::assertFalse($this->factory->fromFilters('w', ['isIdle' => '0'])->isIdle);
        self::assertFalse($this->factory->fromFilters('w', ['isIdle' => 'false'])->isIdle);
    }

    public function testIsIdleInvalidValueIsIgnored(): void
    {
        self::assertNull($this->factory->fromFilters('w', ['isIdle' => 'maybe'])->isIdle);
        self::assertNull($this->factory->fromFilters('w', ['isIdle' => ''])->isIdle);
        self::assertNull($this->factory->fromFilters('w', ['isIdle' => 42])->isIdle);
    }

    public function testDateRangeParsedToMicroseconds(): void
    {
        $filter = $this->factory->fromFilters('w', [
            'occurredAfter' => '2026-12-05T10:00:00.100000+00:00',
            'occurredBefore' => '2026-12-05T23:59:59+00:00',
        ]);

        self::assertSame(
            (int) (new \DateTimeImmutable('2026-12-05T10:00:00.100000+00:00'))->format('Uu'),
            $filter->occurredAfter,
        );
        self::assertSame(
            (int) (new \DateTimeImmutable('2026-12-05T23:59:59+00:00'))->format('Uu'),
            $filter->occurredBefore,
        );
        self::assertLessThan($filter->occurredBefore, $filter->occurredAfter);
    }

    public function testDateRangeInvalidOrBlankValueIsIgnored(): void
    {
        $filter = $this->factory->fromFilters('w', [
            'occurredAfter' => '  ',
            'occurredBefore' => '2026-02-30T00:00:00+00:00',
        ]);

        self::assertNull($filter->occurredAfter);
        self::assertNull($filter->occurredBefore);
    }

    public function testPageIsClampedToMinimum(): void
    {
        self::assertSame(1, $this->factory->fromFilters('w', ['page' => '0'])->page);
        self::assertSame(1, $this->factory->fromFilters('w', ['page' => -3])->page);
    }

    public function testItemsPerPageIsClamped(): void
    {
        self::assertSame(1, $this->factory->fromFilters('w', ['itemsPerPage' => 0])->itemsPerPage);
        self::assertSame(WorkerHeartbeatFilterFactory::MAX_ITEMS_PER_PAGE, $this->factory->fromFilters('w', ['itemsPerPage' => 10000])->itemsPerPage);
    }

    public function testFullQueryIsMapped(): void
    {
        $filter = $this->factory->fromContext('w-1', ['filters' => [
            'phase' => ['running', 'stopping'],
            'isIdle' => '1',
            'occurredAfter' => '2026-12-05T00:00:00+00:00',
            'occurredBefore' => '2026-12-05T23:59:59+00:00',
            'page' => '3',
            'itemsPerPage' => 50,
        ]]);

        self::assertSame('w-1', $filter->workerId);
        self::assertSame(['running', 'stopping'], $filter->phase);
        self::assertTrue($filter->isIdle);
        self::assertNotNull($filter->occurredAfter);
        self::assertNotNull($filter->occurredBefore);
        self::assertSame(3, $filter->page);
        self::assertSame(50, $filter->itemsPerPage);
    }
}
