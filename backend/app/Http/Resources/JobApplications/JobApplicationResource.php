<?php

declare(strict_types=1);

namespace App\Http\Resources\JobApplications;

use App\Domain\JobApplications\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property JobApplication $resource
 */
final class JobApplicationResource extends JsonResource
{
    public function __construct(JobApplication $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $application = $this->resource;

        return [
            'id' => $application->id,
            'saved_job_id' => $application->savedJobId,
            'status' => $application->status->value,
            'applied_on' => $application->appliedOn?->format('Y-m-d'),
            'follow_up_on' => $application->followUpOn?->format('Y-m-d'),
            'notes' => $application->notes,
            'version' => $application->version,
            'created_at' => $application->createdAt?->toIso8601ZuluString(),
            'updated_at' => $application->updatedAt?->toIso8601ZuluString(),
        ];
    }
}
