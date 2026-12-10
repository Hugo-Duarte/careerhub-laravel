<?php

declare(strict_types=1);

namespace App\Http\Controllers\JobApplications;

use App\Application\JobApplications\Contracts\JobApplicationRepositoryContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\JobApplications\ListJobApplicationsRequest;
use App\Http\Resources\JobApplications\JobApplicationListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListJobApplicationsController extends Controller
{
    public function __invoke(
        ListJobApplicationsRequest $request,
        JobApplicationRepositoryContract $applications,
    ): AnonymousResourceCollection {
        $page = $applications->pageForUser(
            $this->userId($request),
            $request->status(),
            $request->page(),
            ListJobApplicationsRequest::RESULTS_PER_PAGE,
        );

        return JobApplicationListItemResource::collection($page->items)->additional([
            'meta' => [
                'page' => $page->page,
                'per_page' => $page->perPage,
                'total' => $page->total,
                'total_pages' => $page->totalPages,
            ],
        ]);
    }
}
