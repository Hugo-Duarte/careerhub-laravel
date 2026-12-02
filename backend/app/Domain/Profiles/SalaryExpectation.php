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
            throw new InvalidProfessionalProfileException('A salary expectation needs a minimum or a maximum.');
        }

        if (($minimumAnnual !== null && $minimumAnnual < 0) || ($maximumAnnual !== null && $maximumAnnual < 0)) {
            throw new InvalidProfessionalProfileException('Salary expectations cannot be negative.');
        }

        if ($minimumAnnual !== null && $maximumAnnual !== null && $minimumAnnual > $maximumAnnual) {
            throw new InvalidProfessionalProfileException('The minimum salary cannot exceed the maximum.');
        }
    }
}
