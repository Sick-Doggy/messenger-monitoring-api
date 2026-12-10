<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\WorkerProfile\Dto\WorkerProfileFilter;
use App\ApiResource\WorkerProfile\State\WorkerProfileFilterFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerProfileFilterFactory::class)]
final class WorkerProfileFilterFactoryTest extends TestCase
{
    private WorkerProfileFilterFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new WorkerProfileFilterFactory();
    }

    public function testEmptyContextProducesDefaults(): void
    {
        $filter = $this->factory->fromContext([]);

        self::assertNull($filter->application);
        self::assertNull($filter->environment);
        self::assertNull($filter->source);
        self::assertSame([], $filter->transport);
        self::assertSame(1, $filter->page);
        self::assertSame(WorkerProfileFilterFactory::DEFAULT_ITEMS_PER_PAGE, $filter->itemsPerPage);
        self::assertInstanceOf(WorkerProfileFilter::class, $filter);
    }

    public function testTransportFromCommaSeparatedString(): void
    {
        $filter = $this->factory->fromFilters(['transport' => 'task, priority,,']);

        self::assertSame(['task', 'priority'], $filter->transport);
    }

    public function testTransportFromMultipleQueryParams(): void
    {
        $filter = $this->factory->fromFilters(['transport' => ['task', 'priority', '', 5]]);

        self::assertSame(['task', 'priority'], $filter->transport);
    }

    public function testTransportNonStringNonArrayIsIgnored(): void
    {
        self::assertSame([], $this->factory->fromFilters(['transport' => 42])->transport);
        self::assertSame([], $this->factory->fromFilters(['transport' => ''])->transport);
    }

    public function testStringFiltersAreTrimmedAndEmptyBecomesNull(): void
    {
        $filter = $this->factory->fromFilters([
            'application' => '  my-app ',
            'environment' => '  ',
            'source' => 'supervisor',
        ]);

        self::assertSame('my-app', $filter->application);
        self::assertNull($filter->environment);
        self::assertSame('supervisor', $filter->source);
    }

    public function testNonStringValuesFallBackToNull(): void
    {
        $filter = $this->factory->fromFilters([
            'application' => ['array' => 'value'],
            'environment' => 42,
            'source' => true,
        ]);

        self::assertNull($filter->application);
        self::assertNull($filter->environment);
        self::assertNull($filter->source);
    }

    public function testPageAndItemsPerPageBounds(): void
    {
        $low = $this->factory->fromFilters(['page' => '0', 'itemsPerPage' => '0']);
        self::assertSame(1, $low->page);
        self::assertSame(1, $low->itemsPerPage);

        $high = $this->factory->fromFilters(['page' => '7', 'itemsPerPage' => '5000']);
        self::assertSame(7, $high->page);
        self::assertSame(WorkerProfileFilterFactory::MAX_ITEMS_PER_PAGE, $high->itemsPerPage);

        $default = $this->factory->fromFilters([]);
        self::assertSame(1, $default->page);
        self::assertSame(WorkerProfileFilterFactory::DEFAULT_ITEMS_PER_PAGE, $default->itemsPerPage);
    }
}
