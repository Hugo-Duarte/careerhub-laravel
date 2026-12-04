<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profiles;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Profiles\ProfessionalProfileResource;
use Illuminate\Http\Request;

final class ShowProfessionalProfileController extends Controller
{
    public function __invoke(
        Request $request,
        ProfessionalProfileRepositoryContract $profiles,
    ): ProfessionalProfileResource {
        $profile = $profiles->findByUserId($this->userId($request))
            ?? throw new ProfessionalProfileNotFoundException;

        return new ProfessionalProfileResource($profile);
    }
}
