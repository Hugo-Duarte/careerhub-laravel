<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Http\RateLimiting\LoginRateLimit;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class CacheControlTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    private const string EMAIL = 'demo@example.test';

    private const string PASSWORD = 'correct-horse-battery';

    #[Test]
    public function theCurrentUserResponseIsNotStored(): void
    {
        $user = UserModel::factory()->create();

        $this->assertNotStored($this->actingAs($user, 'web')->fromSpa()->getJson('/api/user')->assertOk());
    }

    #[Test]
    public function unauthenticatedResponsesAreNotStored(): void
    {
        $this->assertNotStored($this->fromSpa()->getJson('/api/user')->assertUnauthorized());
    }

    #[Test]
    public function successfulLoginResponsesAreNotStored(): void
    {
        UserModel::factory()->create(['email' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->assertNotStored($this->login(self::PASSWORD)->assertOk());
    }

    #[Test]
    public function rejectedLoginResponsesAreNotStored(): void
    {
        $this->assertNotStored($this->login('wrong-password')->assertUnprocessable());
    }

    #[Test]
    public function loginResponsesOutsideTheSpaAreNotStored(): void
    {
        $this->assertNotStored(
            $this->postJson('/api/auth/login', ['email' => self::EMAIL, 'password' => 'wrong-password'])->assertForbidden(),
        );
    }

    #[Test]
    public function unknownApiRouteResponsesAreNotStored(): void
    {
        $this->assertNotStored($this->getJson('/api/does-not-exist')->assertNotFound());
    }

    #[Test]
    public function rateLimitedLoginResponsesAreNotStored(): void
    {
        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->login('wrong-password');
        }

        $this->assertNotStored($this->login('wrong-password')->assertTooManyRequests());
    }

    #[Test]
    public function logoutResponsesAreNotStored(): void
    {
        $user = UserModel::factory()->create();

        $this->assertNotStored($this->actingAs($user, 'web')->fromSpa()->postJson('/api/auth/logout')->assertNoContent());
    }

    #[Test]
    public function healthResponsesAreNotStored(): void
    {
        $this->assertNotStored($this->getJson('/api/health')->assertOk());
    }

    /**
     * @return TestResponse<Response>
     */
    private function login(string $password): TestResponse
    {
        return $this->fromSpa()->postJson('/api/auth/login', ['email' => self::EMAIL, 'password' => $password]);
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertNotStored(TestResponse $response): void
    {
        $cacheControl = (string) $response->headers->get('Cache-Control');

        self::assertStringContainsString('no-store', $cacheControl);
        self::assertStringContainsString('private', $cacheControl);
    }
}
