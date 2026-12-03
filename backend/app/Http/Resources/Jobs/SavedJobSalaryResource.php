<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Domain\Jobs\Salary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Salary $resource
 */
final class SavedJobSalaryResource extends JsonResource
{
    public function __construct(Salary $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $salary = $this->resource;

        return [
            'minimum' => $salary->minimum,
            'maximum' => $salary->maximum,
            'currency' => $salary->currency,
            'period' => $salary->period?->value,
            'annual_minimum' => $salary->annualMinimum,
            'annual_maximum' => $salary->annualMaximum,
        ];
    }
}
