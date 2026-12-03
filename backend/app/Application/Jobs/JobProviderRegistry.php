<?php

declare(strict_types=1);

namespace App\Application\Jobs;

use App\Application\Jobs\Contracts\JobProviderContract;
use App\Application\Jobs\Exceptions\UnsupportedJobSourceException;
use App\Domain\Jobs\JobSource;
use InvalidArgumentException;

final readonly class JobProviderRegistry
{
    /** @var array<string, JobProviderContract> */
    private array $providers;

    /**
     * @param  list<JobProviderContract>  $providers
     */
    public function __construct(array $providers)
    {
        $bySource = [];

        foreach ($providers as $provider) {
            $source = $provider->source();

            if (! $source->isProvider() || isset($bySource[$source->value])) {
                throw new InvalidArgumentException("Job provider source \"{$source->value}\" is invalid or registered twice.");
            }

            $bySource[$source->value] = $provider;
        }

        $this->providers = $bySource;
    }

    /**
     * @return list<JobSource>
     */
    public function sources(): array
    {
        return array_map(JobSource::from(...), array_keys($this->providers));
    }

    /**
     * @throws UnsupportedJobSourceException
     */
    public function for(JobSource $source): JobProviderContract
    {
        return $this->providers[$source->value] ?? throw new UnsupportedJobSourceException;
    }
}
