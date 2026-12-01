<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Persistence;

use App\Infrastructure\Persistence\TestDatabaseGuard;
use App\Infrastructure\Persistence\UnsafeTestDatabaseException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TestDatabaseGuardTest extends TestCase
{
    #[Test]
    #[DoesNotPerformAssertions]
    public function itAllowsADedicatedPostgresTestDatabase(): void
    {
        TestDatabaseGuard::assertSafe('testing', 'pgsql', 'careerhub_test', null, false);
        TestDatabaseGuard::assertSafe('testing', 'pgsql', 'careerhub_test', '', false);
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function itDoesNotRestrictNonTestingEnvironments(): void
    {
        TestDatabaseGuard::assertSafe('local', 'pgsql', 'careerhub', null, false);
        TestDatabaseGuard::assertSafe('production', 'pgsql', 'careerhub', null, true);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string, bool}>
     */
    public static function unsafeTestingConfigurations(): iterable
    {
        yield 'development database' => ['pgsql', 'careerhub', null, false];
        yield 'missing database name' => ['pgsql', null, null, false];
        yield 'empty database name' => ['pgsql', '', null, false];
        yield 'suffix not at the end' => ['pgsql', 'careerhub_test_copy', null, false];
        yield 'sqlite driver' => ['sqlite', 'careerhub_test', null, false];
        yield 'DB_URL overrides the database' => ['pgsql', 'careerhub_test', 'pgsql://u:p@localhost/careerhub', false];
        yield 'cached configuration' => ['pgsql', 'careerhub_test', null, true];
    }

    #[Test]
    #[DataProvider('unsafeTestingConfigurations')]
    public function itRefusesUnsafeTestingConfigurations(
        string $driver,
        ?string $database,
        ?string $url,
        bool $configurationIsCached,
    ): void {
        $this->expectException(UnsafeTestDatabaseException::class);

        TestDatabaseGuard::assertSafe('testing', $driver, $database, $url, $configurationIsCached);
    }
}
