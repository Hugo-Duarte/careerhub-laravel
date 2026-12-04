<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Suitability;

use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\Support\ProfilePayloads;
use Tests\Support\ReedMockResponses;
use Tests\TestCase;

final class SavedJobSuitabilityApiTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    #[Test]
    public function guestsCannotAssessJobs(): void
    {
        $this->fromSpa()->getJson('/api/saved-jobs/1/suitability')->assertUnauthorized();
    }

    #[Test]
    public function aManualJobIsAssessedWithReasonCodesEvidenceAndExplanations(): void
    {
        $this->signIn();
        $this->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();
        $id = $this->createManualJob([
            'title' => 'Senior Engineer, Payments',
            'location' => 'Leeds',
            'salary' => ['minimum' => 45000, 'maximum' => 55000, 'currency' => 'GBP', 'period' => 'year'],
            'contract_type' => 'contract',
            'working_hours' => 'full_time',
        ]);

        $this->getJson("/api/saved-jobs/{$id}/suitability")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertExactJson(['data' => [
                'outcome' => 'fail',
                'criteria' => [
                    [
                        'criterion' => 'contract_type',
                        'outcome' => 'fail',
                        'reason' => 'preference_not_matched',
                        'evidence' => ['job' => 'contract', 'preferences' => ['permanent']],
                        'explanation' => "Your preferences (permanent) do not include the job's contract type (contract).",
                    ],
                    [
                        'criterion' => 'working_hours',
                        'outcome' => 'pass',
                        'reason' => 'preference_matched',
                        'evidence' => ['job' => 'full_time', 'preferences' => ['full_time']],
                        'explanation' => "Your preferences include the job's working hours (full-time).",
                    ],
                    [
                        'criterion' => 'salary',
                        'outcome' => 'pass',
                        'reason' => 'salary_meets_minimum',
                        'evidence' => [
                            'annual_minimum' => 45000.0,
                            'annual_maximum' => 55000.0,
                            'currency' => 'GBP',
                            'period' => 'year',
                            'expected_minimum' => 50000,
                        ],
                        'explanation' => 'The advertised annual maximum of £55,000 meets your minimum of £50,000.',
                    ],
                    [
                        'criterion' => 'target_role',
                        'outcome' => 'pass',
                        'reason' => 'phrase_matched',
                        'evidence' => ['job' => 'Senior Engineer, Payments', 'preferences' => ['Senior Engineer'], 'matched' => 'Senior Engineer'],
                        'explanation' => "The job's title contains \"Senior Engineer\" from your preferences.",
                    ],
                    [
                        'criterion' => 'location',
                        'outcome' => 'pass',
                        'reason' => 'phrase_matched',
                        'evidence' => ['job' => 'Leeds', 'preferences' => ['Leeds'], 'matched' => 'Leeds'],
                        'explanation' => "The job's location contains \"Leeds\" from your preferences.",
                    ],
                    [
                        'criterion' => 'working_arrangement',
                        'outcome' => 'unknown',
                        'reason' => 'not_recorded_for_jobs',
                        'evidence' => ['preferences' => ['remote', 'hybrid']],
                        'explanation' => 'Saved jobs do not record whether the work is remote, hybrid or on-site, so your preference (remote or hybrid) cannot be checked.',
                    ],
                ],
            ]]);
    }

    #[Test]
    public function aProviderSnapshotIsAssessedWithoutContactingTheProvider(): void
    {
        config(['services.reed.key' => 'test-reed-api-key', 'services.reed.base_url' => null]);
        Http::fake(['https://www.reed.co.uk/api/1.0/jobs/*' => Http::response(ReedMockResponses::detail())]);
        $this->signIn();
        $this->postJson('/api/profile', ProfilePayloads::valid(['preferences' => [
            'target_roles' => ['Backend Engineer'],
            'preferred_locations' => ['Testford'],
            'working_arrangements' => [],
        ]]))->assertCreated();
        $id = $this->postJson('/api/saved-jobs/imports', ['source' => 'reed', 'job_id' => '1001'])->assertCreated()->json('data.id');

        $response = $this->getJson("/api/saved-jobs/{$id}/suitability")->assertOk();

        $response->assertJsonPath('data.outcome', 'pass');
        self::assertSame(
            ['contract_type', 'working_hours', 'salary', 'target_role', 'location'],
            array_column($response->json('data.criteria'), 'criterion'),
        );
        $response->assertJsonPath('data.criteria.2.evidence.annual_maximum', 55000.5);
        $response->assertJsonPath('data.criteria.2.explanation', 'The advertised annual maximum of £55,000.50 meets your minimum of £50,000.');
        Http::assertSentCount(1);
    }

    #[Test]
    public function theAssessmentReflectsTheCurrentProfileAndJob(): void
    {
        $this->signIn();
        $this->postJson('/api/profile', ProfilePayloads::minimal())->assertCreated();
        $id = $this->createManualJob(['title' => 'Platform Engineer', 'contract_type' => 'contract']);

        $this->getJson("/api/saved-jobs/{$id}/suitability")->assertExactJson(['data' => ['outcome' => 'unknown', 'criteria' => []]]);

        $this->putJson('/api/profile', ProfilePayloads::valid(['preferences' => [
            'target_roles' => [],
            'preferred_locations' => [],
            'contract_types' => ['contract'],
            'working_hours' => [],
            'working_arrangements' => [],
            'salary_min_annual' => null,
            'salary_max_annual' => null,
        ]]))->assertOk();
        $this->getJson("/api/saved-jobs/{$id}/suitability")->assertJsonPath('data.outcome', 'pass');

        $this->putJson("/api/saved-jobs/{$id}", ['title' => 'Platform Engineer', 'contract_type' => 'temporary'])->assertOk();
        $this->getJson("/api/saved-jobs/{$id}/suitability")->assertJsonPath('data.outcome', 'fail');
    }

    #[Test]
    public function aUserWithoutAProfileIsAskedToCreateOne(): void
    {
        $this->signIn();
        $id = $this->createManualJob(['title' => 'Platform Engineer']);

        $this->getJson("/api/saved-jobs/{$id}/suitability")
            ->assertConflict()
            ->assertExactJson(['message' => 'Create a professional profile to assess job suitability.']);
    }

    #[Test]
    public function anotherUsersJobIsNotFoundWhetherOrNotTheyHaveAProfile(): void
    {
        $this->signIn();
        $id = $this->createManualJob(['title' => 'Platform Engineer']);

        $this->actingAs(UserModel::factory()->create(), 'web');
        $this->getJson("/api/saved-jobs/{$id}/suitability")
            ->assertNotFound()
            ->assertExactJson(['message' => 'Saved job not found.']);

        $this->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();
        $this->getJson("/api/saved-jobs/{$id}/suitability")->assertNotFound();
    }

    #[Test]
    public function aMissingOrMalformedJobIsNotFound(): void
    {
        $this->signIn();
        $this->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $this->getJson('/api/saved-jobs/999/suitability')->assertNotFound()->assertExactJson(['message' => 'Saved job not found.']);
        $this->getJson('/api/saved-jobs/abc/suitability')->assertNotFound();
    }

    private function signIn(): void
    {
        $this->actingAs(UserModel::factory()->create(), 'web')->fromSpa();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createManualJob(array $payload): int
    {
        return (int) $this->postJson('/api/saved-jobs', $payload)->assertCreated()->json('data.id');
    }
}
