<?php

use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Application\Jobs\Exceptions\JobProviderException;
use App\Application\Jobs\Exceptions\JobProviderRateLimitedException;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotEditableException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Application\Profiles\Exceptions\ProfessionalProfileRequiredException;
use App\Domain\JobApplications\InvalidJobApplicationException;
use App\Domain\Jobs\InvalidSavedJobException;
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

        // Expected outcomes of application rules (ADR 0010): a fixed message each,
        // and not reported. Any other exception is reported as usual.
        $expected = [
            SavedJobNotFoundException::class => [Response::HTTP_NOT_FOUND, 'Saved job not found.'],
            ProviderJobNotFoundException::class => [Response::HTTP_NOT_FOUND, 'This job is no longer available.'],
            ProfessionalProfileNotFoundException::class => [Response::HTTP_NOT_FOUND, 'No professional profile has been created yet.'],
            SavedJobAlreadyExistsException::class => [Response::HTTP_CONFLICT, 'This job is already saved.'],
            SavedJobNotEditableException::class => [Response::HTTP_CONFLICT, 'A job saved from a job provider cannot be edited.'],
            ProfessionalProfileAlreadyExistsException::class => [Response::HTTP_CONFLICT, 'A professional profile already exists; update it instead.'],
            ProfessionalProfileRequiredException::class => [Response::HTTP_CONFLICT, 'Create a professional profile to assess job suitability.'],
            JobApplicationNotFoundException::class => [Response::HTTP_NOT_FOUND, 'No application is being tracked for this job.'],
            JobApplicationAlreadyExistsException::class => [Response::HTTP_CONFLICT, 'An application is already being tracked for this job.'],
            JobApplicationChangedException::class => [Response::HTTP_CONFLICT, 'This application changed since you opened it. Reload to see the latest version.'],
        ];
        $exceptions->dontReport(array_keys($expected));
        $exceptions->render(function (Throwable $exception) use ($expected): ?JsonResponse {
            [$status, $message] = $expected[$exception::class] ?? [null, null];

            return $status === null ? null : new JsonResponse(['message' => $message], $status);
        });

        $exceptions->render(fn (InvalidProfessionalProfileException|InvalidSavedJobException|InvalidJobApplicationException $exception) => new JsonResponse(
            ['message' => $exception->getMessage()],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        ));

        // The provider adapter logs the failure without request details; the
        // client only learns that job search is unavailable.
        $exceptions->dontReport(JobProviderException::class);
        $exceptions->render(function (JobProviderException $exception): JsonResponse {
            if ($exception instanceof InvalidJobProviderResponseException) {
                return new JsonResponse(
                    ['message' => 'The job search provider returned an unexpected response.'],
                    Response::HTTP_BAD_GATEWAY,
                );
            }

            $retryAfter = $exception instanceof JobProviderRateLimitedException ? $exception->retryAfterSeconds : null;

            return new JsonResponse(
                ['message' => 'Job search is temporarily unavailable.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
                $retryAfter === null ? [] : ['Retry-After' => (string) $retryAfter],
            );
        });
    })->create();
