<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email : Email of the existing verified account}';

    protected $description = 'Promote an existing verified account to administrator';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Aucun compte ne correspond à cette adresse email.');

            return self::FAILURE;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->error('Le compte doit vérifier son adresse email avant de devenir administrateur.');

            return self::FAILURE;
        }

        $user->forceFill([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ])->save();

        $this->info("Le compte {$user->email} est maintenant administrateur.");

        return self::SUCCESS;
    }
}
