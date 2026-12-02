<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Domain\Profiles\ProfessionalProfile;

final class InMemoryProfessionalProfileRepository implements ProfessionalProfileRepositoryContract
{
    /** @var array<int, ProfessionalProfile> */
    public array $profiles = [];

    public function findByUserId(int $userId): ?ProfessionalProfile
    {
        return $this->profiles[$userId] ?? null;
    }

    public function create(ProfessionalProfile $profile): void
    {
        if (isset($this->profiles[$profile->userId])) {
            throw new ProfessionalProfileAlreadyExistsException;
        }

        $this->profiles[$profile->userId] = $profile;
    }

    public function update(ProfessionalProfile $profile): void
    {
        if (! isset($this->profiles[$profile->userId])) {
            throw new ProfessionalProfileNotFoundException;
        }

        $this->profiles[$profile->userId] = $profile;
    }
}
