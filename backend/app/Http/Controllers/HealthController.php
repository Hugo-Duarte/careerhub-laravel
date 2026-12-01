<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Health\CheckSystemHealth;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class HealthController
{
    public function __invoke(CheckSystemHealth $checkSystemHealth): JsonResponse
    {
        $health = $checkSystemHealth->execute();

        return new JsonResponse(
            [
                'status' => $health->isHealthy() ? 'ok' : 'degraded',
                'database' => $health->databaseAvailable ? 'ok' : 'unavailable',
            ],
            $health->isHealthy() ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }
}
