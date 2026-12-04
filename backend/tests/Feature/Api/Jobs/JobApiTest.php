<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Jobs;

use App\Http\RateLimiting\JobSearchRateLimit;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InteractsWithSpa;
use Tests\Support\ReedMockResponses;
use Tests\TestCase;

final class JobApiTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    private const string TEST_API_KEY = 'test-reed-api-key';

    private const string SEARCH_URL = 'https://www.reed.co.uk/api/1.0/search*';

    private const string DETAIL_URL = 'https://www.reed.co.uk/api/1.0/jobs/*';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.reed.key' => self::TEST_API_KEY, 'services.reed.base_url' => null]);
    }

    #[Test]
    public function guestsCannotSearchOrViewJobs(): void
    {
        Http::fake();

        $this->fromSpa()->getJson('/api/jobs?keywords=php')->assertUnauthorized();
        $this->fromSpa()->getJson('/api/jobs/1001')->assertUnauthorized();

        Http::assertNothingSent();
    }

    #[Test]
    public function aUserSearchesJobs(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([ReedMockResponses::searchItem()], 312))]);

        $this->signIn()->getJson('/api/jobs?keywords=php&location=Testford&distance_miles=15&salary_min=30000.50&contract_types[]=permanent&working_hours[]=full_time&page=2')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertExactJson([
                'data' => [[
                    'id' => '1001',
                    'title' => 'Backend Engineer',
                    'employer_name' => 'Example Systems Ltd',
                    'location' => 'Testford',
                    'salary' => [
                        'minimum' => 45000,
                        'maximum' => 55000.5,
                        'currency' => 'GBP',
                        'period' => null,
                        'annual_minimum' => null,
                        'annual_maximum' => null,
                    ],
                    'posted_on' => '2026-12-01',
                    'expires_on' => '2026-12-31',
                    'summary' => 'Build reliable APIs & services...',
                    'listing_url' => 'https://www.reed.co.uk/jobs/backend-engineer/1001',
                    'source' => 'reed',
                ]],
                'meta' => ['page' => 2, 'per_page' => 25, 'total' => 312, 'total_pages' => 13],
            ]);

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query['resultsToSkip'] === '25' && $query['minimumSalary'] === '30000.5';
        });
    }

    #[Test]
    public function anEmptySearchReturnsNoJobs(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([]))]);

        $this->signIn()->getJson('/api/jobs?location=Testford')
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => ['page' => 1, 'per_page' => 25, 'total' => 0, 'total_pages' => 0]]);
    }

    #[Test]
    public function paginationMetadataRespectsTheMaximumPage(): void
    {
        Http::fake([self::SEARCH_URL => Http::response(ReedMockResponses::search([ReedMockResponses::searchItem()], 50_000))]);

        $this->signIn()->getJson('/api/jobs?keywords=php&page=100')
            ->assertOk()
            ->assertJsonPath('meta.total', 50_000)
            ->assertJsonPath('meta.total_pages', 100);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[Test]
    #[DataProvider('invalidSearches')]
    public function invalidSearchesAreRejectedWithoutCallingTheProvider(array $query, string $field): void
    {
        Http::fake();

        $this->signIn()->getJson('/api/jobs?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        Http::assertNothingSent();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidSearches(): iterable
    {
        yield 'no keywords or location' => [[], 'keywords'];
        yield 'blank keywords and location' => [['keywords' => '  ', 'location' => ''], 'keywords'];
        yield 'keywords too long' => [['keywords' => str_repeat('a', 201)], 'keywords'];
        yield 'location too long' => [['location' => str_repeat('a', 101)], 'location'];
        yield 'keywords as array' => [['keywords' => ['php']], 'keywords'];
        yield 'distance without location' => [['keywords' => 'php', 'distance_miles' => '10'], 'distance_miles'];
        yield 'decimal distance' => [['location' => 'Testford', 'distance_miles' => '10.5'], 'distance_miles'];
        yield 'negative distance' => [['location' => 'Testford', 'distance_miles' => '-1'], 'distance_miles'];
        yield 'distance too far' => [['location' => 'Testford', 'distance_miles' => '101'], 'distance_miles'];
        yield 'non-numeric salary' => [['keywords' => 'php', 'salary_min' => 'lots'], 'salary_min'];
        yield 'exponent salary' => [['keywords' => 'php', 'salary_min' => '1e5'], 'salary_min'];
        yield 'three decimal salary' => [['keywords' => 'php', 'salary_max' => '100.123'], 'salary_max'];
        yield 'negative salary' => [['keywords' => 'php', 'salary_min' => '-5'], 'salary_min'];
        yield 'salary range inverted' => [['keywords' => 'php', 'salary_min' => '50000', 'salary_max' => '40000'], 'salary_max'];
        yield 'unknown contract type' => [['keywords' => 'php', 'contract_types' => ['freelance']], 'contract_types.0'];
        yield 'duplicate contract type' => [['keywords' => 'php', 'contract_types' => ['permanent', 'permanent']], 'contract_types.0'];
        yield 'contract types not a list' => [['keywords' => 'php', 'contract_types' => 'permanent'], 'contract_types'];
        yield 'unknown working hours' => [['keywords' => 'php', 'working_hours' => ['flexible']], 'working_hours.0'];
        yield 'page zero' => [['keywords' => 'php', 'page' => '0'], 'page'];
        yield 'page beyond maximum' => [['keywords' => 'php', 'page' => '101'], 'page'];
        yield 'decimal page' => [['keywords' => 'php', 'page' => '1.5'], 'page'];
        yield 'signed page' => [['keywords' => 'php', 'page' => '+2'], 'page'];
        yield 'page as array' => [['keywords' => 'php', 'page' => ['2']], 'page'];
    }

    #[Test]
    public function aJobWithoutSalaryReturnsANullSalary(): void
    {
        $withoutSalary = ['minimumSalary' => null, 'maximumSalary' => null, 'yearlyMinimumSalary' => null, 'yearlyMaximumSalary' => null];
        Http::fake([
            self::SEARCH_URL => Http::response(ReedMockResponses::search([ReedMockResponses::searchItem($withoutSalary)])),
            'https://www.reed.co.uk/api/1.0/jobs/1001' => Http::response(ReedMockResponses::detail($withoutSalary)),
        ]);

        $this->signIn()->getJson('/api/jobs?keywords=php')
            ->assertOk()
            ->assertJsonPath('data.0.salary', null)
            ->assertJsonStructure(['data' => [['salary']]]);
        $this->getJson('/api/jobs/1001')
            ->assertOk()
            ->assertJsonPath('data.salary', null)
            ->assertJsonStructure(['data' => ['salary']]);
    }

    #[Test]
    public function aUserViewsAJob(): void
    {
        Http::fake(['https://www.reed.co.uk/api/1.0/jobs/1001' => Http::response(ReedMockResponses::detail())]);

        $this->signIn()->getJson('/api/jobs/1001')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertExactJson(['data' => [
                'id' => '1001',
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
                'source' => 'reed',
                'source_name' => 'Reed',
            ]]);
    }

    #[Test]
    public function anUnavailableJobReturns404(): void
    {
        Http::fake([
            'https://www.reed.co.uk/api/1.0/jobs/1001' => Http::response([], 404),
            'https://www.reed.co.uk/api/1.0/jobs/1002' => Http::response(['jobId' => 0, 'jobTitle' => '']),
            'https://www.reed.co.uk/api/1.0/jobs/1003' => Http::response(['message' => 'The request is invalid.'], 400),
        ]);

        $this->signIn()->getJson('/api/jobs/1001')->assertNotFound()->assertExactJson(['message' => 'This job is no longer available.']);
        $this->getJson('/api/jobs/1002')->assertNotFound();
        $this->getJson('/api/jobs/1003')->assertNotFound();
        $this->getJson('/api/jobs/not-a-reed-id')->assertNotFound();
        $this->getJson('/api/jobs/'.str_repeat('1', 65))->assertNotFound();

        Http::assertSentCount(3);
    }

    #[Test]
    #[DataProvider('providerFailures')]
    public function providerFailuresAreReportedGenerically(int $providerStatus, int $status, string $message): void
    {
        Http::fake([
            self::SEARCH_URL => Http::response(['message' => 'provider error detail', 'key' => self::TEST_API_KEY], $providerStatus),
            self::DETAIL_URL => Http::response(['message' => 'provider error detail', 'key' => self::TEST_API_KEY], $providerStatus),
        ]);

        foreach (['/api/jobs?keywords=php', '/api/jobs/1001'] as $uri) {
            $this->signIn()->getJson($uri)
                ->assertStatus($status)
                ->assertExactJson(['message' => $message])
                ->assertDontSee(self::TEST_API_KEY, false)
                ->assertDontSee('provider error detail', false)
                ->assertHeaderMissing('Retry-After');
        }
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function providerFailures(): iterable
    {
        $unavailable = 'Job search is temporarily unavailable.';

        yield 'credentials rejected' => [401, 503, $unavailable];
        yield 'forbidden' => [403, 503, $unavailable];
        yield 'rate limited' => [429, 503, $unavailable];
        yield 'provider error' => [500, 503, $unavailable];
        yield 'unrecognised bad request' => [400, 502, 'The job search provider returned an unexpected response.'];
        yield 'unexpected status' => [409, 502, 'The job search provider returned an unexpected response.'];
    }

    #[Test]
    public function aProviderRateLimitForwardsItsRetryAfter(): void
    {
        Http::fake([self::SEARCH_URL => Http::response([], 429, ['Retry-After' => '90'])]);

        $this->signIn()->getJson('/api/jobs?keywords=php')
            ->assertServiceUnavailable()
            ->assertHeader('Retry-After', '90');
    }

    #[Test]
    public function aMalformedProviderResponseIsABadGateway(): void
    {
        Http::fake([
            self::SEARCH_URL => Http::response(['results' => 'not a list']),
            self::DETAIL_URL => Http::response(['jobId' => 'not a number', 'jobTitle' => 'Backend Engineer']),
        ]);

        $this->signIn()->getJson('/api/jobs?keywords=php')->assertStatus(502);
        $this->getJson('/api/jobs/1001')->assertStatus(502);
    }

    #[Test]
    public function anIncompleteJobResponseIsABadGatewayRatherThanNotFound(): void
    {
        Http::fake([
            'https://www.reed.co.uk/api/1.0/jobs/1001' => Http::response([]),
            'https://www.reed.co.uk/api/1.0/jobs/1002' => Http::response(['message' => 'An error has occurred.']),
        ]);

        $this->signIn()->getJson('/api/jobs/1001')->assertStatus(502);
        $this->getJson('/api/jobs/1002')->assertStatus(502);
    }

    #[Test]
    public function aTimeoutMeansJobSearchIsUnavailable(): void
    {
        Http::fake([self::SEARCH_URL => Http::failedConnection()]);

        $this->signIn()->getJson('/api/jobs?keywords=php')->assertServiceUnavailable();
    }

    #[Test]
    public function aMissingApiKeyIsReportedAsUnavailable(): void
    {
        config(['services.reed.key' => null]);
        Http::fake();

        $this->signIn()->getJson('/api/jobs?keywords=php')->assertServiceUnavailable();
        Http::assertNothingSent();
    }

    #[Test]
    public function eachUserIsLimitedToThirtyJobRequestsPerMinute(): void
    {
        Http::fake([
            self::SEARCH_URL => Http::response(ReedMockResponses::search([])),
            self::DETAIL_URL => Http::response(ReedMockResponses::detail()),
        ]);
        $this->signIn();

        for ($i = 0; $i < JobSearchRateLimit::REQUESTS_PER_USER; $i++) {
            $this->getJson($i % 2 === 0 ? '/api/jobs?keywords=php' : '/api/jobs/1001')->assertOk();
        }

        $this->getJson('/api/jobs/1001')->assertTooManyRequests()->assertHeader('Retry-After');
        Http::assertSentCount(JobSearchRateLimit::REQUESTS_PER_USER);

        $this->app['auth']->forgetGuards();
        $this->actingAs(UserModel::factory()->create(), 'web')->getJson('/api/jobs?keywords=php')->assertOk();
    }

    private function signIn(): static
    {
        return $this->actingAs(UserModel::factory()->create(), 'web')->fromSpa();
    }
}
