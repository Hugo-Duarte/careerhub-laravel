<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\UseCases\CreateProfessionalProfileUseCase;
use App\Http\Requests\Profiles\ProfessionalProfileRequest;
use App\Http\Resources\Profiles\ProfessionalProfileResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CreateProfessionalProfileController
{
    public function __invoke(
        ProfessionalProfileRequest $request,
        AuthenticationUseCase $authentication,
        CreateProfessionalProfileUseCase $createProfile,
    ): JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        try {
            $profile = $createProfile->execute($user->id, $request->toData());
        } catch (ProfessionalProfileAlreadyExistsException) {
            return new JsonResponse(['message' => 'A professional profile already exists; update it instead.'], Response::HTTP_CONFLICT);
        }

        return (new ProfessionalProfileResource($profile))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
