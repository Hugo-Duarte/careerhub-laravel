<?php

namespace Database\Factories;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test data only. The default password is a well-known test value and must
 * never be used for real or demo accounts (see DemoUserSeeder).
 *
 * @extends Factory<UserModel>
 */
class UserFactory extends Factory
{
    /**
     * The model the factory creates (it lives outside App\Models).
     *
     * @var class-string<UserModel>
     */
    protected $model = UserModel::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
