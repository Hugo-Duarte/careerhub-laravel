<?php

declare(strict_types=1);

namespace App\Domain\Jobs;

use App\Domain\Shared\ContractType;
use App\Domain\Shared\WorkingHours;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class SavedJob
{
    public const int MAXIMUM_TEXT_LENGTH = 255;

    public const int MAXIMUM_DESCRIPTION_LENGTH = 50_000;

    public const int MAXIMUM_URL_LENGTH = 2048;

    public const int MAXIMUM_PROVIDER_JOB_ID_LENGTH = 64;

    public string $title;

    public ?string $employerName;

    public ?string $location;

    public ?string $description;

    public function __construct(
        public ?int $id,
        public int $userId,
        public JobSource $source,
        public ?string $providerJobId,
        string $title,
        ?string $employerName,
        ?string $location,
        public ?Salary $salary,
        public ?CarbonImmutable $postedOn,
        public ?CarbonImmutable $expiresOn,
        ?string $description,
        public ?ContractType $contractType,
        public ?WorkingHours $workingHours,
        public ?string $listingUrl,
        public ?string $externalApplicationUrl,
        public ?CarbonImmutable $capturedAt,
        public ?CarbonImmutable $savedAt = null,
    ) {
        $this->title = self::requiredText($title, 'Title');
        $this->employerName = self::optionalText($employerName, 'Employer name', self::MAXIMUM_TEXT_LENGTH);
        $this->location = self::optionalText($location, 'Location', self::MAXIMUM_TEXT_LENGTH);
        $this->description = self::optionalText($description, 'Description', self::MAXIMUM_DESCRIPTION_LENGTH);

        self::assertHttpsUrl($listingUrl, 'listing URL');
        self::assertHttpsUrl($externalApplicationUrl, 'application URL');

        if ($source->isProvider()) {
            if ($providerJobId === null || preg_match('/^[A-Za-z0-9-]{1,'.self::MAXIMUM_PROVIDER_JOB_ID_LENGTH.'}$/', $providerJobId) !== 1) {
                throw new InvalidSavedJobException('A provider job needs a valid provider job id.');
            }

            if ($capturedAt === null) {
                throw new InvalidSavedJobException('A provider job needs the time its snapshot was captured.');
            }
        } elseif ($providerJobId !== null || $capturedAt !== null || $externalApplicationUrl !== null) {
            throw new InvalidSavedJobException('A manual job has no provider job id, snapshot time or application URL.');
        }
    }

    public function isEditable(): bool
    {
        return $this->source === JobSource::Manual;
    }

    private static function requiredText(string $value, string $field): string
    {
        return self::optionalText($value, $field, self::MAXIMUM_TEXT_LENGTH)
            ?? throw new InvalidSavedJobException("{$field} must not be empty.");
    }

    private static function optionalText(?string $value, string $field, int $maximumLength): ?string
    {
        $value = Str::trim($value ?? '');

        if (Str::length($value) > $maximumLength) {
            throw new InvalidSavedJobException("{$field} must not be longer than {$maximumLength} characters.");
        }

        return filled($value) ? $value : null;
    }

    private static function assertHttpsUrl(?string $url, string $field): void
    {
        if ($url === null) {
            return;
        }

        $parts = parse_url($url);
        $isHttps = filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && ($parts['host'] ?? '') !== ''
            && ! isset($parts['user']);

        if (! $isHttps || Str::length($url) > self::MAXIMUM_URL_LENGTH) {
            throw new InvalidSavedJobException("The {$field} must be an absolute https URL of at most ".self::MAXIMUM_URL_LENGTH.' characters.');
        }
    }
}
