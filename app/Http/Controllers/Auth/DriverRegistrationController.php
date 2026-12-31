<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class DriverRegistrationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/DriverRegister', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'profile_photo' => ['required', 'image', 'max:2048'],
            'driver_license' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'vehicle_brand' => ['required', 'string', 'max:100'],
            'vehicle_model' => ['required', 'string', 'max:100'],
            'vehicle_registration' => ['required', 'string', 'max:50', 'unique:vehicles,registration'],
            'vehicle_color' => ['required', 'string', 'max:50'],
            'vehicle_seats' => ['required', 'integer', 'min:1', 'max:9'],
        ]);

        $user = DB::transaction(function () use ($request, $validated): User {
            $profilePhoto = $request->file('profile_photo')->store('profiles', 'public');
            $driverLicense = $request->file('driver_license')->store('licenses', 'private');

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'profile_photo_path' => $profilePhoto,
                'driver_license_path' => $driverLicense,
                'role' => UserRole::Driver,
                'status' => UserStatus::Pending,
            ]);

            Vehicle::create([
                'user_id' => $user->id,
                'brand' => $validated['vehicle_brand'],
                'model' => $validated['vehicle_model'],
                'registration' => $validated['vehicle_registration'],
                'color' => $validated['vehicle_color'],
                'seats' => $validated['vehicle_seats'],
            ]);

            return $user;
        });

        Auth::login($user);

        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice');
    }
}
