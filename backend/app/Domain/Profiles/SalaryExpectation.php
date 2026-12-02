<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

final readonly class SalaryExpectation
{
    public function __construct(
        public ?int $minimumAnnual,
        public ?int $maximumAnnual,
    ) {
        if ($minimumAnnual === null && $maximumAnnual === null) {
            throw new InvalidProfessionalProfile('A salary expectation needs a minimum or a maximum.');
        }

        if (($minimumAnnual !== null && $minimumAnnual < 0) || ($maximumAnnual !== null && $maximumAnnual < 0)) {
            throw new InvalidProfessionalProfile('Salary expectations cannot be negative.');
        }

        if ($minimumAnnual !== null && $maximumAnnual !== null && $minimumAnnual > $maximumAnnual) {
            throw new InvalidProfessionalProfile('The minimum salary cannot exceed the maximum.');
        }
    }
}
