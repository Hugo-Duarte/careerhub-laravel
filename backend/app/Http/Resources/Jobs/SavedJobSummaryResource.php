<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SavedJob $resource
 */
final class SavedJobSummaryResource extends JsonResource
{
    public function __construct(SavedJob $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $job = $this->resource;

        return [
            'id' => $job->id,
            'source' => $job->source->value,
            'source_name' => self::sourceName($job->source),
            'provider_job_id' => $job->providerJobId,
            'title' => $job->title,
            'employer_name' => $job->employerName,
            'location' => $job->location,
            'salary' => $job->salary === null ? null : new SavedJobSalaryResource($job->salary),
            'expires_on' => $job->expiresOn?->format('Y-m-d'),
            'contract_type' => $job->contractType?->value,
            'working_hours' => $job->workingHours?->value,
            'saved_at' => $job->savedAt?->toIso8601ZuluString(),
        ];
    }

    private static function sourceName(JobSource $source): string
    {
        return match ($source) {
            JobSource::Manual => 'Manual entry',
            JobSource::Reed => 'Reed',
        };
    }
}
