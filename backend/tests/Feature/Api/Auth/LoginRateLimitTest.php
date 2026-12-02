<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Auth;

use App\Http\RateLimiting\LoginRateLimit;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class LoginRateLimitTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    private const string PASSWORD = 'correct-horse-battery';

    protected function setUp(): void
    {
        parent::setUp();

        UserModel::factory()->create(['email' => 'test@example.test', 'password' => self::PASSWORD]);
    }

    #[Test]
    public function itBlocksFurtherAttemptsForTheSameEmailAndIp(): void
    {
        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->attempt('test@example.test', 'wrong-password')->assertUnprocessable();
        }

        $this->attempt('test@example.test', 'wrong-password')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    #[Test]
    public function theLimitAlsoBlocksCorrectCredentialsOnceExceeded(): void
    {
        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->attempt('test@example.test', 'wrong-password');
        }

        $this->attempt('test@example.test', self::PASSWORD)->assertTooManyRequests();
        $this->assertGuest('web');
    }

    #[Test]
    public function aSuccessfulLoginResetsTheEmailAndIpLimit(): void
    {
        for ($i = 1; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->attempt('test@example.test', 'wrong-password')->assertUnprocessable();
        }
        $this->attempt(' Test@Example.Test ', self::PASSWORD)->assertOk();

        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->attempt('test@example.test', 'wrong-password')->assertUnprocessable();
        }
        $this->attempt('test@example.test', 'wrong-password')->assertTooManyRequests();
    }

    #[Test]
    public function aSuccessfulLoginDoesNotResetTheIpLimit(): void
    {
        for ($i = 1; $i < LoginRateLimit::ATTEMPTS_PER_IP; $i++) {
            $this->attempt("user{$i}@example.test", 'wrong-password')->assertUnprocessable();
        }
        $this->attempt('test@example.test', self::PASSWORD)->assertOk();

        $this->attempt('another@example.test', 'wrong-password')->assertTooManyRequests();
    }

    #[Test]
    public function emailVariantsShareOneRateLimitKey(): void
    {
        $variants = ['test@example.test', 'TEST@example.test', ' Test@Example.Test ', 'test@EXAMPLE.test', 'tEsT@example.test'];

        foreach ($variants as $email) {
            $this->attempt($email, 'wrong-password')->assertUnprocessable();
        }

        $this->attempt('test@example.test', 'wrong-password')->assertTooManyRequests();
    }

    #[Test]
    public function itBlocksAnIpAddressAcrossDifferentEmails(): void
    {
        for ($i = 0; $i < LoginRateLimit::ATTEMPTS_PER_IP; $i++) {
            $this->attempt("user{$i}@example.test", 'wrong-password')->assertUnprocessable();
        }

        $this->attempt('another@example.test', 'wrong-password')->assertTooManyRequests();
    }

    #[Test]
    public function differentEmailsBelowTheIpLimitAreNotAffectedByAnotherEmailsLimit(): void
    {
        for ($i = 0; $i <= LoginRateLimit::ATTEMPTS_PER_EMAIL_AND_IP; $i++) {
            $this->attempt('someone-else@example.test', 'wrong-password');
        }

        $this->attempt('test@example.test', self::PASSWORD)->assertOk();
    }

    /**
     * @return TestResponse<Response>
     */
    private function attempt(string $email, string $password): TestResponse
    {
        return $this->fromSpa()->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
    }
}
