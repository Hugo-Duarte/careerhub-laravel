<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Auth;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class LogoutTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    #[Test]
    public function itLogsOutAndProtectedEndpointsThenRequireAuthenticationAgain(): void
    {
        $user = UserModel::factory()->create();

        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/auth/logout')->assertNoContent();

        $this->assertGuest('web');
        $this->fromSpa()->getJson('/api/user')->assertUnauthorized();
    }

    #[Test]
    public function unauthenticatedLogoutReceives401(): void
    {
        $this->fromSpa()->postJson('/api/auth/logout')->assertUnauthorized();
    }
}
