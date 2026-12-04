<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\CreateManualJobUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Jobs\ManualJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CreateManualJobController extends Controller
{
    public function __invoke(
        ManualJobRequest $request,
        CreateManualJobUseCase $createManualJob,
    ): JsonResponse {
        $job = $createManualJob->execute($this->userId($request), $request->toData());

        return (new SavedJobResource($job))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
