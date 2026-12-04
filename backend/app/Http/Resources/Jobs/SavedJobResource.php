<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Domain\Jobs\SavedJob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SavedJob $resource
 */
final class SavedJobResource extends JsonResource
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
            'source_name' => JobSourceName::for($job->source),
            'provider_job_id' => $job->providerJobId,
            'title' => $job->title,
            'employer_name' => $job->employerName,
            'location' => $job->location,
            'salary' => $job->salary === null ? null : new SavedJobSalaryResource($job->salary),
            'posted_on' => $job->postedOn?->format('Y-m-d'),
            'expires_on' => $job->expiresOn?->format('Y-m-d'),
            'description' => $job->description,
            'contract_type' => $job->contractType?->value,
            'working_hours' => $job->workingHours?->value,
            'listing_url' => $job->listingUrl,
            'external_application_url' => $job->externalApplicationUrl,
            'is_editable' => $job->isEditable(),
            'captured_at' => $job->capturedAt?->toIso8601ZuluString(),
            'saved_at' => $job->savedAt?->toIso8601ZuluString(),
        ];
    }
}
