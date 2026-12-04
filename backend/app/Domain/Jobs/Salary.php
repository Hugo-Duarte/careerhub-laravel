<?php

declare(strict_types=1);

namespace App\Domain\Jobs;

final readonly class Salary
{
    public const float MAXIMUM_AMOUNT = 10_000_000.0;

    public function __construct(
        public ?float $minimum,
        public ?float $maximum,
        public ?string $currency,
        public ?SalaryPeriod $period,
        public ?float $annualMinimum = null,
        public ?float $annualMaximum = null,
    ) {
        if ($minimum === null && $maximum === null && $annualMinimum === null && $annualMaximum === null) {
            throw new InvalidSavedJobException('A salary needs at least one amount.');
        }

        foreach ([$minimum, $maximum, $annualMinimum, $annualMaximum] as $amount) {
            if ($amount !== null && (! is_finite($amount) || $amount < 0 || $amount > self::MAXIMUM_AMOUNT)) {
                throw new InvalidSavedJobException('Salary amounts must be between 0 and '.self::MAXIMUM_AMOUNT.'.');
            }
        }

        if (($minimum !== null && $maximum !== null && $minimum > $maximum)
            || ($annualMinimum !== null && $annualMaximum !== null && $annualMinimum > $annualMaximum)) {
            throw new InvalidSavedJobException('The minimum salary cannot exceed the maximum.');
        }

        if ($currency !== null && preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidSavedJobException('A salary currency must be a three-letter code.');
        }
    }
}
