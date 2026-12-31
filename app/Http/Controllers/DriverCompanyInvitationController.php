<?php

namespace App\Http\Controllers;

use App\Enums\CompanyMembershipStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DriverCompanyInvitationController extends Controller
{
    public function show(Request $request): Response
    {
        $driver = $request->user();
        abort_unless(
            $driver->company_id !== null
                && $driver->company_membership_status === CompanyMembershipStatus::Pending,
            404,
        );

        $company = User::query()
            ->whereKey($driver->company_id)
            ->where('role', UserRole::Company)
            ->with('companyProfile:id,user_id,company_name,logo_path,address')
            ->firstOrFail();

        return Inertia::render('driver/company/Invitation', [
            'company' => [
                'name' => $company->companyProfile->company_name,
                'logo_url' => $company->companyProfile->logo_path
                    ? Storage::disk('public')->url($company->companyProfile->logo_path)
                    : null,
                'address' => $company->companyProfile->address,
            ],
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        $driver = $request->user();
        abort_unless(
            $driver->company_id !== null
                && $driver->company_membership_status === CompanyMembershipStatus::Pending,
            404,
        );

        $driver->forceFill([
            'company_membership_status' => CompanyMembershipStatus::Active,
        ])->save();

        return redirect()->route('dashboard.driver')->with('success', 'Vous avez rejoint l’entreprise.');
    }

    public function decline(Request $request): RedirectResponse
    {
        $driver = $request->user();
        abort_unless(
            $driver->company_id !== null
                && $driver->company_membership_status === CompanyMembershipStatus::Pending,
            404,
        );

        $driver->forceFill([
            'company_id' => null,
            'company_membership_status' => null,
        ])->save();

        return redirect()->route('dashboard.driver')->with('success', 'L’invitation a été refusée.');
    }
}
