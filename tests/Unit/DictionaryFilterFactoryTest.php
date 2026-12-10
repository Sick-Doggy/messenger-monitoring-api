<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\Dictionary\State\DictionaryFilterFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DictionaryFilterFactory::class)]
final class DictionaryFilterFactoryTest extends TestCase
{
    private DictionaryFilterFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new DictionaryFilterFactory();
    }

    public function testEmptyContextProducesDefaults(): void
    {
        $filter = $this->factory->fromContext([]);

        self::assertNull($filter->application);
        self::assertNull($filter->search);
        self::assertSame(1, $filter->page);
        self::assertSame(DictionaryFilterFactory::DEFAULT_ITEMS_PER_PAGE, $filter->itemsPerPage);
    }

    public function testFiltersFromContext(): void
    {
        $filter = $this->factory->fromContext([
            'filters' => ['application' => ' PayU ', 'search' => ' kafka', 'page' => '3', 'itemsPerPage' => '10'],
        ]);

        self::assertSame('PayU', $filter->application);
        self::assertSame('kafka', $filter->search);
        self::assertSame(3, $filter->page);
        self::assertSame(10, $filter->itemsPerPage);
    }

    public function testBlankFiltersAreDropped(): void
    {
        $filter = $this->factory->fromFilters(['application' => '   ', 'search' => '']);

        self::assertNull($filter->application);
        self::assertNull($filter->search);
    }

    public function testNonStringFiltersAreDropped(): void
    {
        $filter = $this->factory->fromFilters(['application' => ['payu'], 'search' => 5]);

        self::assertNull($filter->application);
        self::assertNull($filter->search);
    }

    public function testPageIsAtLeastOne(): void
    {
        $filter = $this->factory->fromFilters(['page' => '0']);

        self::assertSame(1, $filter->page);
    }

    public function testItemsPerPageIsClamped(): void
    {
        self::assertSame(1, $this->factory->fromFilters(['itemsPerPage' => '0'])->itemsPerPage);
        self::assertSame(
            DictionaryFilterFactory::MAX_ITEMS_PER_PAGE,
            $this->factory->fromFilters(['itemsPerPage' => '9999'])->itemsPerPage,
        );
    }
}
