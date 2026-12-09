<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\Worker\Dto\WorkerFilter;
use App\ApiResource\Worker\State\WorkerFilterFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerFilterFactory::class)]
final class WorkerFilterFactoryTest extends TestCase
{
    private WorkerFilterFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new WorkerFilterFactory();
    }

    public function testEmptyContextProducesDefaults(): void
    {
        $filter = $this->factory->fromContext([]);

        self::assertNull($filter->application);
        self::assertSame([], $filter->transport);
        self::assertNull($filter->alive);
        self::assertNull($filter->startedAfter);
        self::assertNull($filter->startedBefore);
        self::assertSame(1, $filter->page);
        self::assertSame(WorkerFilterFactory::DEFAULT_ITEMS_PER_PAGE, $filter->itemsPerPage);
        self::assertInstanceOf(WorkerFilter::class, $filter);
    }

    public function testTransportsFromCommaSeparatedString(): void
    {
        $filter = $this->factory->fromFilters(['transport' => 'task, priority,,']);

        self::assertSame(['task', 'priority'], $filter->transport);
    }

    public function testTransportsFromMultipleQueryParams(): void
    {
        $filter = $this->factory->fromFilters(['transport' => ['task', 'priority', '', 5]]);

        self::assertSame(['task', 'priority'], $filter->transport);
    }

    public function testAliveParsesOneAndZero(): void
    {
        self::assertTrue($this->factory->fromFilters(['alive' => '1'])->alive);
        self::assertTrue($this->factory->fromFilters(['alive' => 'true'])->alive);
        self::assertTrue($this->factory->fromFilters(['alive' => 1])->alive);
        self::assertFalse($this->factory->fromFilters(['alive' => '0'])->alive);
        self::assertFalse($this->factory->fromFilters(['alive' => 'false'])->alive);
        self::assertFalse($this->factory->fromFilters(['alive' => 0])->alive);
    }

    public function testAliveInvalidValueIsIgnored(): void
    {
        self::assertNull($this->factory->fromFilters(['alive' => 'maybe'])->alive);
        self::assertNull($this->factory->fromFilters(['alive' => ''])->alive);
        self::assertNull($this->factory->fromFilters(['alive' => 42])->alive);
    }

    public function testDateRangeParsedToMicroseconds(): void
    {
        $filter = $this->factory->fromFilters([
            'startedAfter' => '2026-12-01T00:00:00.100000+00:00',
            'startedBefore' => '2026-12-05T23:59:59+00:00',
        ]);

        $expectedAfter = (int) (new \DateTimeImmutable('2026-12-01T00:00:00.100000+00:00'))->format('Uu');
        $expectedBefore = (int) (new \DateTimeImmutable('2026-12-05T23:59:59+00:00'))->format('Uu');

        self::assertSame($expectedAfter, $filter->startedAfter);
        self::assertSame($expectedBefore, $filter->startedBefore);
        self::assertGreaterThan($filter->startedAfter, $filter->startedBefore);
    }

    public function testDateRangeInvalidOrBlankValueIsIgnored(): void
    {
        $filter = $this->factory->fromFilters([
            'startedAfter' => '  ',
            'startedBefore' => '2026-02-30T00:00:00+00:00',
        ]);

        self::assertNull($filter->startedAfter);
        self::assertNull($filter->startedBefore);
    }

    public function testBlankStringValuesAreIgnored(): void
    {
        $filter = $this->factory->fromFilters(['application' => '  ', 'transport' => '']);

        self::assertNull($filter->application);
        self::assertSame([], $filter->transport);
    }

    public function testNonStringValueIsIgnored(): void
    {
        $filter = $this->factory->fromFilters(['application' => 42]);

        self::assertNull($filter->application);
    }

    public function testPageIsClampedToMinimum(): void
    {
        self::assertSame(1, $this->factory->fromFilters(['page' => '0'])->page);
        self::assertSame(1, $this->factory->fromFilters(['page' => -3])->page);
        self::assertSame(7, $this->factory->fromFilters(['page' => '7'])->page);
    }

    public function testItemsPerPageIsClamped(): void
    {
        self::assertSame(1, $this->factory->fromFilters(['itemsPerPage' => 0])->itemsPerPage);
        self::assertSame(WorkerFilterFactory::MAX_ITEMS_PER_PAGE, $this->factory->fromFilters(['itemsPerPage' => 10000])->itemsPerPage);
        self::assertSame(13, $this->factory->fromFilters(['itemsPerPage' => '13'])->itemsPerPage);
    }

    public function testFullQueryIsMapped(): void
    {
        $filter = $this->factory->fromContext(['filters' => [
            'application' => 'demo-app',
            'transport' => ['task'],
            'alive' => '1',
            'startedAfter' => '2026-12-01T00:00:00+00:00',
            'startedBefore' => '2026-12-05T23:59:59+00:00',
            'page' => '3',
            'itemsPerPage' => 50,
        ]]);

        self::assertSame('demo-app', $filter->application);
        self::assertSame(['task'], $filter->transport);
        self::assertTrue($filter->alive);
        self::assertNotNull($filter->startedAfter);
        self::assertNotNull($filter->startedBefore);
        self::assertSame(3, $filter->page);
        self::assertSame(50, $filter->itemsPerPage);
    }
}
