<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ControllerTest extends TestCase
{
    #[Test]
    public function itReturnsTheAuthenticatedUsersId(): void
    {
        self::assertSame(42, $this->userId(new GenericUser(['id' => 42])));
    }

    #[Test]
    public function aRequestWithoutAUserIsUnauthenticated(): void
    {
        $this->expectException(AuthenticationException::class);

        $this->userId(null);
    }

    #[Test]
    #[DataProvider('invalidIdentifiers')]
    public function aUserWithoutAPositiveIntegerIdIsUnauthenticated(mixed $id): void
    {
        $this->expectException(AuthenticationException::class);

        $this->userId(new GenericUser(['id' => $id]));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidIdentifiers(): iterable
    {
        yield 'numeric string' => ['42'];
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'missing' => [null];
    }

    private function userId(?GenericUser $user): int
    {
        $request = Request::create('/api/user');
        $request->setUserResolver(static fn (): ?GenericUser => $user);

        $controller = new class extends Controller
        {
            public function resolve(Request $request): int
            {
                return $this->userId($request);
            }
        };

        return $controller->resolve($request);
    }
}
