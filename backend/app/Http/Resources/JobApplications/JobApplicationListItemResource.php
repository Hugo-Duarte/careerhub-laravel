<?php

declare(strict_types=1);

namespace App\Http\Resources\JobApplications;

use App\Application\JobApplications\Dtos\JobApplicationListItemDto;
use App\Http\Resources\Jobs\SavedJobSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property JobApplicationListItemDto $resource
 */
final class JobApplicationListItemResource extends JsonResource
{
    public function __construct(JobApplicationListItemDto $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = $this->resource;

        return [
            ...(new JobApplicationResource($item->application))->toArray($request),
            'job' => [
                'id' => $item->application->savedJobId,
                'title' => $item->jobTitle,
                'employer_name' => $item->jobEmployerName,
                'location' => $item->jobLocation,
                'source_name' => SavedJobSummaryResource::sourceName($item->jobSource),
            ],
        ];
    }
}
