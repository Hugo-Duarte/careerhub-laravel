<?php

use App\Domain\Profiles\InvalidProfessionalProfileException;
use App\Http\Middleware\PreventResponseCaching;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum SPA (cookie) authentication for first-party frontend requests.
        $middleware->statefulApi();

        // Global rather than in the api group: route middleware such as auth and
        // throttle are priority-sorted ahead of group middleware, so their 401 and
        // 429 responses would bypass it.
        $middleware->append(PreventResponseCaching::class);

        // API-only backend: never redirect guests to a login page (there is
        // none); unauthenticated API requests receive a 401 JSON response.
        $middleware->redirectGuestsTo(null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (InvalidProfessionalProfileException $exception) => new JsonResponse(
            ['message' => $exception->getMessage()],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        ));
    })->create();
