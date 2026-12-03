<?php

declare(strict_types=1);

namespace App\Application\Jobs\UseCases;

use App\Application\Jobs\Contracts\SavedJobRepositoryContract;
use App\Application\Jobs\Exceptions\InvalidJobProviderResponseException;
use App\Application\Jobs\Exceptions\JobProviderException;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\UnsupportedJobSourceException;
use App\Application\Jobs\JobProviderRegistry;
use App\Application\Jobs\SavedJobAssembler;
use App\Domain\Jobs\InvalidSavedJobException;
use App\Domain\Jobs\JobSource;
use App\Domain\Jobs\SavedJob;
use Carbon\CarbonImmutable;

final readonly class SaveProviderJobUseCase
{
    public function __construct(
        private SavedJobRepositoryContract $savedJobs,
        private JobProviderRegistry $providers,
        private SavedJobAssembler $assembler,
    ) {}

    /**
     * @throws UnsupportedJobSourceException
     * @throws SavedJobAlreadyExistsException
     * @throws ProviderJobNotFoundException
     * @throws JobProviderException
     * @throws InvalidSavedJobException
     */
    public function execute(int $userId, JobSource $source, string $providerJobId): SavedJob
    {
        $provider = $this->providers->for($source);

        // Checked before the provider request so a repeat save uses no provider quota;
        // the unique index still decides between concurrent saves.
        if ($this->savedJobs->hasProviderJob($userId, $source, $providerJobId)) {
            throw new SavedJobAlreadyExistsException;
        }

        $job = $provider->find($providerJobId) ?? throw new ProviderJobNotFoundException;

        if ($job->id !== $providerJobId) {
            throw new InvalidJobProviderResponseException('The provider returned a different job.');
        }

        return $this->savedJobs->add(
            $this->assembler->fromProviderJob($userId, $source, $job, CarbonImmutable::now()),
        );
    }
}
