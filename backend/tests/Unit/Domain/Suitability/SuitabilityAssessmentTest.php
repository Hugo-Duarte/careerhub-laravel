<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Suitability;

use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Profiles\WorkingArrangement;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Domain\Suitability\CriterionAssessment;
use App\Domain\Suitability\SuitabilityAssessment;
use App\Domain\Suitability\SuitabilityCriterion;
use App\Domain\Suitability\SuitabilityOutcome;
use App\Domain\Suitability\SuitabilityReason;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SuitabilityAssessmentTest extends TestCase
{
    private const int EXPECTED_MINIMUM = 50_000;

    #[Test]
    public function emptyPreferencesAssessNothingAndAreNeverAPass(): void
    {
        $assessment = SuitabilityAssessment::of(new JobPreferences, self::job());

        self::assertSame(SuitabilityOutcome::Unknown, $assessment->outcome);
        self::assertSame([], $assessment->criteria);
    }

    #[Test]
    public function configuredCriteriaAreAssessedInAFixedOrderAndOthersAreOmitted(): void
    {
        $assessment = SuitabilityAssessment::of(new JobPreferences(
            targetRoles: ['Engineer'],
            workingArrangements: [WorkingArrangement::Remote],
            salary: new SalaryExpectation(self::EXPECTED_MINIMUM, null),
            contractTypes: [ContractType::Permanent],
        ), self::job());

        self::assertSame(
            [SuitabilityCriterion::ContractType, SuitabilityCriterion::Salary, SuitabilityCriterion::TargetRole, SuitabilityCriterion::WorkingArrangement],
            array_map(static fn (CriterionAssessment $criterion): SuitabilityCriterion => $criterion->criterion, $assessment->criteria),
        );
    }

    #[Test]
    #[DataProvider('enumCases')]
    public function contractTypeAndWorkingHoursPassFailOrAreUnknown(
        JobPreferences $preferences,
        SavedJob $job,
        SuitabilityOutcome $outcome,
        SuitabilityReason $reason,
        ?string $jobValue,
    ): void {
        $criterion = $this->onlyCriterion($preferences, $job);

        self::assertSame($outcome, $criterion->outcome);
        self::assertSame($reason, $criterion->reason);
        self::assertSame($jobValue, $criterion->evidence['job']);
    }

    /**
     * @return iterable<string, array{JobPreferences, SavedJob, SuitabilityOutcome, SuitabilityReason, ?string}>
     */
    public static function enumCases(): iterable
    {
        $contract = new JobPreferences(contractTypes: [ContractType::Permanent, ContractType::Contract]);
        $hours = new JobPreferences(workingHours: [WorkingHours::FullTime]);

        yield 'preferred contract type' => [$contract, self::job(contractType: ContractType::Contract), SuitabilityOutcome::Pass, SuitabilityReason::PreferenceMatched, 'contract'];
        yield 'other contract type' => [$contract, self::job(contractType: ContractType::Temporary), SuitabilityOutcome::Fail, SuitabilityReason::PreferenceNotMatched, 'temporary'];
        yield 'no contract type' => [$contract, self::job(contractType: null), SuitabilityOutcome::Unknown, SuitabilityReason::JobValueMissing, null];
        yield 'preferred hours' => [$hours, self::job(workingHours: WorkingHours::FullTime), SuitabilityOutcome::Pass, SuitabilityReason::PreferenceMatched, 'full_time'];
        yield 'other hours' => [$hours, self::job(workingHours: WorkingHours::PartTime), SuitabilityOutcome::Fail, SuitabilityReason::PreferenceNotMatched, 'part_time'];
        yield 'no hours' => [$hours, self::job(workingHours: null), SuitabilityOutcome::Unknown, SuitabilityReason::JobValueMissing, null];
    }

    #[Test]
    #[DataProvider('salaryCases')]
    public function salaryIsAssessedAgainstTheMinimumExpectation(
        ?Salary $salary,
        SuitabilityOutcome $outcome,
        SuitabilityReason $reason,
        ?float $annualMinimum,
        ?float $annualMaximum,
    ): void {
        $criterion = $this->onlyCriterion(
            new JobPreferences(salary: new SalaryExpectation(self::EXPECTED_MINIMUM, 60_000)),
            self::job(salary: $salary),
        );

        self::assertSame($outcome, $criterion->outcome);
        self::assertSame($reason, $criterion->reason);
        self::assertSame([
            'annual_minimum' => $annualMinimum,
            'annual_maximum' => $annualMaximum,
            'currency' => $salary?->currency,
            'period' => $salary?->period?->value,
            'expected_minimum' => self::EXPECTED_MINIMUM,
        ], $criterion->evidence);
    }

    /**
     * @return iterable<string, array{?Salary, SuitabilityOutcome, SuitabilityReason, ?float, ?float}>
     */
    public static function salaryCases(): iterable
    {
        $pass = SuitabilityOutcome::Pass;
        $unknown = SuitabilityOutcome::Unknown;

        // Ranges and boundaries, from explicit annual figures.
        yield 'maximum above the minimum' => [self::annual(40_000.0, 55_000.0), $pass, SuitabilityReason::SalaryMeetsMinimum, 40_000.0, 55_000.0];
        yield 'maximum equal to the minimum' => [self::annual(null, 50_000.0), $pass, SuitabilityReason::SalaryMeetsMinimum, null, 50_000.0];
        yield 'maximum just below the minimum' => [self::annual(45_000.0, 49_999.99), SuitabilityOutcome::Fail, SuitabilityReason::SalaryBelowMinimum, 45_000.0, 49_999.99];
        yield 'maximum far above the maximum expectation' => [self::annual(90_000.0, 120_000.0), $pass, SuitabilityReason::SalaryMeetsMinimum, 90_000.0, 120_000.0];
        yield 'minimum alone equal to the minimum' => [self::annual(50_000.0, null), $pass, SuitabilityReason::SalaryMeetsMinimum, 50_000.0, null];
        yield 'minimum alone above the minimum' => [self::annual(65_000.0, null), $pass, SuitabilityReason::SalaryMeetsMinimum, 65_000.0, null];
        yield 'minimum alone below the minimum' => [self::annual(40_000.0, null), $unknown, SuitabilityReason::SalaryMinimumBelowExpectationWithoutMaximum, 40_000.0, null];

        // Precedence: explicit annual figures win over advertised amounts, whatever the advertised period.
        yield 'annual figures over higher yearly amounts' => [
            new Salary(60_000.0, 70_000.0, 'GBP', SalaryPeriod::Year, annualMinimum: 30_000.0, annualMaximum: 40_000.0),
            SuitabilityOutcome::Fail, SuitabilityReason::SalaryBelowMinimum, 30_000.0, 40_000.0,
        ];
        yield 'annual figures over lower yearly amounts' => [
            new Salary(30_000.0, 40_000.0, 'GBP', SalaryPeriod::Year, annualMinimum: 60_000.0, annualMaximum: 70_000.0),
            $pass, SuitabilityReason::SalaryMeetsMinimum, 60_000.0, 70_000.0,
        ];
        yield 'annual figures for an hourly rate' => [
            new Salary(25.0, 30.0, 'GBP', SalaryPeriod::Hour, annualMinimum: 52_000.0, annualMaximum: 62_400.0),
            $pass, SuitabilityReason::SalaryMeetsMinimum, 52_000.0, 62_400.0,
        ];
        yield 'yearly amounts without annual figures' => [new Salary(45_000.0, 55_000.0, 'GBP', SalaryPeriod::Year), $pass, SuitabilityReason::SalaryMeetsMinimum, 45_000.0, 55_000.0];
        yield 'yearly minimum alone below the minimum' => [new Salary(45_000.0, null, 'GBP', SalaryPeriod::Year), $unknown, SuitabilityReason::SalaryMinimumBelowExpectationWithoutMaximum, 45_000.0, null];

        // Missing or unsupported information is never converted or inferred.
        yield 'no salary' => [null, $unknown, SuitabilityReason::SalaryMissing, null, null];
        yield 'hourly rate without annual figures' => [new Salary(30.0, 35.0, 'GBP', SalaryPeriod::Hour), $unknown, SuitabilityReason::SalaryNotAnnual, null, null];
        yield 'monthly amount without annual figures' => [new Salary(5_000.0, null, 'GBP', SalaryPeriod::Month), $unknown, SuitabilityReason::SalaryNotAnnual, null, null];
        yield 'amount without a period' => [new Salary(60_000.0, null, 'GBP', null), $unknown, SuitabilityReason::SalaryNotAnnual, null, null];
        yield 'no currency' => [new Salary(60_000.0, 70_000.0, null, SalaryPeriod::Year), $unknown, SuitabilityReason::SalaryCurrencyMissing, 60_000.0, 70_000.0];
        yield 'another currency' => [new Salary(60_000.0, 70_000.0, 'EUR', SalaryPeriod::Year), $unknown, SuitabilityReason::SalaryCurrencyNotGbp, 60_000.0, 70_000.0];
    }

    #[Test]
    public function onlyAMaximumExpectationLeavesSalaryUnknown(): void
    {
        $criterion = $this->onlyCriterion(
            new JobPreferences(salary: new SalaryExpectation(null, 60_000)),
            self::job(salary: self::annual(90_000.0, 100_000.0)),
        );

        self::assertSame(SuitabilityOutcome::Unknown, $criterion->outcome);
        self::assertSame(SuitabilityReason::NoMinimumExpectation, $criterion->reason);
        self::assertNull($criterion->evidence['expected_minimum']);
    }

    #[Test]
    #[DataProvider('phraseCases')]
    public function textCriteriaMatchWholePhrasesOnlyAndNeverFail(
        SuitabilityCriterion $criterionName,
        string $preference,
        ?string $jobValue,
        SuitabilityReason $reason,
    ): void {
        $preferences = $criterionName === SuitabilityCriterion::TargetRole
            ? new JobPreferences(targetRoles: [$preference])
            : new JobPreferences(preferredLocations: [$preference]);
        $job = $criterionName === SuitabilityCriterion::TargetRole ? self::job(title: (string) $jobValue) : self::job(location: $jobValue);

        $criterion = $this->onlyCriterion($preferences, $job);

        $matched = $reason === SuitabilityReason::PhraseMatched;
        self::assertSame($matched ? SuitabilityOutcome::Pass : SuitabilityOutcome::Unknown, $criterion->outcome);
        self::assertSame($reason, $criterion->reason);
        $stored = [...$preferences->targetRoles, ...$preferences->preferredLocations];
        self::assertSame(['job' => $jobValue, 'preferences' => $stored, 'matched' => $matched ? $stored[0] : null], $criterion->evidence);
    }

    /**
     * @return iterable<string, array{SuitabilityCriterion, string, ?string, SuitabilityReason}>
     */
    public static function phraseCases(): iterable
    {
        $role = SuitabilityCriterion::TargetRole;
        $location = SuitabilityCriterion::Location;

        yield 'role within a longer title, any case' => [$role, 'backend engineer', 'Senior Backend Engineer', SuitabilityReason::PhraseMatched];
        yield 'role with extra whitespace' => [$role, 'Backend  Engineer ', "Backend \t Engineer", SuitabilityReason::PhraseMatched];
        yield 'role before punctuation' => [$role, 'Java', 'Java/Kotlin Developer', SuitabilityReason::PhraseMatched];
        yield 'role with symbols' => [$role, 'C++', 'Senior C++ Developer', SuitabilityReason::PhraseMatched];
        yield 'role inside a longer word' => [$role, 'Java', 'JavaScript Developer', SuitabilityReason::NoPhraseMatched];
        yield 'role as a prefix of a word' => [$role, 'Engineer', 'Engineering Manager', SuitabilityReason::NoPhraseMatched];
        yield 'role not mentioned' => [$role, 'Data Scientist', 'Backend Engineer', SuitabilityReason::NoPhraseMatched];
        yield 'location within a longer location' => [$location, 'leeds', 'Leeds, West Yorkshire', SuitabilityReason::PhraseMatched];
        yield 'location inside a longer place name' => [$location, 'London', 'Londonderry', SuitabilityReason::NoPhraseMatched];
        yield 'location missing' => [$location, 'Leeds', null, SuitabilityReason::JobValueMissing];
    }

    #[Test]
    public function theFirstMatchingPreferenceIsReported(): void
    {
        $criterion = $this->onlyCriterion(
            new JobPreferences(targetRoles: ['Data Scientist', 'Engineer', 'Backend Engineer']),
            self::job(title: 'Backend Engineer'),
        );

        self::assertSame('Engineer', $criterion->evidence['matched']);
    }

    #[Test]
    public function workingArrangementIsUnknownBecauseJobsDoNotRecordIt(): void
    {
        $criterion = $this->onlyCriterion(
            new JobPreferences(workingArrangements: [WorkingArrangement::Remote, WorkingArrangement::OnSite]),
            self::job(),
        );

        self::assertSame(SuitabilityOutcome::Unknown, $criterion->outcome);
        self::assertSame(SuitabilityReason::NotRecordedForJobs, $criterion->reason);
        self::assertSame(['preferences' => ['remote', 'on_site']], $criterion->evidence);
    }

    /**
     * @param  list<ContractType>  $contractTypes
     * @param  list<WorkingHours>  $workingHours
     * @param  list<string>  $targetRoles
     */
    #[Test]
    #[DataProvider('overallCases')]
    public function theOverallOutcomeCombinesTheCriteria(array $contractTypes, array $workingHours, array $targetRoles, SuitabilityOutcome $outcome): void
    {
        $assessment = SuitabilityAssessment::of(
            new JobPreferences(targetRoles: $targetRoles, contractTypes: $contractTypes, workingHours: $workingHours),
            self::job(contractType: ContractType::Permanent, workingHours: WorkingHours::FullTime, title: 'Backend Engineer'),
        );

        self::assertSame($outcome, $assessment->outcome);
    }

    /**
     * Contract type passes with Permanent and fails with Temporary; working hours pass with
     * full-time and fail with part-time; the role passes with "Backend Engineer" and is unknown otherwise.
     *
     * @return iterable<string, array{list<ContractType>, list<WorkingHours>, list<string>, SuitabilityOutcome}>
     */
    public static function overallCases(): iterable
    {
        $pass = [ContractType::Permanent];
        $fail = [ContractType::Temporary];
        $hoursPass = [WorkingHours::FullTime];
        $hoursFail = [WorkingHours::PartTime];
        $rolePass = ['Backend Engineer'];
        $roleUnknown = ['Designer'];

        yield 'one pass' => [$pass, [], [], SuitabilityOutcome::Pass];
        yield 'all pass' => [$pass, $hoursPass, $rolePass, SuitabilityOutcome::Pass];
        yield 'one fail' => [$fail, [], [], SuitabilityOutcome::Fail];
        yield 'one unknown' => [[], [], $roleUnknown, SuitabilityOutcome::Unknown];
        yield 'pass and fail' => [$pass, $hoursFail, [], SuitabilityOutcome::Fail];
        yield 'pass and unknown' => [$pass, $hoursPass, $roleUnknown, SuitabilityOutcome::Unknown];
        yield 'fail and unknown' => [$fail, [], $roleUnknown, SuitabilityOutcome::Fail];
        yield 'pass, fail and unknown' => [$pass, $hoursFail, $roleUnknown, SuitabilityOutcome::Fail];
        yield 'two fails' => [$fail, $hoursFail, [], SuitabilityOutcome::Fail];
    }

    #[Test]
    public function providerSnapshotsAreAssessedLikeManualJobs(): void
    {
        $preferences = new JobPreferences(contractTypes: [ContractType::Permanent], salary: new SalaryExpectation(self::EXPECTED_MINIMUM, null));
        $snapshot = new SavedJob(
            id: 2, userId: 1, source: JobSource::Reed, providerJobId: '1001', title: 'Backend Engineer', employerName: null,
            location: null, salary: self::annual(45_000.0, 55_000.0), postedOn: null, expiresOn: null, description: null,
            contractType: ContractType::Permanent, workingHours: null, listingUrl: null, externalApplicationUrl: null,
            capturedAt: CarbonImmutable::parse('2026-12-01 09:00:00'),
        );

        self::assertSame(SuitabilityOutcome::Pass, SuitabilityAssessment::of($preferences, $snapshot)->outcome);
    }

    private function onlyCriterion(JobPreferences $preferences, SavedJob $job): CriterionAssessment
    {
        $criteria = SuitabilityAssessment::of($preferences, $job)->criteria;
        self::assertCount(1, $criteria);

        return $criteria[0];
    }

    private static function job(
        ?ContractType $contractType = null,
        ?WorkingHours $workingHours = null,
        ?Salary $salary = null,
        string $title = 'Backend Engineer',
        ?string $location = 'Leeds',
    ): SavedJob {
        return new SavedJob(
            id: 1, userId: 1, source: JobSource::Manual, providerJobId: null, title: $title, employerName: null,
            location: $location, salary: $salary, postedOn: null, expiresOn: null, description: null,
            contractType: $contractType, workingHours: $workingHours, listingUrl: null, externalApplicationUrl: null,
            capturedAt: null,
        );
    }

    private static function annual(?float $minimum, ?float $maximum): Salary
    {
        return new Salary(null, null, 'GBP', null, annualMinimum: $minimum, annualMaximum: $maximum);
    }
}
