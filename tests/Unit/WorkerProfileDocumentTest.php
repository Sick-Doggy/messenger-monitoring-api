<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\ApiResource\WorkerProfile\Document\WorkerProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(WorkerProfile::class)]
final class WorkerProfileDocumentTest extends TestCase
{
    public function testProfileIdIsStableAcrossGroupOrderingAndDuplicates(): void
    {
        $a = self::profile('app', 'prod', ['task', 'priority']);
        $b = self::profile('app', 'prod', ['priority', 'task', 'task']);
        $c = self::profile('app', 'prod', ['priority', 'priority', 'task']);

        self::assertSame(['priority', 'task'], $b->getTransportGroup());
        self::assertSame($a->getProfileId(), $b->getProfileId());
        self::assertSame($a->getProfileId(), $c->getProfileId());
        self::assertSame(32, mb_strlen((string) $a->getProfileId()));
    }

    public function testProfileIdDiffersPerEnvironment(): void
    {
        $prod = self::profile('app', 'prod', ['task']);
        $staging = self::profile('app', 'staging', ['task']);
        $noEnv = self::profile('app', null, ['task']);
        $emptyEnv = self::profile('app', '', ['task']);

        self::assertNotSame($prod->getProfileId(), $staging->getProfileId());
        // environment null = pasty klucz ''
        self::assertSame($noEnv->getProfileId(), $emptyEnv->getProfileId());
    }

    public function testEnvironmentNullIsKeptNullableButGroupSorted(): void
    {
        $profile = self::profile('app', null, ['b-transport', 'a-transport', 'c-transport']);

        self::assertNull($profile->getEnvironment());
        self::assertSame(['a-transport', 'b-transport', 'c-transport'], $profile->getTransportGroup());
        self::assertSame(2, $profile->getExpectedCount());
    }

    public function testUpdateDefinitionTouchesOnlyMutableDeclaration(): void
    {
        $profile = self::profile('app', 'prod', ['task'], expectedCount: 2, lostAfterSeconds: 100, source: 'manual');
        $createdAt = $profile->getCreatedAt();
        $profileId = $profile->getProfileId();

        $profile->updateDefinition(4, null, 'supervisor');
        $profile->touch();

        self::assertSame(4, $profile->getExpectedCount());
        self::assertNull($profile->getLostAfterSeconds());
        self::assertSame('supervisor', $profile->getSource());
        self::assertSame(['task'], $profile->getTransportGroup());
        self::assertSame('app', $profile->getApplication());
        self::assertSame('prod', $profile->getEnvironment());
        self::assertSame($profileId, $profile->getProfileId());
        self::assertSame($createdAt, $profile->getCreatedAt());
        self::assertInstanceOf(\DateTimeImmutable::class, $profile->getUpdatedAt());
    }

    /**
     * @param list<string> $transportGroup
     */
    private static function profile(
        string $application,
        ?string $environment,
        array $transportGroup,
        int $expectedCount = 2,
        ?int $lostAfterSeconds = null,
        ?string $source = null,
    ): WorkerProfile {
        return new WorkerProfile(
            application: $application,
            environment: $environment,
            transportGroup: $transportGroup,
            expectedCount: $expectedCount,
            lostAfterSeconds: $lostAfterSeconds,
            source: $source,
        );
    }
}
