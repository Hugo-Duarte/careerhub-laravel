<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\SaveProviderJobUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Jobs\SaveProviderJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class SaveProviderJobController extends Controller
{
    public function __invoke(SaveProviderJobRequest $request, SaveProviderJobUseCase $saveProviderJob): JsonResponse
    {
        $job = $saveProviderJob->execute($this->userId($request), $request->source(), $request->jobId());

        return (new SavedJobResource($job))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
