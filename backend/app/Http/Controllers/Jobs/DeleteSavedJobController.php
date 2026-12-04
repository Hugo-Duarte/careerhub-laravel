<?php

declare(strict_types=1);

namespace App\Http\Controllers\Jobs;

use App\Application\Jobs\UseCases\DeleteSavedJobUseCase;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DeleteSavedJobController extends Controller
{
    public function __invoke(
        Request $request,
        string $savedJobId,
        DeleteSavedJobUseCase $deleteSavedJob,
    ): Response {
        $deleteSavedJob->execute($this->userId($request), (int) $savedJobId);

        return response()->noContent();
    }
}
