<?php

declare(strict_types=1);

namespace Tests;

use App\Infrastructure\Persistence\TestDatabaseGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real external provider; fake every request explicitly.
        Http::preventStrayRequests();
    }

    /**
     * Runs before setUpTraits(), so RefreshDatabase/DatabaseMigrations never
     * execute unless the guard has passed. AppServiceProvider applies the same
     * guard during registration; this repeats it explicitly for the test suite
     * and additionally insists that the environment really is "testing".
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if (! $app->environment('testing')) {
            throw new RuntimeException('The test suite must run with APP_ENV=testing.');
        }

        $connection = (string) config('database.default');
        $database = config("database.connections.{$connection}.database");
        $url = config("database.connections.{$connection}.url");

        TestDatabaseGuard::assertSafe(
            environment: 'testing',
            driver: (string) config("database.connections.{$connection}.driver"),
            database: is_string($database) ? $database : null,
            url: is_string($url) ? $url : null,
            configurationIsCached: $app->configurationIsCached(),
        );

        return $app;
    }
}
