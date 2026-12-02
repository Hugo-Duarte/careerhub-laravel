<?php

use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureSessionIsAvailable;
use Illuminate\Support\Facades\Route;

// Public endpoints. Keep this list in sync with the allowlist in
// tests/Feature/Api/RouteProtectionTest.php.
Route::get('/health', HealthController::class)->name('api.health');

Route::post('/auth/login', LoginController::class)
    ->middleware([EnsureSessionIsAvailable::class, 'throttle:login'])
    ->name('api.auth.login');

// Private endpoints: everything else requires an authenticated session.
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/auth/logout', LogoutController::class)->name('api.auth.logout');
    Route::get('/user', CurrentUserController::class)->name('api.user');
});
