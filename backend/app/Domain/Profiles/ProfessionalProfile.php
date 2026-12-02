<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

final readonly class ProfessionalProfile
{
    public string $headline;

    public ?string $currentRole;

    public ?string $summary;

    /**
     * @param  list<Skill>  $skills
     * @param  list<Employment>  $employments
     */
    public function __construct(
        public int $userId,
        string $headline,
        ?string $currentRole,
        ?string $summary,
        public array $skills,
        public array $employments,
        public JobPreferences $preferences,
    ) {
        $this->headline = Text::required($headline, 'Headline');
        $this->currentRole = Text::optional($currentRole);
        $this->summary = Text::optional($summary);

        $skillNames = array_map(static fn (Skill $skill): string => mb_strtolower($skill->name), $skills);

        if (count($skillNames) !== count(array_unique($skillNames))) {
            throw new InvalidProfessionalProfileException('Skill names must be unique.');
        }
    }
}
