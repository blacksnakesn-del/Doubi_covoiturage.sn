<?php

namespace App\Http\Controllers;

use App\Enums\CompanyMembershipStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\CompanyDriverInvitation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CompanyManagementController extends Controller
{
    public function index(Request $request): Response
    {
        $company = $request->user();

        return Inertia::render('company/Management', [
            'drivers' => User::query()
                ->where('company_id', $company->id)
                ->where('company_membership_status', CompanyMembershipStatus::Active)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']),
            'invitations' => User::query()
                ->where('company_id', $company->id)
                ->where('company_membership_status', CompanyMembershipStatus::Pending)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']),
            'vehicles' => Vehicle::query()
                ->where('user_id', $company->id)
                ->with('assignedDriver:id,name')
                ->orderBy('brand')
                ->get(['id', 'brand', 'model', 'registration', 'color', 'seats', 'assigned_driver_id']),
            'trips' => Trip::query()
                ->whereHas('driver', fn (Builder $query) => $query
                    ->where('company_id', $company->id)
                    ->where('company_membership_status', CompanyMembershipStatus::Active))
                ->with(['driver:id,name', 'vehicle:id,brand,model,registration'])
                ->latest('departure_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function inviteDriver(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::exists('users', 'email')->where(fn ($query) => $query
                    ->where('role', UserRole::Driver)
                    ->where('status', UserStatus::Active)),
            ],
        ]);

        $driver = DB::transaction(function () use ($request, $validated): User {
            $driver = User::query()
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $driver->hasVerifiedEmail()) {
                throw ValidationException::withMessages([
                    'email' => 'Le conducteur doit vérifier son adresse email avant de recevoir une invitation.',
                ]);
            }

            if ($driver->company_id !== null) {
                if ($driver->company_id !== $request->user()->id
                    || $driver->company_membership_status !== CompanyMembershipStatus::Pending) {
                    throw ValidationException::withMessages([
                        'email' => 'Ce conducteur est déjà invité ou rattaché à une entreprise.',
                    ]);
                }
            } else {
                $driver->forceFill([
                    'company_id' => $request->user()->id,
                    'company_membership_status' => CompanyMembershipStatus::Pending,
                ])->save();
            }

            return $driver;
        });

        $companyProfile = $request->user()->companyProfile()->firstOrFail();
        $driver->notify(new CompanyDriverInvitation($companyProfile));

        return back()->with('success', 'L’invitation a été envoyée au conducteur.');
    }

    public function removeDriver(Request $request, User $driver): RedirectResponse
    {
        abort_unless(
            $driver->company_id === $request->user()->id
                && $driver->company_membership_status === CompanyMembershipStatus::Active,
            404,
        );

        DB::transaction(function () use ($request, $driver): void {
            $hasUpcomingCompanyVehicleTrip = Trip::query()
                ->where('driver_id', $driver->id)
                ->whereIn('vehicle_id', Vehicle::query()
                    ->select('id')
                    ->where('user_id', $request->user()->id)
                    ->where('assigned_driver_id', $driver->id))
                ->whereIn('status', [TripStatus::Published, TripStatus::Full])
                ->where('departure_at', '>', now())
                ->exists();

            abort_if($hasUpcomingCompanyVehicleTrip, 409);

            Vehicle::query()
                ->where('user_id', $request->user()->id)
                ->where('assigned_driver_id', $driver->id)
                ->update(['assigned_driver_id' => null]);

            $driver->forceFill([
                'company_id' => null,
                'company_membership_status' => null,
            ])->save();
        });

        return back()->with('success', 'Le conducteur a été retiré de votre équipe.');
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->vehicleRules($request));

        Vehicle::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Le véhicule a été ajouté à votre flotte.');
    }

    public function updateVehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureCompanyOwnsVehicle($request, $vehicle);

        $validated = $request->validate($this->vehicleRules($request, $vehicle));

        if ($vehicle->assigned_driver_id !== $validated['assigned_driver_id']) {
            $hasUpcomingTrip = $vehicle->trips()
                ->whereIn('status', [TripStatus::Published, TripStatus::Full])
                ->where('departure_at', '>', now())
                ->exists();

            abort_if($hasUpcomingTrip, 409);
        }

        $vehicle->update($validated);

        return back()->with('success', 'Le véhicule a été mis à jour.');
    }

    public function deleteVehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->ensureCompanyOwnsVehicle($request, $vehicle);
        abort_if($vehicle->trips()->exists(), 409);

        $vehicle->delete();

        return back()->with('success', 'Le véhicule a été retiré de votre flotte.');
    }

    /**
     * @return array<string, mixed>
     */
    private function vehicleRules(Request $request, ?Vehicle $vehicle = null): array
    {
        return [
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'registration' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'registration')->ignore($vehicle?->id),
            ],
            'color' => ['required', 'string', 'max:50'],
            'seats' => ['required', 'integer', 'min:1', 'max:9'],
            'assigned_driver_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('company_id', $request->user()->id)
                    ->where('company_membership_status', CompanyMembershipStatus::Active)),
            ],
        ];
    }

    private function ensureCompanyOwnsVehicle(Request $request, Vehicle $vehicle): void
    {
        abort_unless($vehicle->user_id === $request->user()->id, 404);
    }
}
