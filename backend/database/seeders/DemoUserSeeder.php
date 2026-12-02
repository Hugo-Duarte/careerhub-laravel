<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates or updates the single demo account from environment-supplied
 * credentials. Run explicitly: `php artisan db:seed --class=DemoUserSeeder`.
 * Restricted to the local and testing environments; no default password.
 */
final class DemoUserSeeder extends Seeder
{
    public const int MINIMUM_PASSWORD_LENGTH = 12;

    /** @var list<string> */
    public const array ALLOWED_ENVIRONMENTS = ['local', 'testing'];

    public function run(Application $app, Config $config): void
    {
        $environment = (string) $app->environment();

        if (! in_array($environment, self::ALLOWED_ENVIRONMENTS, true)) {
            throw new RuntimeException(sprintf(
                'DemoUserSeeder only runs in the %s environments; current environment is "%s".',
                implode(' and ', self::ALLOWED_ENVIRONMENTS),
                $environment,
            ));
        }

        $name = $this->requireString($config, 'name', 'DEMO_USER_NAME');
        $email = Str::lower($this->requireString($config, 'email', 'DEMO_USER_EMAIL'));
        $password = $this->requireString($config, 'password', 'DEMO_USER_PASSWORD', trim: false);

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('DEMO_USER_EMAIL must be a valid email address.');
        }

        if (mb_strlen($password) < self::MINIMUM_PASSWORD_LENGTH) {
            throw new RuntimeException(sprintf(
                'DEMO_USER_PASSWORD must be at least %d characters long.',
                self::MINIMUM_PASSWORD_LENGTH,
            ));
        }

        // The model's "hashed" cast hashes the password on assignment.
        UserModel::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );

        $this->command?->info(sprintf('Demo user "%s" is ready.', $email));
    }

    private function requireString(Config $config, string $key, string $variable, bool $trim = true): string
    {
        $value = $config->get("careerhub.demo_user.{$key}");
        $value = is_string($value) && $trim ? trim($value) : $value;

        if (! is_string($value) || $value === '') {
            throw new RuntimeException(sprintf('%s must be set in the environment to seed the demo user.', $variable));
        }

        return $value;
    }
}
