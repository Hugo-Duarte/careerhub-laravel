<?php

declare(strict_types=1);

namespace Tests\Feature\Api\JobApplications;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\TestCase;

final class JobApplicationApiTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:15:00'));
    }

    #[Test]
    public function guestsCannotUseApplications(): void
    {
        $this->fromSpa()->getJson('/api/job-applications')->assertUnauthorized();
        $this->fromSpa()->getJson('/api/saved-jobs/1/application')->assertUnauthorized();
        $this->fromSpa()->postJson('/api/saved-jobs/1/application', $this->payload())->assertUnauthorized();
        $this->fromSpa()->putJson('/api/saved-jobs/1/application', $this->payload(['version' => 1]))->assertUnauthorized();
        $this->fromSpa()->deleteJson('/api/saved-jobs/1/application')->assertUnauthorized();

        self::assertSame(0, DB::table('job_applications')->count());
    }

    #[Test]
    public function aUserTracksAnApplicationForTheirSavedJob(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();

        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload([
            'status' => 'interviewing',
            'follow_up_on' => '2026-12-17',
            'notes' => '  First interview on Monday.  ',
        ]))
            ->assertCreated()
            ->assertExactJson(['data' => [
                'id' => DB::table('job_applications')->value('id'),
                'saved_job_id' => $jobId,
                'status' => 'interviewing',
                'applied_on' => '2026-12-01',
                'follow_up_on' => '2026-12-17',
                'notes' => 'First interview on Monday.',
                'version' => 1,
                'created_at' => '2026-12-10T10:15:00Z',
                'updated_at' => '2026-12-10T10:15:00Z',
            ]]);

        $this->getJson("/api/saved-jobs/{$jobId}/application")
            ->assertOk()
            ->assertJsonPath('data.status', 'interviewing')
            ->assertJsonPath('data.version', 1);
    }

    #[Test]
    public function aPreparedApplicationNeedsOnlyAStatus(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();

        $this->postJson("/api/saved-jobs/{$jobId}/application", ['status' => 'preparing'])
            ->assertCreated()
            ->assertJsonPath('data.applied_on', null)
            ->assertJsonPath('data.follow_up_on', null)
            ->assertJsonPath('data.notes', null);
    }

    #[Test]
    public function aSecondApplicationForTheSameJobIsAConflict(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated();

        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload(['status' => 'offer']))
            ->assertConflict()
            ->assertExactJson(['message' => 'An application is already being tracked for this job.']);

        self::assertSame(1, DB::table('job_applications')->count());
    }

    #[Test]
    public function anUntrackedJobHasNoApplication(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();

        $this->getJson("/api/saved-jobs/{$jobId}/application")
            ->assertNotFound()
            ->assertExactJson(['message' => 'No application is being tracked for this job.']);
        $this->putJson("/api/saved-jobs/{$jobId}/application", $this->payload(['id' => 1, 'version' => 1]))
            ->assertNotFound()
            ->assertExactJson(['message' => 'No application is being tracked for this job.']);
        $this->deleteJson("/api/saved-jobs/{$jobId}/application")
            ->assertNotFound()
            ->assertExactJson(['message' => 'No application is being tracked for this job.']);
    }

    #[Test]
    public function anotherUsersJobAndApplicationAreNotFoundAndUnchanged(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated();
        $before = DB::table('job_applications')->first();

        $this->signIn();

        foreach ([
            $this->getJson("/api/saved-jobs/{$jobId}/application"),
            $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload()),
            $this->putJson("/api/saved-jobs/{$jobId}/application", $this->payload(['status' => 'withdrawn', 'id' => DB::table('job_applications')->value('id'), 'version' => 1])),
            $this->deleteJson("/api/saved-jobs/{$jobId}/application"),
        ] as $response) {
            $response->assertNotFound()->assertExactJson(['message' => 'Saved job not found.']);
        }

        $this->getJson('/api/job-applications')->assertOk()->assertJsonCount(0, 'data');
        self::assertEquals($before, DB::table('job_applications')->first());
    }

    #[Test]
    public function aMissingSavedJobIsNotFound(): void
    {
        $this->signIn();

        $this->postJson('/api/saved-jobs/999/application', $this->payload())
            ->assertNotFound()
            ->assertExactJson(['message' => 'Saved job not found.']);
    }

    #[Test]
    public function anUpdateReplacesTheApplicationAndIncrementsTheVersion(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $id = $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload(['notes' => 'Applied online.', 'follow_up_on' => '2026-12-08']))->assertCreated()->json('data.id');
        $this->travel(1)->hour();

        $this->putJson("/api/saved-jobs/{$jobId}/application", ['status' => 'offer', 'applied_on' => '2026-12-02', 'id' => $id, 'version' => 1])
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $id,
                'saved_job_id' => $jobId,
                'status' => 'offer',
                'applied_on' => '2026-12-02',
                'follow_up_on' => null,
                'notes' => null,
                'version' => 2,
                'created_at' => '2026-12-10T10:15:00Z',
                'updated_at' => '2026-12-10T11:15:00Z',
            ]]);
    }

    #[Test]
    public function aStaleUpdateIsAConflictAndChangesNothing(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $id = $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated()->json('data.id');
        $this->putJson("/api/saved-jobs/{$jobId}/application", $this->payload(['status' => 'interviewing', 'id' => $id, 'version' => 1]))->assertOk();

        $this->putJson("/api/saved-jobs/{$jobId}/application", $this->payload(['status' => 'withdrawn', 'id' => $id, 'version' => 1]))
            ->assertConflict()
            ->assertExactJson(['message' => 'This application changed since you opened it. Reload to see the latest version.']);

        $this->getJson("/api/saved-jobs/{$jobId}/application")
            ->assertJsonPath('data.status', 'interviewing')
            ->assertJsonPath('data.version', 2);
    }

    #[Test]
    public function anUpdateForAnApplicationThatWasDeletedAndTrackedAgainIsAConflictAndChangesNothing(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $staleId = $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated()->json('data.id');
        $this->deleteJson("/api/saved-jobs/{$jobId}/application")->assertNoContent();
        $current = $this->postJson("/api/saved-jobs/{$jobId}/application", ['status' => 'preparing'])->assertCreated()->json('data');
        $before = DB::table('job_applications')->first();

        $this->putJson("/api/saved-jobs/{$jobId}/application", $this->payload(['status' => 'withdrawn', 'id' => $staleId, 'version' => 1]))
            ->assertConflict()
            ->assertExactJson(['message' => 'This application changed since you opened it. Reload to see the latest version.']);

        self::assertSame(1, $current['version']);
        self::assertEquals($before, DB::table('job_applications')->first());
        $this->getJson("/api/saved-jobs/{$jobId}/application")->assertExactJson(['data' => $current]);
    }

    #[Test]
    public function stoppingTrackingDeletesOnlyTheApplication(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated();

        $this->deleteJson("/api/saved-jobs/{$jobId}/application")->assertNoContent();

        $this->getJson("/api/saved-jobs/{$jobId}/application")->assertNotFound();
        $this->getJson("/api/saved-jobs/{$jobId}")->assertOk();
    }

    #[Test]
    public function deletingTheSavedJobDeletesItsApplication(): void
    {
        $this->signIn();
        $jobId = $this->saveJob();
        $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated();

        $this->deleteJson("/api/saved-jobs/{$jobId}")->assertNoContent();

        self::assertSame(0, DB::table('job_applications')->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProvider('invalidApplications')]
    public function invalidApplicationsAreRejected(string $method, array $overrides, string $field, ?string $message = null): void
    {
        $this->signIn();
        $jobId = $this->saveJob();

        if ($method === 'PUT') {
            $this->postJson("/api/saved-jobs/{$jobId}/application", $this->payload())->assertCreated();
        }

        $response = $this->json($method, "/api/saved-jobs/{$jobId}/application", $this->payload(['id' => DB::table('job_applications')->value('id') ?? 1, 'version' => 1, ...$overrides]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        if ($message !== null) {
            $response->assertJsonPath("errors.{$field}.0", $message);
        }

        self::assertSame($method === 'PUT' ? 1 : 0, DB::table('job_applications')->count());
        self::assertSame($method === 'PUT' ? 1 : null, DB::table('job_applications')->value('version'));
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, mixed>, 2: string, 3?: string}>
     */
    public static function invalidApplications(): iterable
    {
        yield 'a missing status' => ['POST', ['status' => null], 'status'];
        yield 'an unknown status' => ['POST', ['status' => 'ghosted'], 'status'];
        yield 'an applied status without a date' => ['POST', ['applied_on' => null], 'applied_on', 'An application date is required unless the application is being prepared.'];
        yield 'an application date in the future' => ['POST', ['applied_on' => '2026-12-11'], 'applied_on', 'The application date cannot be in the future.'];
        yield 'an application date in another format' => ['POST', ['applied_on' => '01/12/2026'], 'applied_on'];
        yield 'a follow-up before the application date' => ['POST', ['follow_up_on' => '2026-11-30'], 'follow_up_on', 'The follow-up date cannot be before the application date.'];
        yield 'notes over the maximum length' => ['POST', ['notes' => str_repeat('a', 5001)], 'notes'];
        yield 'notes that are not text' => ['POST', ['notes' => ['a']], 'notes'];
        yield 'an update without an id' => ['PUT', ['id' => null], 'id'];
        yield 'an id that is not an integer' => ['PUT', ['id' => '1'], 'id'];
        yield 'an update without a version' => ['PUT', ['version' => null], 'version'];
        yield 'a version that is not an integer' => ['PUT', ['version' => '1'], 'version'];
        yield 'a version below one' => ['PUT', ['version' => 0], 'version'];
    }

    #[Test]
    public function aUserListsTheirApplicationsMostRecentlyUpdatedFirstWithTheirJobs(): void
    {
        $user = $this->signIn();
        $first = $this->saveJob('First Job');
        $second = $this->saveJob('Second Job');
        $this->postJson("/api/saved-jobs/{$first}/application", $this->payload())->assertCreated();
        $this->travel(1)->minute();
        $this->postJson("/api/saved-jobs/{$second}/application", ['status' => 'preparing'])->assertCreated();
        $this->travel(1)->minute();
        $this->putJson("/api/saved-jobs/{$first}/application", $this->payload(['status' => 'rejected', 'id' => DB::table('job_applications')->where('saved_job_id', $first)->value('id'), 'version' => 1]))->assertOk();

        $this->signIn();
        $this->postJson('/api/saved-jobs/'.$this->saveJob('Not Mine').'/application', $this->payload())->assertCreated();
        $this->actingAs($user, 'web');

        $this->getJson('/api/job-applications')
            ->assertOk()
            ->assertJsonPath('data.0.job', [
                'id' => $first,
                'title' => 'First Job',
                'employer_name' => 'Example Systems Ltd',
                'location' => 'Testford',
                'source_name' => 'Manual entry',
            ])
            ->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.version', 2)
            ->assertJsonPath('data.1.job.title', 'Second Job')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 25, 'total' => 2, 'total_pages' => 1]);

        $this->getJson('/api/job-applications?status=preparing')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.job.title', 'Second Job');
    }

    #[Test]
    public function anEmptyListHasNoApplications(): void
    {
        $this->signIn();

        $this->getJson('/api/job-applications')
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => ['page' => 1, 'per_page' => 25, 'total' => 0, 'total_pages' => 1]]);
    }

    #[Test]
    #[DataProvider('invalidListQueries')]
    public function invalidListQueriesAreRejected(string $query, string $field): void
    {
        $this->signIn();

        $this->getJson("/api/job-applications?{$query}")->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidListQueries(): iterable
    {
        yield 'an unknown status' => ['status=ghosted', 'status'];
        yield 'page zero' => ['page=0', 'page'];
        yield 'a page that is not a number' => ['page=abc', 'page'];
        yield 'a page beyond the maximum' => ['page=1001', 'page'];
    }

    #[Test]
    public function nonNumericSavedJobIdsAreNotRouted(): void
    {
        $this->signIn();

        $this->getJson('/api/saved-jobs/abc/application')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace(['status' => 'applied', 'applied_on' => '2026-12-01'], $overrides);
    }

    private function saveJob(string $title = 'Backend Engineer'): int
    {
        return (int) $this->postJson('/api/saved-jobs', [
            'title' => $title,
            'employer_name' => 'Example Systems Ltd',
            'location' => 'Testford',
        ])->assertCreated()->json('data.id');
    }

    private function signIn(): UserModel
    {
        $user = UserModel::factory()->create();
        $this->actingAs($user, 'web')->fromSpa();

        return $user;
    }
}
