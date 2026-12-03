<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Dtos\ManualJobDto;
use App\Application\Jobs\Exceptions\SavedJobNotEditableException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Jobs\SavedJobAssembler;
use App\Domain\Jobs\InvalidSavedJobException;
use App\Domain\Jobs\SavedJob;

final readonly class UpdateManualJobUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private SavedJobAssembler $assembler,
    ) {}

    /**
     * @throws SavedJobNotFoundException
     * @throws SavedJobNotEditableException
     * @throws InvalidSavedJobException
     */
    public function execute(int $userId, int $savedJobId, ManualJobDto $data): SavedJob
    {
        $existing = $this->savedJobs->findForUser($userId, $savedJobId) ?? throw new SavedJobNotFoundException;

        if (! $existing->isEditable()) {
            throw new SavedJobNotEditableException;
        }

        return $this->savedJobs->update(
            $this->assembler->fromManualJob($userId, $data, $savedJobId, $existing->savedAt),
        );
    }
}
