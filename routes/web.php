<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\CompanyRegistrationController;
use App\Http\Controllers\Auth\DriverRegistrationController;
use App\Http\Controllers\PublicTripController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('trips', [PublicTripController::class, 'index'])->name('trips.index');
Route::get('trips/{trip}', [PublicTripController::class, 'show'])->name('trips.show');
Route::post('trips/{trip}/reserve', [PublicTripController::class, 'reserve'])
    ->middleware('throttle:10,1')
    ->name('trips.reserve');

Route::middleware('guest')->group(function () {
    Route::get('register/driver', [DriverRegistrationController::class, 'create'])
        ->name('register.driver');
    Route::post('register/driver', [DriverRegistrationController::class, 'store'])
        ->name('register.driver.store');

    Route::get('register/company', [CompanyRegistrationController::class, 'create'])
        ->name('register.company');
    Route::post('register/company', [CompanyRegistrationController::class, 'store'])
        ->name('register.company.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return match (auth()->user()->role) {
            UserRole::Company => redirect()->route('dashboard.company'),
            UserRole::Admin => redirect()->route('dashboard.admin'),
            default => redirect()->route('dashboard.driver'),
        };
    })->name('dashboard');

    Route::inertia('dashboard/driver', 'Dashboard')
        ->middleware('role:driver')
        ->name('dashboard.driver');

    Route::inertia('dashboard/company', 'Dashboard')
        ->middleware('role:company')
        ->name('dashboard.company');

    Route::inertia('dashboard/admin', 'Dashboard')
        ->middleware('role:admin')
        ->name('dashboard.admin');
});

require __DIR__.'/settings.php';
