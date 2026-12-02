<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Profiles\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('profile_skills')]
#[Fillable(['name', 'category', 'years_of_experience', 'position'])]
final class ProfileSkillModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'years_of_experience' => 'integer',
            'position' => 'integer',
        ];
    }
}
