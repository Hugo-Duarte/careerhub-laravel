<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Jobs\UseCases\DeleteSavedJobUseCase;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

final class DeleteSavedJobController
{
    public function __invoke(
        string $savedJobId,
        AuthenticationUseCase $authentication,
        DeleteSavedJobUseCase $deleteSavedJob,
    ): HttpResponse|JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        try {
            $deleteSavedJob->execute($user->id, (int) $savedJobId);
        } catch (SavedJobNotFoundException) {
            return new JsonResponse(['message' => 'Saved job not found.'], Response::HTTP_NOT_FOUND);
        }

        return new HttpResponse(status: Response::HTTP_NO_CONTENT);
    }
}
