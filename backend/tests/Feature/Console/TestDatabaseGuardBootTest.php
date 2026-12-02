<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Proves the guard fires during application bootstrap, before an artisan
 * command (migrations, wipes) can reach the database. The target database
 * name deliberately does not exist, so even a guard regression cannot
 * damage a real database.
 */
final class TestDatabaseGuardBootTest extends TestCase
{
    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function databaseCommands(): iterable
    {
        yield 'migrate' => [['migrate', '--force']];
        yield 'migrate:fresh' => [['migrate:fresh', '--force']];
        yield 'db:wipe' => [['db:wipe', '--force']];
    }

    /**
     * @param  list<string>  $command
     */
    #[Test]
    #[DataProvider('databaseCommands')]
    public function databaseCommandsAbortInTestingAgainstANonTestDatabase(array $command): void
    {
        $php = (new PhpExecutableFinder)->find(false);
        self::assertIsString($php);

        $process = new Process(
            [$php, 'artisan', ...$command, '--no-interaction', '--no-ansi'],
            dirname(__DIR__, 3),
            [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'pgsql',
                'DB_DATABASE' => 'careerhub_guard_probe',
                'DB_URL' => '',
            ],
        );
        $process->run();

        // Symfony Console word-wraps exception messages to the terminal width,
        // which differs between machines and CI, so compare with whitespace collapsed.
        $output = Str::squish($process->getOutput().$process->getErrorOutput());

        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString(
            'Refusing to run in the testing environment against database "careerhub_guard_probe"; its name must end with "_test".',
            $output,
        );
    }
}
