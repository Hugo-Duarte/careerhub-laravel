<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\GetJobUseCase;
use App\Http\Resources\Jobs\JobDetailResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ShowJobController
{
    public function __invoke(string $jobId, GetJobUseCase $getJob): JobDetailResource|JsonResponse
    {
        $job = $getJob->execute($jobId);

        if ($job === null) {
            return new JsonResponse(['message' => 'This job is no longer available.'], Response::HTTP_NOT_FOUND);
        }

        return new JobDetailResource($job);
    }
}
