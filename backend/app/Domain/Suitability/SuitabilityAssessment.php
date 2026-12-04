<?php

declare(strict_types=1);

namespace App\Domain\Suitability;

use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Profiles\JobPreferences;
use BackedEnum;
use Illuminate\Support\Str;

/**
 * Deterministic assessment of a saved job against the profile's job preferences (ADR 0011).
 * Missing information yields Unknown; nothing is inferred, estimated or converted.
 */
final readonly class SuitabilityAssessment
{
    public const string ASSESSED_CURRENCY = 'GBP';

    /**
     * @param  list<CriterionAssessment>  $criteria
     */
    private function __construct(
        public SuitabilityOutcome $outcome,
        public array $criteria,
    ) {}

    public static function of(JobPreferences $preferences, SavedJob $job): self
    {
        $criteria = array_values(array_filter([
            self::enumCriterion(SuitabilityCriterion::ContractType, $job->contractType, $preferences->contractTypes),
            self::enumCriterion(SuitabilityCriterion::WorkingHours, $job->workingHours, $preferences->workingHours),
            self::salary($preferences, $job),
            self::phraseCriterion(SuitabilityCriterion::TargetRole, $job->title, $preferences->targetRoles),
            self::phraseCriterion(SuitabilityCriterion::Location, $job->location, $preferences->preferredLocations),
            self::workingArrangement($preferences),
        ]));

        return new self(self::overall($criteria), $criteria);
    }

    /**
     * @param  list<CriterionAssessment>  $criteria
     */
    private static function overall(array $criteria): SuitabilityOutcome
    {
        $outcomes = array_map(static fn (CriterionAssessment $criterion): SuitabilityOutcome => $criterion->outcome, $criteria);

        return match (true) {
            $outcomes === [] => SuitabilityOutcome::Unknown,
            in_array(SuitabilityOutcome::Fail, $outcomes, true) => SuitabilityOutcome::Fail,
            in_array(SuitabilityOutcome::Unknown, $outcomes, true) => SuitabilityOutcome::Unknown,
            default => SuitabilityOutcome::Pass,
        };
    }

    /**
     * @template T of BackedEnum
     *
     * @param  T|null  $jobValue
     * @param  list<T>  $preferred
     */
    private static function enumCriterion(SuitabilityCriterion $criterion, ?BackedEnum $jobValue, array $preferred): ?CriterionAssessment
    {
        if ($preferred === []) {
            return null;
        }

        [$outcome, $reason] = match (true) {
            $jobValue === null => [SuitabilityOutcome::Unknown, SuitabilityReason::JobValueMissing],
            in_array($jobValue, $preferred, true) => [SuitabilityOutcome::Pass, SuitabilityReason::PreferenceMatched],
            default => [SuitabilityOutcome::Fail, SuitabilityReason::PreferenceNotMatched],
        };

        return new CriterionAssessment($criterion, $outcome, $reason, [
            'job' => $jobValue === null ? null : (string) $jobValue->value,
            'preferences' => self::values($preferred),
        ]);
    }

    private static function salary(JobPreferences $preferences, SavedJob $job): ?CriterionAssessment
    {
        if ($preferences->salary === null) {
            return null;
        }

        $expected = $preferences->salary->minimumAnnual;
        $salary = $job->salary;
        // An explicitly supplied annual figure takes precedence; otherwise only a yearly advertised amount is annual.
        [$minimum, $maximum] = match (true) {
            $salary === null => [null, null],
            $salary->annualMinimum !== null || $salary->annualMaximum !== null => [$salary->annualMinimum, $salary->annualMaximum],
            $salary->period === SalaryPeriod::Year => [$salary->minimum, $salary->maximum],
            default => [null, null],
        };

        [$outcome, $reason] = match (true) {
            $expected === null => [SuitabilityOutcome::Unknown, SuitabilityReason::NoMinimumExpectation],
            $salary === null => [SuitabilityOutcome::Unknown, SuitabilityReason::SalaryMissing],
            $salary->currency === null => [SuitabilityOutcome::Unknown, SuitabilityReason::SalaryCurrencyMissing],
            $salary->currency !== self::ASSESSED_CURRENCY => [SuitabilityOutcome::Unknown, SuitabilityReason::SalaryCurrencyNotGbp],
            $minimum === null && $maximum === null => [SuitabilityOutcome::Unknown, SuitabilityReason::SalaryNotAnnual],
            $maximum !== null && $maximum < $expected => [SuitabilityOutcome::Fail, SuitabilityReason::SalaryBelowMinimum],
            $maximum !== null || $minimum >= $expected => [SuitabilityOutcome::Pass, SuitabilityReason::SalaryMeetsMinimum],
            default => [SuitabilityOutcome::Unknown, SuitabilityReason::SalaryMinimumBelowExpectationWithoutMaximum],
        };

        return new CriterionAssessment(SuitabilityCriterion::Salary, $outcome, $reason, [
            'annual_minimum' => $minimum,
            'annual_maximum' => $maximum,
            'currency' => $salary?->currency,
            'period' => $salary?->period?->value,
            'expected_minimum' => $expected,
        ]);
    }

    /**
     * Free text cannot prove a mismatch, so these criteria pass or stay unknown.
     *
     * @param  list<string>  $phrases
     */
    private static function phraseCriterion(SuitabilityCriterion $criterion, ?string $text, array $phrases): ?CriterionAssessment
    {
        if ($phrases === []) {
            return null;
        }

        $matched = $text === null ? null : self::matchedPhrase($text, $phrases);

        [$outcome, $reason] = match (true) {
            $text === null => [SuitabilityOutcome::Unknown, SuitabilityReason::JobValueMissing],
            $matched !== null => [SuitabilityOutcome::Pass, SuitabilityReason::PhraseMatched],
            default => [SuitabilityOutcome::Unknown, SuitabilityReason::NoPhraseMatched],
        };

        return new CriterionAssessment($criterion, $outcome, $reason, [
            'job' => $text,
            'preferences' => $phrases,
            'matched' => $matched,
        ]);
    }

    private static function workingArrangement(JobPreferences $preferences): ?CriterionAssessment
    {
        if ($preferences->workingArrangements === []) {
            return null;
        }

        return new CriterionAssessment(
            SuitabilityCriterion::WorkingArrangement,
            SuitabilityOutcome::Unknown,
            SuitabilityReason::NotRecordedForJobs,
            ['preferences' => self::values($preferences->workingArrangements)],
        );
    }

    /**
     * The first phrase found in the text as a whole phrase: case-insensitive, with whitespace
     * collapsed, and not part of a longer word ("Java" does not match "JavaScript").
     *
     * @param  list<string>  $phrases
     */
    private static function matchedPhrase(string $text, array $phrases): ?string
    {
        $text = Str::squish($text);

        foreach ($phrases as $phrase) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote(Str::squish($phrase), '/').'(?![\p{L}\p{N}])/iu';

            if (preg_match($pattern, $text) === 1) {
                return $phrase;
            }
        }

        return null;
    }

    /**
     * @param  list<BackedEnum>  $values
     * @return list<string>
     */
    private static function values(array $values): array
    {
        return array_map(static fn (BackedEnum $value): string => (string) $value->value, $values);
    }
}
