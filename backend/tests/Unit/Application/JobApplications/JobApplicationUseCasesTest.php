<?php

declare(strict_types=1);

namespace Tests\Unit\Application\JobApplications;

use App\Application\JobApplications\Dtos\JobApplicationDto;
use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\JobApplications\UseCases\TrackJobApplicationUseCase;
use App\Application\JobApplications\UseCases\UpdateJobApplicationUseCase;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\InvalidJobApplicationException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryJobApplicationRepository;
use Tests\Support\InMemorySavedJobRepository;

final class JobApplicationUseCasesTest extends TestCase
{
    private const int USER_ID = 7;

    private const int OTHER_USER_ID = 8;

    private InMemorySavedJobRepository $savedJobs;

    private InMemoryJobApplicationRepository $applications;

    private int $savedJobId;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-10 10:15:00');
        $this->savedJobs = new InMemorySavedJobRepository;
        $this->applications = new InMemoryJobApplicationRepository;
        $this->savedJobId = $this->saveJob(self::USER_ID);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function trackingStoresTheApplicationForTheOwnersSavedJob(): void
    {
        $application = $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(notes: 'Applied online.'));

        self::assertSame(self::USER_ID, $application->userId);
        self::assertSame($this->savedJobId, $application->savedJobId);
        self::assertSame(ApplicationStatus::Applied, $application->status);
        self::assertSame('2026-12-01', $application->appliedOn?->toDateString());
        self::assertSame('Applied online.', $application->notes);
        self::assertSame(1, $application->version);
        self::assertSame($application, $this->applications->findForSavedJob(self::USER_ID, $this->savedJobId));
    }

    #[Test]
    public function trackingAnotherUsersJobIsNotFoundAndStoresNothing(): void
    {
        $otherJobId = $this->saveJob(self::OTHER_USER_ID);

        try {
            $this->track()->execute(self::USER_ID, $otherJobId, $this->data());
            self::fail('Expected the saved job to be not found.');
        } catch (SavedJobNotFoundException) {
        }

        self::assertSame([], $this->applications->applications);
    }

    #[Test]
    public function trackingAnUnknownJobIsNotFound(): void
    {
        $this->expectException(SavedJobNotFoundException::class);

        $this->track()->execute(self::USER_ID, 999, $this->data());
    }

    #[Test]
    public function trackingASecondApplicationForTheSameJobIsAConflict(): void
    {
        $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data());

        $this->expectException(JobApplicationAlreadyExistsException::class);

        $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Interviewing));
    }

    #[Test]
    public function trackingRejectsAnApplicationThatBreaksTheInvariants(): void
    {
        $this->expectException(InvalidJobApplicationException::class);

        $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(appliedOn: null));
    }

    #[Test]
    public function updatingReplacesTheFieldsAndIncrementsTheVersion(): void
    {
        $created = $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(notes: 'First note.'));
        CarbonImmutable::setTestNow('2026-12-10 11:00:00');

        $updated = $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Interviewing, followUpOn: '2026-12-15'), expectedId: 1, expectedVersion: 1);

        self::assertSame(ApplicationStatus::Interviewing, $updated->status);
        self::assertSame('2026-12-15', $updated->followUpOn?->toDateString());
        self::assertNull($updated->notes);
        self::assertSame(2, $updated->version);
        self::assertSame($created->id, $updated->id);
        self::assertEquals($created->createdAt, $updated->createdAt);
    }

    #[Test]
    public function anyStatusMayFollowAnyOther(): void
    {
        $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Rejected));

        $updated = $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Preparing, appliedOn: null), expectedId: 1, expectedVersion: 1);

        self::assertSame(ApplicationStatus::Preparing, $updated->status);
    }

    #[Test]
    public function updatingWithAStaleVersionIsAConflictAndChangesNothing(): void
    {
        $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data());
        $current = $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Interviewing), expectedId: 1, expectedVersion: 1);

        try {
            $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Withdrawn), expectedId: 1, expectedVersion: 1);
            self::fail('Expected a version conflict.');
        } catch (JobApplicationChangedException) {
        }

        self::assertSame($current, $this->applications->findForSavedJob(self::USER_ID, $this->savedJobId));
    }

    #[Test]
    public function updatingAnApplicationThatWasDeletedAndTrackedAgainIsAConflictAndChangesNothing(): void
    {
        $original = $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data());
        $this->applications->deleteForSavedJob(self::USER_ID, $this->savedJobId);
        $current = $this->track()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Preparing, appliedOn: null));
        self::assertSame(1, $current->version);
        self::assertNotSame($original->id, $current->id);

        try {
            $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(ApplicationStatus::Withdrawn), expectedId: (int) $original->id, expectedVersion: 1);
            self::fail('Expected a conflict for the deleted application.');
        } catch (JobApplicationChangedException) {
        }

        self::assertSame($current, $this->applications->findForSavedJob(self::USER_ID, $this->savedJobId));
    }

    #[Test]
    public function updatingAnUntrackedJobIsNotFound(): void
    {
        $this->expectException(JobApplicationNotFoundException::class);

        $this->update()->execute(self::USER_ID, $this->savedJobId, $this->data(), expectedId: 1, expectedVersion: 1);
    }

    #[Test]
    public function updatingAnotherUsersApplicationChecksTheSavedJobFirst(): void
    {
        $otherJobId = $this->saveJob(self::OTHER_USER_ID);
        $this->track()->execute(self::OTHER_USER_ID, $otherJobId, $this->data());

        $this->expectException(SavedJobNotFoundException::class);

        $this->update()->execute(self::USER_ID, $otherJobId, $this->data(ApplicationStatus::Withdrawn), expectedId: 1, expectedVersion: 1);
    }

    private function track(): TrackJobApplicationUseCase
    {
        return new TrackJobApplicationUseCase($this->savedJobs, $this->applications);
    }

    private function update(): UpdateJobApplicationUseCase
    {
        return new UpdateJobApplicationUseCase($this->savedJobs, $this->applications);
    }

    private function data(
        ApplicationStatus $status = ApplicationStatus::Applied,
        ?string $appliedOn = '2026-12-01',
        ?string $followUpOn = null,
        ?string $notes = null,
    ): JobApplicationDto {
        return new JobApplicationDto(
            status: $status,
            appliedOn: $appliedOn === null ? null : CarbonImmutable::parse($appliedOn),
            followUpOn: $followUpOn === null ? null : CarbonImmutable::parse($followUpOn),
            notes: $notes,
        );
    }

    private function saveJob(int $userId): int
    {
        return (int) $this->savedJobs->add(new SavedJob(
            id: null,
            userId: $userId,
            source: JobSource::Manual,
            providerJobId: null,
            title: 'Backend Engineer',
            employerName: 'Example Systems Ltd',
            location: 'Testford',
            salary: null,
            postedOn: null,
            expiresOn: null,
            description: null,
            contractType: null,
            workingHours: null,
            listingUrl: null,
            externalApplicationUrl: null,
            capturedAt: null,
        ))->id;
    }
}
