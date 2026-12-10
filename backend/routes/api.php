<?php

use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\JobApplications\DeleteJobApplicationController;
use App\Http\Controllers\JobApplications\ListJobApplicationsController;
use App\Http\Controllers\JobApplications\ShowJobApplicationController;
use App\Http\Controllers\JobApplications\TrackJobApplicationController;
use App\Http\Controllers\JobApplications\UpdateJobApplicationController;
use App\Http\Controllers\Jobs\CreateManualJobController;
use App\Http\Controllers\Jobs\DeleteSavedJobController;
use App\Http\Controllers\Jobs\ListSavedJobsController;
use App\Http\Controllers\Jobs\SaveProviderJobController;
use App\Http\Controllers\Jobs\SearchJobsController;
use App\Http\Controllers\Jobs\ShowJobController;
use App\Http\Controllers\Jobs\ShowSavedJobController;
use App\Http\Controllers\Jobs\UpdateManualJobController;
use App\Http\Controllers\Profiles\CreateProfessionalProfileController;
use App\Http\Controllers\Profiles\ShowProfessionalProfileController;
use App\Http\Controllers\Profiles\UpdateProfessionalProfileController;
use App\Http\Controllers\Suitability\ShowSavedJobSuitabilityController;
use App\Http\Middleware\EnsureSessionIsAvailable;
use App\Http\RateLimiting\JobSearchRateLimit;
use App\Http\RateLimiting\LoginRateLimit;
use Illuminate\Support\Facades\Route;

// Public endpoints. Keep this list in sync with the allowlist in
// tests/Feature/Api/RouteProtectionTest.php.
Route::get('/health', HealthController::class)->name('api.health');

Route::post('/auth/login', LoginController::class)
    ->middleware([EnsureSessionIsAvailable::class, 'throttle:'.LoginRateLimit::NAME])
    ->name('api.auth.login');

// Private endpoints: everything else requires an authenticated session.
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/auth/logout', LogoutController::class)->name('api.auth.logout');
    Route::get('/user', CurrentUserController::class)->name('api.user');

    Route::get('/profile', ShowProfessionalProfileController::class)->name('api.profile.show');
    Route::post('/profile', CreateProfessionalProfileController::class)->name('api.profile.create');
    Route::put('/profile', UpdateProfessionalProfileController::class)->name('api.profile.update');

    Route::middleware('throttle:'.JobSearchRateLimit::NAME)->group(function (): void {
        Route::get('/jobs', SearchJobsController::class)->name('api.jobs.search');
        Route::get('/jobs/{jobId}', ShowJobController::class)
            ->where('jobId', '[A-Za-z0-9-]{1,64}')
            ->name('api.jobs.show');

        Route::post('/saved-jobs/imports', SaveProviderJobController::class)->name('api.saved-jobs.import');
    });

    Route::get('/saved-jobs', ListSavedJobsController::class)->name('api.saved-jobs.index');
    Route::post('/saved-jobs', CreateManualJobController::class)->name('api.saved-jobs.create');

    Route::get('/saved-jobs/{savedJobId}', ShowSavedJobController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.show');
    Route::put('/saved-jobs/{savedJobId}', UpdateManualJobController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.update');
    Route::delete('/saved-jobs/{savedJobId}', DeleteSavedJobController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.delete');
    Route::get('/saved-jobs/{savedJobId}/suitability', ShowSavedJobSuitabilityController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.suitability');

    Route::get('/job-applications', ListJobApplicationsController::class)->name('api.job-applications.index');
    Route::get('/saved-jobs/{savedJobId}/application', ShowJobApplicationController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.application.show');
    Route::post('/saved-jobs/{savedJobId}/application', TrackJobApplicationController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.application.store');
    Route::put('/saved-jobs/{savedJobId}/application', UpdateJobApplicationController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.application.update');
    Route::delete('/saved-jobs/{savedJobId}/application', DeleteJobApplicationController::class)
        ->whereNumber('savedJobId')
        ->name('api.saved-jobs.application.delete');
});
