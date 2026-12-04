<?php

declare(strict_types=1);

namespace App\Infrastructure\Integrations\Reed;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\JobSearchCriteriaDto;
use App\Application\Jobs\Dtos\JobSearchResultDto;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Application\Jobs\Exceptions\JobProviderAuthenticationException;
use App\Application\Jobs\Exceptions\JobProviderException;
use App\Application\Jobs\Exceptions\JobProviderRateLimitedException;
use App\Application\Jobs\Exceptions\JobProviderUnavailableException;
use App\Domain\Jobs\JobSource;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use App\Infrastructure\Integrations\Reed\Mappers\JobMapper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use JsonException;
use Psr\Log\LoggerInterface;

final readonly class JobProvider implements JobProviderContract
{
    public const string BASE_URL = 'https://www.reed.co.uk/api/1.0';

    public const int TIMEOUT_SECONDS = 10;

    public const int CONNECT_TIMEOUT_SECONDS = 5;

    private const int MAXIMUM_RETRY_AFTER_SECONDS = 3600;

    private const string UNKNOWN_JOB_MESSAGE = 'The request is invalid.';

    private const array CONTRACT_TYPE_FLAGS = [
        'permanent' => ContractType::Permanent,
        'contract' => ContractType::Contract,
        'temp' => ContractType::Temporary,
    ];

    private const array WORKING_HOURS_FLAGS = [
        'fullTime' => WorkingHours::FullTime,
        'partTime' => WorkingHours::PartTime,
    ];

    /**
     * @param  bool  $allowsLocalBaseUrl  Only the testing environment may point
     *                                    the adapter at a loopback stub server.
     */
    public function __construct(
        private HttpFactory $http,
        private JobMapper $mapper,
        private LoggerInterface $logger,
        private ?string $apiKey,
        private ?string $configuredBaseUrl,
        private bool $allowsLocalBaseUrl,
    ) {}

    public function source(): JobSource
    {
        return JobSource::Reed;
    }

    public function search(JobSearchCriteriaDto $criteria, int $offset, int $limit): JobSearchResultDto
    {
        $response = $this->get('search', 'search', $this->searchQuery($criteria, $offset, $limit));

        if (! $response->successful()) {
            throw $this->failure('search', $response);
        }

        return $this->mapped('search', fn (): JobSearchResultDto => $this->mapper->toSearchResult($this->decode($response)));
    }

    public function find(string $jobId): ?JobDetailDto
    {
        if (preg_match('/^[1-9]\d{0,17}$/', $jobId) !== 1) {
            return null;
        }

        $response = $this->get('details', 'jobs/'.$jobId);

        if ($response->notFound() || $this->isUnknownJobResponse($response)) {
            return null;
        }

        if (! $response->successful()) {
            throw $this->failure('details', $response);
        }

        return $this->mapped('details', fn (): ?JobDetailDto => $this->mapper->toDetail($this->decode($response)));
    }

    /**
     * Reed answers a well-formed but unknown job id with this 400 response. Any
     * other 400 is unexpected and reported as an invalid provider response.
     */
    private function isUnknownJobResponse(Response $response): bool
    {
        return $response->badRequest() && $response->json('message') === self::UNKNOWN_JOB_MESSAGE;
    }

    /**
     * @return array<string, string|int|float>
     */
    private function searchQuery(JobSearchCriteriaDto $criteria, int $offset, int $limit): array
    {
        $query = Arr::whereNotNull([
            'keywords' => $criteria->keywords,
            'locationName' => $criteria->location,
            'distanceFromLocation' => $criteria->distanceMiles,
            'minimumSalary' => $criteria->salaryMinimum,
            'maximumSalary' => $criteria->salaryMaximum,
        ]);

        foreach (self::CONTRACT_TYPE_FLAGS as $flag => $type) {
            if (in_array($type, $criteria->contractTypes, true)) {
                $query[$flag] = 'true';
            }
        }

        foreach (self::WORKING_HOURS_FLAGS as $flag => $hours) {
            if (in_array($hours, $criteria->workingHours, true)) {
                $query[$flag] = 'true';
            }
        }

        return [...$query, 'resultsToTake' => $limit, 'resultsToSkip' => $offset];
    }

    /**
     * @param  array<string, string|int|float>  $query
     */
    private function get(string $operation, string $path, array $query = []): Response
    {
        $apiKey = $this->apiKey;
        if ($apiKey === null || $apiKey === '') {
            $this->logger->error('The job provider API key is not configured.', ['operation' => $operation]);

            throw new JobProviderAuthenticationException('The job provider API key is not configured.');
        }

        try {
            return $this->http
                ->baseUrl($this->baseUrl($operation))
                ->withBasicAuth($apiKey, '')
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->withOptions(['allow_redirects' => false])
                ->get($path, $query);
        } catch (ConnectionException) {
            $this->logger->warning('The job provider could not be reached.', ['operation' => $operation]);

            throw new JobProviderUnavailableException('The job provider could not be reached.');
        }
    }

    private function baseUrl(string $operation): string
    {
        $configured = $this->configuredBaseUrl;

        if ($configured === null || $configured === '' || rtrim($configured, '/') === self::BASE_URL) {
            return self::BASE_URL;
        }

        if ($this->allowsLocalBaseUrl && $this->isLoopbackHttpUrl($configured)) {
            return rtrim($configured, '/');
        }

        $this->logger->error('The configured job provider base URL is not trusted.', ['operation' => $operation]);

        throw new JobProviderUnavailableException('The configured job provider base URL is not trusted.');
    }

    private function isLoopbackHttpUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            && in_array($parts['host'] ?? null, ['127.0.0.1', 'localhost', '[::1]'], true)
            && ! isset($parts['user'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment']);
    }

    private function failure(string $operation, Response $response): JobProviderException
    {
        $context = ['operation' => $operation, 'status' => $response->status()];

        if ($response->unauthorized() || $response->forbidden()) {
            $this->logger->error('The job provider rejected the API credentials.', $context);

            return new JobProviderAuthenticationException('The job provider rejected the API credentials.');
        }

        if ($response->tooManyRequests()) {
            $this->logger->warning('The job provider rate limit was reached.', $context);

            return new JobProviderRateLimitedException($this->retryAfterSeconds($response));
        }

        if ($response->serverError()) {
            $this->logger->warning('The job provider is unavailable.', $context);

            return new JobProviderUnavailableException('The job provider is unavailable.');
        }

        $this->logger->warning('The job provider returned an unexpected status.', $context);

        return new InvalidJobProviderResponseException('The job provider returned an unexpected status.');
    }

    private function retryAfterSeconds(Response $response): ?int
    {
        $header = $response->header('Retry-After');

        if (preg_match('/^\d{1,6}$/', $header) !== 1) {
            return null;
        }

        return min((int) $header, self::MAXIMUM_RETRY_AFTER_SECONDS);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $map
     * @return T
     */
    private function mapped(string $operation, callable $map): mixed
    {
        try {
            return $map();
        } catch (InvalidJobProviderResponseException $exception) {
            $this->logger->warning('The job provider returned an invalid response.', ['operation' => $operation, 'reason' => $exception->getMessage()]);

            throw $exception;
        }
    }

    private function decode(Response $response): mixed
    {
        try {
            return json_decode($response->body(), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidJobProviderResponseException('The job provider returned invalid JSON.');
        }
    }
}
