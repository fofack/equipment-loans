<?php

namespace App\Console\Commands;

use App\Models\Enums\UserRole;
use App\Models\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('app:create-manager')]
#[Description('Initialise le premier compte manager de manière idempotente')]
class CreateFirstManagerUser extends Command
{
    /**
     * Exécute la commande.
     */
    public function handle()
    {
        $name = config('app.manager_name', 'Manager');
        $email = Str::lower((string) config('app.manager_email'));
        $password = config('app.manager_password');

        if (! $email || ! $password) {
            $this->error('Les variables MANAGER_EMAIL et MANAGER_PASSWORD doivent être définies.');

            return self::FAILURE;
        }

        // Idempotence : vérifie si l'utilisateur existe déjà
        if (User::where('email', $email)->exists()) {
            $this->info('Le compte manager existe déjà. Aucune action requise.');

            return self::SUCCESS;
        }

        $manager = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'status' => UserStatus::ACTIVE,
            'role' => UserRole::MANAGER,
        ]);
        $manager->forceFill(['email_verified_at' => now()])->save();

        $this->info("Manager ({$email}) créé avec succès.");

        return self::SUCCESS;
    }
}
