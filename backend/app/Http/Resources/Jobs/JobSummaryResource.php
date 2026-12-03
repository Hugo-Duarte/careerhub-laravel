<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Application\Jobs\Dtos\JobSummaryDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property JobSummaryDto $resource
 */
final class JobSummaryResource extends JsonResource
{
    public function __construct(JobSummaryDto $resource)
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
            'summary' => $job->summary,
            'listing_url' => $job->listingUrl,
            'source' => $job->source->value,
        ];
    }
}
