<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

final readonly class Employment
{
    public string $employer;

    public string $jobTitle;

    public ?string $location;

    /** @var list<string> */
    public array $responsibilities;

    /** @var list<string> */
    public array $achievements;

    /**
     * @param  list<string>  $responsibilities
     * @param  list<string>  $achievements
     */
    public function __construct(
        string $employer,
        string $jobTitle,
        ?string $location,
        public YearMonth $startMonth,
        public ?YearMonth $endMonth,
        array $responsibilities = [],
        array $achievements = [],
    ) {
        $this->employer = Text::required($employer, 'Employer');
        $this->jobTitle = Text::required($jobTitle, 'Job title');
        $this->location = Text::optional($location);
        $this->responsibilities = Text::requiredList($responsibilities, 'Responsibility');
        $this->achievements = Text::requiredList($achievements, 'Achievement');

        if ($endMonth !== null && $endMonth->isBefore($startMonth)) {
            throw new InvalidProfessionalProfileException('An employment cannot end before it starts.');
        }
    }

    public function isCurrent(): bool
    {
        return $this->endMonth === null;
    }
}
