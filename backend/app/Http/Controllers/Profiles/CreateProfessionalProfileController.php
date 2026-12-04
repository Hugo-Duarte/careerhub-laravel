<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Profiles\UseCases\CreateProfessionalProfileUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profiles\ProfessionalProfileRequest;
use App\Http\Resources\Profiles\ProfessionalProfileResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CreateProfessionalProfileController extends Controller
{
    public function __invoke(
        ProfessionalProfileRequest $request,
        CreateProfessionalProfileUseCase $createProfile,
    ): JsonResponse {
        $profile = $createProfile->execute($this->userId($request), $request->toData());

        return (new ProfessionalProfileResource($profile))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
