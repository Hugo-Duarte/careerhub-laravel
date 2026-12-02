<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Application\Health\Contracts\DatabaseHealthProbeContract;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class HealthTest extends TestCase
{
    #[Test]
    public function itReportsOkWhenTheDatabaseIsReachable(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'database' => 'ok',
            ]);
    }

    #[Test]
    public function itReportsServiceUnavailableWithoutLeakingDetailsWhenTheDatabaseIsDown(): void
    {
        $this->app->instance(DatabaseHealthProbeContract::class, new class implements DatabaseHealthProbeContract
        {
            public function isAvailable(): bool
            {
                return false;
            }
        });

        $this->getJson('/api/health')
            ->assertServiceUnavailable()
            ->assertExactJson([
                'status' => 'degraded',
                'database' => 'unavailable',
            ]);
    }

    #[Test]
    public function itRejectsNonGetMethods(): void
    {
        $this->postJson('/api/health')->assertMethodNotAllowed();
    }

    #[Test]
    public function unknownApiRoutesReturnAJsonNotFoundResponse(): void
    {
        $this->get('/api/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    #[Test]
    public function theRootPathDoesNotServeAWebUi(): void
    {
        $this->get('/')->assertNotFound();
    }

    #[Test]
    public function localDiskFileServingRoutesAreNotRegistered(): void
    {
        $this->get('/storage/anything.txt')->assertNotFound();
        $this->put('/storage/anything.txt')->assertNotFound();
    }
}
