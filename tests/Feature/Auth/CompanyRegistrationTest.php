<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_registration_screen_can_be_rendered()
    {
        $this->get(route('register.company'))
            ->assertOk();
    }

    public function test_company_can_register_with_professional_documents()
    {
        Notification::fake();
        Storage::fake('public');
        Storage::fake('private');

        $response = $this->post(route('register.company.store'), [
            'company_name' => 'DOUBI Transport',
            'registration_number' => 'SN-REG-12345',
            'email' => 'company@example.com',
            'phone' => '+221 33 000 00 00',
            'address' => 'Dakar, Senegal',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'logo' => UploadedFile::fake()->create('logo.jpg', 100, 'image/jpeg'),
            'license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'driver_count' => 12,
            'vehicle_count' => 8,
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'company@example.com')->firstOrFail();

        $this->assertSame(UserRole::Company, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertAuthenticatedAs($user);

        $profile = CompanyProfile::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('DOUBI Transport', $profile->company_name);
        $this->assertSame('SN-REG-12345', $profile->registration_number);
        $this->assertSame(12, $profile->driver_count);
        $this->assertSame(8, $profile->vehicle_count);

        Storage::disk('public')->assertExists($profile->logo_path);
        Storage::disk('private')->assertExists($profile->license_path);
    }

    public function test_company_registration_requires_complete_information()
    {
        $this->post(route('register.company.store'), [])
            ->assertSessionHasErrors([
                'company_name',
                'registration_number',
                'email',
                'phone',
                'address',
                'password',
                'logo',
                'license',
                'driver_count',
                'vehicle_count',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('company_profiles', 0);
    }

    public function test_company_registration_number_must_be_unique()
    {
        Storage::fake('public');
        Storage::fake('private');

        $existingUser = User::factory()->create(['role' => UserRole::Company]);

        CompanyProfile::create([
            'user_id' => $existingUser->id,
            'company_name' => 'Existing Company',
            'registration_number' => 'SN-REG-12345',
            'phone' => '+221 33 111 11 11',
            'address' => 'Dakar',
            'logo_path' => 'company-logos/existing.jpg',
            'license_path' => 'company-licenses/existing.pdf',
            'driver_count' => 5,
            'vehicle_count' => 3,
        ]);

        $this->post(route('register.company.store'), [
            'company_name' => 'Other Company',
            'registration_number' => 'SN-REG-12345',
            'email' => 'other-company@example.com',
            'phone' => '+221 33 222 22 22',
            'address' => 'Thiès',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'logo' => UploadedFile::fake()->create('logo.jpg', 100, 'image/jpeg'),
            'license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'driver_count' => 3,
            'vehicle_count' => 2,
        ])->assertSessionHasErrors('registration_number');
    }
}
