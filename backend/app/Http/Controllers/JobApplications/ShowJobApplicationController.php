<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobApplications;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobApplications\JobApplicationResource;
use Illuminate\Http\Request;

final class ShowJobApplicationController extends Controller
{
    public function __invoke(
        Request $request,
        string $savedJobId,
        SavedJobRepositoryContract $savedJobs,
        JobApplicationRepositoryContract $applications,
    ): JobApplicationResource {
        $userId = $this->userId($request);
        $savedJobs->findForUser($userId, (int) $savedJobId) ?? throw new SavedJobNotFoundException;

        return new JobApplicationResource(
            $applications->findForSavedJob($userId, (int) $savedJobId) ?? throw new JobApplicationNotFoundException,
        );
    }
}
