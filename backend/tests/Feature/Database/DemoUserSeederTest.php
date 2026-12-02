<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['careerhub.demo_user' => [
            'name' => 'Demo User',
            'email' => 'Demo@Example.TEST',
            'password' => 'a-long-synthetic-password',
        ]]);
    }

    #[Test]
    public function itCreatesTheDemoUserWithANormalisedEmailAndHashedPassword(): void
    {
        $this->runSeeder();

        $user = UserModel::query()->sole();
        self::assertSame('Demo User', $user->getAttribute('name'));
        self::assertSame('demo@example.test', $user->getAttribute('email'));
        self::assertNotSame('a-long-synthetic-password', $user->getAttribute('password'));
        self::assertTrue(Hash::check('a-long-synthetic-password', (string) $user->getAttribute('password')));
    }

    #[Test]
    public function itIsIdempotentAndUpdatesTheExistingAccount(): void
    {
        $this->runSeeder();
        config(['careerhub.demo_user.name' => 'Renamed User', 'careerhub.demo_user.password' => 'another-long-password']);

        $this->runSeeder();

        $user = UserModel::query()->sole();
        self::assertSame('Renamed User', $user->getAttribute('name'));
        self::assertTrue(Hash::check('another-long-password', (string) $user->getAttribute('password')));
    }

    /**
     * @return iterable<string, array{string, string|null, string}>
     */
    public static function invalidConfiguration(): iterable
    {
        yield 'missing name' => ['name', null, 'DEMO_USER_NAME must be set'];
        yield 'blank name' => ['name', '   ', 'DEMO_USER_NAME must be set'];
        yield 'missing email' => ['email', null, 'DEMO_USER_EMAIL must be set'];
        yield 'invalid email' => ['email', 'not-an-email', 'DEMO_USER_EMAIL must be a valid email address'];
        yield 'missing password' => ['password', null, 'DEMO_USER_PASSWORD must be set'];
        yield 'empty password' => ['password', '', 'DEMO_USER_PASSWORD must be set'];
        yield 'short password' => ['password', 'elevenchars', 'DEMO_USER_PASSWORD must be at least 12 characters'];
    }

    #[Test]
    #[DataProvider('invalidConfiguration')]
    public function itRefusesIncompleteOrWeakConfiguration(string $key, ?string $value, string $message): void
    {
        config(["careerhub.demo_user.{$key}" => $value]);

        try {
            $this->runSeeder();
            self::fail('Expected the seeder to refuse the configuration.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString($message, $exception->getMessage());
        }

        self::assertSame(0, UserModel::query()->count());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function disallowedEnvironments(): iterable
    {
        yield 'production' => ['production'];
        yield 'staging' => ['staging'];
    }

    #[Test]
    #[DataProvider('disallowedEnvironments')]
    public function itRefusesToRunOutsideLocalAndTesting(string $environment): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);

        try {
            $this->runSeeder();
            self::fail('Expected the seeder to refuse the environment.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('only runs in the local and testing environments', $exception->getMessage());
        }

        self::assertSame(0, UserModel::query()->count());
    }

    #[Test]
    public function theDefaultDatabaseSeederDoesNotCreateAnyUser(): void
    {
        (new DatabaseSeeder)->setContainer($this->app)->__invoke();

        self::assertSame(0, UserModel::query()->count());
    }

    private function runSeeder(): void
    {
        (new DemoUserSeeder)->setContainer($this->app)->__invoke();
    }
}
