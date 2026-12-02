<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session-based login only works for first-party SPA requests, for which
 * Sanctum starts a session (and enforces CSRF). Requests from any other
 * origin are rejected instead of "succeeding" without a session.
 */
final class EnsureSessionIsAvailable
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return new JsonResponse(
                ['message' => 'This endpoint is only available to the CareerHub web application.'],
                Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
