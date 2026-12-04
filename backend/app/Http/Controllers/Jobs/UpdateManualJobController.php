<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Jobs\Exceptions\SavedJobNotEditableException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Jobs\UseCases\UpdateManualJobUseCase;
use App\Http\Requests\Jobs\ManualJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class UpdateManualJobController
{
    public function __invoke(
        string $savedJobId,
        ManualJobRequest $request,
        AuthenticationUseCase $authentication,
        UpdateManualJobUseCase $updateManualJob,
    ): SavedJobResource|JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        try {
            $job = $updateManualJob->execute($user->id, (int) $savedJobId, $request->toData());
        } catch (SavedJobNotFoundException) {
            return new JsonResponse(['message' => 'Saved job not found.'], Response::HTTP_NOT_FOUND);
        } catch (SavedJobNotEditableException) {
            return new JsonResponse(
                ['message' => 'A job saved from a job provider cannot be edited.'],
                Response::HTTP_CONFLICT,
            );
        }

        return new SavedJobResource($job);
    }
}
