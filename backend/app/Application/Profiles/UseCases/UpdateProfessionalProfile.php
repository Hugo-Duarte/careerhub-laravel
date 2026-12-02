<?php

declare(strict_types=1);

namespace App\Application\Profiles\UseCases;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\DTOs\ProfessionalProfileData;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFound;
use App\Application\Profiles\ProfessionalProfileAssembler;
use App\Domain\Profiles\InvalidProfessionalProfile;
use App\Domain\Profiles\ProfessionalProfile;

final readonly class UpdateProfessionalProfile
{
    public function __construct(
        private ProfessionalProfileRepositoryContract $profiles,
        private ProfessionalProfileAssembler $assembler,
    ) {}

    /**
     * @throws InvalidProfessionalProfile
     * @throws ProfessionalProfileNotFound
     */
    public function execute(int $userId, ProfessionalProfileData $data): ProfessionalProfile
    {
        $profile = $this->assembler->toProfile($userId, $data);

        $this->profiles->update($profile);

        return $profile;
    }
}
