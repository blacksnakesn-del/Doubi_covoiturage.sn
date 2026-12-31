<?php

namespace Tests\Feature\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_existing_account_can_be_promoted_to_admin()
    {
        $user = User::factory()->create([
            'role' => UserRole::Driver,
            'status' => UserStatus::Pending,
        ]);

        $this->artisan('app:make-admin', ['email' => $user->email])
            ->expectsOutput("Le compte {$user->email} est maintenant administrateur.")
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_unverified_account_cannot_be_promoted_to_admin()
    {
        $user = User::factory()->unverified()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])
            ->expectsOutput('Le compte doit vérifier son adresse email avant de devenir administrateur.')
            ->assertFailed();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => UserRole::Driver,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_unknown_email_cannot_be_promoted_to_admin()
    {
        $this->artisan('app:make-admin', ['email' => 'missing@example.com'])
            ->expectsOutput('Aucun compte ne correspond à cette adresse email.')
            ->assertFailed();
    }
}
