<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\UseCases\ListSavedJobsUseCase;
use App\Http\Requests\Jobs\ListSavedJobsRequest;
use App\Http\Resources\Jobs\SavedJobSummaryResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListSavedJobsController
{
    public function __invoke(
        ListSavedJobsRequest $request,
        AuthenticationUseCase $authentication,
        ListSavedJobsUseCase $listSavedJobs,
    ): AnonymousResourceCollection {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        $page = $listSavedJobs->execute($user->id, $request->page());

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
