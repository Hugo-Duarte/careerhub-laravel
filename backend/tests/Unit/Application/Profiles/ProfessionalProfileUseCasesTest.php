<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Profiles;

use App\Application\Profiles\Dtos\EmploymentDto;
use App\Application\Profiles\Dtos\JobPreferencesDto;
use App\Application\Profiles\Dtos\ProfessionalProfileDto;
use App\Application\Profiles\Dtos\SkillDto;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Application\Profiles\ProfessionalProfileAssembler;
use App\Application\Profiles\UseCases\CreateProfessionalProfileUseCase;
use App\Application\Profiles\UseCases\GetProfessionalProfileUseCase;
use App\Application\Profiles\UseCases\UpdateProfessionalProfileUseCase;
use App\Domain\Profiles\ContractType;
use App\Domain\Profiles\InvalidProfessionalProfileException;
use App\Domain\Profiles\SkillCategory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProfessionalProfileRepository;

final class ProfessionalProfileUseCasesTest extends TestCase
{
    private InMemoryProfessionalProfileRepository $profiles;

    protected function setUp(): void
    {
        $this->profiles = new InMemoryProfessionalProfileRepository;
    }

    #[Test]
    public function itCreatesAProfileForTheGivenUser(): void
    {
        $profile = $this->create()->execute(7, $this->data('Engineer'));

        self::assertSame(7, $profile->userId);
        self::assertSame('Engineer', $profile->headline);
        self::assertSame('PHP', $profile->skills[0]->name);
        self::assertSame('2021-06', $profile->employments[0]->startMonth->toString());
        self::assertSame([ContractType::Permanent], $profile->preferences->contractTypes);
        self::assertSame(45_000, $profile->preferences->salary?->minimumAnnual);
        self::assertSame($profile, $this->get()->execute(7));
    }

    #[Test]
    public function itDoesNotCreateASecondProfileForTheSameUser(): void
    {
        $this->create()->execute(7, $this->data('First'));

        $this->expectException(ProfessionalProfileAlreadyExistsException::class);

        $this->create()->execute(7, $this->data('Second'));
    }

    #[Test]
    public function itUpdatesAnExistingProfile(): void
    {
        $this->create()->execute(7, $this->data('First'));

        $updated = (new UpdateProfessionalProfileUseCase($this->profiles, new ProfessionalProfileAssembler))->execute(7, $this->data('Second'));

        self::assertSame('Second', $updated->headline);
        self::assertSame('Second', $this->get()->execute(7)?->headline);
    }

    #[Test]
    public function itDoesNotUpdateAMissingProfile(): void
    {
        $this->expectException(ProfessionalProfileNotFoundException::class);

        (new UpdateProfessionalProfileUseCase($this->profiles, new ProfessionalProfileAssembler))->execute(7, $this->data('Engineer'));
    }

    #[Test]
    public function itReturnsNullWhenTheUserHasNoProfile(): void
    {
        self::assertNull($this->get()->execute(7));
    }

    #[Test]
    public function itRejectsDataThatBreaksDomainRulesWithoutPersistingIt(): void
    {
        try {
            $this->create()->execute(7, $this->data('Engineer', salaryMinimum: 90_000, salaryMaximum: 50_000));
            self::fail('An invalid salary range was accepted.');
        } catch (InvalidProfessionalProfileException) {
            self::assertNull($this->get()->execute(7));
        }
    }

    #[Test]
    public function itOmitsTheSalaryExpectationWhenNoBoundIsGiven(): void
    {
        $profile = $this->create()->execute(7, $this->data('Engineer', salaryMinimum: null, salaryMaximum: null));

        self::assertNull($profile->preferences->salary);
    }

    private function create(): CreateProfessionalProfileUseCase
    {
        return new CreateProfessionalProfileUseCase($this->profiles, new ProfessionalProfileAssembler);
    }

    private function get(): GetProfessionalProfileUseCase
    {
        return new GetProfessionalProfileUseCase($this->profiles);
    }

    private function data(string $headline, ?int $salaryMinimum = 45_000, ?int $salaryMaximum = 60_000): ProfessionalProfileDto
    {
        return new ProfessionalProfileDto(
            headline: $headline,
            currentRole: null,
            summary: null,
            skills: [new SkillDto('PHP', SkillCategory::ProgrammingLanguage, 4)],
            employments: [new EmploymentDto('Example Ltd', 'Developer', null, '2021-06', null, ['Build APIs'], [])],
            preferences: new JobPreferencesDto(['Engineer'], ['Leeds'], [ContractType::Permanent], [], [], $salaryMinimum, $salaryMaximum),
        );
    }
}
