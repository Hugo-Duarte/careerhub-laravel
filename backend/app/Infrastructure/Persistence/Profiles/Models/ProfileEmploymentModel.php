<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Profiles\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('profile_employments')]
#[Fillable([
    'employer',
    'job_title',
    'location',
    'start_month',
    'end_month',
    'responsibilities',
    'achievements',
    'position',
])]
final class ProfileEmploymentModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_month' => 'date',
            'end_month' => 'date',
            'responsibilities' => 'array',
            'achievements' => 'array',
            'position' => 'integer',
        ];
    }
}
