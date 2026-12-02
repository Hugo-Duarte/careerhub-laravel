<?php

declare(strict_types=1);

namespace App\Application\Profiles\Contracts;

use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Domain\Profiles\ProfessionalProfile;

interface ProfessionalProfileRepositoryContract
{
    public function findByUserId(int $userId): ?ProfessionalProfile;

    /**
     * @throws ProfessionalProfileAlreadyExistsException
     */
    public function create(ProfessionalProfile $profile): void;

    /**
     * @throws ProfessionalProfileNotFoundException
     */
    public function update(ProfessionalProfile $profile): void;
}
