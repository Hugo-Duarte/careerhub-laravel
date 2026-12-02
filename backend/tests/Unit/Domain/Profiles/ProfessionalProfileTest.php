<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Profiles;

use App\Domain\Profiles\Employment;
use App\Domain\Profiles\InvalidProfessionalProfileException;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Profiles\Skill;
use App\Domain\Profiles\SkillCategory;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Profiles\YearMonth;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProfessionalProfileTest extends TestCase
{
    #[Test]
    public function itTrimsTextAndTreatsBlankOptionalTextAsMissing(): void
    {
        $profile = new ProfessionalProfile(1, '  Engineer  ', '   ', ' Summary ', [], [], new JobPreferences);

        self::assertSame('Engineer', $profile->headline);
        self::assertNull($profile->currentRole);
        self::assertSame('Summary', $profile->summary);
    }

    #[Test]
    public function itRejectsABlankHeadline(): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new ProfessionalProfile(1, '   ', null, null, [], [], new JobPreferences);
    }

    #[Test]
    public function aZeroIsNotBlankText(): void
    {
        $profile = new ProfessionalProfile(1, '0', '0', null, [], [], new JobPreferences);

        self::assertSame('0', $profile->headline);
        self::assertSame('0', $profile->currentRole);
    }

    #[Test]
    public function numericSkillNamesAreComparedAsText(): void
    {
        $profile = new ProfessionalProfile(1, 'Engineer', null, null, [
            new Skill('1', SkillCategory::Tool),
            new Skill('1.0', SkillCategory::Tool),
        ], [], new JobPreferences);

        self::assertCount(2, $profile->skills);
    }

    #[Test]
    public function itRejectsSkillNamesThatDifferOnlyByCase(): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new ProfessionalProfile(1, 'Engineer', null, null, [
            new Skill('PHP', SkillCategory::ProgrammingLanguage),
            new Skill('php', SkillCategory::ProgrammingLanguage),
        ], [], new JobPreferences);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidYears(): iterable
    {
        yield 'negative' => [-1];
        yield 'too many' => [Skill::MAXIMUM_YEARS_OF_EXPERIENCE + 1];
    }

    #[Test]
    #[DataProvider('invalidYears')]
    public function itRejectsYearsOfExperienceOutOfRange(int $years): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new Skill('PHP', SkillCategory::ProgrammingLanguage, $years);
    }

    #[Test]
    public function anEmploymentWithoutAnEndMonthIsCurrent(): void
    {
        $employment = new Employment('Example Ltd', 'Developer', null, new YearMonth(2020, 1), null);

        self::assertTrue($employment->isCurrent());
    }

    #[Test]
    public function anEmploymentMayStartAndEndInTheSameMonth(): void
    {
        $employment = new Employment('Example Ltd', 'Developer', null, new YearMonth(2020, 1), new YearMonth(2020, 1));

        self::assertFalse($employment->isCurrent());
    }

    #[Test]
    public function anEmploymentCannotEndBeforeItStarts(): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new Employment('Example Ltd', 'Developer', null, new YearMonth(2020, 5), new YearMonth(2020, 4));
    }

    #[Test]
    public function anEmploymentRejectsBlankListItems(): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new Employment('Example Ltd', 'Developer', null, new YearMonth(2020, 1), null, ['  ']);
    }

    /**
     * @return iterable<string, array{?int, ?int}>
     */
    public static function invalidSalaries(): iterable
    {
        yield 'neither bound' => [null, null];
        yield 'negative minimum' => [-1, 100];
        yield 'minimum above maximum' => [70_000, 60_000];
    }

    #[Test]
    #[DataProvider('invalidSalaries')]
    public function itRejectsAnInvalidSalaryExpectation(?int $minimum, ?int $maximum): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new SalaryExpectation($minimum, $maximum);
    }

    #[Test]
    public function aSalaryExpectationMayHaveOnlyOneBound(): void
    {
        self::assertSame(50_000, (new SalaryExpectation(50_000, null))->minimumAnnual);
        self::assertSame(80_000, (new SalaryExpectation(null, 80_000))->maximumAnnual);
    }

    #[Test]
    #[DataProvider('duplicatePreferences')]
    public function preferencesRejectDuplicateEnumValues(callable $makePreferences): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        $makePreferences();
    }

    /**
     * @return iterable<string, array{callable(): JobPreferences}>
     */
    public static function duplicatePreferences(): iterable
    {
        yield 'contract types' => [fn () => new JobPreferences(contractTypes: [ContractType::Permanent, ContractType::Permanent])];
        yield 'working hours' => [fn () => new JobPreferences(workingHours: [WorkingHours::FullTime, WorkingHours::FullTime])];
        yield 'working arrangements' => [fn () => new JobPreferences(workingArrangements: [WorkingArrangement::Remote, WorkingArrangement::Remote])];
    }

    #[Test]
    public function preferencesKeepDistinctEnumValues(): void
    {
        $preferences = new JobPreferences(
            contractTypes: [ContractType::Permanent, ContractType::Contract],
            workingHours: [WorkingHours::FullTime, WorkingHours::PartTime],
            workingArrangements: [WorkingArrangement::Remote, WorkingArrangement::Hybrid],
        );

        self::assertSame([ContractType::Permanent, ContractType::Contract], $preferences->contractTypes);
        self::assertSame([WorkingHours::FullTime, WorkingHours::PartTime], $preferences->workingHours);
        self::assertSame([WorkingArrangement::Remote, WorkingArrangement::Hybrid], $preferences->workingArrangements);
    }

    #[Test]
    public function preferencesRejectABlankTargetRole(): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        new JobPreferences(targetRoles: ['Engineer', '  ']);
    }

    #[Test]
    public function aYearMonthParsesAndFormatsMonths(): void
    {
        $month = YearMonth::fromString('2024-03');

        self::assertSame('2024-03', $month->toString());
        self::assertTrue($month->isBefore(new YearMonth(2024, 4)));
        self::assertFalse($month->isBefore(new YearMonth(2023, 12)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidMonths(): iterable
    {
        yield 'day included' => ['2024-03-01'];
        yield 'month zero' => ['2024-00'];
        yield 'month thirteen' => ['2024-13'];
        yield 'not a date' => ['March 2024'];
    }

    #[Test]
    #[DataProvider('invalidMonths')]
    public function aYearMonthRejectsInvalidInput(string $value): void
    {
        $this->expectException(InvalidProfessionalProfileException::class);

        YearMonth::fromString($value);
    }
}
