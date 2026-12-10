<?php

declare(strict_types=1);

namespace App\Domain\JobApplications;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class JobApplication
{
    public const int MAXIMUM_NOTES_LENGTH = 5000;

    public ?string $notes;

    public function __construct(
        public ?int $id,
        public int $userId,
        public int $savedJobId,
        public ApplicationStatus $status,
        public ?CarbonImmutable $appliedOn,
        public ?CarbonImmutable $followUpOn,
        ?string $notes,
        public int $version = 1,
        public ?CarbonImmutable $createdAt = null,
        public ?CarbonImmutable $updatedAt = null,
    ) {
        if ($appliedOn === null && $status !== ApplicationStatus::Preparing) {
            throw new InvalidJobApplicationException('An application date is required unless the application is being prepared.');
        }

        if ($appliedOn !== null && $appliedOn->startOfDay()->isAfter(CarbonImmutable::today())) {
            throw new InvalidJobApplicationException('The application date cannot be in the future.');
        }

        if ($appliedOn !== null && $followUpOn !== null && $followUpOn->startOfDay()->isBefore($appliedOn->startOfDay())) {
            throw new InvalidJobApplicationException('The follow-up date cannot be before the application date.');
        }

        $notes = Str::trim($notes ?? '');

        if (Str::length($notes) > self::MAXIMUM_NOTES_LENGTH) {
            throw new InvalidJobApplicationException('Notes must not be longer than '.self::MAXIMUM_NOTES_LENGTH.' characters.');
        }

        if ($version < 1) {
            throw new InvalidJobApplicationException('The version must be a positive number.');
        }

        $this->notes = filled($notes) ? $notes : null;
    }
}
