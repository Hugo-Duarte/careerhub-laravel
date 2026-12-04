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
            ...(new SavedJobSummaryResource($job))->toArray($request),
            'posted_on' => $job->postedOn?->format('Y-m-d'),
            'description' => $job->description,
            'listing_url' => $job->listingUrl,
            'external_application_url' => $job->externalApplicationUrl,
            'is_editable' => $job->isEditable(),
            'captured_at' => $job->capturedAt?->toIso8601ZuluString(),
        ];
    }
}
