<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Auth;

use App\Http\RateLimiting\LoginRateLimit;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    private const string PASSWORD = 'correct-horse-battery';

    private UserModel $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = UserModel::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.test',
            'password' => self::PASSWORD,
        ]);
    }

    #[Test]
    public function validCredentialsAuthenticateTheUserAndReturnTheUserResource(): void
    {
        $response = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => self::PASSWORD,
        ]);

        $response->assertOk()->assertExactJson([
            'data' => [
                'id' => $this->user->getKey(),
                'name' => 'Test User',
                'email' => 'test@example.test',
            ],
        ]);
        $this->assertAuthenticatedAs($this->user, 'web');
    }

    #[Test]
    public function theEmailIsNormalisedBeforeAuthentication(): void
    {
        $this->fromSpa()->postJson('/api/auth/login', [
            'email' => '  Test@Example.TEST ',
            'password' => self::PASSWORD,
        ])->assertOk();

        $this->assertAuthenticatedAs($this->user, 'web');
    }

    #[Test]
    public function aWrongPasswordReturnsAGenericValidationError(): void
    {
        $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertExactJson([
            'message' => 'These credentials do not match our records.',
            'errors' => ['email' => ['These credentials do not match our records.']],
        ]);

        $this->assertGuest('web');
    }

    #[Test]
    public function anUnknownAccountGetsExactlyTheSameResponseAsAWrongPassword(): void
    {
        $wrongPassword = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => 'wrong-password',
        ]);
        $unknownAccount = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'nobody@example.test',
            'password' => 'wrong-password',
        ]);

        self::assertSame($wrongPassword->status(), $unknownAccount->status());
        self::assertSame($wrongPassword->json(), $unknownAccount->json());
        $this->assertGuest('web');
    }

    #[Test]
    public function missingCredentialsFailValidation(): void
    {
        $this->fromSpa()->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    #[Test]
    public function aMalformedEmailFailsValidation(): void
    {
        $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'not-an-email',
            'password' => self::PASSWORD,
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function nonStringCredentialsFailValidation(): void
    {
        $this->fromSpa()->postJson('/api/auth/login', [
            'email' => ['test@example.test'],
            'password' => ['x'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    #[Test]
    public function theResponseNeverContainsPasswordOrTokenFields(): void
    {
        $body = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => self::PASSWORD,
        ])->assertOk()->getContent();

        self::assertIsString($body);
        self::assertStringNotContainsString('password', $body);
        self::assertStringNotContainsString('remember_token', $body);
    }

    #[Test]
    public function loginIsRejectedForRequestsThatAreNotFromTheSpa(): void
    {
        // No first-party Origin: Sanctum starts no session, so login must not "succeed".
        $this->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => self::PASSWORD,
        ])->assertForbidden()->assertJsonStructure(['message']);

        $this->assertGuest('web');
    }

    #[Test]
    public function nonSpaLoginRequestsNeverReachTheCredentialCheckAndAreRateLimited(): void
    {
        // Correct and wrong passwords get the identical 403: credentials are never evaluated.
        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'test@example.test',
                'password' => $i % 2 === 0 ? self::PASSWORD : 'wrong-password',
            ])->assertForbidden()->assertExactJson([
                'message' => 'This endpoint is only available to the CareerHub web application.',
            ]);
        }

        // The login rate limiter runs first (Laravel's middleware priority), so these attempts count.
        $this->postJson('/api/auth/login', [
            'email' => 'test@example.test',
            'password' => self::PASSWORD,
        ])->assertTooManyRequests();

        $this->assertGuest('web');
    }
}
