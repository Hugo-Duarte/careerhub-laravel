<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\SearchJobsUseCase;
use App\Http\Requests\Jobs\SearchJobsRequest;
use App\Http\Resources\Jobs\JobSummaryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SearchJobsController
{
    public function __invoke(SearchJobsRequest $request, SearchJobsUseCase $searchJobs): AnonymousResourceCollection
    {
        $page = $searchJobs->execute($request->toCriteria(), $request->page());

        return JobSummaryResource::collection($page->jobs)->additional([
            'meta' => [
                'page' => $page->page,
                'per_page' => $page->perPage,
                'total' => $page->total,
                'total_pages' => $page->totalPages,
            ],
        ]);
    }
}
