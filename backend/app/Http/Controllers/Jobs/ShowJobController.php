<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Http\Resources\Jobs\JobDetailResource;

final class ShowJobController
{
    public function __invoke(string $jobId, JobProviderContract $jobs): JobDetailResource
    {
        return new JobDetailResource($jobs->find($jobId) ?? throw new ProviderJobNotFoundException);
    }
}
