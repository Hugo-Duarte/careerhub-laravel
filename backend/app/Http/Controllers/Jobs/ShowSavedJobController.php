<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Http\Request;

final class ShowSavedJobController extends Controller
{
    public function __invoke(
        Request $request,
        string $savedJobId,
        SavedJobRepositoryContract $savedJobs,
    ): SavedJobResource {
        $job = $savedJobs->findForUser($this->userId($request), (int) $savedJobId)
            ?? throw new SavedJobNotFoundException;

        return new SavedJobResource($job);
    }
}
