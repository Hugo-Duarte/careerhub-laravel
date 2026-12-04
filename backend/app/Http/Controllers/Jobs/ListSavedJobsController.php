<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\ListSavedJobsUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Jobs\ListSavedJobsRequest;
use App\Http\Resources\Jobs\SavedJobSummaryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListSavedJobsController extends Controller
{
    public function __invoke(
        ListSavedJobsRequest $request,
        ListSavedJobsUseCase $listSavedJobs,
    ): AnonymousResourceCollection {
        $page = $listSavedJobs->execute($this->userId($request), $request->page());

        return SavedJobSummaryResource::collection($page->jobs)->additional([
            'meta' => [
                'page' => $page->page,
                'per_page' => $page->perPage,
                'total' => $page->total,
                'total_pages' => $page->totalPages,
            ],
        ]);
    }
}
