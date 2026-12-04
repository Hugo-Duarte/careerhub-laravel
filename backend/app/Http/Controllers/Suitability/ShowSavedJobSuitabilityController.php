<?php

declare(strict_types=1);

namespace App\Http\Controllers\Suitability;

use App\Application\Suitability\UseCases\AssessSavedJobSuitabilityUseCase;
use App\Http\Controllers\Controller;
use App\Http\Resources\Suitability\SuitabilityAssessmentResource;
use Illuminate\Http\Request;

final class ShowSavedJobSuitabilityController extends Controller
{
    public function __invoke(
        Request $request,
        string $savedJobId,
        AssessSavedJobSuitabilityUseCase $assessSuitability,
    ): SuitabilityAssessmentResource {
        return new SuitabilityAssessmentResource(
            $assessSuitability->execute($this->userId($request), (int) $savedJobId),
        );
    }
}
