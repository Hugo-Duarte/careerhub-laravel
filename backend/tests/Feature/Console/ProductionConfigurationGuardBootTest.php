<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Infrastructure\Configuration\UnsafeProductionConfigurationException;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ProductionConfigurationGuardBootTest extends TestCase
{
    #[Test]
    public function theApplicationRefusesToBootInProductionWithAnUnsafeConfiguration(): void
    {
        $process = $this->artisanInProduction([
            'APP_DEBUG' => 'true',
            'SESSION_SECURE_COOKIE' => 'false',
            'APP_URL' => 'http://careerhub-guard-probe.example.test',
        ]);

        $output = $this->collapsedOutput($process);

        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString('Refusing to boot in production:', $output);
        self::assertStringNotContainsString('careerhub-guard-probe', $output);
    }

    #[Test]
    public function theApplicationBootsInProductionWithASafeConfiguration(): void
    {
        $process = $this->artisanInProduction([
            'APP_DEBUG' => 'false',
            'SESSION_SECURE_COOKIE' => 'true',
            'SESSION_HTTP_ONLY' => 'true',
            'APP_URL' => 'https://careerhub-guard-probe.example.test',
        ]);

        self::assertSame(0, $process->getExitCode(), $this->collapsedOutput($process));
    }

    #[Test]
    public function aGuardFailureDisablesDebugModeBeforeTheErrorIsRendered(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config([
            'app.debug' => true,
            'session.secure' => true,
            'session.http_only' => true,
            'app.url' => 'https://careerhub.example.test',
        ]);

        try {
            (new AppServiceProvider($this->app))->register();
            self::fail('The guard accepted debug mode in production.');
        } catch (UnsafeProductionConfigurationException) {
            self::assertFalse(config('app.debug'));
        }
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function artisanInProduction(array $environment): Process
    {
        $php = (new PhpExecutableFinder)->find(false);
        self::assertIsString($php);

        $process = new Process(
            [$php, 'artisan', '--version', '--no-interaction', '--no-ansi'],
            dirname(__DIR__, 3),
            ['APP_ENV' => 'production', ...$environment],
        );
        $process->run();

        return $process;
    }

    private function collapsedOutput(Process $process): string
    {
        return Str::squish($process->getOutput().$process->getErrorOutput());
    }
}
