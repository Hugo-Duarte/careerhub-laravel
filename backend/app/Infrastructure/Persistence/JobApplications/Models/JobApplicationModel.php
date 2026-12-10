<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\JobApplications\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('job_applications')]
#[Fillable([
    'user_id',
    'saved_job_id',
    'status',
    'applied_on',
    'follow_up_on',
    'notes',
    'version',
])]
final class JobApplicationModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'saved_job_id' => 'integer',
            'version' => 'integer',
            'applied_on' => 'immutable_date',
            'follow_up_on' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
