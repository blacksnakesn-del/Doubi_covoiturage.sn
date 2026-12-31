<?php

namespace Tests\Feature;

use App\Enums\CompanyMembershipStatus;
use App\Enums\TripStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CompanyProfile;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\CompanyDriverInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_invite_an_active_verified_driver()
    {
        Notification::fake();
        $company = $this->createCompany();
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($company)
            ->post(route('company.drivers.invite'), ['email' => $driver->email])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'company_id' => $company->id,
            'company_membership_status' => CompanyMembershipStatus::Pending,
        ]);
        Notification::assertSentTo($driver, CompanyDriverInvitation::class);
    }

    public function test_company_cannot_invite_unverified_or_already_linked_driver()
    {
        $company = $this->createCompany();
        $unverifiedDriver = User::factory()->unverified()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);

        $this->actingAs($company)
            ->post(route('company.drivers.invite'), ['email' => $unverifiedDriver->email])
            ->assertSessionHasErrors('email');

        $linkedDriver = User::factory()->create([
            'role' => UserRole::Driver,
            'company_id' => User::factory()->create([
                'role' => UserRole::Company,
            ])->id,
            'company_membership_status' => CompanyMembershipStatus::Active,
        ]);

        $this->post(route('company.drivers.invite'), ['email' => $linkedDriver->email])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $unverifiedDriver->id,
            'company_id' => null,
        ]);
    }

    public function test_driver_can_accept_or_decline_a_company_invitation()
    {
        $company = $this->createCompany();
        $driver = User::factory()->create([
            'role' => UserRole::Driver,
            'company_id' => $company->id,
            'company_membership_status' => CompanyMembershipStatus::Pending,
        ]);

        $this->actingAs($driver)
            ->get(route('driver.company-invitation.show'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('driver/company/Invitation')
                ->where('company.name', 'DOUBI Transport'));

        $this->post(route('driver.company-invitation.accept'))
            ->assertRedirect(route('dashboard.driver'));

        $this->assertDatabaseHas('users', [
            'id' => $driver->id,
            'company_id' => $company->id,
            'company_membership_status' => CompanyMembershipStatus::Active,
        ]);

        $otherDriver = User::factory()->create([
            'role' => UserRole::Driver,
            'company_id' => $company->id,
            'company_membership_status' => CompanyMembershipStatus::Pending,
        ]);

        $this->actingAs($otherDriver)
            ->post(route('driver.company-invitation.decline'))
            ->assertRedirect(route('dashboard.driver'));

        $this->assertDatabaseHas('users', [
            'id' => $otherDriver->id,
            'company_id' => null,
            'company_membership_status' => null,
        ]);
    }

    public function test_company_can_add_a_vehicle_assigned_to_an_active_member()
    {
        $company = $this->createCompany();
        $driver = $this->createMember($company);

        $this->actingAs($company)
            ->post(route('company.vehicles.store'), $this->vehicleData($driver->id))
            ->assertRedirect();

        $this->assertDatabaseHas('vehicles', [
            'user_id' => $company->id,
            'assigned_driver_id' => $driver->id,
            'registration' => 'FLEET-001',
        ]);
    }

    public function test_company_cannot_assign_vehicle_to_a_driver_outside_its_team()
    {
        $company = $this->createCompany();
        $otherDriver = User::factory()->create(['role' => UserRole::Driver]);

        $this->actingAs($company)
            ->post(route('company.vehicles.store'), $this->vehicleData($otherDriver->id))
            ->assertSessionHasErrors('assigned_driver_id');

        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_member_driver_can_publish_a_trip_with_their_assigned_company_vehicle()
    {
        $company = $this->createCompany();
        $driver = $this->createMember($company);
        $vehicle = $this->createCompanyVehicle($company, $driver);

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), [
                'vehicle_id' => $vehicle->id,
                'origin' => 'Dakar',
                'destination' => 'Thiès',
                'departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'price' => 2500,
                'total_seats' => 4,
            ])
            ->assertRedirect(route('driver.trips.index'));

        $this->assertDatabaseHas('trips', [
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'status' => TripStatus::Published,
        ]);
    }

    public function test_member_driver_cannot_use_unassigned_company_vehicle()
    {
        $company = $this->createCompany();
        $driver = $this->createMember($company);
        $vehicle = $this->createCompanyVehicle($company);

        $this->actingAs($driver)
            ->post(route('driver.trips.store'), [
                'vehicle_id' => $vehicle->id,
                'origin' => 'Dakar',
                'destination' => 'Thiès',
                'departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'price' => 2500,
                'total_seats' => 4,
            ])
            ->assertSessionHasErrors('vehicle_id');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_company_can_see_only_its_active_members_trips()
    {
        $company = $this->createCompany();
        $driver = $this->createMember($company);
        $otherCompany = $this->createCompany('Autre Transport');
        $otherDriver = $this->createMember($otherCompany);
        $trip = $this->createTrip($driver);
        $this->createTrip($otherDriver);

        $this->actingAs($company)
            ->get(route('company.management'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('company/Management')
                ->has('trips', 1)
                ->where('trips.0.id', $trip->id));
    }

    public function test_company_cannot_unassign_vehicle_used_by_an_upcoming_trip()
    {
        $company = $this->createCompany();
        $driver = $this->createMember($company);
        $vehicle = $this->createCompanyVehicle($company, $driver);
        $this->createTrip($driver, $vehicle);

        $this->actingAs($company)
            ->put(route('company.vehicles.update', $vehicle), [
                ...$this->vehicleData($driver->id),
                'registration' => $vehicle->registration,
                'assigned_driver_id' => null,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'assigned_driver_id' => $driver->id,
        ]);
    }

    private function createCompany(string $name = 'DOUBI Transport'): User
    {
        $company = User::factory()->create([
            'name' => $name,
            'role' => UserRole::Company,
            'status' => UserStatus::Active,
        ]);

        CompanyProfile::create([
            'user_id' => $company->id,
            'company_name' => $name,
            'registration_number' => 'SN-REG-'.$company->id,
            'phone' => '+221 33 000 00 00',
            'address' => 'Dakar',
            'logo_path' => null,
            'license_path' => 'licenses/company-'.$company->id.'.pdf',
            'driver_count' => 5,
            'vehicle_count' => 3,
        ]);

        return $company;
    }

    private function createMember(User $company): User
    {
        return User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
            'company_id' => $company->id,
            'company_membership_status' => CompanyMembershipStatus::Active,
        ]);
    }

    private function createCompanyVehicle(User $company, ?User $driver = null): Vehicle
    {
        return Vehicle::create([
            'user_id' => $company->id,
            'assigned_driver_id' => $driver?->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'FLEET-'.$company->id.'-'.$driver?->id,
            'color' => 'Bleu',
            'seats' => 5,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function vehicleData(?int $driverId): array
    {
        return [
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'FLEET-001',
            'color' => 'Bleu',
            'seats' => 5,
            'assigned_driver_id' => $driverId,
        ];
    }

    private function createTrip(User $driver, ?Vehicle $vehicle = null): Trip
    {
        return Trip::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle?->id,
            'origin' => 'Dakar',
            'destination' => 'Thiès',
            'departure_at' => now()->addDay(),
            'price' => 2500,
            'total_seats' => 4,
            'available_seats' => 4,
            'status' => TripStatus::Published,
        ]);
    }
}
