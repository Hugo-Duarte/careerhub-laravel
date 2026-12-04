<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Profiles\UseCases\UpdateProfessionalProfileUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profiles\ProfessionalProfileRequest;
use App\Http\Resources\Profiles\ProfessionalProfileResource;

final class UpdateProfessionalProfileController extends Controller
{
    public function __invoke(
        ProfessionalProfileRequest $request,
        UpdateProfessionalProfileUseCase $updateProfile,
    ): ProfessionalProfileResource {
        return new ProfessionalProfileResource($updateProfile->execute($this->userId($request), $request->toData()));
    }
}
