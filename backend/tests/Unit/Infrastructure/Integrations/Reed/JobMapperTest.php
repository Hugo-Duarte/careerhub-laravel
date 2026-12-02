<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Integrations\Reed;

use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Infrastructure\Integrations\Reed\Mappers\JobMapper;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Support\ReedMockResponses;

final class JobMapperTest extends TestCase
{
    private JobMapper $mapper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mapper = new JobMapper;
    }

    #[Test]
    public function itMapsASearchResponse(): void
    {
        $result = $this->mapper->toSearchResult(ReedMockResponses::search([ReedMockResponses::searchItem()], 312));

        self::assertSame(312, $result->total);
        self::assertCount(1, $result->jobs);
        $job = $result->jobs[0];
        self::assertSame('1001', $job->id);
        self::assertSame('Backend Engineer', $job->title);
        self::assertSame('Example Systems Ltd', $job->employerName);
        self::assertSame('Testford', $job->location);
        self::assertSame(45000.0, $job->salary?->minimum);
        self::assertSame(55000.5, $job->salary->maximum);
        self::assertSame('GBP', $job->salary->currency);
        self::assertNull($job->salary->period);
        self::assertInstanceOf(CarbonImmutable::class, $job->postedOn);
        self::assertSame('2026-12-01 00:00:00', $job->postedOn->format('Y-m-d H:i:s'));
        self::assertSame('2026-12-31', $job->expiresOn?->format('Y-m-d'));
        self::assertSame('Build reliable APIs & services...', $job->summary);
        self::assertSame('https://www.reed.co.uk/jobs/backend-engineer/1001', $job->listingUrl);
    }

    #[Test]
    public function aSearchResultKeepsOnlyAnHttpsListingUrl(): void
    {
        $item = ReedMockResponses::searchItem(['jobUrl' => 'http://www.reed.co.uk/jobs/1001']);

        self::assertNull($this->mapper->toSearchResult(ReedMockResponses::search([$item]))->jobs[0]->listingUrl);
    }

    #[Test]
    public function anEmptySearchIsValid(): void
    {
        $result = $this->mapper->toSearchResult(ReedMockResponses::search([]));

        self::assertSame([], $result->jobs);
        self::assertSame(0, $result->total);
    }

    #[Test]
    public function itMapsAJobDetail(): void
    {
        $job = $this->mapper->toDetail(ReedMockResponses::detail());

        self::assertNotNull($job);
        self::assertSame('1001', $job->id);
        self::assertSame(SalaryPeriod::Year, $job->salary?->period);
        self::assertSame(45000.0, $job->salary->annualMinimum);
        self::assertSame(55000.5, $job->salary->annualMaximum);
        self::assertSame(ContractType::Permanent, $job->contractType);
        self::assertSame(WorkingHours::FullTime, $job->workingHours);
        self::assertSame('https://www.reed.co.uk/jobs/backend-engineer/1001', $job->listingUrl);
        self::assertSame('https://careers.example.test/apply/1001', $job->externalApplicationUrl);
        self::assertSame('Reed', $job->sourceName);
        self::assertSame("Join a small team.\n\n• PHP & Laravel\n• PostgreSQL", $job->description);
    }

    #[Test]
    public function missingOptionalFieldsBecomeNullWithoutInventingValues(): void
    {
        $job = $this->mapper->toDetail(['jobId' => 1001, 'jobTitle' => 'Software Engineer']);

        self::assertNotNull($job);
        self::assertNull($job->employerName);
        self::assertNull($job->location);
        self::assertNull($job->salary);
        self::assertNull($job->postedOn);
        self::assertNull($job->expiresOn);
        self::assertSame('', $job->description);
        self::assertNull($job->contractType);
        self::assertNull($job->workingHours);
        self::assertNull($job->listingUrl);
        self::assertNull($job->externalApplicationUrl);
    }

    #[Test]
    public function aSalaryWithoutCurrencyOrKnownPeriodKeepsThoseUnknown(): void
    {
        $job = $this->mapper->toDetail(ReedMockResponses::detail([
            'minimumSalary' => 18.75,
            'maximumSalary' => null,
            'yearlyMinimumSalary' => null,
            'yearlyMaximumSalary' => null,
            'currency' => null,
            'salaryType' => 'per fortnight',
        ]));

        self::assertNotNull($job?->salary);
        self::assertSame(18.75, $job->salary->minimum);
        self::assertNull($job->salary->maximum);
        self::assertNull($job->salary->currency);
        self::assertNull($job->salary->period);
        self::assertNull($job->salary->annualMinimum);
    }

    #[Test]
    #[DataProvider('salaryPeriods')]
    public function itRecognisesSalaryPeriods(string $reedValue, SalaryPeriod $expected): void
    {
        self::assertSame($expected, $this->mapper->toDetail(ReedMockResponses::detail(['salaryType' => $reedValue]))?->salary?->period);
    }

    /**
     * @return iterable<string, array{string, SalaryPeriod}>
     */
    public static function salaryPeriods(): iterable
    {
        yield 'hour' => ['per hour', SalaryPeriod::Hour];
        yield 'day' => ['Per Day', SalaryPeriod::Day];
        yield 'week' => ['per week', SalaryPeriod::Week];
        yield 'month' => ['per month', SalaryPeriod::Month];
        yield 'annum' => ['per annum', SalaryPeriod::Year];
    }

    #[Test]
    public function aHiddenSalaryIsNull(): void
    {
        $item = ReedMockResponses::searchItem();
        unset($item['minimumSalary'], $item['maximumSalary'], $item['currency']);

        self::assertNull($this->mapper->toSearchResult(ReedMockResponses::search([$item]))->jobs[0]->salary);
    }

    #[Test]
    public function malformedOptionalValuesBecomeNull(): void
    {
        $job = $this->mapper->toDetail(ReedMockResponses::detail([
            'minimumSalary' => '45000',
            'maximumSalary' => -1,
            'yearlyMinimumSalary' => null,
            'yearlyMaximumSalary' => null,
            'datePosted' => '2026-12-01',
            'expirationDate' => '31/02/2026',
            'contractType' => 'freelance',
            'fullTime' => true,
            'partTime' => true,
            'currency' => 'pounds',
        ]));

        self::assertNotNull($job);
        self::assertNull($job->salary);
        self::assertNull($job->postedOn);
        self::assertNull($job->expiresOn);
        self::assertNull($job->contractType);
        self::assertNull($job->workingHours);
    }

    #[Test]
    public function untrustedHtmlBecomesInertPlainText(): void
    {
        $job = $this->mapper->toDetail(ReedMockResponses::detail([
            'jobTitle' => '<b>Software</b> Engineer',
            'jobDescription' => '<script>alert("x")</script><style>p{}</style><p>Safe&nbsp;text<img src=x onerror="alert(1)"></p>&lt;script&gt;',
        ]));

        self::assertSame('Software Engineer', $job?->title);
        self::assertSame("Safe text\n<script>", $job->description);
    }

    #[Test]
    public function anApplicationUrlThatRepeatsTheListingIsNotAnExternalApplication(): void
    {
        $url = 'https://www.reed.co.uk/jobs/backend-engineer/1001';

        $job = $this->mapper->toDetail(ReedMockResponses::detail(['jobUrl' => $url, 'externalUrl' => $url]));

        self::assertSame($url, $job?->listingUrl);
        self::assertNull($job->externalApplicationUrl);
    }

    #[Test]
    #[DataProvider('untrustedUrls')]
    public function onlyHttpsUrlsAreKept(mixed $url): void
    {
        $job = $this->mapper->toDetail(ReedMockResponses::detail(['jobUrl' => $url, 'externalUrl' => $url]));

        self::assertNull($job?->listingUrl);
        self::assertNull($job?->externalApplicationUrl);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function untrustedUrls(): iterable
    {
        yield 'http' => ['http://www.reed.co.uk/jobs/1001'];
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'data' => ['data:text/html,<script>alert(1)</script>'];
        yield 'credentials' => ['https://user:secret@example.test/'];
        yield 'relative' => ['/jobs/1001'];
        yield 'not a string' => [42];
    }

    #[Test]
    #[DataProvider('blankJobs')]
    public function aBlankJobMeansTheJobIsUnavailable(mixed $id, mixed $title): void
    {
        self::assertNull($this->mapper->toDetail(['jobId' => $id, 'jobTitle' => $title, 'jobDescription' => '']));
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function blankJobs(): iterable
    {
        yield 'zero id, empty title' => [0, ''];
        yield 'null id, empty title' => [null, ''];
        yield 'zero id, null title' => [0, null];
        yield 'zero id, blank title' => [0, '  '];
    }

    #[Test]
    #[DataProvider('malformedDetails')]
    public function aMalformedDetailIsRejected(mixed $payload): void
    {
        $this->expectException(InvalidJobProviderResponseException::class);

        $this->mapper->toDetail($payload);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function malformedDetails(): iterable
    {
        yield 'not an object' => ['unexpected'];
        yield 'title without an id' => [['jobId' => 0, 'jobTitle' => 'Software Engineer']];
        yield 'id without a title' => [['jobId' => 1001, 'jobTitle' => '']];
        yield 'string id' => [['jobId' => '1001', 'jobTitle' => 'Software Engineer']];
        yield 'negative id' => [['jobId' => -5, 'jobTitle' => 'Software Engineer']];
        yield 'empty object' => [[]];
        yield 'error message' => [['message' => 'An error has occurred.']];
        yield 'empty title without an id key' => [['jobTitle' => '']];
        yield 'zero id without a title key' => [['jobId' => 0]];
        yield 'empty string id' => [['jobId' => '', 'jobTitle' => '']];
        yield 'zero string id' => [['jobId' => '0', 'jobTitle' => '']];
    }

    #[Test]
    #[DataProvider('malformedSearches')]
    public function aMalformedSearchIsRejected(mixed $payload): void
    {
        $this->expectException(InvalidJobProviderResponseException::class);

        $this->mapper->toSearchResult($payload);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function malformedSearches(): iterable
    {
        yield 'not an object' => [null];
        yield 'missing results' => [['totalResults' => 1]];
        yield 'results not a list' => [['results' => ['a' => []], 'totalResults' => 1]];
        yield 'missing total' => [['results' => []]];
        yield 'negative total' => [['results' => [], 'totalResults' => -1]];
        yield 'item not an object' => [['results' => ['job'], 'totalResults' => 1]];
        yield 'item without an id' => [['results' => [['jobTitle' => 'Software Engineer']], 'totalResults' => 1]];
        yield 'item without a title' => [['results' => [['jobId' => 1001]], 'totalResults' => 1]];
    }
}
