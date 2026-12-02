<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFound;
use App\Application\Profiles\UseCases\UpdateProfessionalProfile;
use App\Http\Requests\Profiles\ProfessionalProfileRequest;
use App\Http\Resources\Profiles\ProfessionalProfileResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class UpdateProfessionalProfileController
{
    public function __invoke(
        ProfessionalProfileRequest $request,
        AuthenticationUseCase $authentication,
        UpdateProfessionalProfile $updateProfile,
    ): ProfessionalProfileResource|JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        try {
            $profile = $updateProfile->execute($user->id, $request->toData());
        } catch (ProfessionalProfileNotFound) {
            return new JsonResponse(['message' => 'No professional profile has been created yet.'], Response::HTTP_NOT_FOUND);
        }

        return new ProfessionalProfileResource($profile);
    }
}
