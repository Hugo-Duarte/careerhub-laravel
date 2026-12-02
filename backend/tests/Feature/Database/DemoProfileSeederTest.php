<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Database\Seeders\DemoProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class DemoProfileSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['careerhub.demo_user.email' => 'Demo@Example.TEST']);
    }

    #[Test]
    public function itCreatesTheDemoProfileForTheDemoUser(): void
    {
        $user = UserModel::factory()->create(['email' => 'demo@example.test']);

        $this->seed(DemoProfileSeeder::class);

        $this->assertDatabaseHas('professional_profiles', [
            'user_id' => $user->getKey(),
            'headline' => 'Full-stack PHP and TypeScript engineer',
        ]);
        $this->assertDatabaseCount('profile_skills', 9);
        $this->assertDatabaseCount('profile_employments', 2);
    }

    #[Test]
    public function itIsIdempotent(): void
    {
        UserModel::factory()->create(['email' => 'demo@example.test']);

        $this->seed(DemoProfileSeeder::class);
        $this->seed(DemoProfileSeeder::class);

        $this->assertDatabaseCount('professional_profiles', 1);
        $this->assertDatabaseCount('profile_skills', 9);
        $this->assertDatabaseCount('profile_employments', 2);
    }

    #[Test]
    public function itRequiresTheDemoUser(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('run DemoUserSeeder first');

        $this->seed(DemoProfileSeeder::class);
    }

    #[Test]
    public function itRefusesToRunOutsideLocalAndTesting(): void
    {
        UserModel::factory()->create(['email' => 'demo@example.test']);
        $this->app->detectEnvironment(fn (): string => 'production');

        try {
            (new DemoProfileSeeder)->setContainer($this->app)->__invoke();
            self::fail('The demo profile was seeded in production.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('only runs in the local and testing environments', $exception->getMessage());
        }

        $this->assertDatabaseCount('professional_profiles', 0);
    }
}
