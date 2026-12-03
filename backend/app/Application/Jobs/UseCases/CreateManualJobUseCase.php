<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Dtos\ManualJobDto;
use App\Application\Jobs\SavedJobAssembler;
use App\Domain\Jobs\InvalidSavedJobException;
use App\Domain\Jobs\SavedJob;

final readonly class CreateManualJobUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private SavedJobAssembler $assembler,
    ) {}

    /**
     * @throws InvalidSavedJobException
     */
    public function execute(int $userId, ManualJobDto $data): SavedJob
    {
        return $this->savedJobs->add($this->assembler->fromManualJob($userId, $data));
    }
}
