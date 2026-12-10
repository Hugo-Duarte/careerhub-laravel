<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobApplications;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DeleteJobApplicationController extends Controller
{
    public function __invoke(
        Request $request,
        string $savedJobId,
        SavedJobRepositoryContract $savedJobs,
        JobApplicationRepositoryContract $applications,
    ): Response {
        $userId = $this->userId($request);
        $savedJobs->findForUser($userId, (int) $savedJobId) ?? throw new SavedJobNotFoundException;

        if (! $applications->deleteForSavedJob($userId, (int) $savedJobId)) {
            throw new JobApplicationNotFoundException;
        }

        return response()->noContent();
    }
}
