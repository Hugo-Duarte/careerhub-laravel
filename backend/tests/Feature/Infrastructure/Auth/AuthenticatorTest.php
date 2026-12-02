<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\Auth;

use App\Application\Auth\Contracts\AuthenticatorContract;
use App\Application\Auth\Dtos\LoginCredentialsDto;
use App\Infrastructure\Auth\Authenticator;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Contracts\Session\Session;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AuthenticatorTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'correct-horse-battery';

    private UserModel $user;

    private Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = UserModel::factory()->create(['email' => 'demo@example.test', 'password' => self::PASSWORD]);

        /** @var Session $session */
        $session = $this->app->make('session.store');
        $session->start();
        $this->session = $session;
    }

    #[Test]
    public function theContainerResolvesTheAuthenticator(): void
    {
        self::assertInstanceOf(Authenticator::class, $this->app->make(AuthenticatorContract::class));
    }

    #[Test]
    public function aSuccessfulLoginRegeneratesTheSessionId(): void
    {
        $before = $this->session->getId();

        $user = $this->authenticator()->attempt(new LoginCredentialsDto('demo@example.test', self::PASSWORD));

        self::assertNotNull($user);
        self::assertSame($this->user->getKey(), $user->id);
        self::assertNotSame($before, $this->session->getId());
        $this->assertAuthenticatedAs($this->user, 'web');
    }

    #[Test]
    public function aFailedLoginLeavesTheSessionUntouchedAndUnauthenticated(): void
    {
        $before = $this->session->getId();

        self::assertNull($this->authenticator()->attempt(new LoginCredentialsDto('demo@example.test', 'wrong-password')));

        self::assertSame($before, $this->session->getId());
        $this->assertGuest('web');
    }

    #[Test]
    public function logoutInvalidatesTheSessionAndRegeneratesTheCsrfToken(): void
    {
        $authenticator = $this->authenticator();
        $authenticator->attempt(new LoginCredentialsDto('demo@example.test', self::PASSWORD));
        $this->session->put('marker', 'present');
        $idBefore = $this->session->getId();
        $tokenBefore = $this->session->token();

        $authenticator->logout();

        $this->assertGuest('web');
        self::assertNull($authenticator->currentUser());
        self::assertFalse($this->session->has('marker'));
        self::assertNotSame($idBefore, $this->session->getId());
        self::assertNotSame($tokenBefore, $this->session->token());
    }

    private function authenticator(): AuthenticatorContract
    {
        return $this->app->make(AuthenticatorContract::class);
    }
}
