<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobApplications;

use App\Application\JobApplications\UseCases\UpdateJobApplicationUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\JobApplications\JobApplicationRequest;
use App\Http\Resources\JobApplications\JobApplicationResource;

final class UpdateJobApplicationController extends Controller
{
    public function __invoke(
        string $savedJobId,
        JobApplicationRequest $request,
        UpdateJobApplicationUseCase $updateApplication,
    ): JobApplicationResource {
        return new JobApplicationResource(
            $updateApplication->execute($this->userId($request), (int) $savedJobId, $request->toData(), $request->applicationId(), $request->version()),
        );
    }
}
