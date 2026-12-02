<?php

declare(strict_types=1);

namespace App\Application\Profiles\UseCases;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Domain\Profiles\ProfessionalProfile;

final readonly class GetProfessionalProfileUseCase
{
    public function __construct(
        private ProfessionalProfileRepositoryContract $profiles,
    ) {}

    public function execute(int $userId): ?ProfessionalProfile
    {
        return $this->profiles->findByUserId($userId);
    }
}
