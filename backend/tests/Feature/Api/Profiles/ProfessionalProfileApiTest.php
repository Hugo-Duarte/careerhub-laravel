<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Profiles;

use App\Http\Requests\Profiles\ProfessionalProfileRequest;
use App\Infrastructure\Persistence\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\InteractsWithSpa;
use Tests\Support\ProfilePayloads;
use Tests\TestCase;

final class ProfessionalProfileApiTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    #[Test]
    public function guestsCannotReadCreateOrUpdateAProfile(): void
    {
        $this->fromSpa()->getJson('/api/profile')->assertUnauthorized();
        $this->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertUnauthorized();
        $this->fromSpa()->putJson('/api/profile', ProfilePayloads::valid())->assertUnauthorized();

        $this->assertDatabaseCount('professional_profiles', 0);
    }

    #[Test]
    public function aUserWithoutAProfileReceives404(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->fromSpa()
            ->getJson('/api/profile')
            ->assertNotFound()
            ->assertJson(['message' => 'No professional profile has been created yet.']);
    }

    #[Test]
    public function aUserCreatesAndRetrievesTheirProfile(): void
    {
        $user = User::factory()->create();
        $payload = ProfilePayloads::valid();

        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/profile', $payload)
            ->assertCreated()
            ->assertExactJson(['data' => $payload]);

        $this->fromSpa()->getJson('/api/profile')
            ->assertOk()
            ->assertExactJson(['data' => $payload]);
    }

    #[Test]
    public function aMinimalProfileNeedsOnlyAHeadline(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->fromSpa()
            ->postJson('/api/profile', ProfilePayloads::minimal())
            ->assertCreated()
            ->assertExactJson(['data' => ProfilePayloads::minimal()]);
    }

    #[Test]
    public function creatingASecondProfileReturns409AndKeepsTheFirst(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $this->fromSpa()->postJson('/api/profile', ProfilePayloads::valid(['headline' => 'Replacement']))
            ->assertStatus(409);

        $this->fromSpa()->getJson('/api/profile')->assertJsonPath('data.headline', 'Backend engineer');
        $this->assertDatabaseCount('professional_profiles', 1);
    }

    #[Test]
    public function updatingReplacesTheWholeProfileIncludingLists(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $updated = ProfilePayloads::valid([
            'headline' => 'Platform engineer',
            'skills' => [['name' => 'Go', 'category' => 'programming_language', 'years_of_experience' => 2]],
            'employments' => [],
            'preferences' => ['working_arrangements' => ['on_site'], 'salary_min_annual' => null],
        ]);

        $this->fromSpa()->putJson('/api/profile', $updated)
            ->assertOk()
            ->assertExactJson(['data' => $updated]);

        $this->fromSpa()->getJson('/api/profile')->assertExactJson(['data' => $updated]);
        $this->assertDatabaseCount('profile_skills', 1);
        $this->assertDatabaseCount('profile_employments', 0);
    }

    #[Test]
    public function updatingWithoutAProfileReturns404AndCreatesNothing(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->fromSpa()
            ->putJson('/api/profile', ProfilePayloads::valid())
            ->assertNotFound();

        $this->assertDatabaseCount('professional_profiles', 0);
    }

    #[Test]
    public function usersOnlyEverReachTheirOwnProfile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner, 'web')->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $this->actingAs($other, 'web');
        $this->fromSpa()->getJson('/api/profile')->assertNotFound();
        $this->fromSpa()->putJson('/api/profile', ProfilePayloads::valid(['headline' => 'Hijacked']))->assertNotFound();
        $this->fromSpa()->postJson('/api/profile', ProfilePayloads::valid(['headline' => 'Other user']))->assertCreated();

        $this->actingAs($owner, 'web');
        $this->fromSpa()->getJson('/api/profile')->assertJsonPath('data.headline', 'Backend engineer');
        $this->assertDatabaseHas('professional_profiles', ['user_id' => $other->getKey(), 'headline' => 'Other user']);
    }

    #[Test]
    public function requestPayloadsCannotChooseTheOwner(): void
    {
        $owner = User::factory()->create();
        $victim = User::factory()->create();

        $this->actingAs($owner, 'web')->fromSpa()
            ->postJson('/api/profile', [...ProfilePayloads::valid(), 'user_id' => $victim->getKey()])
            ->assertCreated();

        $this->assertDatabaseHas('professional_profiles', ['user_id' => $owner->getKey()]);
        $this->assertDatabaseMissing('professional_profiles', ['user_id' => $victim->getKey()]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): iterable
    {
        $nextMonth = Carbon::now()->addMonthNoOverflow()->format('Y-m');
        $valid = ProfilePayloads::valid();

        $without = static function (array $payload, string $key): array {
            unset($payload[$key]);

            return $payload;
        };

        yield 'missing headline' => [$without($valid, 'headline'), 'headline'];
        yield 'headline too long' => [ProfilePayloads::valid(['headline' => str_repeat('a', 161)]), 'headline'];
        yield 'headline wrong type' => [ProfilePayloads::valid(['headline' => ['not', 'text']]), 'headline'];
        yield 'missing skills list' => [$without($valid, 'skills'), 'skills'];
        yield 'invalid skill category' => [ProfilePayloads::valid(['skills' => [['name' => 'PHP', 'category' => 'wizardry', 'years_of_experience' => 1]]]), 'skills.0.category'];
        yield 'duplicate skill names' => [ProfilePayloads::valid(['skills' => [
            ['name' => 'PHP', 'category' => 'programming_language', 'years_of_experience' => 1],
            ['name' => 'php', 'category' => 'programming_language', 'years_of_experience' => 2],
        ]]), 'skills.0.name'];
        yield 'years out of range' => [ProfilePayloads::valid(['skills' => [['name' => 'PHP', 'category' => 'programming_language', 'years_of_experience' => 61]]]), 'skills.0.years_of_experience'];
        yield 'unexpected skill field' => [ProfilePayloads::valid(['skills' => [['name' => 'PHP', 'category' => 'framework', 'years_of_experience' => 1, 'level' => 'expert']]]), 'skills.0'];
        yield 'too many skills' => [ProfilePayloads::valid(['skills' => array_map(
            static fn (int $i): array => ['name' => "Skill {$i}", 'category' => 'tool', 'years_of_experience' => null],
            range(1, ProfessionalProfileRequest::MAXIMUM_SKILLS + 1),
        )]), 'skills'];
        yield 'end before start' => [self::withEmployment(['start_month' => '2022-05', 'end_month' => '2022-04']), 'employments.0.end_month'];
        yield 'future start month' => [self::withEmployment(['start_month' => $nextMonth]), 'employments.0.start_month'];
        yield 'future end month' => [self::withEmployment(['end_month' => $nextMonth]), 'employments.0.end_month'];
        yield 'day precision month' => [self::withEmployment(['start_month' => '2022-05-01']), 'employments.0.start_month'];
        yield 'blank responsibility' => [self::withEmployment(['responsibilities' => ['']]), 'employments.0.responsibilities.0'];
        yield 'missing employer' => [self::withEmployment(['employer' => '']), 'employments.0.employer'];
        yield 'invalid contract type' => [ProfilePayloads::valid(['preferences' => ['contract_types' => ['freelance']]]), 'preferences.contract_types.0'];
        yield 'duplicate working hours' => [ProfilePayloads::valid(['preferences' => ['working_hours' => ['full_time', 'full_time']]]), 'preferences.working_hours.0'];
        yield 'invalid arrangement' => [ProfilePayloads::valid(['preferences' => ['working_arrangements' => ['moon']]]), 'preferences.working_arrangements.0'];
        yield 'negative salary' => [ProfilePayloads::valid(['preferences' => ['salary_min_annual' => -1]]), 'preferences.salary_min_annual'];
        yield 'salary minimum above maximum' => [ProfilePayloads::valid(['preferences' => ['salary_min_annual' => 90000, 'salary_max_annual' => 50000]]), 'preferences.salary_max_annual'];
        yield 'salary as text' => [ProfilePayloads::valid(['preferences' => ['salary_min_annual' => '50k']]), 'preferences.salary_min_annual'];
        yield 'missing preferences' => [$without($valid, 'preferences'), 'preferences'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[Test]
    #[DataProvider('invalidPayloads')]
    public function invalidPayloadsAreRejectedOnCreate(array $payload, string $field): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->fromSpa()
            ->postJson('/api/profile', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('professional_profiles', 0);
    }

    #[Test]
    public function invalidPayloadsAreRejectedOnUpdateWithoutChangingTheProfile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $this->fromSpa()->putJson('/api/profile', ProfilePayloads::valid(['headline' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['headline']);

        $this->fromSpa()->getJson('/api/profile')->assertJsonPath('data.headline', 'Backend engineer');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function nonIntegerNumbers(): iterable
    {
        $skill = static fn (mixed $years): array => ProfilePayloads::valid(['skills' => [
            ['name' => 'PHP', 'category' => 'programming_language', 'years_of_experience' => $years],
        ]]);

        yield 'years as numeric string' => [$skill('5'), 'skills.0.years_of_experience'];
        yield 'years as float' => [$skill(5.0), 'skills.0.years_of_experience'];
        yield 'years as boolean' => [$skill(true), 'skills.0.years_of_experience'];
        yield 'minimum salary as numeric string' => [ProfilePayloads::valid(['preferences' => ['salary_min_annual' => '50000']]), 'preferences.salary_min_annual'];
        yield 'minimum salary as float' => [ProfilePayloads::valid(['preferences' => ['salary_min_annual' => 50000.0]]), 'preferences.salary_min_annual'];
        yield 'maximum salary as numeric string' => [ProfilePayloads::valid(['preferences' => ['salary_max_annual' => '65000']]), 'preferences.salary_max_annual'];
        yield 'maximum salary as float' => [ProfilePayloads::valid(['preferences' => ['salary_max_annual' => 65000.0]]), 'preferences.salary_max_annual'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[Test]
    #[DataProvider('nonIntegerNumbers')]
    public function nonIntegerNumbersAreRejectedInsteadOfStoredAsNull(array $payload, string $field): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->fromSpa()
            ->sendJsonPreservingFloats('POST', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('professional_profiles', 0);
    }

    #[Test]
    public function aNonIntegerUpdateDoesNotEraseStoredNumbers(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();

        $this->fromSpa()
            ->sendJsonPreservingFloats('PUT', ProfilePayloads::valid(['preferences' => ['salary_min_annual' => 50000.0]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['preferences.salary_min_annual']);

        $this->fromSpa()->getJson('/api/profile')
            ->assertJsonPath('data.preferences', ProfilePayloads::valid()['preferences']);
    }

    #[Test]
    public function zeroIsStoredAsZeroRatherThanNull(): void
    {
        $payload = ProfilePayloads::valid([
            'skills' => [['name' => 'Rust', 'category' => 'programming_language', 'years_of_experience' => 0]],
            'preferences' => ['salary_min_annual' => 0],
        ]);

        $this->actingAs(User::factory()->create(), 'web')->fromSpa()->postJson('/api/profile', $payload)
            ->assertCreated()
            ->assertExactJson(['data' => $payload]);

        $this->fromSpa()->getJson('/api/profile')->assertExactJson(['data' => $payload]);
    }

    /**
     * postJson() encodes 5.0 as 5, which would hide the float cases.
     *
     * @param  array<string, mixed>  $payload
     * @return TestResponse<Response>
     */
    private function sendJsonPreservingFloats(string $method, array $payload): TestResponse
    {
        $content = json_encode($payload, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);

        return $this->call(
            $method,
            '/api/profile',
            [],
            $this->prepareCookiesForJsonRequest(),
            [],
            $this->transformHeadersToServerVars([
                'CONTENT_LENGTH' => mb_strlen($content, '8bit'),
                'CONTENT_TYPE' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $content,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private static function withEmployment(array $fields): array
    {
        return ProfilePayloads::valid(['employments' => [ProfilePayloads::employment($fields)]]);
    }
}
