<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\Dictionary\Document\Dictionary;
use App\ApiResource\Dictionary\Document\DictionaryType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Dictionary::class)]
final class DictionaryTest extends TestCase
{
    public function testNormalizeTrimsAndLowercases(): void
    {
        self::assertSame('payu', Dictionary::normalize('  PayU  '));
        self::assertSame('messenger', Dictionary::normalize('Messenger'));
    }

    public function testNormalizeTreatsWhitespaceAndCaseAsTheSameKey(): void
    {
        self::assertSame(Dictionary::normalize('PayU'), Dictionary::normalize(' payu '));
    }

    public function testNormalizeNullAndBlankIsEmpty(): void
    {
        self::assertSame('', Dictionary::normalize(null));
        self::assertSame('', Dictionary::normalize('   '));
    }

    public function testIdIsDeterministic(): void
    {
        $id = Dictionary::id(DictionaryType::Transport, 'kafka-fast');

        self::assertSame($id, Dictionary::id(DictionaryType::Transport, 'kafka-fast'));
    }

    public function testIdDiffersPerType(): void
    {
        self::assertNotSame(
            Dictionary::id(DictionaryType::Application, 'payu'),
            Dictionary::id(DictionaryType::Bus, 'payu'),
        );
    }
}
