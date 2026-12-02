<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Auth;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class CurrentUserTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    #[Test]
    public function itReturnsTheAuthenticatedUser(): void
    {
        $user = UserModel::factory()->create(['name' => 'Demo User', 'email' => 'demo@example.test']);

        $this->actingAs($user, 'web')->fromSpa()->getJson('/api/user')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $user->getKey(),
                    'name' => 'Demo User',
                    'email' => 'demo@example.test',
                ],
            ]);
    }

    #[Test]
    public function unauthenticatedJsonRequestsReceive401(): void
    {
        $this->fromSpa()->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    #[Test]
    public function unauthenticatedNonJsonRequestsReceive401JsonInsteadOfARedirect(): void
    {
        $this->get('/api/user', ['Accept' => 'text/html'])
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json');
    }
}
