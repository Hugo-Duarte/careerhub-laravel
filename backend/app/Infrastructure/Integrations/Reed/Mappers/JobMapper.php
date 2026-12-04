<?php

declare(strict_types=1);

namespace App\Infrastructure\Integrations\Reed\Mappers;

use App\Application\Jobs\Dtos\JobDetailDto;
use App\Application\Jobs\Dtos\JobSearchResultDto;
use App\Application\Jobs\Dtos\JobSummaryDto;
use App\Application\Jobs\Dtos\SalaryDto;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SalaryPeriod;
use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;

/**
 * The keys and formats used here (e.g. dd/mm/yyyy dates, HTML descriptions)
 * match search and details responses supplied by the owner. Reed does not
 * document which fields are optional, so every optional field is read defensively.
 */
final readonly class JobMapper
{
    public const string SOURCE_NAME = 'Reed';

    private const array SALARY_PERIODS = [
        'per hour' => SalaryPeriod::Hour,
        'per day' => SalaryPeriod::Day,
        'per week' => SalaryPeriod::Week,
        'per month' => SalaryPeriod::Month,
        'per annum' => SalaryPeriod::Year,
    ];

    private const array CONTRACT_TYPES = [
        'permanent' => ContractType::Permanent,
        'contract' => ContractType::Contract,
        'temporary' => ContractType::Temporary,
    ];

    public function toSearchResult(mixed $payload): JobSearchResultDto
    {
        if (! is_array($payload) || ! is_array($payload['results'] ?? null) || ! array_is_list($payload['results'])) {
            throw new InvalidJobProviderResponseException('The search response has no result list.');
        }

        $total = $payload['totalResults'] ?? null;
        if (! is_int($total) || $total < 0) {
            throw new InvalidJobProviderResponseException('The search response has no valid result count.');
        }

        $jobs = array_map(fn (mixed $item): JobSummaryDto => $this->toSummary($item), $payload['results']);

        return new JobSearchResultDto($jobs, max($total, count($jobs)));
    }

    public function toDetail(mixed $payload): ?JobDetailDto
    {
        if (! is_array($payload)) {
            throw new InvalidJobProviderResponseException('The job response is not an object.');
        }

        if ($this->isBlankJob($payload)) {
            return null;
        }

        $listingUrl = $this->httpsUrl($payload, 'jobUrl');
        $externalUrl = $this->httpsUrl($payload, 'externalUrl');

        return new JobDetailDto(
            id: $this->jobId($payload),
            title: $this->title($payload),
            employerName: $this->text($payload, 'employerName'),
            location: $this->text($payload, 'locationName'),
            salary: $this->salary($payload),
            postedOn: $this->date($payload, 'datePosted'),
            expiresOn: $this->date($payload, 'expirationDate'),
            description: $this->plainText($payload['jobDescription'] ?? null) ?? '',
            contractType: $this->contractType($payload),
            workingHours: $this->workingHours($payload),
            listingUrl: $listingUrl,
            // Reed repeats the listing URL here for jobs that are applied for on Reed.
            externalApplicationUrl: $externalUrl === $listingUrl ? null : $externalUrl,
            sourceName: self::SOURCE_NAME,
            source: JobSource::Reed,
        );
    }

    private function toSummary(mixed $item): JobSummaryDto
    {
        if (! is_array($item)) {
            throw new InvalidJobProviderResponseException('A search result is not an object.');
        }

        return new JobSummaryDto(
            id: $this->jobId($item),
            title: $this->title($item),
            employerName: $this->text($item, 'employerName'),
            location: $this->text($item, 'locationName'),
            salary: $this->salary($item),
            postedOn: $this->date($item, 'date'),
            expiresOn: $this->date($item, 'expirationDate'),
            summary: $this->plainText($item['jobDescription'] ?? null),
            listingUrl: $this->httpsUrl($item, 'jobUrl'),
            source: JobSource::Reed,
        );
    }

    /**
     * Reed documents that an unknown job returns "a blank job" without showing
     * its JSON. The shape assumed here (both keys present, a zero or null id and
     * an empty or null title) is unverified; any other incomplete response is invalid.
     *
     * @param  array<mixed>  $payload
     */
    private function isBlankJob(array $payload): bool
    {
        if (! array_key_exists('jobId', $payload) || ! array_key_exists('jobTitle', $payload)) {
            return false;
        }

        $title = $payload['jobTitle'];

        return in_array($payload['jobId'], [null, 0], true)
            && ($title === null || (is_string($title) && trim($title) === ''));
    }

    /**
     * @param  array<mixed>  $item
     */
    private function jobId(array $item): string
    {
        $id = $item['jobId'] ?? null;

        if (is_int($id) && $id > 0) {
            return (string) $id;
        }

        throw new InvalidJobProviderResponseException('A job has no valid identifier.');
    }

    /**
     * @param  array<mixed>  $item
     */
    private function title(array $item): string
    {
        return $this->text($item, 'jobTitle')
            ?? throw new InvalidJobProviderResponseException('A job has no title.');
    }

    /**
     * @param  array<mixed>  $item
     */
    private function text(array $item, string $key): ?string
    {
        $value = $item[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $value = $this->plainText($value);

        return $value === null || $value === '' ? null : $value;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function salary(array $item): ?SalaryDto
    {
        $minimum = $this->amount($item, 'minimumSalary');
        $maximum = $this->amount($item, 'maximumSalary');
        $annualMinimum = $this->amount($item, 'yearlyMinimumSalary');
        $annualMaximum = $this->amount($item, 'yearlyMaximumSalary');

        if ($minimum === null && $maximum === null && $annualMinimum === null && $annualMaximum === null) {
            return null;
        }

        $currency = $item['currency'] ?? null;
        $period = $item['salaryType'] ?? null;

        return new SalaryDto(
            minimum: $minimum,
            maximum: $maximum,
            currency: is_string($currency) && preg_match('/^[A-Za-z]{3}$/', $currency) === 1 ? strtoupper($currency) : null,
            period: is_string($period) ? (self::SALARY_PERIODS[strtolower(trim($period))] ?? null) : null,
            annualMinimum: $annualMinimum,
            annualMaximum: $annualMaximum,
        );
    }

    /**
     * @param  array<mixed>  $item
     */
    private function amount(array $item, string $key): ?float
    {
        $value = $item[$key] ?? null;

        return (is_int($value) || is_float($value)) && $value >= 0 && is_finite((float) $value) ? (float) $value : null;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function date(array $item, string $key): ?CarbonImmutable
    {
        $value = $item[$key] ?? null;

        if (! is_string($value) || preg_match('#^\d{2}/\d{2}/\d{4}$#', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!d/m/Y', $value);

        return $date?->format('d/m/Y') === $value ? $date : null;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function contractType(array $item): ?ContractType
    {
        $value = $item['contractType'] ?? null;

        return is_string($value) ? (self::CONTRACT_TYPES[strtolower(trim($value))] ?? null) : null;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function workingHours(array $item): ?WorkingHours
    {
        $fullTime = $item['fullTime'] ?? null;
        $partTime = $item['partTime'] ?? null;

        return match (true) {
            $fullTime === true && $partTime !== true => WorkingHours::FullTime,
            $partTime === true && $fullTime !== true => WorkingHours::PartTime,
            default => null,
        };
    }

    /**
     * @param  array<mixed>  $item
     */
    private function httpsUrl(array $item, string $key): ?string
    {
        $value = $item[$key] ?? null;

        if (! is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($value);

        return is_array($parts) && ($parts['scheme'] ?? null) === 'https' && ($parts['host'] ?? '') !== '' && ! isset($parts['user'])
            ? $value
            : null;
    }

    private function plainText(mixed $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? '';
        $text = preg_replace('#<li\b[^>]*>#i', "\n• ", $text) ?? '';
        $text = preg_replace('#<br\s*/?>|</?(p|div|ul|ol|h[1-6]|tr|table|section|article|blockquote)\b[^>]*>#i', "\n", $text) ?? '';
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[^\S\n]+/u', ' ', $text) ?? '';
        $text = preg_replace('/ *\n */', "\n", $text) ?? '';
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? '';

        return trim($text);
    }
}
