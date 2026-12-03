<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Jobs\Mappers;

use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Infrastructure\Persistence\Jobs\Models\SavedJobModel;
use Carbon\CarbonImmutable;
use UnexpectedValueException;

final class SavedJobMapper
{
    public static function toDomain(SavedJobModel $model): SavedJob
    {
        $minimum = self::nullableFloat($model->getAttribute('salary_minimum'));
        $maximum = self::nullableFloat($model->getAttribute('salary_maximum'));
        $annualMinimum = self::nullableFloat($model->getAttribute('salary_annual_minimum'));
        $annualMaximum = self::nullableFloat($model->getAttribute('salary_annual_maximum'));
        $hasSalary = $minimum !== null || $maximum !== null || $annualMinimum !== null || $annualMaximum !== null;

        return new SavedJob(
            id: (int) $model->getKey(),
            userId: (int) $model->getAttribute('user_id'),
            source: JobSource::from((string) $model->getAttribute('source')),
            providerJobId: self::nullableString($model->getAttribute('provider_job_id')),
            title: (string) $model->getAttribute('title'),
            employerName: self::nullableString($model->getAttribute('employer_name')),
            location: self::nullableString($model->getAttribute('location')),
            salary: $hasSalary ? new Salary(
                minimum: $minimum,
                maximum: $maximum,
                currency: self::nullableString($model->getAttribute('salary_currency')),
                period: SalaryPeriod::tryFrom((string) $model->getAttribute('salary_period')),
                annualMinimum: $annualMinimum,
                annualMaximum: $annualMaximum,
            ) : null,
            postedOn: self::nullableDate($model->getAttribute('posted_on')),
            expiresOn: self::nullableDate($model->getAttribute('expires_on')),
            description: self::nullableString($model->getAttribute('description')),
            contractType: ContractType::tryFrom((string) $model->getAttribute('contract_type')),
            workingHours: WorkingHours::tryFrom((string) $model->getAttribute('working_hours')),
            listingUrl: self::nullableString($model->getAttribute('listing_url')),
            externalApplicationUrl: self::nullableString($model->getAttribute('external_application_url')),
            capturedAt: self::nullableDate($model->getAttribute('captured_at')),
            savedAt: self::nullableDate($model->getAttribute('created_at')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toAttributes(SavedJob $job): array
    {
        $salary = $job->salary;

        return [
            'user_id' => $job->userId,
            'source' => $job->source->value,
            'provider_job_id' => $job->providerJobId,
            'title' => $job->title,
            'employer_name' => $job->employerName,
            'location' => $job->location,
            'salary_minimum' => $salary?->minimum,
            'salary_maximum' => $salary?->maximum,
            'salary_currency' => $salary?->currency,
            'salary_period' => $salary?->period?->value,
            'salary_annual_minimum' => $salary?->annualMinimum,
            'salary_annual_maximum' => $salary?->annualMaximum,
            'posted_on' => $job->postedOn?->toDateString(),
            'expires_on' => $job->expiresOn?->toDateString(),
            'description' => $job->description,
            'contract_type' => $job->contractType?->value,
            'working_hours' => $job->workingHours?->value,
            'listing_url' => $job->listingUrl,
            'external_application_url' => $job->externalApplicationUrl,
            'captured_at' => $job->capturedAt,
        ];
    }

    private static function nullableDate(mixed $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof CarbonImmutable) {
            throw new UnexpectedValueException('Expected a date attribute.');
        }

        return $value;
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
