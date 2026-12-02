<?php

declare(strict_types=1);

namespace App\Http\Resources\Jobs;

use App\Application\Jobs\Dtos\SalaryDto;

final readonly class SalaryResource
{
    /**
     * @return array{minimum: ?float, maximum: ?float, currency: ?string, period: ?string, annual_minimum: ?float, annual_maximum: ?float}|null
     */
    public static function toArray(?SalaryDto $salary): ?array
    {
        if ($salary === null) {
            return null;
        }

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
