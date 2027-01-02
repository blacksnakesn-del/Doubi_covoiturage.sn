<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProfessionalAccountController;
use App\Http\Controllers\Admin\ReservationManagementController;
use App\Http\Controllers\Admin\TripModerationController;
use App\Http\Controllers\Auth\CompanyRegistrationController;
use App\Http\Controllers\Auth\DriverRegistrationController;
use App\Http\Controllers\CompanyManagementController;
use App\Http\Controllers\DriverCompanyInvitationController;
use App\Http\Controllers\DriverReservationController;
use App\Http\Controllers\DriverTripController;
use App\Http\Controllers\PublicReservationController;
use App\Http\Controllers\PublicTripController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('trips', [PublicTripController::class, 'index'])->name('trips.index');
Route::get('trips/{trip}', [PublicTripController::class, 'show'])->name('trips.show');
Route::post('trips/{trip}/reserve', [PublicTripController::class, 'reserve'])
    ->middleware('throttle:10,1')
    ->name('trips.reserve');
Route::get('reservations/{token}', [PublicReservationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->whereUuid('token')
    ->name('reservations.show');
Route::post('reservations/{token}/review', [PublicReservationController::class, 'storeReview'])
    ->middleware('throttle:5,1')
    ->whereUuid('token')
    ->name('reservations.review');
Route::post('reservations/{token}/cancel', [PublicReservationController::class, 'cancel'])
    ->middleware('throttle:10,1')
    ->whereUuid('token')
    ->name('reservations.cancel');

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

    Route::get('dashboard/admin', AdminDashboardController::class)
        ->middleware(['role:admin', 'active'])
        ->name('dashboard.admin');

    Route::middleware(['role:driver', 'active'])
        ->prefix('driver/trips')
        ->name('driver.trips.')
        ->controller(DriverTripController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{trip}/edit', 'edit')->name('edit');
            Route::put('/{trip}', 'update')->name('update');
            Route::post('/{trip}/cancel', 'cancel')->name('cancel');
            Route::post('/{trip}/complete', 'complete')->name('complete');
        });

    Route::middleware(['role:driver', 'active'])
        ->prefix('driver/reservations')
        ->name('driver.reservations.')
        ->controller(DriverReservationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{reservation}/accept', 'accept')->name('accept');
            Route::post('/{reservation}/refuse', 'refuse')->name('refuse');
        });

    Route::middleware(['role:admin', 'active'])
        ->prefix('admin/accounts')
        ->name('admin.accounts.')
        ->controller(ProfessionalAccountController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{user}/license', 'downloadLicense')->name('license');
            Route::post('/{user}/approve', 'approve')->name('approve');
            Route::post('/{user}/reject', 'reject')->name('reject');
            Route::post('/{user}/suspend', 'suspend')->name('suspend');
            Route::post('/{user}/reactivate', 'reactivate')->name('reactivate');
        });

    Route::middleware(['role:admin', 'active'])
        ->prefix('admin/trips')
        ->name('admin.trips.')
        ->controller(TripModerationController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{trip}/cancel', 'cancel')->name('cancel');
        });

    Route::middleware(['role:admin', 'active'])
        ->prefix('admin/reservations')
        ->name('admin.reservations.')
        ->controller(ReservationManagementController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
        });

    Route::middleware(['role:company', 'active'])
        ->prefix('company')
        ->name('company.')
        ->controller(CompanyManagementController::class)
        ->group(function () {
            Route::get('/management', 'index')->name('management');
            Route::post('/drivers/invite', 'inviteDriver')->name('drivers.invite');
            Route::delete('/drivers/{driver}', 'removeDriver')->name('drivers.remove');
            Route::post('/vehicles', 'storeVehicle')->name('vehicles.store');
            Route::put('/vehicles/{vehicle}', 'updateVehicle')->name('vehicles.update');
            Route::delete('/vehicles/{vehicle}', 'deleteVehicle')->name('vehicles.delete');
        });

    Route::middleware(['role:driver', 'active'])
        ->prefix('driver/company-invitation')
        ->name('driver.company-invitation.')
        ->controller(DriverCompanyInvitationController::class)
        ->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/accept', 'accept')->name('accept');
            Route::post('/decline', 'decline')->name('decline');
        });
});

require __DIR__.'/settings.php';
