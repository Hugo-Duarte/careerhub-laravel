<?php

declare(strict_types=1);

namespace App\Application\Profiles\Contracts;

use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExists;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFound;
use App\Domain\Profiles\ProfessionalProfile;

interface ProfessionalProfileRepositoryContract
{
    public function findByUserId(int $userId): ?ProfessionalProfile;

    /**
     * @throws ProfessionalProfileAlreadyExists
     */
    public function create(ProfessionalProfile $profile): void;

    /**
     * @throws ProfessionalProfileNotFound
     */
    public function update(ProfessionalProfile $profile): void;
}
