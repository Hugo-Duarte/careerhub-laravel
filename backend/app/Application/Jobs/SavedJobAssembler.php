<?php

declare(strict_types=1);

namespace App\Application\Jobs;

use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\ManualJobDto;
use App\Domain\Jobs\InvalidSavedJobException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SavedJob;
use Carbon\CarbonImmutable;

final class SavedJobAssembler
{
    /**
     * @throws InvalidSavedJobException
     */
    public function fromManualJob(int $userId, ManualJobDto $data, ?int $id = null, ?CarbonImmutable $savedAt = null): SavedJob
    {
        $hasSalary = $data->salaryMinimum !== null || $data->salaryMaximum !== null;

        return new SavedJob(
            id: $id,
            userId: $userId,
            source: JobSource::Manual,
            providerJobId: null,
            title: $data->title,
            employerName: $data->employerName,
            location: $data->location,
            salary: $hasSalary
                ? new Salary($data->salaryMinimum, $data->salaryMaximum, $data->salaryCurrency, $data->salaryPeriod)
                : null,
            postedOn: $data->postedOn,
            expiresOn: $data->expiresOn,
            description: $data->description,
            contractType: $data->contractType,
            workingHours: $data->workingHours,
            listingUrl: $data->listingUrl,
            externalApplicationUrl: null,
            capturedAt: null,
            savedAt: $savedAt,
        );
    }

    /**
     * Copies the provider's normalised fields as they are, including nulls.
     *
     * @throws InvalidSavedJobException
     */
    public function fromProviderJob(int $userId, JobSource $source, JobDetailDto $job, CarbonImmutable $capturedAt): SavedJob
    {
        $salary = $job->salary;

        return new SavedJob(
            id: null,
            userId: $userId,
            source: $source,
            providerJobId: $job->id,
            title: $job->title,
            employerName: $job->employerName,
            location: $job->location,
            salary: $salary === null ? null : new Salary(
                minimum: $salary->minimum,
                maximum: $salary->maximum,
                currency: $salary->currency,
                period: $salary->period,
                annualMinimum: $salary->annualMinimum,
                annualMaximum: $salary->annualMaximum,
            ),
            postedOn: $job->postedOn,
            expiresOn: $job->expiresOn,
            description: $job->description,
            contractType: $job->contractType,
            workingHours: $job->workingHours,
            listingUrl: $job->listingUrl,
            externalApplicationUrl: $job->externalApplicationUrl,
            capturedAt: $capturedAt,
        );
    }
}
