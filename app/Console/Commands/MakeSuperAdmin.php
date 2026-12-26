<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Seul moyen d'obtenir ce rôle : il faut un accès au serveur, jamais au site. */
class MakeSuperAdmin extends Command
{
    protected $signature = 'superadmin:make {username : Nom d\'utilisateur d\'un compte déjà inscrit}';

    protected $description = 'Donne le rôle de super administrateur à un compte sans rôle';

    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();

        if (! $user) {
            $this->error('Compte introuvable. Inscrivez-vous d\'abord sur le site.');

            return self::FAILURE;
        }

        if ($user->role === 'superadmin') {
            $this->info('Ce compte est déjà super administrateur.');

            return self::SUCCESS;
        }

        if ($user->role !== 'user') {
            $this->error("Ce compte a déjà le rôle « {$user->role} ». Utilisez un compte séparé.");

            return self::FAILURE;
        }

        $user->forceFill(['role' => 'superadmin', 'is_confirmed' => true, 'confirmation_token' => null])->save();
        $this->info("{$user->username} est maintenant super administrateur.");

        return self::SUCCESS;
    }
}
