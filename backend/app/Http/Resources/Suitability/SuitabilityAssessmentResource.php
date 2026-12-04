<?php

declare(strict_types=1);

namespace App\Http\Resources\Suitability;

use App\Domain\Suitability\CriterionAssessment;
use App\Domain\Suitability\SuitabilityAssessment;
use App\Domain\Suitability\SuitabilityCriterion;
use App\Domain\Suitability\SuitabilityReason;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * Returns each criterion's reason code and evidence, the API contract (ADR 0011), with an English explanation.
 *
 * @property SuitabilityAssessment $resource
 */
final class SuitabilityAssessmentResource extends JsonResource
{
    public function __construct(SuitabilityAssessment $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'outcome' => $this->resource->outcome->value,
            'criteria' => array_map(static fn (CriterionAssessment $criterion): array => [
                'criterion' => $criterion->criterion->value,
                'outcome' => $criterion->outcome->value,
                'reason' => $criterion->reason->value,
                'evidence' => $criterion->evidence,
                'explanation' => self::explanation($criterion),
            ], $this->resource->criteria),
        ];
    }

    private static function explanation(CriterionAssessment $assessment): string
    {
        $evidence = $assessment->evidence;
        $preferences = self::list($evidence['preferences'] ?? null);
        $job = self::label($evidence['job'] ?? null);
        $subject = match ($assessment->criterion) {
            SuitabilityCriterion::ContractType => 'contract type',
            SuitabilityCriterion::WorkingHours => 'working hours',
            SuitabilityCriterion::TargetRole => 'title',
            SuitabilityCriterion::Location => 'location',
            SuitabilityCriterion::Salary, SuitabilityCriterion::WorkingArrangement => 'details',
        };

        return match ($assessment->reason) {
            SuitabilityReason::PreferenceMatched => "Your preferences include the job's {$subject} ({$job}).",
            SuitabilityReason::PreferenceNotMatched => 'Your preferences ('.self::either(array_map(self::label(...), $preferences)).") do not include the job's {$subject} ({$job}).",
            SuitabilityReason::JobValueMissing => "The job does not state its {$subject}.",
            SuitabilityReason::PhraseMatched => "The job's {$subject} contains \"".self::text($evidence['matched'] ?? null).'" from your preferences.',
            SuitabilityReason::NoPhraseMatched => "The job's {$subject} does not contain any of ".self::quoted($preferences).', so a match is not confirmed.',
            SuitabilityReason::SalaryMeetsMinimum => self::salaryMeetsMinimum($evidence),
            SuitabilityReason::SalaryBelowMinimum => 'The advertised annual maximum of '.self::money($evidence['annual_maximum'] ?? null).' is below your minimum of '.self::money($evidence['expected_minimum'] ?? null).'.',
            SuitabilityReason::SalaryMinimumBelowExpectationWithoutMaximum => 'The advertised annual minimum of '.self::money($evidence['annual_minimum'] ?? null).' is below your minimum of '.self::money($evidence['expected_minimum'] ?? null).', and no maximum is given.',
            SuitabilityReason::SalaryNotAnnual => 'The salary is not given as an annual amount, and other periods are not converted.',
            SuitabilityReason::SalaryCurrencyMissing => 'The salary does not state its currency.',
            SuitabilityReason::SalaryCurrencyNotGbp => 'The salary is in '.self::text($evidence['currency'] ?? null).'; only GBP salaries are assessed.',
            SuitabilityReason::SalaryMissing => 'The job does not state a salary.',
            SuitabilityReason::NoMinimumExpectation => 'Your profile sets no minimum salary, so there is no requirement to check.',
            SuitabilityReason::NotRecordedForJobs => 'Saved jobs do not record whether the work is remote, hybrid or on-site, so your preference ('.self::either(array_map(self::label(...), $preferences)).') cannot be checked.',
        };
    }

    /**
     * @param  array<string, mixed>  $evidence
     */
    private static function salaryMeetsMinimum(array $evidence): string
    {
        $maximum = $evidence['annual_maximum'] ?? null;
        [$bound, $amount] = $maximum === null ? ['minimum', $evidence['annual_minimum'] ?? null] : ['maximum', $maximum];

        return "The advertised annual {$bound} of ".self::money($amount).' meets your minimum of '.self::money($evidence['expected_minimum'] ?? null).'.';
    }

    private static function money(mixed $amount): string
    {
        $amount = is_int($amount) || is_float($amount) ? (float) $amount : 0.0;

        return '£'.number_format($amount, floor($amount) === $amount ? 0 : 2);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private static function label(mixed $value): string
    {
        return str_replace('_', '-', self::text($value));
    }

    /**
     * @return list<string>
     */
    private static function list(mixed $values): array
    {
        return is_array($values) ? array_values(array_map(self::text(...), $values)) : [];
    }

    /**
     * @param  list<string>  $values
     */
    private static function either(array $values): string
    {
        return Arr::join($values, ', ', ' or ');
    }

    /**
     * @param  list<string>  $values
     */
    private static function quoted(array $values): string
    {
        return self::either(array_map(static fn (string $value): string => "\"{$value}\"", $values));
    }
}
