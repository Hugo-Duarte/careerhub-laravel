<?php

declare(strict_types=1);

namespace App\Application\Profiles\UseCases;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\Dtos\ProfessionalProfileDto;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\ProfessionalProfileAssembler;
use App\Domain\Profiles\InvalidProfessionalProfileException;
use App\Domain\Profiles\ProfessionalProfile;

final readonly class CreateProfessionalProfileUseCase
{
    public function __construct(
        private ProfessionalProfileRepositoryContract $profiles,
        private ProfessionalProfileAssembler $assembler,
    ) {}

    /**
     * @throws InvalidProfessionalProfileException
     * @throws ProfessionalProfileAlreadyExistsException
     */
    public function execute(int $userId, ProfessionalProfileDto $data): ProfessionalProfile
    {
        $profile = $this->assembler->toProfile($userId, $data);

        $this->profiles->create($profile);

        return $profile;
    }
}
