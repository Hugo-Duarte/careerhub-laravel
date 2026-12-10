<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\JobApplications\Mappers;

use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;
use App\Infrastructure\Persistence\JobApplications\Models\JobApplicationModel;
use Carbon\CarbonImmutable;
use UnexpectedValueException;

final class JobApplicationMapper
{
    public static function toDomain(JobApplicationModel $model): JobApplication
    {
        $notes = $model->getAttribute('notes');

        return new JobApplication(
            id: (int) $model->getKey(),
            userId: (int) $model->getAttribute('user_id'),
            savedJobId: (int) $model->getAttribute('saved_job_id'),
            status: ApplicationStatus::from((string) $model->getAttribute('status')),
            appliedOn: self::nullableDate($model->getAttribute('applied_on')),
            followUpOn: self::nullableDate($model->getAttribute('follow_up_on')),
            notes: $notes === null ? null : (string) $notes,
            version: (int) $model->getAttribute('version'),
            createdAt: self::nullableDate($model->getAttribute('created_at')),
            updatedAt: self::nullableDate($model->getAttribute('updated_at')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toAttributes(JobApplication $application): array
    {
        return [
            'user_id' => $application->userId,
            'saved_job_id' => $application->savedJobId,
            'status' => $application->status->value,
            'applied_on' => $application->appliedOn?->toDateString(),
            'follow_up_on' => $application->followUpOn?->toDateString(),
            'notes' => $application->notes,
            'version' => $application->version,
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
}
