<?php

declare(strict_types=1);

namespace App\Application\Jobs\Dtos;

use App\Domain\Jobs\SalaryPeriod;

final readonly class SalaryDto
{
    public function __construct(
        public ?float $minimum,
        public ?float $maximum,
        public ?string $currency,
        public ?SalaryPeriod $period,
        public ?float $annualMinimum,
        public ?float $annualMaximum,
    ) {}
}
