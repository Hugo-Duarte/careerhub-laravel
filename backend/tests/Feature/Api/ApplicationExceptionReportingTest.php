<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Application\JobApplications\Exceptions\JobApplicationAlreadyExistsException;
use App\Application\JobApplications\Exceptions\JobApplicationChangedException;
use App\Application\JobApplications\Exceptions\JobApplicationNotFoundException;
use App\Application\Jobs\Exceptions\ProviderJobNotFoundException;
use App\Application\Jobs\Exceptions\SavedJobAlreadyExistsException;
use App\Application\Jobs\Exceptions\SavedJobNotEditableException;
use App\Application\Jobs\Exceptions\SavedJobNotFoundException;
use App\Application\Jobs\Exceptions\UnsupportedJobSourceException;
use App\Application\Profiles\Exceptions\ProfessionalProfileAlreadyExistsException;
use App\Application\Profiles\Exceptions\ProfessionalProfileNotFoundException;
use App\Application\Profiles\Exceptions\ProfessionalProfileRequiredException;
use App\Infrastructure\Persistence\Users\Models\UserModel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\InteractsWithSpa;
use Tests\Support\ProfilePayloads;
use Tests\TestCase;
use Throwable;

final class ApplicationExceptionReportingTest extends TestCase
{
    use InteractsWithSpa;
    use RefreshDatabase;

    #[Test]
    #[DataProvider('expectedExceptions')]
    public function expectedApplicationExceptionsAreNotReported(Throwable $exception): void
    {
        self::assertFalse($this->app->make(ExceptionHandler::class)->shouldReport($exception));
    }

    /**
     * @return iterable<string, array{Throwable}>
     */
    public static function expectedExceptions(): iterable
    {
        yield 'saved job not found' => [new SavedJobNotFoundException];
        yield 'provider job not found' => [new ProviderJobNotFoundException];
        yield 'profile not found' => [new ProfessionalProfileNotFoundException];
        yield 'saved job already exists' => [new SavedJobAlreadyExistsException];
        yield 'saved job not editable' => [new SavedJobNotEditableException];
        yield 'profile already exists' => [new ProfessionalProfileAlreadyExistsException];
        yield 'profile required' => [new ProfessionalProfileRequiredException];
        yield 'job application not found' => [new JobApplicationNotFoundException];
        yield 'job application already exists' => [new JobApplicationAlreadyExistsException];
        yield 'job application changed' => [new JobApplicationChangedException];
    }

    #[Test]
    public function unexpectedFailuresAreStillReported(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);

        self::assertTrue($handler->shouldReport(new RuntimeException('Unexpected.')));
        self::assertTrue($handler->shouldReport(new UnsupportedJobSourceException));
    }

    #[Test]
    public function expectedOutcomesReachTheClientWithoutBeingReported(): void
    {
        Exceptions::fake();
        $this->actingAs(UserModel::factory()->create(), 'web');

        $this->fromSpa()->getJson('/api/profile')->assertNotFound();
        $this->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())->assertCreated();
        $this->fromSpa()->postJson('/api/profile', ProfilePayloads::valid())
            ->assertConflict()
            ->assertExactJson(['message' => 'A professional profile already exists; update it instead.']);
        $this->fromSpa()->getJson('/api/saved-jobs/999')->assertNotFound();

        Exceptions::assertNothingReported();
    }
}
