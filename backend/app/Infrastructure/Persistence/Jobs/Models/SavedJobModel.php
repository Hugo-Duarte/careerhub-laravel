<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Jobs\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('saved_jobs')]
#[Fillable([
    'user_id',
    'source',
    'provider_job_id',
    'title',
    'employer_name',
    'location',
    'salary_minimum',
    'salary_maximum',
    'salary_currency',
    'salary_period',
    'salary_annual_minimum',
    'salary_annual_maximum',
    'posted_on',
    'expires_on',
    'description',
    'contract_type',
    'working_hours',
    'listing_url',
    'external_application_url',
    'captured_at',
])]
final class SavedJobModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'salary_minimum' => 'float',
            'salary_maximum' => 'float',
            'salary_annual_minimum' => 'float',
            'salary_annual_maximum' => 'float',
            'posted_on' => 'immutable_date',
            'expires_on' => 'immutable_date',
            'captured_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
