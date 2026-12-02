<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Application\Jobs\Dtos\SalaryDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SalaryDto $resource
 */
final class SalaryResource extends JsonResource
{
    public function __construct(SalaryDto $resource)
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
