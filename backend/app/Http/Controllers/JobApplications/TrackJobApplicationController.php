<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobApplications;

use App\Application\JobApplications\UseCases\TrackJobApplicationUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\JobApplications\JobApplicationRequest;
use App\Http\Resources\JobApplications\JobApplicationResource;
use Illuminate\Http\JsonResponse;

final class TrackJobApplicationController extends Controller
{
    public function __invoke(
        string $savedJobId,
        JobApplicationRequest $request,
        TrackJobApplicationUseCase $trackApplication,
    ): JsonResponse {
        return (new JobApplicationResource(
            $trackApplication->execute($this->userId($request), (int) $savedJobId, $request->toData()),
        ))->response()->setStatusCode(JsonResponse::HTTP_CREATED);
    }
}
