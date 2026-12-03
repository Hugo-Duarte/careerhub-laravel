<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Jobs;

use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\ManualJobDto;
use App\Application\Jobs\Dtos\SalaryDto;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotEditableException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Jobs\Exceptions\UnsupportedJobSourceException;
use App\Application\Jobs\JobProviderRegistry;
use App\Application\Jobs\SavedJobAssembler;
use App\Application\Jobs\UseCases\CreateManualJobUseCase;
use App\Application\Jobs\UseCases\DeleteSavedJobUseCase;
use App\Application\Jobs\UseCases\GetSavedJobUseCase;
use App\Application\Jobs\UseCases\ListSavedJobsUseCase;
use App\Application\Jobs\UseCases\SaveProviderJobUseCase;
use App\Application\Jobs\UseCases\UpdateManualJobUseCase;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeJobProvider;
use Tests\Support\InMemorySavedJobRepository;

final class SavedJobUseCasesTest extends TestCase
{
    private const int USER_ID = 7;

    private const int OTHER_USER_ID = 8;

    private InMemorySavedJobRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-12-03 10:15:00');
        $this->repository = new InMemorySavedJobRepository;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function savingAProviderJobStoresASnapshotOfItsNormalisedFields(): void
    {
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob()]);

        $job = $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');

        self::assertSame(['1001'], $provider->lookups);
        self::assertSame(JobSource::Reed, $job->source);
        self::assertSame('1001', $job->providerJobId);
        self::assertSame('Backend Engineer', $job->title);
        self::assertSame('Example Systems Ltd', $job->employerName);
        self::assertSame('Join a small team.', $job->description);
        self::assertSame(ContractType::Permanent, $job->contractType);
        self::assertSame(WorkingHours::FullTime, $job->workingHours);
        self::assertSame('2026-12-01', $job->postedOn?->toDateString());
        self::assertSame('https://careers.example.test/apply/1001', $job->externalApplicationUrl);
        self::assertSame('2026-12-03 10:15:00', $job->capturedAt?->toDateTimeString());
        self::assertFalse($job->isEditable());
    }

    #[Test]
    public function savingAProviderJobPreservesSalaryValuesAndNullsWithoutInference(): void
    {
        $salary = new SalaryDto(minimum: 12.5, maximum: null, currency: null, period: SalaryPeriod::Hour, annualMinimum: null, annualMaximum: null);
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob(salary: $salary)]);

        $job = $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');

        self::assertNotNull($job->salary);
        self::assertSame(12.5, $job->salary->minimum);
        self::assertNull($job->salary->maximum);
        self::assertNull($job->salary->currency);
        self::assertSame(SalaryPeriod::Hour, $job->salary->period);
        self::assertNull($job->salary->annualMinimum);
        self::assertNull($job->salary->annualMaximum);
    }

    #[Test]
    public function aJobWithoutSalaryIsSavedWithoutOne(): void
    {
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob(salary: null)]);

        self::assertNull($this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001')->salary);
    }

    #[Test]
    public function anAlreadySavedJobIsRejectedBeforeTheProviderIsCalled(): void
    {
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob()]);
        $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');
        $provider->lookups = [];

        try {
            $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');
            self::fail('A repeat save must be rejected.');
        } catch (SavedJobAlreadyExistsException) {
            self::assertSame([], $provider->lookups);
        }
    }

    #[Test]
    public function anotherUserCanSaveTheSameProviderJob(): void
    {
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob()]);
        $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');

        $job = $this->saveProviderJob($provider)->execute(self::OTHER_USER_ID, JobSource::Reed, '1001');

        self::assertSame(self::OTHER_USER_ID, $job->userId);
        self::assertCount(2, $this->repository->jobs);
    }

    #[Test]
    public function aProviderJobThatNoLongerExistsIsNotFound(): void
    {
        $this->expectException(ProviderJobNotFoundException::class);

        try {
            $this->saveProviderJob(new FakeJobProvider)->execute(self::USER_ID, JobSource::Reed, '1001');
        } finally {
            self::assertSame([], $this->repository->jobs);
        }
    }

    #[Test]
    public function aProviderResponseForADifferentJobIsInvalid(): void
    {
        $provider = new FakeJobProvider(jobs: ['1001' => $this->providerJob(id: '2002')]);

        $this->expectException(InvalidJobProviderResponseException::class);

        $this->saveProviderJob($provider)->execute(self::USER_ID, JobSource::Reed, '1001');
    }

    #[Test]
    public function aSourceWithoutARegisteredProviderIsUnsupported(): void
    {
        $useCase = new SaveProviderJobUseCase($this->repository, new JobProviderRegistry([]), new SavedJobAssembler);

        $this->expectException(UnsupportedJobSourceException::class);

        $useCase->execute(self::USER_ID, JobSource::Reed, '1001');
    }

    #[Test]
    public function theManualSourceIsNotAProvider(): void
    {
        $this->expectException(UnsupportedJobSourceException::class);

        $this->saveProviderJob(new FakeJobProvider)->execute(self::USER_ID, JobSource::Manual, '1001');
    }

    #[Test]
    public function theRegistryListsItsProviderSources(): void
    {
        $provider = new FakeJobProvider;
        $registry = new JobProviderRegistry([$provider]);

        self::assertSame([JobSource::Reed], $registry->sources());
        self::assertSame($provider, $registry->for(JobSource::Reed));
    }

    #[Test]
    public function aSourceCannotBeRegisteredTwice(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobProviderRegistry([new FakeJobProvider, new FakeJobProvider]);
    }

    #[Test]
    public function theManualSourceCannotBeRegisteredAsAProvider(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobProviderRegistry([new FakeJobProvider(source: JobSource::Manual)]);
    }

    #[Test]
    public function aManualJobIsCreatedForTheUser(): void
    {
        $job = (new CreateManualJobUseCase($this->repository, new SavedJobAssembler))->execute(self::USER_ID, $this->manualJob());

        self::assertSame(1, $job->id);
        self::assertSame(self::USER_ID, $job->userId);
        self::assertSame(JobSource::Manual, $job->source);
        self::assertNull($job->providerJobId);
        self::assertNull($job->capturedAt);
        self::assertNotNull($job->salary);
        self::assertSame(40_000.0, $job->salary->minimum);
        self::assertSame('GBP', $job->salary->currency);
        self::assertNull($job->salary->annualMinimum);
        self::assertTrue($job->isEditable());
    }

    #[Test]
    public function aManualJobWithoutAmountsHasNoSalary(): void
    {
        $data = new ManualJobDto(title: 'Backend Engineer', salaryCurrency: 'GBP', salaryPeriod: SalaryPeriod::Year);

        self::assertNull((new CreateManualJobUseCase($this->repository, new SavedJobAssembler))->execute(self::USER_ID, $data)->salary);
    }

    #[Test]
    public function aManualJobIsReplacedOnUpdateAndKeepsItsSaveTime(): void
    {
        $created = (new CreateManualJobUseCase($this->repository, new SavedJobAssembler))->execute(self::USER_ID, $this->manualJob());
        CarbonImmutable::setTestNow('2026-12-04 09:00:00');

        $updated = $this->updateManualJob()->execute(self::USER_ID, (int) $created->id, new ManualJobDto(title: 'Senior Backend Engineer'));

        self::assertSame($created->id, $updated->id);
        self::assertSame('Senior Backend Engineer', $updated->title);
        self::assertNull($updated->salary);
        self::assertEquals($created->savedAt, $updated->savedAt);
    }

    #[Test]
    public function aProviderSnapshotCannotBeUpdated(): void
    {
        $saved = $this->saveProviderJob(new FakeJobProvider(jobs: ['1001' => $this->providerJob()]))->execute(self::USER_ID, JobSource::Reed, '1001');

        $this->expectException(SavedJobNotEditableException::class);

        $this->updateManualJob()->execute(self::USER_ID, (int) $saved->id, $this->manualJob());
    }

    #[Test]
    public function anotherUsersJobCannotBeReadUpdatedOrDeleted(): void
    {
        $created = (new CreateManualJobUseCase($this->repository, new SavedJobAssembler))->execute(self::USER_ID, $this->manualJob());
        $id = (int) $created->id;

        self::assertNull((new GetSavedJobUseCase($this->repository))->execute(self::OTHER_USER_ID, $id));

        try {
            $this->updateManualJob()->execute(self::OTHER_USER_ID, $id, $this->manualJob());
            self::fail('Another user must not update the job.');
        } catch (SavedJobNotFoundException) {
        }

        try {
            (new DeleteSavedJobUseCase($this->repository))->execute(self::OTHER_USER_ID, $id);
            self::fail('Another user must not delete the job.');
        } catch (SavedJobNotFoundException) {
        }

        self::assertSame($created, $this->repository->findForUser(self::USER_ID, $id));
    }

    #[Test]
    public function aJobIsDeleted(): void
    {
        $created = (new CreateManualJobUseCase($this->repository, new SavedJobAssembler))->execute(self::USER_ID, $this->manualJob());

        (new DeleteSavedJobUseCase($this->repository))->execute(self::USER_ID, (int) $created->id);

        self::assertSame([], $this->repository->jobs);
    }

    #[Test]
    public function listingReturnsOnlyTheUsersJobsNewestFirst(): void
    {
        $create = new CreateManualJobUseCase($this->repository, new SavedJobAssembler);
        $create->execute(self::USER_ID, new ManualJobDto(title: 'First'));
        $create->execute(self::OTHER_USER_ID, new ManualJobDto(title: 'Other'));
        $create->execute(self::USER_ID, new ManualJobDto(title: 'Second'));

        $page = (new ListSavedJobsUseCase($this->repository))->execute(self::USER_ID);

        self::assertSame(['Second', 'First'], array_map(static fn (SavedJob $job): string => $job->title, $page->jobs));
        self::assertSame(2, $page->total);
        self::assertSame(ListSavedJobsUseCase::RESULTS_PER_PAGE, $page->perPage);
    }

    #[Test]
    public function listingRejectsPagesOutOfRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ListSavedJobsUseCase($this->repository))->execute(self::USER_ID, 0);
    }

    private function saveProviderJob(FakeJobProvider $provider): SaveProviderJobUseCase
    {
        return new SaveProviderJobUseCase($this->repository, new JobProviderRegistry([$provider]), new SavedJobAssembler);
    }

    private function updateManualJob(): UpdateManualJobUseCase
    {
        return new UpdateManualJobUseCase($this->repository, new SavedJobAssembler);
    }

    private function manualJob(): ManualJobDto
    {
        return new ManualJobDto(
            title: 'Backend Engineer',
            employerName: 'Example Systems Ltd',
            location: 'Testford',
            salaryMinimum: 40_000.0,
            salaryMaximum: 50_000.0,
            salaryCurrency: 'GBP',
            salaryPeriod: SalaryPeriod::Year,
            listingUrl: 'https://example.test/jobs/1',
        );
    }

    private function providerJob(string $id = '1001', ?SalaryDto $salary = new SalaryDto(45_000.0, 55_000.5, 'GBP', SalaryPeriod::Year, 45_000.0, 55_000.5)): JobDetailDto
    {
        return new JobDetailDto(
            id: $id,
            title: 'Backend Engineer',
            employerName: 'Example Systems Ltd',
            location: 'Testford',
            salary: $salary,
            postedOn: CarbonImmutable::parse('2026-12-01'),
            expiresOn: CarbonImmutable::parse('2026-12-31'),
            description: 'Join a small team.',
            contractType: ContractType::Permanent,
            workingHours: WorkingHours::FullTime,
            listingUrl: 'https://www.reed.co.uk/jobs/backend-engineer/1001',
            externalApplicationUrl: 'https://careers.example.test/apply/1001',
            sourceName: 'Reed',
            source: JobSource::Reed,
        );
    }
}
