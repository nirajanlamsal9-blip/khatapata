<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Logins;
use App\Support\Ctx;
use App\Support\Db;
use Illuminate\Console\Command;

class ResetPassword extends Command
{
    protected $signature = 'khata:reset-password {email}';

    protected $description = 'Print a link that sets a new password. It works once, for one hour';

    public function handle(Logins $logins): int
    {
        $user = User::firstWhere('email', $this->argument('email'));
        if (! $user) {
            $this->error('No account uses that email.');

            return self::FAILURE;
        }
        Db::audit(new Ctx(uid: $user->id), 'Password reset link created');
        $this->line("Open this within one hour:\n".$logins->makeLink('reset', ['user_id' => $user->id], 3600_000));

        return self::SUCCESS;
    }
}
