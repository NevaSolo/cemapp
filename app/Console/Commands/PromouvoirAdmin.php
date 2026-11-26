<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Secours : donne le rôle administrateur à un compte (ex. si plus aucun admin ne peut se connecter). */
class PromouvoirAdmin extends Command
{
    protected $signature = 'utilisateurs:admin {email : E-mail du compte à promouvoir}';

    protected $description = 'Donne le rôle administrateur à un utilisateur';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Aucun utilisateur avec cet e-mail.');
            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info("{$user->name} est maintenant administrateur.");

        return self::SUCCESS;
    }
}
