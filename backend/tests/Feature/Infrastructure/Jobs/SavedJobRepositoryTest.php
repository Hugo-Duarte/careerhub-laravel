<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\Jobs;

use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Infrastructure\Persistence\Jobs\SavedJobRepository;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SavedJobRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private SavedJobRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->app->make(SavedJobRepository::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 10:15:00'));
    }

    #[Test]
    public function itRoundTripsAProviderSnapshotWithEveryField(): void
    {
        $job = $this->snapshot($this->userId());

        $stored = $this->repository->add($job);

        self::assertNotNull($stored->id);
        self::assertSame('2026-12-03 10:15:00', $stored->savedAt?->toDateTimeString());
        self::assertEquals($stored, $this->repository->findForUser($job->userId, $stored->id));
        self::assertEquals(
            [$job->title, $job->salary, $job->postedOn, $job->expiresOn, $job->capturedAt, $job->externalApplicationUrl],
            [$stored->title, $stored->salary, $stored->postedOn, $stored->expiresOn, $stored->capturedAt, $stored->externalApplicationUrl],
        );
    }

    #[Test]
    public function itPreservesFractionalAmountsAndNullSalaryFields(): void
    {
        $stored = $this->repository->add($this->snapshot($this->userId(), salary: new Salary(12.345, null, null, null, null, 25_675.6)));

        self::assertEquals(new Salary(12.345, null, null, null, null, 25_675.6), $stored->salary);
    }

    #[Test]
    public function savingTheSameProviderJobTwiceBecomesAlreadyExists(): void
    {
        $userId = $this->userId();
        $this->repository->add($this->snapshot($userId));

        $this->expectException(SavedJobAlreadyExistsException::class);

        $this->repository->add($this->snapshot($userId));
    }

    #[Test]
    public function theDatabaseRemainsUsableAfterADuplicateIsRejected(): void
    {
        $userId = $this->userId();
        $this->repository->add($this->snapshot($userId));

        try {
            $this->repository->add($this->snapshot($userId));
        } catch (SavedJobAlreadyExistsException) {
        }

        self::assertTrue($this->repository->hasProviderJob($userId, JobSource::Reed, '1001'));
    }

    #[Test]
    public function manualJobsAreNotTreatedAsDuplicates(): void
    {
        $userId = $this->userId();

        $this->repository->add($this->manual($userId, 'Backend Engineer'));
        $this->repository->add($this->manual($userId, 'Backend Engineer'));

        self::assertSame(2, $this->repository->pageForUser($userId, 1, 25)->total);
    }

    #[Test]
    public function pagesAreScopedToTheUserAndNewestFirst(): void
    {
        $userId = $this->userId();
        $otherUserId = $this->userId();
        $this->repository->add($this->manual($userId, 'Oldest'));
        $this->travel(1)->minutes();
        $this->repository->add($this->manual($otherUserId, 'Someone else'));
        $this->repository->add($this->manual($userId, 'Middle'));
        $this->repository->add($this->manual($userId, 'Newest'));

        $first = $this->repository->pageForUser($userId, 1, 2);
        $second = $this->repository->pageForUser($userId, 2, 2);

        self::assertSame(['Newest', 'Middle'], array_map(static fn (SavedJob $job): string => $job->title, $first->jobs));
        self::assertSame(['Oldest'], array_map(static fn (SavedJob $job): string => $job->title, $second->jobs));
        self::assertSame(3, $first->total);
        self::assertSame(2, $first->totalPages);
    }

    #[Test]
    public function anotherUsersJobIsNeitherFoundUpdatedNorDeleted(): void
    {
        $stored = $this->repository->add($this->manual($this->userId(), 'Backend Engineer'));
        $otherUserId = $this->userId();
        $id = (int) $stored->id;

        self::assertNull($this->repository->findForUser($otherUserId, $id));
        self::assertFalse($this->repository->hasProviderJob($otherUserId, JobSource::Reed, '1001'));
        self::assertFalse($this->repository->deleteForUser($otherUserId, $id));

        try {
            $this->repository->update($this->manual($otherUserId, 'Taken over', $id));
            self::fail('Another user must not update the job.');
        } catch (SavedJobNotFoundException) {
        }

        self::assertEquals($stored, $this->repository->findForUser($stored->userId, $id));
    }

    #[Test]
    public function anUpdateReplacesTheFieldsAndKeepsTheSaveTime(): void
    {
        $stored = $this->repository->add($this->manual($this->userId(), 'Backend Engineer'));
        $this->travel(1)->day();

        $updated = $this->repository->update($this->manual($stored->userId, 'Senior Backend Engineer', $stored->id));

        self::assertSame('Senior Backend Engineer', $updated->title);
        self::assertEquals($stored->savedAt, $updated->savedAt);
    }

    #[Test]
    public function deletingAUserDeletesTheirSavedJobs(): void
    {
        $user = UserModel::factory()->create();
        $this->repository->add($this->manual((int) $user->getKey(), 'Backend Engineer'));

        $user->delete();

        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[Test]
    #[DataProvider('invalidRows')]
    public function theDatabaseRejectsInvalidRows(array $attributes): void
    {
        $this->expectException(QueryException::class);

        DB::table('saved_jobs')->insert(array_replace([
            'user_id' => $this->userId(),
            'source' => 'manual',
            'title' => 'Backend Engineer',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidRows(): iterable
    {
        yield 'unknown source' => [['source' => 'linkedin']];
        yield 'manual row with provider id' => [['provider_job_id' => '1001']];
        yield 'manual row with capture time' => [['captured_at' => '2026-12-03 10:00:00']];
        yield 'manual row with application URL' => [['external_application_url' => 'https://example.test/apply']];
        yield 'provider row without provider id' => [['source' => 'reed', 'captured_at' => '2026-12-03 10:00:00']];
        yield 'provider row without capture time' => [['source' => 'reed', 'provider_job_id' => '1001']];
        yield 'blank title' => [['title' => '  ']];
        yield 'unknown salary period' => [['salary_minimum' => 1, 'salary_period' => 'fortnight']];
        yield 'lower-case currency' => [['salary_minimum' => 1, 'salary_currency' => 'gbp']];
        yield 'negative salary' => [['salary_minimum' => -1]];
        yield 'inverted salary range' => [['salary_minimum' => 2, 'salary_maximum' => 1]];
        yield 'inverted annual salary range' => [['salary_annual_minimum' => 2, 'salary_annual_maximum' => 1]];
        yield 'unknown contract type' => [['contract_type' => 'freelance']];
        yield 'unknown working hours' => [['working_hours' => 'flexi']];
        yield 'missing user' => [['user_id' => 999_999]];
    }

    private function userId(): int
    {
        return (int) UserModel::factory()->create()->getKey();
    }

    private function manual(int $userId, string $title, ?int $id = null): SavedJob
    {
        return new SavedJob(
            id: $id,
            userId: $userId,
            source: JobSource::Manual,
            providerJobId: null,
            title: $title,
            employerName: null,
            location: null,
            salary: null,
            postedOn: null,
            expiresOn: null,
            description: null,
            contractType: null,
            workingHours: null,
            listingUrl: null,
            externalApplicationUrl: null,
            capturedAt: null,
        );
    }

    private function snapshot(int $userId, ?Salary $salary = new Salary(45_000.0, 55_000.5, 'GBP', SalaryPeriod::Year, 45_000.0, 55_000.5)): SavedJob
    {
        return new SavedJob(
            id: null,
            userId: $userId,
            source: JobSource::Reed,
            providerJobId: '1001',
            title: 'Backend Engineer',
            employerName: 'Example Systems Ltd',
            location: 'Testford',
            salary: $salary,
            postedOn: CarbonImmutable::parse('2026-12-01'),
            expiresOn: CarbonImmutable::parse('2026-12-31'),
            description: "Join a small team.\n• PHP & Laravel",
            contractType: ContractType::Permanent,
            workingHours: WorkingHours::FullTime,
            listingUrl: 'https://www.reed.co.uk/jobs/backend-engineer/1001',
            externalApplicationUrl: 'https://careers.example.test/apply/1001',
            capturedAt: CarbonImmutable::parse('2026-12-03 10:14:59'),
        );
    }
}
