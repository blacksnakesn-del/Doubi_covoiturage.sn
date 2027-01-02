<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfessionalAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_admin_can_review_pending_driver_and_company_accounts()
    {
        $admin = $this->createAdmin();
        $driver = $this->createPendingDriver();
        $company = $this->createPendingCompany();

        $this->actingAs($admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/accounts/Index')
                ->has('accounts.data', 2)
                ->where('accounts.data.0.id', $driver->id)
                ->where('accounts.data.0.role', 'driver')
                ->where('accounts.data.0.can_approve', true)
                ->where('accounts.data.1.id', $company->id)
                ->where('accounts.data.1.role', 'company')
                ->where('accounts.data.1.can_approve', true));
    }

    public function test_admin_can_search_and_filter_professional_accounts(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'name' => 'Aminata Dia',
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);
        $company = User::factory()->create([
            'role' => UserRole::Company,
            'status' => UserStatus::Suspended,
        ]);
        CompanyProfile::create([
            'user_id' => $company->id,
            'company_name' => 'DOUBI Fleet',
            'registration_number' => 'SN-REG-'.$company->id,
            'phone' => '+221 33 000 00 00',
            'address' => 'Dakar',
            'license_path' => 'company-licenses/'.$company->id.'.pdf',
            'driver_count' => 10,
            'vehicle_count' => 8,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.accounts.index', [
                'search' => 'Aminata',
                'role' => 'driver',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.id', $driver->id)
                ->where('accounts.data.0.status', UserStatus::Active->value));

        $this->get(route('admin.accounts.index', [
            'search' => 'DOUBI Fleet',
            'role' => 'company',
            'status' => 'suspended',
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.id', $company->id)
                ->where('accounts.data.0.can_reactivate', true));
    }

    public function test_admin_can_download_private_driver_license()
    {
        $admin = $this->createAdmin();
        $driver = $this->createPendingDriver();

        $this->actingAs($admin)
            ->get(route('admin.accounts.license', $driver))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_admin_can_approve_verified_driver_account()
    {
        $admin = $this->createAdmin();
        $driver = $this->createPendingDriver();

        $this->actingAs($admin)
            ->post(route('admin.accounts.approve', $driver))
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_admin_can_approve_verified_company_account()
    {
        $admin = $this->createAdmin();
        $company = $this->createPendingCompany();

        $this->actingAs($admin)
            ->post(route('admin.accounts.approve', $company))
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('users', [
            'id' => $company->id,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_admin_cannot_approve_unverified_account()
    {
        $admin = $this->createAdmin();
        $driver = $this->createPendingDriver(verified: false);

        $this->actingAs($admin)
            ->post(route('admin.accounts.approve', $driver))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'status' => UserStatus::Pending,
        ]);
    }

    public function test_admin_cannot_approve_account_missing_required_documents()
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
            'driver_license_path' => null,
            'profile_photo_path' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.accounts.approve', $driver))
            ->assertSessionHasErrors('account');

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'status' => UserStatus::Pending,
        ]);
    }

    public function test_admin_can_reject_pending_professional_account()
    {
        $admin = $this->createAdmin();
        $driver = $this->createPendingDriver();

        $this->actingAs($admin)
            ->post(route('admin.accounts.reject', $driver))
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'status' => UserStatus::Rejected,
        ]);
    }

    public function test_admin_can_suspend_and_reactivate_a_professional_account(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);
        $rememberToken = $driver->remember_token;

        $this->actingAs($admin)
            ->post(route('admin.accounts.suspend', $driver))
            ->assertRedirect();

        $driver->refresh();
        $this->assertSame(UserStatus::Suspended, $driver->status);
        $this->assertSame(1, $driver->session_version);
        $this->assertNotSame($rememberToken, $driver->remember_token);

        $this->post(route('admin.accounts.reactivate', $driver))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'status' => UserStatus::Active,
            'session_version' => 1,
        ]);
    }

    public function test_admin_cannot_suspend_non_active_or_non_professional_accounts(): void
    {
        $admin = $this->createAdmin();
        $pendingDriver = $this->createPendingDriver();

        $this->actingAs($admin)
            ->post(route('admin.accounts.suspend', $pendingDriver))
            ->assertStatus(409);

        $this->post(route('admin.accounts.suspend', $admin))
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $pendingDriver->id,
            'status' => UserStatus::Pending,
            'session_version' => 0,
        ]);
    }

    public function test_suspension_invalidates_existing_sessions_even_after_reactivation(): void
    {
        $admin = $this->createAdmin();
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.accounts.suspend', $driver))
            ->assertRedirect();

        $this->actingAs($driver->fresh())
            ->withSession(['auth.user_session_version' => 0])
            ->get(route('home'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->post(route('admin.accounts.reactivate', $driver))
            ->assertRedirect();

        $this->actingAs($driver->fresh())
            ->withSession(['auth.user_session_version' => 0])
            ->get(route('dashboard.driver'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_non_admin_cannot_review_or_download_professional_accounts()
    {
        $driver = User::factory()->create(['role' => UserRole::Driver]);
        $pendingDriver = $this->createPendingDriver();

        $this->actingAs($driver)
            ->get(route('admin.accounts.index'))
            ->assertForbidden();

        $this->get(route('admin.accounts.license', $pendingDriver))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    private function createPendingDriver(bool $verified = true): User
    {
        $licensePath = 'licenses/driver-'.$this->app->make('db')->table('users')->count().'.pdf';
        $photoPath = 'profiles/driver-'.$this->app->make('db')->table('users')->count().'.jpg';

        Storage::disk('private')->put($licensePath, 'driver-license');
        Storage::disk('public')->put($photoPath, 'driver-photo');

        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
            'email_verified_at' => $verified ? now() : null,
            'driver_license_path' => $licensePath,
            'profile_photo_path' => $photoPath,
        ]);

        Vehicle::create([
            'user_id' => $driver->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'REG-'.$driver->id,
            'color' => 'Bleu',
            'seats' => 4,
        ]);

        return $driver;
    }

    private function createPendingCompany(): User
    {
        $suffix = $this->app->make('db')->table('users')->count();
        $licensePath = "company-licenses/{$suffix}.pdf";
        $logoPath = "company-logos/{$suffix}.jpg";

        Storage::disk('private')->put($licensePath, 'company-license');
        Storage::disk('public')->put($logoPath, 'company-logo');

        $company = User::factory()->create([
            'role' => UserRole::Company,
            'status' => UserStatus::Pending,
        ]);

        CompanyProfile::create([
            'user_id' => $company->id,
            'company_name' => 'DOUBI Transport',
            'registration_number' => 'SN-REG-'.$company->id,
            'phone' => '+221 33 000 00 00',
            'address' => 'Dakar',
            'logo_path' => $logoPath,
            'license_path' => $licensePath,
            'driver_count' => 10,
            'vehicle_count' => 8,
        ]);

        return $company;
    }
}
