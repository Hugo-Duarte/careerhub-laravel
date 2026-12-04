<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\UseCases\CreateManualJobUseCase;
use App\Http\Requests\Jobs\ManualJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CreateManualJobController
{
    public function __invoke(
        ManualJobRequest $request,
        AuthenticationUseCase $authentication,
        CreateManualJobUseCase $createManualJob,
    ): JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        $job = $createManualJob->execute($user->id, $request->toData());

        return (new SavedJobResource($job))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
