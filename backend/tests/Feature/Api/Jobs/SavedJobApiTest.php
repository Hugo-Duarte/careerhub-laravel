<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Jobs;

use App\Http\RateLimiting\JobSearchRateLimit;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\Support\ReedMockResponses;
use Tests\TestCase;

final class SavedJobApiTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    private const string DETAIL_URL = 'https://www.reed.co.uk/api/1.0/jobs/*';

    private const string TEST_API_KEY = 'test-reed-api-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.reed.key' => self::TEST_API_KEY, 'services.reed.base_url' => null]);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 10:15:00'));
    }

    #[Test]
    public function guestsCannotUseSavedJobs(): void
    {
        Http::fake();

        $this->fromSpa()->getJson('/api/saved-jobs')->assertUnauthorized();
        $this->fromSpa()->postJson('/api/saved-jobs', $this->manualPayload())->assertUnauthorized();
        $this->fromSpa()->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertUnauthorized();
        $this->fromSpa()->getJson('/api/saved-jobs/1')->assertUnauthorized();
        $this->fromSpa()->putJson('/api/saved-jobs/1', $this->manualPayload())->assertUnauthorized();
        $this->fromSpa()->deleteJson('/api/saved-jobs/1')->assertUnauthorized();

        Http::assertNothingSent();
        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    #[Test]
    public function aUserSavesAReedJobAsASnapshot(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail())]);
        $user = $this->signIn();

        $response = $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])
            ->assertCreated()
            ->assertHeader('Cache-Control', 'no-store, private');

        $response->assertExactJson(['data' => [
            'id' => $response->json('data.id'),
            'source' => 'reed',
            'source_name' => 'Reed',
            'provider_job_id' => '1001',
            'title' => 'Backend Engineer',
            'employer_name' => 'Example Systems Ltd',
            'location' => 'Testford',
            'salary' => [
                'minimum' => 45000,
                'maximum' => 55000.5,
                'currency' => 'GBP',
                'period' => 'year',
                'annual_minimum' => 45000,
                'annual_maximum' => 55000.5,
            ],
            'posted_on' => '2026-12-01',
            'expires_on' => '2026-12-31',
            'description' => "Join a small team.\n\n• PHP & Laravel\n• PostgreSQL",
            'contract_type' => 'permanent',
            'working_hours' => 'full_time',
            'listing_url' => 'https://www.reed.co.uk/jobs/backend-engineer/1001',
            'external_application_url' => 'https://careers.example.test/apply/1001',
            'is_editable' => false,
            'captured_at' => '2026-12-03T10:15:00Z',
            'saved_at' => '2026-12-03T10:15:00Z',
        ]]);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('saved_jobs', ['user_id' => $user->getKey(), 'source' => 'reed', 'provider_job_id' => '1001']);
    }

    #[Test]
    public function missingSalaryFieldsStayNull(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail([
            'maximumSalary' => null,
            'yearlyMinimumSalary' => null,
            'yearlyMaximumSalary' => null,
            'currency' => null,
            'salaryType' => null,
        ]))]);
        $this->signIn();

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])
            ->assertCreated()
            ->assertJsonPath('data.salary', [
                'minimum' => 45000,
                'maximum' => null,
                'currency' => null,
                'period' => null,
                'annual_minimum' => null,
                'annual_maximum' => null,
            ]);
    }

    #[Test]
    public function savingTheSameJobAgainIsAConflictWithoutAProviderRequest(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail())]);
        $this->signIn();
        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertCreated();

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])
            ->assertConflict()
            ->assertExactJson(['message' => 'This job is already saved.']);

        Http::assertSentCount(1);
        self::assertSame(1, DB::table('saved_jobs')->count());
    }

    #[Test]
    public function aJobThatNoLongerExistsIsNotFoundAndNothingIsStored(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(['message' => 'The request is invalid.'], 400)]);
        $this->signIn();

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'This job is no longer available.']);

        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    #[Test]
    #[DataProvider('providerFailures')]
    public function providerFailuresAreReportedGenericallyAndNothingIsStored(int $providerStatus, int $status): void
    {
        Http::fake([self::DETAIL_URL => Http::response(['message' => 'provider body', 'key' => self::TEST_API_KEY], $providerStatus)]);
        $this->signIn();

        $response = $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertStatus($status);

        self::assertStringNotContainsString('provider body', (string) $response->getContent());
        self::assertStringNotContainsString(self::TEST_API_KEY, (string) $response->getContent());
        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function providerFailures(): iterable
    {
        yield 'server error' => [500, 503];
        yield 'rate limited' => [429, 503];
        yield 'rejected credentials' => [401, 503];
        yield 'unexpected status' => [418, 502];
    }

    #[Test]
    public function aMalformedProviderJobIsABadGatewayAndNothingIsStored(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail(['jobTitle' => null]))]);
        $this->signIn();

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertStatus(502);

        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    #[Test]
    #[DataProvider('invalidJobIds')]
    public function invalidJobIdsAreRejectedWithoutCallingTheProvider(mixed $jobId): void
    {
        Http::fake();
        $this->signIn();

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => $jobId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('job_id');

        Http::assertNothingSent();
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidJobIds(): iterable
    {
        yield 'missing' => [null];
        yield 'integer' => [1001];
        yield 'path characters' => ['../1001'];
        yield 'too long' => [str_repeat('1', 65)];
    }

    #[Test]
    #[DataProvider('invalidSources')]
    public function sourcesWithoutAProviderAreRejectedWithoutCallingTheProvider(mixed $source): void
    {
        Http::fake();
        $this->signIn();

        $this->postJson('/api/saved-jobs/imports', ['source' => $source, 'job_id' => '1001'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('source');

        Http::assertNothingSent();
        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidSources(): iterable
    {
        yield 'missing' => [null];
        yield 'manual' => ['manual'];
        yield 'unknown provider' => ['linkedin'];
        yield 'wrong case' => ['Reed'];
    }

    #[Test]
    public function savingSharesTheJobRateLimit(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail())]);
        $this->signIn();

        for ($request = 1; $request < JobSearchRateLimit::REQUESTS_PER_USER; $request++) {
            $this->getJson('/api/jobs/1001')->assertOk();
        }

        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertCreated();
        $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1002'])->assertTooManyRequests();
    }

    #[Test]
    public function aUserCreatesAManualJob(): void
    {
        Http::fake();
        $this->signIn();

        $response = $this->postJson('/api/saved-jobs', $this->manualPayload())->assertCreated();

        $response->assertExactJson(['data' => [
            'id' => $response->json('data.id'),
            'source' => 'manual',
            'source_name' => 'Manual entry',
            'provider_job_id' => null,
            'title' => 'Platform Engineer',
            'employer_name' => 'Fictional Widgets plc',
            'location' => 'Sampleton',
            'salary' => [
                'minimum' => 50000,
                'maximum' => 60000.5,
                'currency' => 'GBP',
                'period' => 'year',
                'annual_minimum' => null,
                'annual_maximum' => null,
            ],
            'posted_on' => '2026-11-28',
            'expires_on' => '2026-12-20',
            'description' => 'Run the platform.',
            'contract_type' => 'contract',
            'working_hours' => 'part_time',
            'listing_url' => 'https://jobs.example.test/platform-engineer',
            'external_application_url' => null,
            'is_editable' => true,
            'captured_at' => null,
            'saved_at' => '2026-12-03T10:15:00Z',
        ]]);

        Http::assertNothingSent();
    }

    #[Test]
    public function aManualJobNeedsOnlyATitle(): void
    {
        $this->signIn();

        $this->postJson('/api/saved-jobs', ['title' => 'Backend Engineer'])
            ->assertCreated()
            ->assertJsonPath('data.salary', null)
            ->assertJsonPath('data.listing_url', null);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProvider('invalidManualJobs')]
    public function invalidManualJobsAreRejected(array $overrides, string $field): void
    {
        $this->signIn();

        $this->postJson('/api/saved-jobs', array_replace($this->manualPayload(), $overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidManualJobs(): iterable
    {
        yield 'missing title' => [['title' => null], 'title'];
        yield 'title too long' => [['title' => str_repeat('a', 256)], 'title'];
        yield 'description too long' => [['description' => str_repeat('a', 50_001)], 'description'];
        yield 'salary amount as string' => [['salary' => ['minimum' => '50000']], 'salary.minimum'];
        yield 'negative salary' => [['salary' => ['minimum' => -1]], 'salary.minimum'];
        yield 'three decimal salary' => [['salary' => ['minimum' => 1.234]], 'salary.minimum'];
        yield 'salary without amounts' => [['salary' => ['currency' => 'GBP']], 'salary.minimum'];
        yield 'inverted salary' => [['salary' => ['minimum' => 60000, 'maximum' => 50000]], 'salary.maximum'];
        yield 'lower-case currency' => [['salary' => ['minimum' => 1, 'currency' => 'gbp']], 'salary.currency'];
        yield 'unknown salary period' => [['salary' => ['minimum' => 1, 'period' => 'fortnight']], 'salary.period'];
        yield 'unknown salary key' => [['salary' => ['minimum' => 1, 'annual_minimum' => 1]], 'salary'];
        yield 'impossible date' => [['posted_on' => '2026-02-30'], 'posted_on'];
        yield 'closing before posting' => [['posted_on' => '2026-12-10', 'expires_on' => '2026-12-01'], 'expires_on'];
        yield 'unknown contract type' => [['contract_type' => 'freelance'], 'contract_type'];
        yield 'unknown working hours' => [['working_hours' => 'flexi'], 'working_hours'];
        yield 'http listing URL' => [['listing_url' => 'http://jobs.example.test/1'], 'listing_url'];
        yield 'javascript listing URL' => [['listing_url' => 'javascript:alert(1)'], 'listing_url'];
    }

    #[Test]
    public function aListingURLWithCredentialsIsRejectedByTheDomain(): void
    {
        $this->signIn();

        $this->postJson('/api/saved-jobs', ['title' => 'Backend Engineer', 'listing_url' => 'https://user:secret@jobs.example.test/1'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The listing URL must be an absolute https URL of at most 2048 characters.');
    }

    #[Test]
    public function aUserListsTheirSavedJobsNewestFirst(): void
    {
        $this->signIn();
        $this->postJson('/api/saved-jobs', ['title' => 'First'])->assertCreated();
        $this->travel(1)->minutes();
        $this->postJson('/api/saved-jobs', ['title' => 'Second', 'salary' => ['minimum' => 1]])->assertCreated();
        $this->actingAs(UserModel::factory()->create(), 'web')->postJson('/api/saved-jobs', ['title' => 'Not mine'])->assertCreated();

        $this->actingAs(UserModel::query()->orderBy('id')->firstOrFail(), 'web')->getJson('/api/saved-jobs')
            ->assertOk()
            ->assertJsonPath('data.*.title', ['Second', 'First'])
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 25, 'total' => 2, 'total_pages' => 1])
            ->assertJsonStructure(['data' => [[
                'id', 'source', 'source_name', 'provider_job_id', 'title', 'employer_name', 'location', 'salary',
                'expires_on', 'contract_type', 'working_hours', 'saved_at',
            ]]])
            ->assertJsonMissingPath('data.0.description');
    }

    #[Test]
    public function anEmptyListHasNoJobs(): void
    {
        $this->signIn();

        $this->getJson('/api/saved-jobs')
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => ['page' => 1, 'per_page' => 25, 'total' => 0, 'total_pages' => 1]]);
    }

    #[Test]
    #[DataProvider('invalidPages')]
    public function invalidPagesAreRejected(string $page): void
    {
        $this->signIn();

        $this->getJson('/api/saved-jobs?page='.$page)->assertUnprocessable()->assertJsonValidationErrors('page');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPages(): iterable
    {
        yield 'zero' => ['0'];
        yield 'negative' => ['-1'];
        yield 'decimal' => ['1.5'];
        yield 'too large' => ['1001'];
    }

    #[Test]
    public function aUserViewsUpdatesAndDeletesTheirManualJob(): void
    {
        $this->signIn();
        $id = $this->postJson('/api/saved-jobs', $this->manualPayload())->json('data.id');
        $this->travel(1)->day();

        $this->getJson("/api/saved-jobs/{$id}")->assertOk()->assertJsonPath('data.title', 'Platform Engineer');

        $this->putJson("/api/saved-jobs/{$id}", ['title' => 'Senior Platform Engineer'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Senior Platform Engineer')
            ->assertJsonPath('data.salary', null)
            ->assertJsonPath('data.saved_at', '2026-12-03T10:15:00Z');

        $this->deleteJson("/api/saved-jobs/{$id}")->assertNoContent();
        $this->getJson("/api/saved-jobs/{$id}")->assertNotFound()->assertExactJson(['message' => 'Saved job not found.']);
    }

    #[Test]
    public function aReedSnapshotCannotBeEditedButCanBeDeleted(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(ReedMockResponses::detail())]);
        $this->signIn();
        $id = $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->json('data.id');

        $this->putJson("/api/saved-jobs/{$id}", $this->manualPayload())
            ->assertConflict()
            ->assertExactJson(['message' => 'A job saved from a job provider cannot be edited.']);
        $this->assertDatabaseHas('saved_jobs', ['id' => $id, 'title' => 'Backend Engineer']);

        $this->deleteJson("/api/saved-jobs/{$id}")->assertNoContent();
        self::assertSame(0, DB::table('saved_jobs')->count());
    }

    #[Test]
    public function anotherUsersJobIsNotFound(): void
    {
        $this->signIn();
        $id = $this->postJson('/api/saved-jobs', $this->manualPayload())->json('data.id');

        $this->actingAs(UserModel::factory()->create(), 'web');

        $this->getJson("/api/saved-jobs/{$id}")->assertNotFound();
        $this->putJson("/api/saved-jobs/{$id}", ['title' => 'Taken over'])->assertNotFound();
        $this->deleteJson("/api/saved-jobs/{$id}")->assertNotFound();
        $this->assertDatabaseHas('saved_jobs', ['id' => $id, 'title' => 'Platform Engineer']);
    }

    #[Test]
    public function aNonNumericOrOversizedIdIsNotFound(): void
    {
        $this->signIn();
        $id = $this->postJson('/api/saved-jobs', ['title' => 'Backend Engineer'])->json('data.id');

        foreach (['abc', '-1', '1.5', str_repeat('9', 25)] as $invalidId) {
            $this->getJson("/api/saved-jobs/{$invalidId}")->assertNotFound();
            $this->putJson("/api/saved-jobs/{$invalidId}", ['title' => 'Changed'])->assertNotFound();
            $this->deleteJson("/api/saved-jobs/{$invalidId}")->assertNotFound();
        }

        $this->assertDatabaseHas('saved_jobs', ['id' => $id, 'title' => 'Backend Engineer']);
    }

    private function signIn(): UserModel
    {
        $user = UserModel::factory()->create();
        $this->actingAs($user, 'web')->fromSpa();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function manualPayload(): array
    {
        return [
            'title' => 'Platform Engineer',
            'employer_name' => 'Fictional Widgets plc',
            'location' => 'Sampleton',
            'salary' => ['minimum' => 50000, 'maximum' => 60000.5, 'currency' => 'GBP', 'period' => 'year'],
            'posted_on' => '2026-11-28',
            'expires_on' => '2026-12-20',
            'description' => 'Run the platform.',
            'contract_type' => 'contract',
            'working_hours' => 'part_time',
            'listing_url' => 'https://jobs.example.test/platform-engineer',
        ];
    }
}
