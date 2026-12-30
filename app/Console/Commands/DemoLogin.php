<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Companies;
use App\Services\Demo;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoLogin extends Command
{
    protected $signature = 'khata:demo';

    protected $description = 'Make a login with sample books, and print its password';

    public function handle(Companies $companies, Demo $demo): int
    {
        $email = 'demo@khatapata.local';
        if (User::where('email', $email)->exists()) {
            $this->warn("$email already exists. Set a new password with: php artisan khata:reset-password $email");

            return self::FAILURE;
        }
        $password = Str::password(14);
        Db::tx(function () use ($email, $password, $companies, $demo) {
            $user = User::create(['email' => $email, 'name' => 'Demo Owner', 'email_verified' => 1, 'password_hash' => Hash::make($password), 'created_at' => Clock::ms()]);
            $ctx = new Ctx(uid: $user->id);
            $ctx->co = $companies->create($ctx, ['name' => 'Sample Agro Traders', 'pan' => '900000001', 'address' => 'Kathmandu']);
            $demo->fill($ctx);
        });
        $this->info('Demo company ready.');
        $this->line("  Email:    $email\n  Password: $password");

        return self::SUCCESS;
    }
}
