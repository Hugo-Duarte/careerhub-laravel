<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Suitability;

use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Profiles\Exceptions\ProfessionalProfileRequiredException;
use App\Application\Suitability\UseCases\AssessSavedJobSuitabilityUseCase;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use App\Domain\Profiles\JobPreferences;
use App\Domain\Profiles\ProfessionalProfile;
use App\Domain\Shared\ContractType;
use App\Domain\Suitability\SuitabilityAssessment;
use App\Domain\Suitability\SuitabilityOutcome;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryProfessionalProfileRepository;
use Tests\Support\InMemorySavedJobRepository;

final class AssessSavedJobSuitabilityUseCaseTest extends TestCase
{
    private const int USER_ID = 7;

    private const int OTHER_USER_ID = 8;

    private InMemorySavedJobRepository $savedJobs;

    private InMemoryProfessionalProfileRepository $profiles;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-04 10:00:00');
        $this->savedJobs = new InMemorySavedJobRepository;
        $this->profiles = new InMemoryProfessionalProfileRepository;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function itAssessesTheUsersSavedJobAgainstTheirCurrentPreferences(): void
    {
        $id = $this->saveJob(ContractType::Permanent);
        $this->givenPreferredContractTypes(self::USER_ID, [ContractType::Permanent]);

        self::assertSame(SuitabilityOutcome::Pass, $this->assess(self::USER_ID, $id)->outcome);

        $this->givenPreferredContractTypes(self::USER_ID, [ContractType::Contract]);

        self::assertSame(SuitabilityOutcome::Fail, $this->assess(self::USER_ID, $id)->outcome);
    }

    #[Test]
    public function anotherUsersJobIsNotFoundBeforeTheProfileIsConsidered(): void
    {
        $id = $this->saveJob(ContractType::Permanent);

        $this->expectException(SavedJobNotFoundException::class);

        $this->assess(self::OTHER_USER_ID, $id);
    }

    #[Test]
    public function aMissingJobIsNotFound(): void
    {
        $this->givenPreferredContractTypes(self::USER_ID, [ContractType::Permanent]);

        $this->expectException(SavedJobNotFoundException::class);

        $this->assess(self::USER_ID, 999);
    }

    #[Test]
    public function aUserWithoutAProfileMustCreateOne(): void
    {
        $id = $this->saveJob(ContractType::Permanent);

        $this->expectException(ProfessionalProfileRequiredException::class);

        $this->assess(self::USER_ID, $id);
    }

    private function assess(int $userId, int $savedJobId): SuitabilityAssessment
    {
        return (new AssessSavedJobSuitabilityUseCase($this->savedJobs, $this->profiles))->execute($userId, $savedJobId);
    }

    private function saveJob(ContractType $contractType): int
    {
        return (int) $this->savedJobs->add(new SavedJob(
            id: null, userId: self::USER_ID, source: JobSource::Manual, providerJobId: null, title: 'Backend Engineer',
            employerName: null, location: null, salary: null, postedOn: null, expiresOn: null, description: null,
            contractType: $contractType, workingHours: null, listingUrl: null, externalApplicationUrl: null, capturedAt: null,
        ))->id;
    }

    /**
     * @param  list<ContractType>  $contractTypes
     */
    private function givenPreferredContractTypes(int $userId, array $contractTypes): void
    {
        $this->profiles->profiles[$userId] = new ProfessionalProfile(
            $userId, 'Engineer', null, null, [], [], new JobPreferences(contractTypes: $contractTypes),
        );
    }
}
