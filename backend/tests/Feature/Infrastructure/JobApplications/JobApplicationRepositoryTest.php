<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\JobApplications;

use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Domain\JobApplications\ApplicationStatus;
use App\Domain\JobApplications\JobApplication;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use App\Infrastructure\Persistence\JobApplications\JobApplicationRepository;
use App\Infrastructure\Persistence\Jobs\SavedJobRepository;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class JobApplicationRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private JobApplicationRepository $repository;

    private SavedJobRepository $savedJobs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->app->make(JobApplicationRepository::class);
        $this->savedJobs = $this->app->make(SavedJobRepository::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:15:00'));
    }

    #[Test]
    public function itRoundTripsAnApplicationWithEveryField(): void
    {
        $job = $this->savedJob($this->userId());

        $stored = $this->repository->add($this->application($job, ApplicationStatus::Interviewing, '2026-12-01', '2026-12-15', 'Second round booked.'));

        self::assertNotNull($stored->id);
        self::assertSame(1, $stored->version);
        self::assertSame('2026-12-10 10:15:00', $stored->createdAt?->toDateTimeString());
        self::assertSame(['2026-12-01', '2026-12-15', 'Second round booked.'], [$stored->appliedOn?->toDateString(), $stored->followUpOn?->toDateString(), $stored->notes]);
        self::assertEquals($stored, $this->repository->findForSavedJob($job->userId, (int) $job->id));
    }

    #[Test]
    public function anotherUsersApplicationIsNotFound(): void
    {
        $job = $this->savedJob($this->userId());
        $this->repository->add($this->application($job));

        self::assertNull($this->repository->findForSavedJob($this->userId(), (int) $job->id));
        self::assertFalse($this->repository->deleteForSavedJob($this->userId(), (int) $job->id));
    }

    #[Test]
    public function aSecondApplicationForTheSameJobBecomesAlreadyExists(): void
    {
        $job = $this->savedJob($this->userId());
        $this->repository->add($this->application($job));

        try {
            $this->repository->add($this->application($job, ApplicationStatus::Preparing, null));
            self::fail('Expected a duplicate application to be rejected.');
        } catch (JobApplicationAlreadyExistsException) {
        }

        self::assertSame(1, DB::table('job_applications')->count());
    }

    #[Test]
    public function anUpdateWithTheCurrentVersionReplacesTheFieldsAndIncrementsTheVersion(): void
    {
        $job = $this->savedJob($this->userId());
        $stored = $this->repository->add($this->application($job, notes: 'First note.'));
        $this->travel(1)->hour();

        $updated = $this->repository->update($this->application($job, ApplicationStatus::Offer, '2026-12-02', id: $stored->id), 1);

        self::assertSame([ApplicationStatus::Offer, '2026-12-02', null, 2], [$updated->status, $updated->appliedOn?->toDateString(), $updated->notes, $updated->version]);
        self::assertEquals($stored->createdAt, $updated->createdAt);
        self::assertSame('2026-12-10 11:15:00', $updated->updatedAt?->toDateTimeString());
    }

    #[Test]
    public function anUpdateWithAStaleVersionIsRejectedAndWritesNothing(): void
    {
        $job = $this->savedJob($this->userId());
        $stored = $this->repository->add($this->application($job));
        $current = $this->repository->update($this->application($job, ApplicationStatus::Interviewing, id: $stored->id), 1);

        try {
            $this->repository->update($this->application($job, ApplicationStatus::Withdrawn, id: $stored->id), 1);
            self::fail('Expected a stale version to be rejected.');
        } catch (JobApplicationChangedException) {
        }

        self::assertEquals($current, $this->repository->findForSavedJob($job->userId, (int) $job->id));
    }

    #[Test]
    public function anUpdateOfAMissingApplicationIsNotFound(): void
    {
        $job = $this->savedJob($this->userId());

        $this->expectException(JobApplicationNotFoundException::class);

        $this->repository->update($this->application($job, id: 1), 1);
    }

    #[Test]
    public function anUpdateForAnApplicationThatWasDeletedAndTrackedAgainIsRejectedAndWritesNothing(): void
    {
        $job = $this->savedJob($this->userId());
        $original = $this->repository->add($this->application($job));
        $this->repository->deleteForSavedJob($job->userId, (int) $job->id);
        $current = $this->repository->add($this->application($job, ApplicationStatus::Preparing, null));
        self::assertSame(1, $current->version);

        try {
            $this->repository->update($this->application($job, ApplicationStatus::Withdrawn, id: $original->id), 1);
            self::fail('Expected an update of the deleted application to be rejected.');
        } catch (JobApplicationChangedException) {
        }

        self::assertEquals($current, $this->repository->findForSavedJob($job->userId, (int) $job->id));
    }

    #[Test]
    public function deletingTheApplicationKeepsTheSavedJob(): void
    {
        $job = $this->savedJob($this->userId());
        $this->repository->add($this->application($job));

        self::assertTrue($this->repository->deleteForSavedJob($job->userId, (int) $job->id));
        self::assertNull($this->repository->findForSavedJob($job->userId, (int) $job->id));
        self::assertNotNull($this->savedJobs->findForUser($job->userId, (int) $job->id));
    }

    #[Test]
    public function deletingTheSavedJobDeletesItsApplication(): void
    {
        $job = $this->savedJob($this->userId());
        $this->repository->add($this->application($job));

        $this->savedJobs->deleteForUser($job->userId, (int) $job->id);

        self::assertSame(0, DB::table('job_applications')->count());
    }

    #[Test]
    public function deletingTheUserDeletesTheirApplications(): void
    {
        $user = UserModel::factory()->create();
        $this->repository->add($this->application($this->savedJob((int) $user->getKey())));

        $user->delete();

        self::assertSame(0, DB::table('job_applications')->count());
    }

    #[Test]
    public function thePageListsOnlyTheUsersApplicationsMostRecentlyUpdatedFirstWithTheirJobs(): void
    {
        $userId = $this->userId();
        $first = $this->savedJob($userId, 'First Job');
        $second = $this->savedJob($userId, 'Second Job');
        $third = $this->savedJob($userId, 'Third Job');
        $firstApplication = $this->repository->add($this->application($first));
        $this->travel(1)->minute();
        $this->repository->add($this->application($second, ApplicationStatus::Preparing, null));
        $this->travel(1)->minute();
        $this->repository->add($this->application($third, ApplicationStatus::Rejected));
        $this->travel(1)->minute();
        $this->repository->update($this->application($first, ApplicationStatus::Interviewing, id: $firstApplication->id), 1);
        $this->repository->add($this->application($this->savedJob($this->userId(), 'Not Mine')));

        $page = $this->repository->pageForUser($userId, null, 1, 2);

        self::assertSame(['First Job', 'Third Job'], array_map(static fn ($item): string => $item->jobTitle, $page->items));
        self::assertSame([3, 2], [$page->total, $page->totalPages]);
        self::assertSame(['Example Systems Ltd', 'Testford', JobSource::Manual], [$page->items[0]->jobEmployerName, $page->items[0]->jobLocation, $page->items[0]->jobSource]);
        self::assertSame(['Second Job'], array_map(static fn ($item): string => $item->jobTitle, $this->repository->pageForUser($userId, null, 2, 2)->items));
        self::assertSame(['Second Job'], array_map(static fn ($item): string => $item->jobTitle, $this->repository->pageForUser($userId, ApplicationStatus::Preparing, 1, 25)->items));
    }

    #[Test]
    public function theDatabaseRejectsAnApplicationForAnotherUsersSavedJob(): void
    {
        $job = $this->savedJob($this->userId());

        $this->expectException(QueryException::class);

        DB::table('job_applications')->insert($this->row(['saved_job_id' => $job->id, 'user_id' => $this->userId()]));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[Test]
    #[DataProvider('invalidRows')]
    public function theDatabaseRejectsInvalidRows(array $attributes): void
    {
        $job = $this->savedJob($this->userId());

        $this->expectException(QueryException::class);

        DB::table('job_applications')->insert($this->row(['saved_job_id' => $job->id, 'user_id' => $job->userId, ...$attributes]));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidRows(): iterable
    {
        yield 'an unknown status' => [['status' => 'ghosted']];
        yield 'an applied status without a date' => [['status' => 'applied', 'applied_on' => null]];
        yield 'a follow-up before the application date' => [['applied_on' => '2026-12-05', 'follow_up_on' => '2026-12-04']];
        yield 'notes over the maximum length' => [['notes' => str_repeat('a', JobApplication::MAXIMUM_NOTES_LENGTH + 1)]];
        yield 'a version below one' => [['version' => 0]];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function row(array $attributes): array
    {
        return array_replace([
            'status' => 'applied',
            'applied_on' => '2026-12-01',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes);
    }

    private function application(
        SavedJob $job,
        ApplicationStatus $status = ApplicationStatus::Applied,
        ?string $appliedOn = '2026-12-01',
        ?string $followUpOn = null,
        ?string $notes = null,
        ?int $id = null,
    ): JobApplication {
        return new JobApplication(
            id: $id,
            userId: $job->userId,
            savedJobId: (int) $job->id,
            status: $status,
            appliedOn: $appliedOn === null ? null : CarbonImmutable::parse($appliedOn),
            followUpOn: $followUpOn === null ? null : CarbonImmutable::parse($followUpOn),
            notes: $notes,
        );
    }

    private function savedJob(int $userId, string $title = 'Backend Engineer'): SavedJob
    {
        return $this->savedJobs->add(new SavedJob(
            id: null,
            userId: $userId,
            source: JobSource::Manual,
            providerJobId: null,
            title: $title,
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
        ));
    }

    private function userId(): int
    {
        return (int) UserModel::factory()->create()->getKey();
    }
}
