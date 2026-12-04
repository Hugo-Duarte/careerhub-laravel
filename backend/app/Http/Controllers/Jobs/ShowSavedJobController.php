<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\UseCases\GetSavedJobUseCase;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ShowSavedJobController
{
    public function __invoke(
        string $savedJobId,
        AuthenticationUseCase $authentication,
        GetSavedJobUseCase $getSavedJob,
    ): SavedJobResource|JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        $job = $getSavedJob->execute($user->id, (int) $savedJobId);

        if ($job === null) {
            return new JsonResponse(['message' => 'Saved job not found.'], Response::HTTP_NOT_FOUND);
        }

        return new SavedJobResource($job);
    }
}
