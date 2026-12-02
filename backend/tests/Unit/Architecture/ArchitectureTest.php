<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PhpToken;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Enforces the dependency direction (ADR 0003) and layer responsibilities (ADR 0019).
 * Laravel support functionality is allowed in every layer; persistence, HTTP and
 * routing belong to Infrastructure and Presentation.
 */
final class ArchitectureTest extends TestCase
{
    private const string APP_DIRECTORY = __DIR__.'/../../../app';

    private const array PERSISTENCE_AND_HTTP = [
        'Illuminate\Database\\',
        'Illuminate\Http\\',
        'Illuminate\Routing\\',
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\Http',
        'Illuminate\Support\Facades\Request',
        'Illuminate\Support\Facades\Route',
    ];

    #[Test]
    public function theDomainDependsOnNoOuterLayerAndNoPersistenceOrHttp(): void
    {
        $this->assertNoReferences('App\Domain', [
            'App\Application\\',
            'App\Infrastructure\\',
            'App\Http\\',
            'App\Providers\\',
            ...self::PERSISTENCE_AND_HTTP,
        ]);
    }

    #[Test]
    public function theApplicationLayerDependsOnNoOuterLayerAndNoPersistenceOrHttp(): void
    {
        $this->assertNoReferences('App\Application', [
            'App\Infrastructure\\',
            'App\Http\\',
            'App\Providers\\',
            ...self::PERSISTENCE_AND_HTTP,
        ]);
    }

    #[Test]
    public function presentationDoesNotDependOnInfrastructure(): void
    {
        $this->assertNoReferences('App\Http', ['App\Infrastructure\\']);
    }

    #[Test]
    public function infrastructureDoesNotDependOnPresentation(): void
    {
        $this->assertNoReferences('App\Infrastructure', ['App\Http\\']);
    }

    /**
     * @param  list<string>  $forbiddenPrefixes
     */
    private function assertNoReferences(string $namespace, array $forbiddenPrefixes): void
    {
        $violations = [];
        foreach ($this->files() as $fqcn => $path) {
            if (! str_starts_with($fqcn, $namespace.'\\')) {
                continue;
            }
            foreach ($this->referencedNames($path) as $name) {
                foreach ($forbiddenPrefixes as $prefix) {
                    if (str_starts_with($name, $prefix)) {
                        $violations[] = "{$fqcn} references {$name}";
                    }
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * @return list<string>
     */
    private function referencedNames(string $path): array
    {
        $names = [];
        $afterNamespaceKeyword = false;
        foreach (PhpToken::tokenize((string) file_get_contents($path)) as $token) {
            if ($token->is(T_NAMESPACE)) {
                $afterNamespaceKeyword = true;

                continue;
            }
            if ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                if (! $afterNamespaceKeyword) {
                    $names[] = ltrim($token->text, '\\');
                }
                $afterNamespaceKeyword = false;
            }
        }

        return $names;
    }

    /**
     * @return array<string, string> fully qualified class name => file path
     */
    private function files(): array
    {
        $directory = (string) realpath(self::APP_DIRECTORY);
        $files = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($directory) + 1, -strlen('.php'));
            $files['App\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative)] = $file->getPathname();
        }

        return $files;
    }
}
