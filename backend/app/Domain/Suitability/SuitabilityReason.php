<?php

declare(strict_types=1);

namespace App\Domain\Suitability;

/**
 * Stable reason codes, part of the API contract (ADR 0011).
 */
enum SuitabilityReason: string
{
    case PreferenceMatched = 'preference_matched';
    case PreferenceNotMatched = 'preference_not_matched';
    case JobValueMissing = 'job_value_missing';
    case PhraseMatched = 'phrase_matched';
    case NoPhraseMatched = 'no_phrase_matched';
    case SalaryMeetsMinimum = 'salary_meets_minimum';
    case SalaryBelowMinimum = 'salary_below_minimum';
    case SalaryMinimumBelowExpectationWithoutMaximum = 'salary_minimum_below_expectation_without_maximum';
    case SalaryNotAnnual = 'salary_not_annual';
    case SalaryCurrencyMissing = 'salary_currency_missing';
    case SalaryCurrencyNotGbp = 'salary_currency_not_gbp';
    case SalaryMissing = 'salary_missing';
    case NoMinimumExpectation = 'no_minimum_expectation';
    case NotRecordedForJobs = 'not_recorded_for_jobs';
}
