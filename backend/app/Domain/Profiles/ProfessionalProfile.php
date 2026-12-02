<?php

declare(strict_types=1);

namespace App\Domain\Profiles;

use Illuminate\Support\Str;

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

        if (collect($skills)->duplicatesStrict(static fn (Skill $skill): string => Str::lower($skill->name))->isNotEmpty()) {
            throw new InvalidProfessionalProfileException('Skill names must be unique.');
        }
    }
}
