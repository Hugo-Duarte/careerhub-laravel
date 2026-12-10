<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\JobProviderRegistry;
use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Http\RateLimiting\JobSearchRateLimit;
use App\Http\RateLimiting\LoginRateLimit;
use App\Infrastructure\Auth\Authenticator;
use App\Infrastructure\Configuration\ProductionConfigurationGuard;
use App\Infrastructure\Configuration\UnsafeProductionConfigurationException;
use App\Infrastructure\Integrations\Reed\JobProvider as ReedJobProvider;
use App\Infrastructure\Integrations\Reed\Mappers\JobMapper as ReedJobMapper;
use App\Infrastructure\Persistence\Health\DatabaseHealthProbe;
use App\Infrastructure\Persistence\JobApplications\JobApplicationRepository;
use App\Infrastructure\Persistence\Jobs\SavedJobRepository;
use App\Infrastructure\Persistence\Profiles\ProfessionalProfileRepository;
use App\Infrastructure\Persistence\TestDatabaseGuard;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Psr\Log\LoggerInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Runs during provider registration, i.e. before any artisan command,
        // migration or RefreshDatabase can open a database connection.
        $this->guardTestDatabase();
        $this->guardProductionConfiguration();

        $this->app->bind(DatabaseHealthProbeContract::class, DatabaseHealthProbe::class);
        $this->app->bind(ProfessionalProfileRepositoryContract::class, ProfessionalProfileRepository::class);
        $this->app->bind(SavedJobRepositoryContract::class, SavedJobRepository::class);
        $this->app->bind(JobApplicationRepositoryContract::class, JobApplicationRepository::class);

        $this->app->bind(AuthenticatorContract::class, function (Application $app): AuthenticatorContract {
            $guard = $app->make(AuthFactory::class)->guard('web');

            if (! $guard instanceof StatefulGuard) {
                throw new LogicException('The "web" guard must be a stateful session guard.');
            }

            /** @var Session $session */
            $session = $app->make('session.store');

            return new Authenticator($guard, $session);
        });

        $this->app->bind(JobProviderContract::class, function (Application $app): JobProviderContract {
            /** @var Config $config */
            $config = $app->make('config');

            return new ReedJobProvider(
                http: $app->make(HttpFactory::class),
                mapper: new ReedJobMapper,
                logger: $app->make(LoggerInterface::class),
                apiKey: $this->stringOrNull($config->get('services.reed.key')),
                configuredBaseUrl: $this->stringOrNull($config->get('services.reed.base_url')),
                allowsLocalBaseUrl: $app->environment('testing'),
            );
        });

        $this->app->bind(
            JobProviderRegistry::class,
            static fn (Application $app): JobProviderRegistry => new JobProviderRegistry([$app->make(JobProviderContract::class)]),
        );
    }

    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for(LoginRateLimit::NAME, LoginRateLimit::limits(...));
        RateLimiter::for(JobSearchRateLimit::NAME, JobSearchRateLimit::limits(...));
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
