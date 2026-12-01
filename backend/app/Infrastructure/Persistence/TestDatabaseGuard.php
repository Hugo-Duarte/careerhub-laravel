<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

/**
 * Prevents anything running in the "testing" environment (PHPUnit, the
 * Playwright integration backend, `artisan migrate:fresh --env=testing`)
 * from touching a database that is not a dedicated test database.
 */
final class TestDatabaseGuard
{
    public const string REQUIRED_SUFFIX = '_test';

    /**
     * @throws UnsafeTestDatabaseException
     */
    public static function assertSafe(
        string $environment,
        string $driver,
        ?string $database,
        ?string $url,
        bool $configurationIsCached,
    ): void {
        if ($environment !== 'testing') {
            return;
        }

        if ($configurationIsCached) {
            throw new UnsafeTestDatabaseException(
                'Refusing to run in the testing environment with cached configuration; run "php artisan config:clear".'
            );
        }

        if ($url !== null && $url !== '') {
            throw new UnsafeTestDatabaseException(
                'Refusing to run in the testing environment with DB_URL set; configure DB_DATABASE explicitly.'
            );
        }

        if ($driver !== 'pgsql') {
            throw new UnsafeTestDatabaseException(
                sprintf('Refusing to run in the testing environment on the "%s" driver; PostgreSQL is required.', $driver)
            );
        }

        if ($database === null || ! str_ends_with($database, self::REQUIRED_SUFFIX)) {
            throw new UnsafeTestDatabaseException(sprintf(
                'Refusing to run in the testing environment against database "%s"; its name must end with "%s".',
                $database ?? '',
                self::REQUIRED_SUFFIX,
            ));
        }
    }
}
