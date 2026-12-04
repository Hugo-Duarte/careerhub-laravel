<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Jobs;

use App\Domain\Jobs\InvalidSavedJobException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\Salary;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Jobs\SavedJob;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SavedJobTest extends TestCase
{
    #[Test]
    public function aManualJobTrimsTextAndTreatsBlankOptionalTextAsNull(): void
    {
        $job = $this->job(title: '  Backend Engineer ', employerName: '   ', description: '');

        self::assertSame('Backend Engineer', $job->title);
        self::assertNull($job->employerName);
        self::assertNull($job->description);
        self::assertTrue($job->isEditable());
    }

    #[Test]
    public function aProviderSnapshotKeepsItsProviderIdAndCaptureTimeAndIsReadOnly(): void
    {
        $capturedAt = CarbonImmutable::parse('2026-12-03 10:00:00');

        $job = $this->job(source: JobSource::Reed, providerJobId: '1001', capturedAt: $capturedAt, externalApplicationUrl: 'https://careers.example.test/apply');

        self::assertSame('1001', $job->providerJobId);
        self::assertSame($capturedAt, $job->capturedAt);
        self::assertFalse($job->isEditable());
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    #[Test]
    #[DataProvider('invalidJobs')]
    public function invalidJobsAreRejected(array $arguments): void
    {
        $this->expectException(InvalidSavedJobException::class);

        $this->job(...$arguments);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidJobs(): iterable
    {
        $capturedAt = CarbonImmutable::parse('2026-12-03 10:00:00');

        yield 'blank title' => [['title' => '   ']];
        yield 'title too long' => [['title' => str_repeat('a', 256)]];
        yield 'description too long' => [['description' => str_repeat('a', 50_001)]];
        yield 'http listing URL' => [['listingUrl' => 'http://example.test/job']];
        yield 'relative listing URL' => [['listingUrl' => '/jobs/1']];
        yield 'URL with credentials' => [['listingUrl' => 'https://user:secret@example.test/job']];
        yield 'manual job with provider id' => [['providerJobId' => '1001']];
        yield 'manual job with capture time' => [['capturedAt' => $capturedAt]];
        yield 'manual job with application URL' => [['externalApplicationUrl' => 'https://example.test/apply']];
        yield 'provider job without id' => [['source' => JobSource::Reed, 'capturedAt' => $capturedAt]];
        yield 'provider job with malformed id' => [['source' => JobSource::Reed, 'providerJobId' => '10 01', 'capturedAt' => $capturedAt]];
        yield 'provider job without capture time' => [['source' => JobSource::Reed, 'providerJobId' => '1001']];
    }

    #[Test]
    public function aSalaryKeepsItsValuesAndNullsAsGiven(): void
    {
        $salary = new Salary(12.5, null, null, SalaryPeriod::Hour, null, 26000.0);

        self::assertSame(12.5, $salary->minimum);
        self::assertNull($salary->maximum);
        self::assertNull($salary->currency);
        self::assertSame(SalaryPeriod::Hour, $salary->period);
        self::assertNull($salary->annualMinimum);
        self::assertSame(26000.0, $salary->annualMaximum);
    }

    /**
     * @param  array{?float, ?float, ?string, ?float, ?float}  $values
     */
    #[Test]
    #[DataProvider('invalidSalaries')]
    public function invalidSalariesAreRejected(array $values): void
    {
        $this->expectException(InvalidSavedJobException::class);

        new Salary($values[0], $values[1], $values[2], null, $values[3], $values[4]);
    }

    /**
     * @return iterable<string, array{array{?float, ?float, ?string, ?float, ?float}}>
     */
    public static function invalidSalaries(): iterable
    {
        yield 'no amounts' => [[null, null, 'GBP', null, null]];
        yield 'negative amount' => [[-1.0, null, null, null, null]];
        yield 'amount too large' => [[null, 10_000_000.01, null, null, null]];
        yield 'not finite' => [[INF, null, null, null, null]];
        yield 'minimum above maximum' => [[50_000.0, 40_000.0, null, null, null]];
        yield 'annual minimum above annual maximum' => [[null, null, null, 50_000.0, 40_000.0]];
        yield 'lower-case currency' => [[1.0, null, 'gbp', null, null]];
        yield 'currency name' => [[1.0, null, 'Pounds', null, null]];
    }

    private function job(
        string $title = 'Backend Engineer',
        JobSource $source = JobSource::Manual,
        ?string $providerJobId = null,
        ?string $employerName = 'Example Systems Ltd',
        ?string $description = 'Build APIs.',
        ?string $listingUrl = 'https://example.test/jobs/1',
        ?string $externalApplicationUrl = null,
        ?CarbonImmutable $capturedAt = null,
    ): SavedJob {
        return new SavedJob(
            id: null,
            userId: 1,
            source: $source,
            providerJobId: $providerJobId,
            title: $title,
            employerName: $employerName,
            location: 'Testford',
            salary: null,
            postedOn: null,
            expiresOn: null,
            description: $description,
            contractType: null,
            workingHours: null,
            listingUrl: $listingUrl,
            externalApplicationUrl: $externalApplicationUrl,
            capturedAt: $capturedAt,
        );
    }
}
