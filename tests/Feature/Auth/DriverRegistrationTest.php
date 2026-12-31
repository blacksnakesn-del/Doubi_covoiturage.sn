<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_registration_screen_can_be_rendered()
    {
        $this->get(route('register.driver'))
            ->assertOk();
    }

    public function test_driver_can_register_with_profile_license_and_vehicle()
    {
        Notification::fake();
        Storage::fake('public');
        Storage::fake('private');

        $response = $this->post(route('register.driver.store'), [
            'name' => 'Abdou Kebe',
            'email' => 'driver@example.com',
            'phone' => '+221 77 000 00 00',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'profile_photo' => UploadedFile::fake()->create('profile.jpg', 100, 'image/jpeg'),
            'driver_license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'vehicle_brand' => 'Toyota',
            'vehicle_model' => 'Corolla',
            'vehicle_registration' => 'DK-1234-AA',
            'vehicle_color' => 'Bleu',
            'vehicle_seats' => 4,
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'driver@example.com')->firstOrFail();

        $this->assertSame(UserRole::Driver, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('vehicles', [
            'user_id' => $user->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'DK-1234-AA',
            'color' => 'Bleu',
            'seats' => 4,
        ]);

        Storage::disk('public')->assertExists($user->profile_photo_path);
        Storage::disk('private')->assertExists($user->driver_license_path);
    }

    public function test_driver_registration_requires_complete_information()
    {
        $this->post(route('register.driver.store'), [])
            ->assertSessionHasErrors([
                'name',
                'email',
                'phone',
                'password',
                'profile_photo',
                'driver_license',
                'vehicle_brand',
                'vehicle_model',
                'vehicle_registration',
                'vehicle_color',
                'vehicle_seats',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('vehicles', 0);
    }

    public function test_vehicle_registration_must_be_unique()
    {
        Storage::fake('public');
        Storage::fake('private');

        Vehicle::create([
            'user_id' => User::factory()->create()->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'registration' => 'DK-1234-AA',
            'color' => 'Bleu',
            'seats' => 4,
        ]);

        $this->post(route('register.driver.store'), [
            'name' => 'Autre Conducteur',
            'email' => 'other@example.com',
            'phone' => '+221 77 111 11 11',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'profile_photo' => UploadedFile::fake()->create('profile.jpg', 100, 'image/jpeg'),
            'driver_license' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'vehicle_brand' => 'Peugeot',
            'vehicle_model' => '208',
            'vehicle_registration' => 'DK-1234-AA',
            'vehicle_color' => 'Rouge',
            'vehicle_seats' => 4,
        ])->assertSessionHasErrors('vehicle_registration');
    }
}
