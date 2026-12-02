<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Auth\Contracts\Authenticator;
use App\Application\Health\DatabaseHealthProbe;
use App\Infrastructure\Auth\SessionAuthenticator;
use App\Infrastructure\Persistence\ConnectionDatabaseHealthProbe;
use App\Infrastructure\Persistence\TestDatabaseGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Login attempts per minute for one normalised email address and IP.
     */
    public const int LOGIN_ATTEMPTS_PER_EMAIL_AND_IP = 5;

    /**
     * Login attempts per minute for one IP address, across all emails.
     */
    public const int LOGIN_ATTEMPTS_PER_IP = 20;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Runs during provider registration, i.e. before any artisan command,
        // migration or RefreshDatabase can open a database connection.
        $this->guardTestDatabase();

        $this->app->bind(DatabaseHealthProbe::class, ConnectionDatabaseHealthProbe::class);

        $this->app->bind(Authenticator::class, function (Application $app): Authenticator {
            $guard = $app->make(AuthFactory::class)->guard('web');

            if (! $guard instanceof StatefulGuard) {
                throw new LogicException('The "web" guard must be a stateful session guard.');
            }

            /** @var Session $session */
            $session = $app->make('session.store');

            return new SessionAuthenticator($guard, $session);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());

        $this->configureLoginRateLimiting();
    }

    private function configureLoginRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(self::LOGIN_ATTEMPTS_PER_EMAIL_AND_IP)->by('email:'.$email.'|ip:'.$ip),
                Limit::perMinute(self::LOGIN_ATTEMPTS_PER_IP)->by('ip:'.$ip),
            ];
        });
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
