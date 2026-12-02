<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Configuration;

use App\Infrastructure\Configuration\ProductionConfigurationGuard;
use App\Infrastructure\Configuration\UnsafeProductionConfigurationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductionConfigurationGuardTest extends TestCase
{
    private const string SAFE_URL = 'https://careerhub.example.test';

    private const string INSECURE_URL = 'http://careerhub.example.test';

    #[Test]
    #[DoesNotPerformAssertions]
    public function itAllowsASafeProductionConfiguration(): void
    {
        ProductionConfigurationGuard::assertSafe('production', false, true, true, self::SAFE_URL);
        ProductionConfigurationGuard::assertSafe('production', false, true, true, 'HTTPS://careerhub.example.test');
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public function itDoesNotRestrictNonProductionEnvironments(): void
    {
        ProductionConfigurationGuard::assertSafe('local', true, null, true, 'http://127.0.0.1:8000');
        ProductionConfigurationGuard::assertSafe('testing', true, false, false, '');
    }

    /**
     * @return iterable<string, array{mixed, mixed, mixed, mixed, string}>
     */
    public static function unsafeConfigurations(): iterable
    {
        yield 'debug enabled' => [true, true, true, self::SAFE_URL, 'APP_DEBUG=false'];
        yield 'secure cookie unset' => [false, null, true, self::SAFE_URL, 'SESSION_SECURE_COOKIE=true'];
        yield 'secure cookie disabled' => [false, false, true, self::SAFE_URL, 'SESSION_SECURE_COOKIE=true'];
        yield 'http-only cookie disabled' => [false, true, false, self::SAFE_URL, 'SESSION_HTTP_ONLY=true'];
        yield 'http application URL' => [false, true, true, self::INSECURE_URL, 'APP_URL'];
        yield 'missing application URL' => [false, true, true, null, 'APP_URL'];
    }

    #[Test]
    #[DataProvider('unsafeConfigurations')]
    public function itRejectsAnUnsafeProductionConfiguration(
        mixed $debug,
        mixed $secureCookie,
        mixed $httpOnlyCookie,
        mixed $url,
        string $expectedSetting,
    ): void {
        try {
            ProductionConfigurationGuard::assertSafe('production', $debug, $secureCookie, $httpOnlyCookie, $url);
            self::fail('The guard accepted an unsafe production configuration.');
        } catch (UnsafeProductionConfigurationException $exception) {
            self::assertStringStartsWith('Refusing to boot in production: ', $exception->getMessage());
            self::assertStringContainsString($expectedSetting, $exception->getMessage());
        }
    }

    #[Test]
    public function itReportsEveryViolationWithoutRevealingConfiguredValues(): void
    {
        try {
            ProductionConfigurationGuard::assertSafe('production', true, false, false, self::INSECURE_URL);
            self::fail('The guard accepted an unsafe production configuration.');
        } catch (UnsafeProductionConfigurationException $exception) {
            $message = $exception->getMessage();

            foreach (['APP_DEBUG=false', 'SESSION_SECURE_COOKIE=true', 'SESSION_HTTP_ONLY=true', 'APP_URL'] as $setting) {
                self::assertStringContainsString($setting, $message);
            }
            self::assertStringNotContainsString('careerhub.example.test', $message);
        }
    }
}
