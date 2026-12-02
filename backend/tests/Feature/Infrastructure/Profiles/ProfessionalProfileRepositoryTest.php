<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\Profiles;

use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Infrastructure\Persistence\Profiles\ProfessionalProfileRepository;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Database\Seeders\DemoProfileSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProfessionalProfileRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private ProfessionalProfileRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->app->make(ProfessionalProfileRepository::class);
    }

    #[Test]
    public function itRoundTripsAProfileWithItsChildrenInOrder(): void
    {
        $profile = DemoProfileSeeder::profileFor($this->userId());

        $this->repository->create($profile);

        self::assertEquals($profile, $this->repository->findByUserId($profile->userId));
    }

    #[Test]
    public function aDuplicateCreateBecomesAlreadyExists(): void
    {
        $profile = DemoProfileSeeder::profileFor($this->userId());
        $this->repository->create($profile);

        $this->expectException(ProfessionalProfileAlreadyExistsException::class);

        $this->repository->create($profile);
    }

    #[Test]
    public function updatingAMissingProfileThrowsNotFound(): void
    {
        $this->expectException(ProfessionalProfileNotFoundException::class);

        $this->repository->update(DemoProfileSeeder::profileFor($this->userId()));
    }

    #[Test]
    public function deletingTheUserDeletesTheProfileAndItsChildren(): void
    {
        $userId = $this->userId();
        $this->repository->create(DemoProfileSeeder::profileFor($userId));

        UserModel::query()->findOrFail($userId)->delete();

        $this->assertDatabaseCount('professional_profiles', 0);
        $this->assertDatabaseCount('profile_skills', 0);
        $this->assertDatabaseCount('profile_employments', 0);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function invalidRows(): iterable
    {
        yield 'unknown contract type' => ['professional_profiles', ['contract_types' => '["freelance"]']];
        yield 'contract types not an array' => ['professional_profiles', ['contract_types' => '"permanent"']];
        yield 'unknown working arrangement' => ['professional_profiles', ['working_arrangements' => '["moon"]']];
        yield 'salary minimum above maximum' => ['professional_profiles', ['salary_min_annual' => 90000, 'salary_max_annual' => 50000]];
        yield 'negative salary' => ['professional_profiles', ['salary_min_annual' => -1]];
        yield 'unknown skill category' => ['profile_skills', ['category' => 'wizardry']];
        yield 'years out of range' => ['profile_skills', ['years_of_experience' => 61]];
        yield 'end before start' => ['profile_employments', ['start_month' => '2022-05-01', 'end_month' => '2022-04-01']];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[Test]
    #[DataProvider('invalidRows')]
    public function checkConstraintsRejectInvalidRows(string $table, array $overrides): void
    {
        $profileId = DB::table('professional_profiles')->insertGetId(['user_id' => $this->userId(), 'headline' => 'Engineer']);

        $rows = [
            'professional_profiles' => ['user_id' => $this->userId(), 'headline' => 'Engineer'],
            'profile_skills' => ['professional_profile_id' => $profileId, 'name' => 'PHP', 'category' => 'tool', 'position' => 0],
            'profile_employments' => ['professional_profile_id' => $profileId, 'employer' => 'Example', 'job_title' => 'Dev', 'start_month' => '2020-01-01', 'position' => 0],
        ];

        $this->expectException(QueryException::class);

        DB::table($table)->insert(array_replace($rows[$table], $overrides));
    }

    #[Test]
    public function skillNamesAreUniquePerProfileRegardlessOfCase(): void
    {
        $profileId = DB::table('professional_profiles')->insertGetId(['user_id' => $this->userId(), 'headline' => 'Engineer']);
        DB::table('profile_skills')->insert(['professional_profile_id' => $profileId, 'name' => 'PHP', 'category' => 'tool', 'position' => 0]);

        $this->expectException(QueryException::class);

        DB::table('profile_skills')->insert(['professional_profile_id' => $profileId, 'name' => 'php', 'category' => 'tool', 'position' => 1]);
    }

    private function userId(): int
    {
        return (int) UserModel::factory()->create()->getKey();
    }
}
