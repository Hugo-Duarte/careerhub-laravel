<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class HealthController
{
    public function __invoke(DatabaseHealthProbeContract $database): JsonResponse
    {
        $databaseAvailable = $database->isAvailable();

        return new JsonResponse(
            [
                'status' => $databaseAvailable ? 'ok' : 'degraded',
                'database' => $databaseAvailable ? 'ok' : 'unavailable',
            ],
            $databaseAvailable ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }
}
