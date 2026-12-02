<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Profiles\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('professional_profiles')]
#[Fillable([
    'user_id',
    'headline',
    'current_role_title',
    'summary',
    'target_roles',
    'preferred_locations',
    'contract_types',
    'working_hours',
    'working_arrangements',
    'salary_min_annual',
    'salary_max_annual',
])]
final class ProfessionalProfileModel extends Model
{
    /**
     * @return HasMany<ProfileSkillModel, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(ProfileSkillModel::class, 'professional_profile_id')->orderBy('position');
    }

    /**
     * @return HasMany<ProfileEmploymentModel, $this>
     */
    public function employments(): HasMany
    {
        return $this->hasMany(ProfileEmploymentModel::class, 'professional_profile_id')->orderBy('position');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'target_roles' => 'array',
            'preferred_locations' => 'array',
            'contract_types' => 'array',
            'working_hours' => 'array',
            'working_arrangements' => 'array',
            'salary_min_annual' => 'integer',
            'salary_max_annual' => 'integer',
        ];
    }
}
