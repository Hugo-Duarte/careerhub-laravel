<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Application\Jobs\Dtos\JobDetailDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property JobDetailDto $resource
 */
final class JobDetailResource extends JsonResource
{
    public function __construct(JobDetailDto $resource)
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
            'title' => $job->title,
            'employer_name' => $job->employerName,
            'location' => $job->location,
            'salary' => $job->salary === null ? null : new SalaryResource($job->salary),
            'posted_on' => $job->postedOn?->format('Y-m-d'),
            'expires_on' => $job->expiresOn?->format('Y-m-d'),
            'description' => $job->description,
            'contract_type' => $job->contractType?->value,
            'working_hours' => $job->workingHours?->value,
            'listing_url' => $job->listingUrl,
            'external_application_url' => $job->externalApplicationUrl,
            'source' => $job->source->value,
            'source_name' => $job->sourceName,
        ];
    }
}
