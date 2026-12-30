<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'khata:make-admin {email} {--off : Take the right away again}';

    protected $description = 'Let an account run the whole site. Companies it owns always have every feature';

    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));
        if (! $user) {
            $this->error('No account uses that email. Sign up first.');

            return self::FAILURE;
        }
        $user->update(['is_platform_admin' => $this->option('off') ? 0 : 1]);
        $this->info("$user->email ".($this->option('off') ? 'no longer runs' : 'now runs').' the platform.');

        return self::SUCCESS;
    }
}
