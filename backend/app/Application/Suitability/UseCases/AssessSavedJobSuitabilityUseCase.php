<?php

declare(strict_types=1);

namespace App\Application\Suitability\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\Exceptions\ProfessionalProfileRequiredException;
use App\Domain\Suitability\SuitabilityAssessment;

final readonly class AssessSavedJobSuitabilityUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private ProfessionalProfileRepositoryContract $profiles,
    ) {}

    /**
     * Ownership of the saved job is checked before the profile is read.
     *
     * @throws SavedJobNotFoundException
     * @throws ProfessionalProfileRequiredException
     */
    public function execute(int $userId, int $savedJobId): SuitabilityAssessment
    {
        $job = $this->savedJobs->findForUser($userId, $savedJobId) ?? throw new SavedJobNotFoundException;
        $profile = $this->profiles->findByUserId($userId) ?? throw new ProfessionalProfileRequiredException;

        return SuitabilityAssessment::of($profile->preferences, $job);
    }
}
