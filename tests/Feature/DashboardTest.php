<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_from_dashboard_to_their_role_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('dashboard.driver'));
    }

    public function test_driver_is_redirected_to_driver_dashboard()
    {
        $user = User::factory()->create(['role' => UserRole::Driver]);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('dashboard.driver'));
    }

    public function test_company_is_redirected_to_company_dashboard()
    {
        $user = User::factory()->create(['role' => UserRole::Company]);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('dashboard.company'));
    }

    public function test_admin_is_redirected_to_admin_dashboard()
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('dashboard.admin'));
    }

    public function test_driver_cannot_access_company_dashboard()
    {
        $user = User::factory()->create(['role' => UserRole::Driver]);
        $this->actingAs($user);

        $this->get(route('dashboard.company'))
            ->assertForbidden();
    }

    public function test_driver_cannot_access_admin_dashboard()
    {
        $user = User::factory()->create(['role' => UserRole::Driver]);
        $this->actingAs($user);

        $this->get(route('dashboard.admin'))
            ->assertForbidden();
    }
}
