<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Jobs;

use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Dtos\JobSearchResultDto;
use App\Application\Jobs\Dtos\JobSummaryDto;
use App\Application\Jobs\UseCases\GetJobUseCase;
use App\Application\Jobs\UseCases\SearchJobsUseCase;
use App\Domain\Jobs\JobSource;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeJobProvider;

final class JobUseCasesTest extends TestCase
{
    #[Test]
    public function searchTranslatesThePageIntoAnOffsetOfTwentyFiveResults(): void
    {
        $provider = new FakeJobProvider(new JobSearchResultDto([$this->summary()], 312));
        $criteria = new JobSearchCriteriaDto(keywords: 'engineer');

        $page = (new SearchJobsUseCase($provider))->execute($criteria, 3);

        self::assertSame([['criteria' => $criteria, 'offset' => 50, 'limit' => 25]], $provider->searches);
        self::assertSame(3, $page->page);
        self::assertSame(25, $page->perPage);
        self::assertSame(312, $page->total);
        self::assertSame(13, $page->totalPages);
        self::assertCount(1, $page->jobs);
    }

    #[Test]
    public function totalPagesNeverExceedTheMaximumPage(): void
    {
        $provider = new FakeJobProvider(new JobSearchResultDto([], 100_000));

        $page = (new SearchJobsUseCase($provider))->execute(new JobSearchCriteriaDto(keywords: 'engineer'));

        self::assertSame(100_000, $page->total);
        self::assertSame(SearchJobsUseCase::MAXIMUM_PAGE, $page->totalPages);
    }

    #[Test]
    public function anEmptyResultHasNoPages(): void
    {
        $page = (new SearchJobsUseCase(new FakeJobProvider))->execute(new JobSearchCriteriaDto(keywords: 'engineer'));

        self::assertSame([], $page->jobs);
        self::assertSame(0, $page->totalPages);
    }

    #[Test]
    #[DataProvider('outOfRangePages')]
    public function searchRejectsPagesOutsideTheSupportedRange(int $pageNumber): void
    {
        $provider = new FakeJobProvider;

        try {
            (new SearchJobsUseCase($provider))->execute(new JobSearchCriteriaDto(keywords: 'engineer'), $pageNumber);
            self::fail('Expected an out-of-range page to be rejected.');
        } catch (InvalidArgumentException) {
            self::assertSame([], $provider->searches);
        }
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function outOfRangePages(): iterable
    {
        yield 'zero' => [0];
        yield 'beyond the maximum' => [SearchJobsUseCase::MAXIMUM_PAGE + 1];
    }

    #[Test]
    public function getJobReturnsTheProviderJobOrNull(): void
    {
        $job = $this->detail();
        $provider = new FakeJobProvider(jobs: ['1001' => $job]);
        $useCase = new GetJobUseCase($provider);

        self::assertSame($job, $useCase->execute('1001'));
        self::assertNull($useCase->execute('2002'));
        self::assertSame(['1001', '2002'], $provider->lookups);
    }

    private function summary(): JobSummaryDto
    {
        return new JobSummaryDto('1001', 'Software Engineer', null, null, null, null, null, null, null, JobSource::Reed);
    }

    private function detail(): JobDetailDto
    {
        return new JobDetailDto('1001', 'Software Engineer', null, null, null, null, null, '', null, null, null, null, 'Test Source', JobSource::Reed);
    }
}
