<?php

declare(strict_types=1);

namespace App\Application\Profiles\DTOs;

final readonly class EmploymentData
{
    /**
     * @param  list<string>  $responsibilities
     * @param  list<string>  $achievements
     */
    public function __construct(
        public string $employer,
        public string $jobTitle,
        public ?string $location,
        public string $startMonth,
        public ?string $endMonth,
        public array $responsibilities,
        public array $achievements,
    ) {}
}
