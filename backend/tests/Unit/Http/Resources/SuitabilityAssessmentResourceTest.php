<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Resources;

use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\SalaryExpectation;
use App\Domain\Shared\ContractType;
use App\Domain\Suitability\SuitabilityAssessment;
use App\Http\Resources\Suitability\SuitabilityAssessmentResource;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SuitabilityAssessmentResourceTest extends TestCase
{
    #[Test]
    #[DataProvider('explanations')]
    public function everyReasonHasAnExplanationBuiltFromItsEvidence(JobPreferences $preferences, SavedJob $job, string $reason, string $explanation): void
    {
        $data = (new SuitabilityAssessmentResource(SuitabilityAssessment::of($preferences, $job)))->toArray(new Request);

        self::assertIsArray($data['criteria']);
        self::assertIsArray($data['criteria'][0]);
        self::assertSame($reason, $data['criteria'][0]['reason']);
        self::assertSame($explanation, $data['criteria'][0]['explanation']);
    }

    /**
     * @return iterable<string, array{JobPreferences, SavedJob, string, string}>
     */
    public static function explanations(): iterable
    {
        $contract = new JobPreferences(contractTypes: [ContractType::Permanent, ContractType::Temporary]);
        $salary = new JobPreferences(salary: new SalaryExpectation(50_000, null));
        $role = new JobPreferences(targetRoles: ['Data Scientist', 'Analyst']);

        yield 'preference not matched' => [$contract, self::job(contractType: ContractType::Contract), 'preference_not_matched', "Your preferences (permanent or temporary) do not include the job's contract type (contract)."];
        yield 'job value missing' => [$contract, self::job(), 'job_value_missing', 'The job does not state its contract type.'];
        yield 'no phrase matched' => [$role, self::job(), 'no_phrase_matched', "The job's title does not contain any of \"Data Scientist\" or \"Analyst\", so a match is not confirmed."];
        yield 'salary minimum alone meets' => [$salary, self::job(salary: new Salary(52_000.0, null, 'GBP', SalaryPeriod::Year)), 'salary_meets_minimum', 'The advertised annual minimum of £52,000 meets your minimum of £50,000.'];
        yield 'salary below minimum' => [$salary, self::job(salary: new Salary(40_000.0, 45_000.5, 'GBP', SalaryPeriod::Year)), 'salary_below_minimum', 'The advertised annual maximum of £45,000.50 is below your minimum of £50,000.'];
        yield 'salary minimum below without maximum' => [$salary, self::job(salary: new Salary(40_000.0, null, 'GBP', SalaryPeriod::Year)), 'salary_minimum_below_expectation_without_maximum', 'The advertised annual minimum of £40,000 is below your minimum of £50,000, and no maximum is given.'];
        yield 'salary not annual' => [$salary, self::job(salary: new Salary(30.0, null, 'GBP', SalaryPeriod::Hour)), 'salary_not_annual', 'The salary is not given as an annual amount, and other periods are not converted.'];
        yield 'salary currency missing' => [$salary, self::job(salary: new Salary(60_000.0, null, null, SalaryPeriod::Year)), 'salary_currency_missing', 'The salary does not state its currency.'];
        yield 'salary currency not GBP' => [$salary, self::job(salary: new Salary(60_000.0, null, 'EUR', SalaryPeriod::Year)), 'salary_currency_not_gbp', 'The salary is in EUR; only GBP salaries are assessed.'];
        yield 'salary missing' => [$salary, self::job(), 'salary_missing', 'The job does not state a salary.'];
        yield 'no minimum expectation' => [new JobPreferences(salary: new SalaryExpectation(null, 70_000)), self::job(), 'no_minimum_expectation', 'Your profile sets no minimum salary, so there is no requirement to check.'];
    }

    private static function job(?ContractType $contractType = null, ?Salary $salary = null): SavedJob
    {
        return new SavedJob(
            id: 1, userId: 1, source: JobSource::Manual, providerJobId: null, title: 'Backend Engineer', employerName: null,
            location: null, salary: $salary, postedOn: null, expiresOn: null, description: null,
            contractType: $contractType, workingHours: null, listingUrl: null, externalApplicationUrl: null, capturedAt: null,
        );
    }
}
