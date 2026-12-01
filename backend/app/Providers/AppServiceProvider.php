<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Health\DatabaseHealthProbe;
use App\Infrastructure\Persistence\ConnectionDatabaseHealthProbe;
use App\Infrastructure\Persistence\TestDatabaseGuard;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Runs during provider registration, i.e. before any artisan command,
        // migration or RefreshDatabase can open a database connection.
        $this->guardTestDatabase();

        $this->app->bind(DatabaseHealthProbe::class, ConnectionDatabaseHealthProbe::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    private function guardTestDatabase(): void
    {
        /** @var Config $config */
        $config = $this->app->make('config');
        $connection = (string) $config->get('database.default');

        TestDatabaseGuard::assertSafe(
            environment: (string) $this->app->environment(),
            driver: (string) $config->get("database.connections.{$connection}.driver"),
            database: $this->stringOrNull($config->get("database.connections.{$connection}.database")),
            url: $this->stringOrNull($config->get("database.connections.{$connection}.url")),
            configurationIsCached: $this->app->configurationIsCached(),
        );
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
