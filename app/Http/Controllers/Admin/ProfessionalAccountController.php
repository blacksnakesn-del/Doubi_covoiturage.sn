<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfessionalAccountController extends Controller
{
    public function index(): Response
    {
        $accounts = User::query()
            ->whereIn('role', [UserRole::Driver, UserRole::Company])
            ->where('status', UserStatus::Pending)
            ->with(['companyProfile', 'vehicles'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(20)
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->hasVerifiedEmail(),
                'phone' => $user->phone,
                'role' => $user->role->value,
                'created_at' => $user->created_at,
                'can_approve' => $this->canApprove($user),
                'license_url' => $this->licenseExists($user)
                    ? route('admin.accounts.license', $user)
                    : null,
                'profile_photo_url' => $user->profile_photo_path
                    ? Storage::disk('public')->url($user->profile_photo_path)
                    : null,
                'vehicles' => $user->vehicles->map(fn ($vehicle): array => [
                    'brand' => $vehicle->brand,
                    'model' => $vehicle->model,
                    'registration' => $vehicle->registration,
                    'seats' => $vehicle->seats,
                ]),
                'company' => $user->companyProfile ? [
                    'name' => $user->companyProfile->company_name,
                    'registration_number' => $user->companyProfile->registration_number,
                    'phone' => $user->companyProfile->phone,
                    'address' => $user->companyProfile->address,
                    'driver_count' => $user->companyProfile->driver_count,
                    'vehicle_count' => $user->companyProfile->vehicle_count,
                    'logo_url' => $user->companyProfile->logo_path
                        ? Storage::disk('public')->url($user->companyProfile->logo_path)
                        : null,
                ] : null,
            ]);

        return Inertia::render('admin/accounts/Index', [
            'accounts' => $accounts,
        ]);
    }

    public function downloadLicense(User $user): StreamedResponse
    {
        abort_unless(
            in_array($user->role, [UserRole::Driver, UserRole::Company], true)
                && $user->status === UserStatus::Pending,
            404,
        );

        $path = $user->role === UserRole::Driver
            ? $user->driver_license_path
            : $user->companyProfile?->license_path;

        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->download($path);
    }

    public function approve(User $user): RedirectResponse
    {
        $this->ensurePendingProfessionalAccount($user);

        if (! $this->canApprove($user)) {
            throw ValidationException::withMessages([
                'account' => $this->approvalBlocker($user),
            ]);
        }

        $user->update(['status' => UserStatus::Active]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le compte professionnel a été approuvé.',
        ]);

        return redirect()->route('admin.accounts.index');
    }

    public function reject(User $user): RedirectResponse
    {
        $this->ensurePendingProfessionalAccount($user);
        $user->update(['status' => UserStatus::Rejected]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le compte professionnel a été refusé.',
        ]);

        return redirect()->route('admin.accounts.index');
    }

    private function ensurePendingProfessionalAccount(User $user): void
    {
        abort_unless(
            in_array($user->role, [UserRole::Driver, UserRole::Company], true)
                && $user->status === UserStatus::Pending,
            404,
        );
    }

    private function canApprove(User $user): bool
    {
        return $user->hasVerifiedEmail()
            && $this->licenseExists($user)
            && match ($user->role) {
                UserRole::Driver => $user->profile_photo_path !== null
                    && Storage::disk('public')->exists($user->profile_photo_path)
                    && $user->vehicles()->exists(),
                UserRole::Company => $user->companyProfile !== null
                    && $user->companyProfile->logo_path !== null
                    && Storage::disk('public')->exists($user->companyProfile->logo_path),
                default => false,
            };
    }

    private function approvalBlocker(User $user): string
    {
        if (! $user->hasVerifiedEmail()) {
            return 'Le compte doit vérifier son adresse email avant approbation.';
        }

        if (! $this->licenseExists($user)) {
            return 'Le justificatif requis est manquant.';
        }

        if ($user->role === UserRole::Driver) {
            if ($user->profile_photo_path === null
                || ! Storage::disk('public')->exists($user->profile_photo_path)) {
                return 'La photo de profil est manquante.';
            }

            if (! $user->vehicles()->exists()) {
                return 'Le conducteur doit enregistrer un véhicule avant approbation.';
            }
        }

        if ($user->role === UserRole::Company
            && ($user->companyProfile?->logo_path === null
                || ! Storage::disk('public')->exists($user->companyProfile->logo_path))) {
            return 'Le logo de l’entreprise est manquant.';
        }

        return 'Les informations obligatoires du compte sont incomplètes.';
    }

    private function licenseExists(User $user): bool
    {
        $path = $user->role === UserRole::Driver
            ? $user->driver_license_path
            : $user->companyProfile?->license_path;

        return $path !== null && Storage::disk('private')->exists($path);
    }
}
