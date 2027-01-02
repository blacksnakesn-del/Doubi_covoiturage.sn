<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfessionalAccountController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in([UserRole::Driver->value, UserRole::Company->value])],
            'status' => ['nullable', Rule::in([
                'all',
                ...array_map(fn (UserStatus $status): string => $status->value, UserStatus::cases()),
            ])],
        ]);
        $statusFilter = $filters['status'] ?? UserStatus::Pending->value;

        $accounts = User::query()
            ->whereIn('role', [UserRole::Driver, UserRole::Company])
            ->when($statusFilter !== 'all', fn (Builder $query) => $query->where('status', $statusFilter))
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('companyProfile', fn (Builder $profileQuery) => $profileQuery
                            ->where('company_name', 'like', '%'.$search.'%')
                            ->orWhere('registration_number', 'like', '%'.$search.'%'));
                });
            })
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
                'status' => $user->status->value,
                'created_at' => $user->created_at,
                'can_approve' => $user->status === UserStatus::Pending && $this->canApprove($user),
                'can_suspend' => $user->status === UserStatus::Active,
                'can_reactivate' => $user->status === UserStatus::Suspended,
                'license_url' => $user->status === UserStatus::Pending && $this->licenseExists($user)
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
            'filters' => [
                'search' => $filters['search'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $statusFilter,
            ],
            'statuses' => array_map(
                fn (UserStatus $status): array => [
                    'value' => $status->value,
                    'label' => match ($status) {
                        UserStatus::Pending => 'En attente',
                        UserStatus::Active => 'Actif',
                        UserStatus::Rejected => 'Refusé',
                        UserStatus::Suspended => 'Suspendu',
                    },
                ],
                UserStatus::cases(),
            ),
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

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->changeStatus(
            user: $user,
            expectedStatus: UserStatus::Active,
            newStatus: UserStatus::Suspended,
            adminId: $request->user()->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le compte a été suspendu et ses sessions ont été révoquées.',
        ]);

        return redirect()->back();
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->changeStatus(
            user: $user,
            expectedStatus: UserStatus::Suspended,
            newStatus: UserStatus::Active,
            adminId: $request->user()->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Le compte a été réactivé.',
        ]);

        return redirect()->back();
    }

    private function ensurePendingProfessionalAccount(User $user): void
    {
        abort_unless(
            $this->isProfessionalAccount($user)
                && $user->status === UserStatus::Pending,
            404,
        );
    }

    private function changeStatus(
        User $user,
        UserStatus $expectedStatus,
        UserStatus $newStatus,
        int $adminId,
    ): void {
        DB::transaction(function () use ($user, $expectedStatus, $newStatus): void {
            $account = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                $this->isProfessionalAccount($account) && $account->status === $expectedStatus,
                409,
            );

            $changes = ['status' => $newStatus];

            if ($newStatus === UserStatus::Suspended) {
                $changes['session_version'] = $account->session_version + 1;
                $changes['remember_token'] = Str::random(60);
            }

            $account->forceFill($changes)->save();
        });

        Log::notice('Administrator changed a professional account status.', [
            'admin_id' => $adminId,
            'account_id' => $user->id,
            'from' => $expectedStatus->value,
            'to' => $newStatus->value,
        ]);
    }

    private function isProfessionalAccount(User $user): bool
    {
        return in_array($user->role, [UserRole::Driver, UserRole::Company], true);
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
