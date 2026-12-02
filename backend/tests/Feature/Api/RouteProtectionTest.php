<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Every API route is private unless it is explicitly allowlisted here.
 */
final class RouteProtectionTest extends TestCase
{
    /** @var list<string> */
    private const array PUBLIC_API_ROUTES = [
        'GET api/health',
        'POST api/auth/login',
    ];

    #[Test]
    public function everyNonAllowlistedApiRouteRequiresAuthentication(): void
    {
        $unprotected = [];

        foreach ($this->apiRoutes() as $signature => $route) {
            if (in_array($signature, self::PUBLIC_API_ROUTES, true)) {
                continue;
            }

            if (! in_array('auth:sanctum', $route->gatherMiddleware(), true)) {
                $unprotected[] = $signature;
            }
        }

        self::assertSame([], $unprotected, 'API routes missing auth:sanctum: '.implode(', ', $unprotected));
    }

    #[Test]
    public function theAllowlistOnlyNamesRoutesThatExist(): void
    {
        $existing = array_keys($this->apiRoutes());

        foreach (self::PUBLIC_API_ROUTES as $signature) {
            self::assertContains($signature, $existing, "Allowlisted route {$signature} does not exist.");
        }
    }

    /**
     * @return array<string, Route>
     */
    private function apiRoutes(): array
    {
        /** @var Router $router */
        $router = $this->app->make('router');
        $routes = [];

        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes["{$method} {$route->uri()}"] = $route;
            }
        }

        return $routes;
    }
}
