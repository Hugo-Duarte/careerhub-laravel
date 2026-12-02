<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure\Integrations\Reed;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Application\Jobs\Exceptions\JobProviderAuthenticationException;
use App\Application\Jobs\Exceptions\JobProviderException;
use App\Application\Jobs\Exceptions\JobProviderRateLimitedException;
use App\Application\Jobs\Exceptions\JobProviderUnavailableException;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Infrastructure\Integrations\Reed\JobProvider;
use App\Infrastructure\Integrations\Reed\Mappers\JobMapper;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Stringable;
use Tests\Support\ReedMockResponses;
use Tests\TestCase;

final class JobProviderTest extends TestCase
{
    private const string TEST_API_KEY = 'test-reed-api-key';

    private const string SEARCH_URL = 'https://www.reed.co.uk/api/1.0/search*';

    private const string DETAIL_URL = 'https://www.reed.co.uk/api/1.0/jobs/*';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.reed.key' => self::TEST_API_KEY, 'services.reed.base_url' => null]);
    }

    #[Test]
    public function theContractResolvesToTheReedAdapter(): void
    {
        self::assertInstanceOf(JobProvider::class, $this->app->make(JobProviderContract::class));
    }

    #[Test]
    public function itSendsEveryFilterWithBasicAuthenticationAndPaging(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([ReedMockResponses::searchItem()], 40))]);

        $result = $this->provider()->search(new JobSearchCriteriaDto(
            keywords: 'php developer',
            location: 'Testford',
            distanceMiles: 15,
            salaryMinimum: 30000.5,
            salaryMaximum: 60000.0,
            contractTypes: [ContractType::Permanent, ContractType::Temporary],
            workingHours: [WorkingHours::PartTime],
        ), 50, 25);

        self::assertSame(40, $result->total);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), 'https://www.reed.co.uk/api/1.0/search?')
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::TEST_API_KEY.':'))
                && $request->hasHeader('Accept', 'application/json')
                && $query === [
                    'keywords' => 'php developer',
                    'locationName' => 'Testford',
                    'distanceFromLocation' => '15',
                    'minimumSalary' => '30000.5',
                    'maximumSalary' => '60000',
                    'permanent' => 'true',
                    'temp' => 'true',
                    'partTime' => 'true',
                    'resultsToTake' => '25',
                    'resultsToSkip' => '50',
                ];
        });
    }

    #[Test]
    public function itOmitsFiltersThatWereNotRequested(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([]))]);

        $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25);

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query === ['keywords' => 'php', 'resultsToTake' => '25', 'resultsToSkip' => '0'];
        });
    }

    #[Test]
    public function itFindsAJob(): void
    {
        Http::fake(['https://www.reed.co.uk/api/1.0/jobs/1001' => Http::response(ReedMockResponses::detail())]);

        $job = $this->provider()->find('1001');

        self::assertSame('Backend Engineer', $job?->title);
    }

    #[Test]
    #[DataProvider('identifiersReedCannotHave')]
    public function aNonNumericIdentifierIsNotFoundWithoutARequest(string $jobId): void
    {
        Http::fake();

        self::assertNull($this->provider()->find($jobId));
        Http::assertNothingSent();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function identifiersReedCannotHave(): iterable
    {
        yield 'letters' => ['abc'];
        yield 'zero' => ['0'];
        yield 'leading zero' => ['01001'];
        yield 'hyphenated' => ['10-01'];
        yield 'too long' => [str_repeat('9', 19)];
    }

    #[Test]
    public function aMissingJobIsNotFound(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(['message' => 'Not found.'], 404)]);

        self::assertNull($this->provider()->find('1001'));
    }

    #[Test]
    public function anUnknownJobRejectedAsAnInvalidRequestIsNotFound(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(['message' => 'The request is invalid.'], 400)]);

        self::assertNull($this->provider()->find('1001'));
    }

    #[Test]
    public function anInvalidSearchRequestIsAnInvalidResponse(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(['message' => 'The request is invalid.'], 400)]);

        $this->assertThrows(
            fn () => $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25),
            InvalidJobProviderResponseException::class,
        );
    }

    /**
     * @param  array<string, mixed>|string  $body
     */
    #[Test]
    #[DataProvider('unrecognisedBadRequests')]
    public function anUnrecognisedBadRequestForAJobIsAnInvalidResponse(array|string $body): void
    {
        Http::fake([self::DETAIL_URL => Http::response($body, 400)]);

        $this->assertThrows(fn () => $this->provider()->find('1001'), InvalidJobProviderResponseException::class);
    }

    /**
     * @return iterable<string, array{array<string, mixed>|string}>
     */
    public static function unrecognisedBadRequests(): iterable
    {
        yield 'other message' => [['message' => 'The API key is missing.']];
        yield 'no message' => [['errors' => ['jobId' => 'Invalid.']]];
        yield 'empty body' => [''];
        yield 'not json' => ['<html>Bad Request</html>'];
    }

    #[Test]
    public function theDocumentedBlankJobIsNotFound(): void
    {
        Http::fake([self::DETAIL_URL => Http::response(['jobId' => 0, 'jobTitle' => '', 'jobDescription' => ''])]);

        self::assertNull($this->provider()->find('1001'));
    }

    /**
     * @param  class-string<JobProviderException>  $expected
     */
    #[Test]
    #[DataProvider('failedResponses')]
    public function providerFailuresBecomeApplicationExceptions(int $status, string $expected): void
    {
        Http::fake([
            self::SEARCH_URL => Http::response(['message' => 'provider failure'], $status),
            self::DETAIL_URL => Http::response(['message' => 'provider failure'], $status),
        ]);

        $this->assertThrows(fn () => $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25), $expected);
        $this->assertThrows(fn () => $this->provider()->find('1001'), $expected);
    }

    /**
     * @return iterable<string, array{int, class-string<JobProviderException>}>
     */
    public static function failedResponses(): iterable
    {
        yield 'unauthorised' => [401, JobProviderAuthenticationException::class];
        yield 'forbidden' => [403, JobProviderAuthenticationException::class];
        yield 'rate limited' => [429, JobProviderRateLimitedException::class];
        yield 'server error' => [500, JobProviderUnavailableException::class];
        yield 'bad gateway' => [503, JobProviderUnavailableException::class];
        yield 'redirect' => [302, InvalidJobProviderResponseException::class];
        yield 'conflict' => [409, InvalidJobProviderResponseException::class];
    }

    #[Test]
    public function aRateLimitIsNeverRetriedAndKeepsTheProviderRetryAfter(): void
    {
        Http::fake([self::SEARCH_URL => Http::response([], 429, ['Retry-After' => '120'])]);

        try {
            $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25);
            self::fail('Expected the rate limit to be reported.');
        } catch (JobProviderRateLimitedException $exception) {
            self::assertSame(120, $exception->retryAfterSeconds);
        }

        Http::assertSentCount(1);
    }

    #[Test]
    public function anUnusableRetryAfterIsIgnored(): void
    {
        Http::fake([self::SEARCH_URL => Http::response([], 429, ['Retry-After' => 'Wed, 21 Oct 2026 07:28:00 GMT'])]);

        try {
            $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25);
            self::fail('Expected the rate limit to be reported.');
        } catch (JobProviderRateLimitedException $exception) {
            self::assertNull($exception->retryAfterSeconds);
        }
    }

    #[Test]
    public function redirectsAreNotFollowed(): void
    {
        Http::fake([
            self::DETAIL_URL => Http::response('', 301, ['Location' => 'https://elsewhere.example.test/jobs/1001']),
            'https://elsewhere.example.test/*' => Http::response(ReedMockResponses::detail()),
        ]);

        $this->assertThrows(fn () => $this->provider()->find('1001'), InvalidJobProviderResponseException::class);
        Http::assertSentCount(1);
    }

    #[Test]
    public function aConnectionFailureMeansTheProviderIsUnavailable(): void
    {
        Http::fake([self::SEARCH_URL => Http::failedConnection()]);

        $this->assertThrows(
            fn () => $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25),
            JobProviderUnavailableException::class,
        );
        Http::assertSentCount(1);
    }

    #[Test]
    public function invalidJsonIsAnInvalidResponse(): void
    {
        Http::fake([self::SEARCH_URL => Http::response('<html>Maintenance page</html>', 200)]);

        $this->assertThrows(
            fn () => $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25),
            InvalidJobProviderResponseException::class,
        );
    }

    #[Test]
    public function aMissingKeyFailsWithoutARequest(): void
    {
        Http::fake();

        $this->assertThrows(
            fn () => $this->provider(apiKey: null)->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25),
            JobProviderAuthenticationException::class,
        );
        Http::assertNothingSent();
    }

    #[Test]
    public function aLoopbackStubIsHonouredOnlyWhenAllowed(): void
    {
        Http::fake(['http://127.0.0.1:8099/api/1.0/search*' => Http::response(ReedMockResponses::search([]))]);

        $this->provider(baseUrl: 'http://127.0.0.1:8099/api/1.0/', allowsLocalBaseUrl: true)
            ->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25);

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'http://127.0.0.1:8099/api/1.0/search?'));
    }

    #[Test]
    #[DataProvider('untrustedBaseUrls')]
    public function anUntrustedBaseUrlIsRefusedWithoutARequest(string $baseUrl, bool $allowsLocalBaseUrl): void
    {
        Http::fake();

        $this->assertThrows(
            fn () => $this->provider(baseUrl: $baseUrl, allowsLocalBaseUrl: $allowsLocalBaseUrl)
                ->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25),
            JobProviderUnavailableException::class,
        );
        Http::assertNothingSent();
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function untrustedBaseUrls(): iterable
    {
        yield 'loopback outside testing' => ['http://127.0.0.1:8099/api/1.0', false];
        yield 'other host' => ['https://reed.example.test/api/1.0', true];
        yield 'plain http reed' => ['http://www.reed.co.uk/api/1.0', true];
        yield 'look-alike host' => ['https://www.reed.co.uk.example.test/api/1.0', true];
        yield 'credentials in url' => ['http://user:pass@127.0.0.1:8099/api/1.0', true];
    }

    #[Test]
    public function theKeyNeverAppearsInTheRequestUrl(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([]))]);

        $this->provider()->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25);

        Http::assertSent(fn (Request $request): bool => ! str_contains($request->url(), self::TEST_API_KEY));
    }

    #[Test]
    public function failuresAreLoggedWithoutTheKeyOrProviderPayload(): void
    {
        Http::fake([
            self::SEARCH_URL => Http::response(['message' => 'provider error detail'], 401),
            self::DETAIL_URL => Http::response(['jobId' => 'provider error detail']),
        ]);
        $logger = new class extends AbstractLogger
        {
            /** @var list<string> */
            public array $entries = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->entries[] = $level.' '.$message.' '.json_encode($context, JSON_THROW_ON_ERROR);
            }
        };

        $this->assertThrows(fn () => $this->provider(logger: $logger)->search(new JobSearchCriteriaDto(keywords: 'php'), 0, 25));
        $this->assertThrows(fn () => $this->provider(logger: $logger)->find('1001'));

        self::assertCount(2, $logger->entries);
        foreach ($logger->entries as $entry) {
            self::assertStringNotContainsString(self::TEST_API_KEY, $entry);
            self::assertStringNotContainsString(base64_encode(self::TEST_API_KEY.':'), $entry);
            self::assertStringNotContainsString('provider error detail', $entry);
        }
    }

    private function provider(
        ?string $apiKey = self::TEST_API_KEY,
        ?string $baseUrl = null,
        bool $allowsLocalBaseUrl = false,
        LoggerInterface $logger = new NullLogger,
    ): JobProvider {
        return new JobProvider(
            http: $this->app->make(HttpFactory::class),
            mapper: new JobMapper,
            logger: $logger,
            apiKey: $apiKey,
            configuredBaseUrl: $baseUrl,
            allowsLocalBaseUrl: $allowsLocalBaseUrl,
        );
    }
}
