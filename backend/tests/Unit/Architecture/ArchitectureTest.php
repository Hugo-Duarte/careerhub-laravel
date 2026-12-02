<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use Illuminate\Database\Eloquent\Model;
use PhpToken;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

/**
 * Enforces only decisions recorded in ADR 0003, ADR 0015 and ARCHITECTURE.md section 3.
 */
final class ArchitectureTest extends TestCase
{
    private const string APP_DIRECTORY = __DIR__.'/../../../app';

    #[Test]
    public function theDomainHasNoFrameworkHttpOrOuterLayerDependencies(): void
    {
        $this->assertNoReferences('App\Domain', [
            'Illuminate\\',
            'Laravel\\',
            'Symfony\Component\HttpFoundation\\',
            'Symfony\Component\HttpKernel\\',
            'App\Application\\',
            'App\Infrastructure\\',
            'App\Http\\',
            'App\Providers\\',
        ]);
    }

    #[Test]
    public function theApplicationLayerDependsOnNeitherOuterLayersNorEloquent(): void
    {
        $this->assertNoReferences('App\Application', [
            'App\Infrastructure\\',
            'App\Http\\',
            'App\Providers\\',
            'Illuminate\Database\Eloquent\\',
        ]);
    }

    #[Test]
    public function thePresentationLayerDoesNotDependOnInfrastructure(): void
    {
        $this->assertNoReferences('App\Http', ['App\Infrastructure\\']);
    }

    #[Test]
    public function eloquentModelsLiveInInfrastructure(): void
    {
        $misplaced = array_filter(
            $this->classes(),
            static fn (ReflectionClass $class): bool => $class->isSubclassOf(Model::class)
                && ! str_starts_with($class->getName(), 'App\Infrastructure\\'),
        );

        self::assertSame([], array_values(array_map(static fn (ReflectionClass $class): string => $class->getName(), $misplaced)));
    }

    #[Test]
    public function applicationContractsAreSuffixedContract(): void
    {
        $violations = [];
        foreach ($this->classes() as $class) {
            if ($class->isInterface() && str_starts_with($class->getName(), 'App\Application\\') && ! str_ends_with($class->getShortName(), 'Contract')) {
                $violations[] = $class->getName();
            }
        }

        self::assertSame([], $violations);
    }

    #[Test]
    public function contractImplementationsTakeThePlainContractName(): void
    {
        $violations = [];
        foreach ($this->classes() as $class) {
            if ($class->isInterface()) {
                continue;
            }
            foreach ($class->getInterfaces() as $interface) {
                $contract = $interface->getShortName();
                if (str_starts_with($interface->getName(), 'App\\') && str_ends_with($contract, 'Contract')
                    && $class->getShortName() !== substr($contract, 0, -strlen('Contract'))) {
                    $violations[] = $class->getName().' implements '.$interface->getName();
                }
            }
        }

        self::assertSame([], $violations);
    }

    #[Test]
    public function controllersAreInvokable(): void
    {
        $violations = [];
        foreach ($this->classes() as $class) {
            if (! str_starts_with($class->getName(), 'App\Http\Controllers\\') || $class->isAbstract()) {
                continue;
            }
            $publicMethods = array_map(
                static fn (ReflectionMethod $method): string => $method->getName(),
                array_filter(
                    $class->getMethods(ReflectionMethod::IS_PUBLIC),
                    static fn (ReflectionMethod $method): bool => $method->getDeclaringClass()->getName() === $class->getName(),
                ),
            );
            if (array_values(array_diff($publicMethods, ['__construct'])) !== ['__invoke']) {
                $violations[] = $class->getName();
            }
        }

        self::assertSame([], $violations);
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
     * @return list<ReflectionClass<object>>
     */
    private function classes(): array
    {
        $classes = [];
        foreach (array_keys($this->files()) as $fqcn) {
            if (class_exists($fqcn) || interface_exists($fqcn) || enum_exists($fqcn)) {
                $classes[] = new ReflectionClass($fqcn);
            }
        }

        return $classes;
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
        ksort($files);

        return $files;
    }
}
