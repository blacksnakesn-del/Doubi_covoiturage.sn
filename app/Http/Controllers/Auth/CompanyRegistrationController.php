<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class CompanyRegistrationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/CompanyRegister', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['required', 'string', 'max:100', 'unique:company_profiles,registration_number'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'logo' => ['required', 'image', 'max:2048'],
            'license' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'driver_count' => ['required', 'integer', 'min:1'],
            'vehicle_count' => ['required', 'integer', 'min:1'],
        ]);

        $user = DB::transaction(function () use ($request, $validated): User {
            $logoPath = $request->file('logo')->store('company-logos', 'public');
            $licensePath = $request->file('license')->store('company-licenses', 'private');

            $user = User::create([
                'name' => $validated['company_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => UserRole::Company,
                'status' => UserStatus::Pending,
            ]);

            CompanyProfile::create([
                'user_id' => $user->id,
                'company_name' => $validated['company_name'],
                'registration_number' => $validated['registration_number'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'logo_path' => $logoPath,
                'license_path' => $licensePath,
                'driver_count' => $validated['driver_count'],
                'vehicle_count' => $validated['vehicle_count'],
            ]);

            return $user;
        });

        Auth::login($user);
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice');
    }
}
