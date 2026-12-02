<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Auth\UseCases\AuthenticationUseCase;
use App\Application\Profiles\UseCases\GetProfessionalProfileUseCase;
use App\Http\Resources\Profiles\ProfessionalProfileResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ShowProfessionalProfileController
{
    public function __invoke(
        AuthenticationUseCase $authentication,
        GetProfessionalProfileUseCase $getProfile,
    ): ProfessionalProfileResource|JsonResponse {
        $user = $authentication->currentUser() ?? throw new AuthenticationException;

        $profile = $getProfile->execute($user->id);

        if ($profile === null) {
            return new JsonResponse(['message' => 'No professional profile has been created yet.'], Response::HTTP_NOT_FOUND);
        }

        return new ProfessionalProfileResource($profile);
    }
}
