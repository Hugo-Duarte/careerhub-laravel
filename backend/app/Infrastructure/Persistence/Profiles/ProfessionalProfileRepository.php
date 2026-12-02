<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Profiles;

use App\Application\Profiles\Contracts\ProfessionalProfileRepositoryContract;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Domain\Profiles\ProfessionalProfile;
use App\Infrastructure\Persistence\Profiles\Mappers\ProfessionalProfileMapper;
use App\Infrastructure\Persistence\Profiles\Models\ProfessionalProfileModel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class ProfessionalProfileRepository implements ProfessionalProfileRepositoryContract
{
    private const string USER_UNIQUE_INDEX = 'professional_profiles_user_id_unique';

    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    public function findByUserId(int $userId): ?ProfessionalProfile
    {
        $model = ProfessionalProfileModel::query()
            ->with(['skills', 'employments'])
            ->where('user_id', $userId)
            ->first();

        return $model === null ? null : ProfessionalProfileMapper::toDomain($model);
    }

    public function create(ProfessionalProfile $profile): void
    {
        try {
            $this->connection->transaction(function () use ($profile): void {
                $model = ProfessionalProfileModel::query()->create(ProfessionalProfileMapper::toProfileAttributes($profile));

                $this->insertChildren($model, $profile);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), self::USER_UNIQUE_INDEX)) {
                throw $exception;
            }

            throw new ProfessionalProfileAlreadyExistsException;
        }
    }

    public function update(ProfessionalProfile $profile): void
    {
        $this->connection->transaction(function () use ($profile): void {
            $model = ProfessionalProfileModel::query()
                ->where('user_id', $profile->userId)
                ->lockForUpdate()
                ->first() ?? throw new ProfessionalProfileNotFoundException;

            $model->update(ProfessionalProfileMapper::toProfileAttributes($profile));
            $model->skills()->delete();
            $model->employments()->delete();

            $this->insertChildren($model, $profile);
        });
    }

    private function insertChildren(ProfessionalProfileModel $model, ProfessionalProfile $profile): void
    {
        $model->skills()->createMany(ProfessionalProfileMapper::toSkillAttributes($profile));
        $model->employments()->createMany(ProfessionalProfileMapper::toEmploymentAttributes($profile));
    }
}
