<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Health\DatabaseHealthProbeContract;
use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Infrastructure\Auth\Authenticator;
use App\Infrastructure\Configuration\ProductionConfigurationGuard;
use App\Infrastructure\Configuration\UnsafeProductionConfigurationException;
use App\Infrastructure\Persistence\DatabaseHealthProbe;
use App\Infrastructure\Persistence\Profiles\ProfessionalProfileRepository;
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

    public function register(): void
    {
        // Runs during provider registration, i.e. before any artisan command,
        // migration or RefreshDatabase can open a database connection.
        $this->guardTestDatabase();
        $this->guardProductionConfiguration();

        $this->app->bind(DatabaseHealthProbeContract::class, DatabaseHealthProbe::class);
        $this->app->bind(ProfessionalProfileRepositoryContract::class, ProfessionalProfileRepository::class);

        $this->app->bind(AuthenticatorContract::class, function (Application $app): AuthenticatorContract {
            $guard = $app->make(AuthFactory::class)->guard('web');

            if (! $guard instanceof StatefulGuard) {
                throw new LogicException('The "web" guard must be a stateful session guard.');
            }

            /** @var Session $session */
            $session = $app->make('session.store');

            return new Authenticator($guard, $session);
        });
    }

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

    private function guardProductionConfiguration(): void
    {
        /** @var Config $config */
        $config = $this->app->make('config');

        try {
            ProductionConfigurationGuard::assertSafe(
                environment: (string) $this->app->environment(),
                debug: $config->get('app.debug'),
                secureCookie: $config->get('session.secure'),
                httpOnlyCookie: $config->get('session.http_only'),
                url: $config->get('app.url'),
            );
        } catch (UnsafeProductionConfigurationException $exception) {
            // Never render the failure with a debug page that could expose configuration.
            $config->set('app.debug', false);

            // Stack traces record call arguments (the configured values), so rethrow
            // a fresh exception whose trace starts here, without them.
            throw new UnsafeProductionConfigurationException($exception->getMessage());
        }
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
