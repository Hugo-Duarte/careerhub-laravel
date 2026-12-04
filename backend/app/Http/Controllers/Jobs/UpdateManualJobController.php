<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\UpdateManualJobUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Jobs\ManualJobRequest;
use App\Http\Resources\Jobs\SavedJobResource;

final class UpdateManualJobController extends Controller
{
    public function __invoke(
        string $savedJobId,
        ManualJobRequest $request,
        UpdateManualJobUseCase $updateManualJob,
    ): SavedJobResource {
        return new SavedJobResource(
            $updateManualJob->execute($this->userId($request), (int) $savedJobId, $request->toData()),
        );
    }
}
