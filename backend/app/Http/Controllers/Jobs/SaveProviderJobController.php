<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\UseCases\SaveProviderJobUseCase;
use App\Http\Requests\Jobs\SaveProviderJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class SaveProviderJobController
{
    public function __invoke(
        SaveProviderJobRequest $request,
        AuthenticationUseCase $authentication,
        SaveProviderJobUseCase $saveProviderJob,
    ): JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        try {
            $job = $saveProviderJob->execute($user->id, $request->source(), $request->jobId());
        } catch (SavedJobAlreadyExistsException) {
            return new JsonResponse(['message' => 'This job is already saved.'], Response::HTTP_CONFLICT);
        } catch (ProviderJobNotFoundException) {
            return new JsonResponse(['message' => 'This job is no longer available.'], Response::HTTP_NOT_FOUND);
        }

        return (new SavedJobResource($job))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
